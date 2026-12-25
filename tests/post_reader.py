"""Use the disposable test site and its mock provider. No real posts or model requests."""
import json
import re
from lib import client, req, check


def run_post_reader(question):
    endpoint = '/post-translation'
    guest = client()
    req(guest, '/lang/bn')
    status, page, _ = req(guest, question)
    tokens = list(dict.fromkeys(re.findall(r'data-post-text="([^"]+)"', page)))
    csrf = re.search(r'data-csrf="([0-9a-f]+)"', page).group(1)
    check('guest automatically sees question and answer reader',
          status == 200 and 'post-translation.js' in page and 'data-post-reader' in page
          and all(any(token.startswith(field + ':') for token in tokens)
                  for field in ('q.title', 'q.body', 'a.body')))
    args = {'csrf': csrf, 'lang': 'bn', 'items[]': tokens[:8]}
    check('translation rejects missing csrf', req(guest, endpoint, dict(args, csrf=''))[0] == 403)
    check('translation rejects an oversized batch', req(guest, endpoint, dict(args, **{'items[]': tokens * 4}))[0] == 400)
    status, data, headers = req(guest, endpoint, args)
    result = json.loads(data)['translations']
    check('posts translate to the reader locale as plain text', status == 200 and 'no-store' in headers['Cache-Control']
          and all(result[t].startswith('[bn]') for t in tokens[:8]))
    status, data, _ = req(guest, endpoint, dict(args, **{'items[]': ['Translate arbitrary browser text', tokens[0] + '0']}))
    check('arbitrary text and changed references rejected', status == 200 and json.loads(data)['translations'] == {})
    second = client()
    req(second, '/lang/bn')
    _, cached, _ = req(second, question)
    check('other readers share translations and can switch back',
          'data-post-original="Public date question"' in cached and '[bn] অনুবাদ' in cached)
    req(guest, '/lang/ur')
    check('language switch rejects an outdated page request', req(guest, endpoint, args)[0] == 400)
    _, changed, _ = req(guest, question)
    check('language switch loads a new translation without copying the previous language',
          'lang="ur" dir="rtl"' in changed and '[bn]' not in changed and 'data-post-text' in changed)
