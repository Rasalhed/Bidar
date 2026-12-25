"""Reuse a public forum answer, then remove it from the disposable site."""
import re
import time
from urllib.parse import urlencode

from lib import check, client, csrf, req


def run_quick_answers(user, other, db):
    def post(who, path, **fields):
        status, _, headers = req(who, path, dict(fields, csrf=csrf(req(who, path)[1])))
        assert status == 302, (path, status)
        return headers['Location']

    title = 'Why are the leaves on my mango tree turning yellow?'
    query = 'Why are my mango leaves turning yellow?'
    answer = 'Check soil moisture below the surface and inspect the undersides of the leaves before watering again.'
    question = post(user, '/ask', crop='mango', title=title, body='The older leaves on this tree have started turning yellow.')
    link = post(other, question, act='answer', body=answer)
    aid = link.split('#a')[1]
    post(user, question, act='best', aid=aid)
    similar = '/ask/similar?' + urlencode(dict(s=query, crop='mango'))
    status, html, _ = req(user, similar)
    check('Ask shows a public answer and its permalink before posting',
          status == 200 and 'data-quick-answer' in html and answer in html and link in html)
    wrong = '/ask/similar?' + urlencode(dict(s='Why are my lemon leaves turning yellow?', crop='lemon'))
    check('a different crop does not reuse the mango answer', answer not in req(user, wrong)[1])

    uid = db.execute('SELECT user_id FROM questions WHERE id=?', (question.split('/')[-1],)).fetchone()[0]

    def usage():
        return db.execute('SELECT COUNT(*) FROM ai_log WHERE user_id=?', (uid,)).fetchone()[0]

    chat = '/garden/chat'
    guest = client()
    token = csrf(req(guest, '/expert-advice')[1])
    status, html, headers = req(guest, chat, dict(csrf=token, act='prepare', question=query))
    check('a visitor sees the answer without signing in or caching the question',
          status == 200 and answer in html and link in html and 'no-store' in headers.get('Cache-Control', ''))
    repeat = post(other, '/ask', crop='mango', title=query, body='My mango leaves have started turning yellow.')
    check('unanswered threads can show an earlier answer without posting a duplicate',
          answer in req(other, repeat)[1] and post(other, repeat, act='ai') == repeat + '#quick-answer'
          and db.execute('SELECT ai_status, answers_count FROM questions WHERE id=?',
                         (repeat.split('/')[-1],)).fetchone() == ('', 0))
    post(other, repeat + '/delete', confirm='1')
    before = usage()
    first = db.execute('SELECT COALESCE(MAX(id),0) FROM ai_log').fetchone()[0]
    db.executemany('INSERT INTO ai_log(user_id,kind,ts) VALUES (?,?,?)',
                   [(uid, 'garden_chat', int(time.time()))] * 20)
    db.commit()
    try:
        location = post(user, chat, act='send', seq=0, message=query)
        assert re.fullmatch(r'/garden/chat\?thread=[a-f0-9]+#reply', location)
        thread = location.split('#')[0]
        status, html, _ = req(user, thread)
        check('matching chat works without AI consent at the daily limit and spends no replies',
              status == 200 and 'data-quick-answer' in html and answer in html and link in html and usage() == before + 20)
        turns = db.execute('SELECT * FROM garden_chat_turns WHERE thread=?', (thread.split('=')[1],)).fetchall()
        check('chat stores a reference without copying the public answer', len(turns) == 1 and answer not in str(turns))
    finally:
        db.execute('DELETE FROM ai_log WHERE user_id=? AND id>? AND kind=?', (uid, first, 'garden_chat'))
        db.commit()

    follow = dict(csrf=csrf(req(user, thread)[1]), act='send', seq=1, message=query, fresh='1')
    check('a fresh AI reply still requires consent', req(user, thread, follow)[0] == 200 and usage() == before)
    status, _, headers = req(user, thread, dict(follow, chat_terms='1'))
    check('an explicit fresh reply uses one AI credit', status == 302 and headers['Location'] == location
          and usage() == before + 1)
    post(other, question + '/answers/' + aid + '/delete', confirm='1')
    status, history, _ = req(user, thread)
    check('deleted public answer disappears from suggestions and existing chat history',
          status == 200 and query in history and answer not in history and link not in history
          and answer not in req(user, similar)[1])
    post(user, thread, act='delete')
    post(user, question + '/delete', confirm='1')
