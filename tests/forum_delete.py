"""Author deletion on the disposable Stage 3 site."""
from pathlib import Path

from lib import check, client, csrf, png, req


def run_forum_delete(farmer, buyer, slug, db):
    req(farmer, '/lang/ar')
    req(buyer, '/lang/en')
    uploads = Path(__file__).resolve().parents[1] / 'public' / 'uploads'
    photo = ('photos[]', ('plant.png', 'image/png', png()))
    report = ('lab', ('lab.pdf', 'application/pdf', b'%PDF-1.4\n%%EOF'))

    def one(sql, *args):
        return db.execute(sql, args).fetchone()

    def post(who, path, files=None, **data):
        status, _, headers = req(who, path, dict(data, csrf=csrf(req(who, path)[1])), files)
        assert status == 302, (path, status)
        return headers['Location']

    def attachment(kind, key):
        path = uploads / one('SELECT path FROM photos WHERE owner_type=? AND owner_id=?', kind, key)[0]
        assert path.is_file()
        return path

    def reply(text):
        location = post(farmer, thread, [photo], act='answer', body=text)
        assert location.startswith(thread + '#a')
        return int(location.split('#a')[1])

    thread = post(buyer, '/ask', [photo, report], title='Young citrus', crop='lemon', body='When should I prune it?')
    group = post(farmer, '/ask', [photo], title='Group citrus', crop='lemon', body='When do you prune?', group=slug)
    qid, gid = (int(path.rsplit('/', 1)[1]) for path in (thread, group))
    first, second = reply('Check for damage.'), reply('Look for broken branches.')
    files = [attachment('q', qid), attachment('QF', qid), attachment('a', second)]
    reply_file, group_file = attachment('a', first), attachment('q', gid)
    post(buyer, thread, act='helpful', aid=first)
    post(buyer, thread, act='best', aid=first)
    remove = thread + '/delete'
    answer = f'/answers/{first}/delete'
    public = '/questions?s=Young+citrus'
    group_page = '/groups/' + slug
    check('question list offers deletion to the asker only', remove in req(buyer, public)[1]
          and 'Delete question' in req(buyer, public)[1] and remove not in req(farmer, public)[1])
    check('Arabic group list offers deletion to the poster only', group + '/delete' in req(farmer, group_page)[1]
          and 'حذف المنشور' in req(farmer, group_page)[1] and group + '/delete' not in req(buyer, group_page)[1])
    owner, respondent = req(buyer, thread)[1], req(farmer, thread)[1]
    check('only authors see their own delete action', remove in owner and remove not in respondent
          and answer not in owner and answer in respondent)
    check('account links to deletion review', remove + '?from=account' in req(buyer, '/account')[1]
          and req(buyer, remove + '?from=account')[0] == 200)
    for path, author, stranger in [(remove, buyer, farmer), (thread + answer, farmer, buyer)]:
        check('guest must sign in ' + path, req(client(), path)[2].get('Location') == '/login')
        forged = dict(csrf=csrf(req(stranger, thread)[1]), confirm=1)
        check('reject non-author ' + path, req(stranger, path)[0] == 404 and req(stranger, path, forged)[0] == 404)
        status, review, _ = req(author, path)
        check('review and CSRF required ' + path, status == 200 and 'name="confirm"' in review
              and req(author, path, dict(confirm=1))[0] == 400)
        req(author, path, dict(csrf=csrf(review)))
    check('reject reply under wrong thread', req(farmer, group + answer, dict(csrf=csrf(respondent), confirm=1))[0] == 404)
    counts = 'SELECT answers_count,best_answer FROM questions WHERE id=?'
    notice = 'SELECT 1 FROM notifications WHERE link=?'
    check('unconfirmed requests left thread intact', one(counts, qid) == (2, first)
          and one(notice, thread + '#a' + str(first)) and one('SELECT 1 FROM helpful WHERE answer_id=?', first))
    check('reply author deletes just their answer', post(farmer, thread + answer, confirm=1) == thread
          and one(counts, qid) == (1, 0) and not one('SELECT 1 FROM answers WHERE id=?', first)
          and not one('SELECT 1 FROM helpful WHERE answer_id=?', first) and not reply_file.exists()
          and not one(notice, thread + '#a' + str(first)) and one(notice, thread + '#a' + str(second))
          and all(path.is_file() for path in files))
    check('question deletion removes replies, follows, notifications and attachments',
          post(buyer, remove, confirm=1) == '/questions' and req(client(), thread)[0] == 404
          and not one('SELECT 1 FROM answers WHERE question_id=?', qid)
          and not one("SELECT 1 FROM follows WHERE target_type='q' AND target_id=?", qid)
          and not one(notice, thread + '#a' + str(second)) and not any(path.exists() for path in files)
          and group_file.is_file())
    check('group author returns to their group', post(farmer, group + '/delete', confirm=1) == '/groups/' + slug
          and req(farmer, group)[0] == 404 and not group_file.exists()
          and 'Group citrus' not in req(farmer, '/groups/' + slug)[1])
