"""Journeys added by the interface rebuild: one plant record, Today, photo drafts, search and safety of diagnosis advice."""
import datetime as dt
import re, urllib.parse
from lib import *

def run_rebuild_checks(db):
    def row(sql, *a): return db.execute(sql, a).fetchone()
    def post(c, page, to, data, files=None):
        s, h, _ = req(c, page)
        return req(c, to, dict(data, csrf=csrf(h)), files)
    today = dt.datetime.now(dt.timezone(dt.timedelta(hours=4))).date().isoformat()
    db.execute("DELETE FROM throttle"); db.commit()  # the suite has used up this address's hourly sign-ups
    a = signup('plants@example.com', 'Plant Owner', '99000061', 'rustaq'); b = signup('plants2@example.com', 'Other Owner', '99000062')
    for c in (a, b): req(c, '/lang/en')
    uid = row("SELECT id FROM users WHERE email='plants@example.com'")[0]

    # joining -> what do you grow -> Today
    post(a, '/', '/my-crops', {'crops[]': ['date', 'lemon'], 'back': '/'})
    check('answer to "what do you grow" fills My plants', row('SELECT COUNT(*) FROM garden_plants WHERE user_id=?', uid)[0] == 2)
    s, h, _ = req(a, '/')
    check('Today shows work for those plants', s == 200 and 'What needs doing' in h and 'class="mycrops"' in h and 'action="/garden/do"' in h)
    care = re.search(r'name="src" value="care"><input type="hidden" name="id" value="([a-z]+/[0-9a-f]{10}[^"]*)"', h)
    check('monthly care is listed on Today', bool(care))
    if care:
        post(b, '/', '/garden/do', {'src': 'care', 'id': care[1], 'act': 'done'})
        check('another member cannot complete it', row('SELECT COUNT(*) FROM garden_care')[0] == 0)
        post(a, '/', '/garden/do', {'src': 'care', 'id': care[1], 'act': 'done', 'back': '/'})
        check('done is saved to the account, once per crop named', {r[0] for r in db.execute('SELECT state FROM garden_care WHERE user_id=?', (uid,))} == {'done'} and row('SELECT COUNT(*) FROM garden_care WHERE user_id=?', uid)[0] == care[1].count(',') + 1)
        post(a, '/', '/garden/do', {'src': 'care', 'id': care[1], 'act': 'undo', 'back': '/'})
        check('done can be undone', row('SELECT COUNT(*) FROM garden_care WHERE user_id=?', uid)[0] == 0)
    check('task actions need the form token', req(a, '/garden/do', {'src': 'care', 'id': 'date/0000000000', 'act': 'done'})[0] == 400)

    # one record: add with only crop and quantity
    s, _, hd = post(a, '/garden/plants?add=1', '/garden/plants', {'act': 'plant', 'crop': 'mango', 'qty': '3'})
    purl = hd.get('Location') or ''
    check('a plant needs only crop and quantity', s == 302 and '/garden/plant/' in purl, purl)
    pid = int(purl.rsplit('/', 1)[-1])
    s, h, _ = req(a, purl); check('plant page opens', s == 200 and 'Mango' in h and '3 plants' in h)
    check('plant page is private', req(b, purl)[0] == 404 and req(client(), purl)[0] == 302)
    post(a, purl, purl, {'act': 'log', 'kind': 'watering', 'day': today, 'note': 'Deep watering'})
    s, h, _ = req(a, purl); check('recorded work is in the history', 'Deep watering' in h)
    s, h, _ = req(a, '/care?crop=mango'); check('Care calendar knows the same crops', s == 200 and 'Mango' in h)
    s, h, _ = req(a, '/garden'); check('My plants lists every plant', h.count('class="plantcard"') == 3)
    post(a, '/my-crops', '/my-crops', {'crops[]': ['date', 'lemon']})
    check('a plant with details is never removed by unticking', row('SELECT COUNT(*) FROM garden_plants WHERE id=?', pid)[0] == 1)

    # possible duplicates wait for the grower
    rec = db.execute("INSERT INTO care_trees (user_id,crop,qty,age,irrigation,water,wilayat,created_at,plant_id) VALUES (?,?,?,?,?,?,?,?,0)", (uid, 'mango', 3, 'old', 'drip', 'well', 'rustaq', 1)).lastrowid; db.commit()
    s, h, _ = req(a, '/garden'); check('possible duplicate is asked about', 'Is “Mango” in your Care calendar' in h)
    post(b, '/garden', '/garden', {'act': 'merge', 'id': rec, 'into': 'new'})
    check('another member cannot answer', row('SELECT plant_id FROM care_trees WHERE id=?', rec)[0] == 0)
    post(a, '/garden', '/garden', {'act': 'merge', 'id': rec, 'into': pid})
    check('merging fills missing details only', row('SELECT qty,irrigation,age_band FROM garden_plants WHERE id=?', pid) == (3, 'drip', 'old') and row('SELECT plant_id FROM care_trees WHERE id=?', rec)[0] == pid)

    # diagnosis
    s, h, _ = req(a, '/heal'); check('no crop is preselected', s == 200 and not re.search(r'name="what"[^>]*checked', h))
    check('members choose the photo recipient explicitly', 'our AI processing partners' in h and 'OpenAI' not in h and h.count('name="consent"') == 2 and not re.search(r'name="consent"[^>]*checked', h))
    s, h, _ = req(a, f'/heal?plant={pid}'); check('checking from a plant selects it', bool(re.search(rf'value="p{pid}" checked', h)))
    photo = [('photos[]', ('leaf.png', 'image/png', png()))]
    s, h, _ = post(a, '/heal', '/heal', {'note': 'spots'}, photo)
    kept = re.search(r'name="keep\[\]" value="(drafts/[0-9a-f]{24}\.jpg)"', h)
    check('a missing plant keeps the photo', s == 200 and 'flash err' in h and bool(kept) and 'spots' in h)
    form = {'csrf': csrf(h), 'what': f'p{pid}', 'keep[]': kept[1] if kept else ''}
    s, h, _ = req(a, '/heal', form)
    check('no implicit photo sharing or diagnosis', s == 200 and 'Choose how to check' in h and kept[1] in h
          and not row('SELECT 1 FROM diagnoses WHERE user_id=?', uid) and not row("SELECT 1 FROM ai_log WHERE kind='heal' AND user_id=?", uid))
    s, _, hd = req(a, '/heal', dict(form, consent='1'))
    durl = hd.get('Location') or ''
    check('the kept photo is used', '/heal/' in durl, durl)
    s, h, _ = req(a, durl)
    check('result: labelled AI, words for confidence, matching advice', 'AI suggestion' in h and 'Medium confidence' in h and '/library/dubas-bug' in h and 'Keep natural' not in h and 'sticky' not in h.partition('class="advice"')[2].lower())
    check('no dose reaches the page', not re.search(r'\d+\s*ml\s*(/|per)', h))
    check('a private photo result is owner-only', req(b, durl)[0] == 404)
    check('one validated assessment uses one credit', row("SELECT COUNT(*) FROM ai_log WHERE kind='heal' AND user_id=?", uid)[0] == 1)
    s, h, _ = req(a, purl); check('the check is in the plant history', durl in h)
    g = client(); req(g, '/lang/en')
    s, h, _ = req(g, '/heal')
    check('no AI choice on the visitor form', 'name="consent"' not in h)
    s, _, hd = req(g, '/heal', {'csrf': csrf(h), 'what': 'lemon', 'consent': '1'}, photo)
    check('a visitor can choose a photo before signing in', s == 302 and hd.get('Location') == '/login')
    s, h, _ = req(g, '/login'); s, _, hd = req(g, '/login', {'csrf': csrf(h), 'id': 'plants2@example.com', 'password': 'a-long-password-1'})
    check('sign-in returns to the check', hd.get('Location') == '/heal')
    s, h, _ = req(g, '/heal'); check('with the photo and crop still there', 'name="keep[]"' in h and bool(re.search(r'value="lemon" checked', h)))
    check('photo previews are allowed by the security policy', "img-src 'self' data: blob:" in req(g, '/heal')[2].get('Content-Security-Policy', ''))
    kept = re.search(r'name="keep\[\]" value="(drafts/[^"]+)"', h)
    check('the guest choice never authorizes sharing after login', not re.search(r'name="consent"[^>]*checked', h))
    old_limit = row("SELECT v FROM settings WHERE k='ai_limit_tools_daily'")[0]
    db.execute("UPDATE settings SET v='0' WHERE k='ai_limit_tools_daily'")
    db.commit()
    try:
        s, h, _ = req(g, '/heal', {'csrf': csrf(h), 'what': 'lemon', 'consent': '1', 'keep[]': kept[1]})
        check('over quota retains the draft without forwarding to experts', s == 200 and kept[1] in h and 'not sent to experts' in h
              and not row("SELECT 1 FROM diagnoses WHERE user_id=(SELECT id FROM users WHERE email='plants2@example.com')"))
    finally:
        db.execute("UPDATE settings SET v=? WHERE k='ai_limit_tools_daily'", (old_limit,))
        db.commit()
    s, _, hd = req(g, '/heal', {'csrf': csrf(h), 'what': 'lemon', 'consent': '0', 'keep[]': kept[1]})
    check('expert review bypasses the AI provider', s == 302 and 'Your photo is with the experts' in req(g, hd['Location'])[1]
          and row("SELECT COUNT(*) FROM ai_log WHERE kind='heal' AND user_id=(SELECT id FROM users WHERE email='plants2@example.com')")[0] == 0)

    # asking: photo kept after an error, plant details only with consent
    s, h, _ = post(a, f'/ask?plant={pid}', '/ask', {'plant': pid, 'crop': 'mango', 'title': 'Mango leaves dry', 'body': 'short'}, photo)
    kept = re.search(r'name="keep\[\]" value="(drafts/[^"]+)"', h)
    check('ask form names the field and keeps the photo', 'id="f-body" aria-invalid="true"' in h and bool(kept))
    base = {'plant': pid, 'crop': 'mango', 'title': 'Mango leaves dry at the tips', 'body': 'It began after the last hot week.'}
    s, _, hd = post(a, '/ask', '/ask', base, photo); s, h, _ = req(b, hd['Location'])
    check('plant details stay private without consent', s == 200 and 'Drip' not in h)
    s, _, hd = post(a, '/ask', '/ask', dict(base, share_plant='1'), photo); s, h, _ = req(b, hd['Location'])
    check('plant details appear with consent', 'Drip' in h)

    # search
    db.execute("INSERT INTO questions (user_id,crop,title,body,wilayat,status,answers_count,created_at,last_activity) VALUES (?,?,?,?,?,'visible',1,1,1)", (uid, 'mango', 'متى أفضل وقت لتقليم المانجو؟', 'أشجار عمرها أربع سنوات.', '')); db.commit()
    s, h, _ = req(a, '/search?s=lime'); check('lime does not find pruning', 'لتقليم المانجو' not in h and '/crops/lemon' in h)
    s, h, _ = req(a, '/search?s=' + urllib.parse.quote('تقليم')); check('pruning does', 'لتقليم المانجو' in h)
    s, h, _ = req(a, '/search?s=' + urllib.parse.quote('ليمون')); check('the Arabic article and prefixes still match', '/crops/lemon' in h)
    s, h, _ = req(b, '/ask/similar?s=' + urllib.parse.quote('تقليم المانجو')); check('similar answered questions are offered', 'لتقليم المانجو' in h)

    # shell
    s, h, _ = req(a, '/'); check('five tabs for members', h.partition('class="tabs-nav"')[2].partition('</nav>')[0].count('<a ') == 5 and 'href="/garden"' in h)
    v = client(); s, h, _ = req(v, '/'); check('visitors get Daleeluk in the tabs', 'href="/crops"' in h.partition('class="tabs-nav"')[2].partition('</nav>')[0])
    check('nothing is loaded from Google', 'googleapis' not in h and 'gstatic' not in h)
    s, sw, _ = req(v, '/sw.js'); css = re.search(r'/assets/app\.css\?v=\d+', h)
    check('the offline page is stored with the styles it asks for', css and css[0].replace('/assets', '') in sw)
    s, h, _ = req(v, '/offline'); check('offline page speaks both languages', 'لا يوجد اتصال' in h and 'No connection' in h)
    s, h, _ = req(a, '/saved'); check('saved pages have their own page', s == 200 and 'saved-list' in h)

    # leaving
    req(a, '/account', {'csrf': csrf(req(a, '/account')[1]), 'act': 'delete_account', 'confirm': 'DELETE'})
    left = [t for t in ('garden_plants', 'garden_log', 'garden_care', 'care_trees', 'diagnoses') if row(f'SELECT 1 FROM {t} WHERE user_id=?', uid)]
    check('deleting the account removes plants and photo checks', not left, left)
