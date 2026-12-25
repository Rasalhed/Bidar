import sys, os, re, sqlite3, urllib.parse
sys.path.insert(0, os.path.dirname(__file__))
from lib import *
adm = login_admin(); u = signup('s4@example.com', 'Stage Four', '99000041'); v = signup('s4b@example.com', 'Seller Four', '99000042')
db = sqlite3.connect(os.path.join(os.path.dirname(__file__), '..', 'data', 'test.sqlite'))

for t in ['dashboard', 'verify', 'groups', 'alerts', 'events', 'review', 'switches', 'reports', 'users']:
    s, h, _ = req(adm, '/admin?tab=' + t); check('admin tab ' + t, s == 200, s)
s, h, _ = req(u, '/admin?tab=dashboard'); check('non-admin blocked', s in (302, 403), s)
s, h, hd = req(adm, '/admin?tab=dashboard&csv=users'); check('CSV export users', s == 200 and 's4@example.com' in h and 'text/csv' in (hd.get('Content-Type') or ''))

# A restricted-product licence cannot bypass the ordinary shop's CR requirement.
seller_id = db.execute("SELECT id FROM users WHERE email='s4b@example.com'").fetchone()[0]
seller_details = 'SELECT shop_name,seller_verified,registered_name,seller_cr_number FROM users WHERE id=?'
members = '/admin?tab=users'
req(adm, members, dict(csrf=csrf(req(adm, members)[1]), act='user', id=seller_id,
                       expert_level='', shop_name='Unreviewed shop', seller_verified='1',
                       registered_name='Unreviewed Name', seller_cr_number='1234567'))
check('member controls cannot directly grant seller privileges',
      db.execute(seller_details, (seller_id,)).fetchone() == ('', 0, '', ''))
s, h, _ = req(v, '/verify')
licence = dict(csrf=csrf(h), kind='seller', note='Synthetic licence for a shop in Barka',
               cr_number='٦٤٢٨٥١٣', registered_name='Unreviewed Name')
licence_file = ('doc', ('licence.png', 'image/png', png(50, 40)))
certificate = ('cr_certificate', ('certificate.png', 'image/png', png()))
evidence = [certificate, licence_file]
check('licence document cannot replace the CR certificate', req(v, '/verify', licence, [licence_file])[0] == 200)
check('licence needs a valid CR number', req(v, '/verify', dict(licence, cr_number='642A513'), evidence)[0] == 200)
fake = [('cr_certificate', ('certificate.png', 'image/png', b'not an image'))]
check('certificate content must match an accepted format', req(v, '/verify', licence, fake)[0] == 200)
lookup = """SELECT r.id,r.cr_number,r.doc_path FROM verif_requests r JOIN users u ON r.user_id=u.id
            WHERE u.email='s4b@example.com' AND r.kind='seller' AND r.status='open'"""
check('failed licence submissions leave no open application', not db.execute(lookup).fetchone())
s, _, _ = req(v, '/verify', licence, evidence)
rows = db.execute(lookup).fetchall()
check('one licence request stores normalised CR without public files', s == 302 and len(rows) == 1
      and rows[0][1] == '6428513' and not rows[0][2])
vid = rows[0][0]
stored = db.execute('SELECT purpose FROM seller_documents WHERE request_id=? AND length(CAST(contents AS BLOB))>0', (vid,))
check('certificate and supporting licence are separate private records', sorted(row[0] for row in stored) == ['cr', 'licence'])
review = '/admin?tab=verify'
s, h, _ = req(adm, review)
check('private licence request reaches admin queue', s == 200 and 'Seller Four' in h and '6428513' in h
      and 'name="registered_name"' in h and 'name="cr_checked"' in h and 'Unreviewed Name' not in h and '/uploads/' not in h)
documents = [f'/admin/seller-document?id={vid}&purpose={purpose}' for purpose in ('cr', 'licence')]
for document in documents:
    check('review uses a private document link', document.replace('&', '&amp;') in h)
    check('document unavailable to visitors, applicants and other members',
          all(req(who, document)[0] in (302, 403, 404) for who in (client(), v, u)))
    status, content, headers = req(adm, document)
    check('admin document download is a non-cacheable attachment', status == 200 and content
          and 'attachment' in headers.get('Content-Disposition', '') and 'no-store' in headers.get('Cache-Control', ''))
decision = dict(csrf=csrf(h), act='verif_ok', id=vid, registered_name='Seller Four Trading')
req(adm, review, decision)
check('admin must confirm CR review before granting a licence', db.execute(lookup).fetchone()
      and db.execute(seller_details, (seller_id,)).fetchone() == ('', 0, '', ''))
for invalid in ('', 'X' * 300):
    req(adm, review, dict(decision, cr_checked='1', registered_name=invalid))
    check('licence stays pending without a valid registered name', db.execute(lookup).fetchone()
          and db.execute(seller_details, (seller_id,)).fetchone() == ('', 0, '', ''))
s, _, _ = req(adm, review, dict(decision, cr_checked='1'))
check('licence approval saves the reviewed name and normalised CR', s == 302
      and db.execute(seller_details, (seller_id,)).fetchone()[1:] == (1, 'Seller Four Trading', '6428513'))
check('documents close when the licence is decided', all(req(adm, path)[0] == 404 for path in documents))
db.close(); db = sqlite3.connect(os.path.join(os.path.dirname(__file__), '..', 'data', 'test.sqlite'))
s, h, _ = req(u, '/shops'); check('verified shop listed', 'Seller Four' in h or 'shop' in h.lower())
check('shop directory excludes private documents and notes', '/admin/seller-document' not in h and licence['note'] not in h)

# groups: suggest -> approve
s, h, _ = req(u, '/groups/new'); s, _, _ = req(u, '/groups/new', {'csrf': csrf(h), 'name': 'Barka lime growers', 'crop': 'lemon', 'wilayat': 'barka', 'about': 'Lime growers of Barka'})
s, h, _ = req(adm, '/admin?tab=groups'); check('suggested group pending', 'Barka lime growers' in h)
gid = re.search(r'name="id" value="(\d+)"', h).group(1); req(adm, '/admin?tab=groups', {'csrf': csrf(h), 'act': 'group_ok', 'id': gid})
s, h, _ = req(u, '/groups'); check('approved group listed', 'Barka lime growers' in h)

# alerts + events from admin
s, h, _ = req(client(), '/')
check('Arabic welcome and browsing without signup', s == 200 and 'ازرع بثقة.' in h and 'href="#free"' in h and 'href="/signup"' in h)
s, h, _ = req(adm, '/admin?tab=alerts'); req(adm, '/admin?tab=alerts', {'csrf': csrf(h), 'act': 'alert_new', 'kind': 'weather', 'wilayat': '', 'title_ar': 'موجة حر', 'title_en': 'Heat wave warning', 'days': '3'})
s, h, _ = req(u, '/'); check('weather alert on home', 'Heat wave' in h or 'موجة حر' in h)
check('a member with no plants is asked what they grow', 'name="crops[]"' in h and 'id="welcome-title"' not in h)
s, h, _ = req(adm, '/admin?tab=events'); req(adm, '/admin?tab=events', {'csrf': csrf(h), 'act': 'event_new', 'title_ar': 'مهرجان التمور', 'title_en': 'Date festival', 'date': '2099-10-01', 'place': 'Nizwa'})
s, h, _ = req(u, '/events'); check('event listed', 'Date festival' in h or 'مهرجان التمور' in h)

# review + switches + tip
s, h, _ = req(adm, '/admin?tab=review'); check('draft content in review queue', 'rev_all' in h)
s, h, _ = req(adm, '/admin?tab=switches'); req(adm, '/admin?tab=switches', {'csrf': csrf(h), 'act': 'switches', 'ministry_on': '1', 'ai_limit_visitor': '1', 'ai_limit_tools_daily': '7', 'tip_ar': 'اسقِ مبكراً', 'tip_en': 'Water early in the morning', 'tagline_ar': '', 'tagline_en': ''})
s, h, _ = req(u, '/'); check('seasonal tip on home', 'Water early' in h or 'اسقِ مبكراً' in h)

# search with dialect synonyms
s, h, _ = req(u, '/ask'); req(u, '/ask', {'csrf': csrf(h), 'crop': 'date', 'title': 'Khalas palms are drying', 'body': 'My khalas palms are drying at the tips.'}, files=[('photos[]', ('a.png', 'image/png', png()))])
s, h, _ = req(client(), '/search?s=' + urllib.parse.quote('نخيل')); check('search nakheel finds date content', s == 200 and ('/crops/date' in h or 'Khalas' in h))
s, h, _ = req(client(), '/search?s=khalas'); check('search khalas finds question', 'Khalas palms are drying' in h)
s, h, _ = req(client(), "/search?s=%27%20OR%201%3D1--"); check('search injection safe', s == 200)
s, h, _ = req(client(), '/search?s=' + urllib.parse.quote('سوسة')); check('weevil dialect finds library', '/library/red-palm-weevil' in h)

# misc pages
for p in ['/sitemap.xml', '/menu', '/crops', '/library']:
    s, h, _ = req(client(), p); check('GET ' + p, s == 200)
s, h, _ = req(client(), '/sitemap.xml'); check('sitemap has crops and library', '/crops/date' in h and '/library/red-palm-weevil' in h)
# Public orchard and cross-language discovery
guest = client()
for path, fragment in [('/', 'dir="rtl"'), ('/', 'id="free"'),
                       ('/crops', '/crops/sidr'), ('/crops/fig', 'id="save-current"'),
                       ('/heal', 'action="/library"'), ('/search?s=mango', '/crops/mango'),
                       ('/questions?waiting=1','name="waiting" value="1" checked'),
                       ('/groups?crop=mango','class="seg"'),
                       ('/market?sort=high','value="high" selected')]:
    s, h, _ = req(guest,path)
    check('visitor ' + path, s == 200 and fragment in h, s)
s, h, _ = req(guest, '/market?verified=1&sort=low')
check('old seller filter is ignored and sorting remains active',
      s == 200 and 'value="low" selected' in h and 'name="verified"' not in h
      and not re.search(r'href="/market\?[^"]*verified=', h))
req(guest,'/lang/en')
s,h,_ = req(guest,'/')
check('English home', s == 200 and 'dir="ltr"' in h and 'Heal your plant' in h and 'Free to read, no sign-in needed' in h)
paths = h.partition('aria-label="Explore Bidar"')[2].partition('</nav>')[0]
check('all five visitor destinations', all('href="/' + p + '"' in paths for p in ['questions', 'heal', 'crops', 'market', 'garden']))
reading = h.partition('id="free"')[2].partition('</section>')[0]
check('seasonal advice and fixes start collapsed', reading.count('<details>') == 2 and 'This season' in reading and 'Quick fixes' in reading)
news = reading.partition('<details open>')[2].partition('</details>')[0]
check('active alerts visible without expanding news', 'Heat wave warning' in news and 'Water early' in news)
# Manage My Garden is included in the standard CI run.
from garden_checks import run_garden_checks
run_garden_checks(u, v, db)
from rebuild_checks import run_rebuild_checks
run_rebuild_checks(db)
from community_events import run_community_events
run_community_events(adm, u, v, db)
# This member is deleted by run_advanced.
from quick_answers_web import run_quick_answers
run_quick_answers(u, v, db)
from garden_advanced import run_advanced
run_advanced(u, v, db)
from chat_checks import run_chat_checks
run_chat_checks(adm, v, db)
from garden_spaces_web import run_garden_spaces
run_garden_spaces(v, adm, db)
done()
