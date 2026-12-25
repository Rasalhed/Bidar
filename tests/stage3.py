import sys, os, re, time, sqlite3
sys.path.insert(0, os.path.dirname(__file__))
from lib import *

adm = login_admin()
farmer = signup('f3@example.com', 'Farmer Three', '99000031')
buyer = signup('b3@example.com', 'Buyer Three', '99000032')

# --- menu routes all respond
for p in ['/heal', '/heal/treatments', '/heal/shops', '/groups', '/events', '/growers', '/shops', '/alerts', '/notifications', '/notifications/settings', '/my-groups', '/my-listings', '/quotes', '/heal/mine', '/heal/expert', '/verify', '/groups/new']:
    s, h, _ = req(farmer, p); check('GET ' + p, s == 200, s)
s, h, _ = req(client(), '/heal/mine'); check('heal/mine needs login', s in (302, 303))

# --- groups
s, h, _ = req(farmer, '/groups'); m = re.search(r'/groups/(?!new)([a-z0-9]+)"', h); check('seeded groups listed', bool(m)); slug = m.group(1) if m else 'x'
s, h, _ = req(farmer, '/groups/' + slug); check('group page', s == 200 and 'name="act" value="join"' in h)
s, _, _ = req(farmer, '/groups/' + slug, {'csrf': csrf(h), 'act': 'join'}); s, h, _ = req(farmer, '/groups/' + slug); check('joined group', 'value="leave"' in h)
s, h, _ = req(farmer, '/ask?group=' + slug); check('ask in group form', s == 200 and 'name="group"' in h)
s, _, _ = req(farmer, '/ask', {'csrf': csrf(h), 'crop': 'date', 'title': 'Group post about dates', 'body': 'How do I water young date palms in summer?', 'group': slug, 'tag': 'watering'}, files=[('photos[]', ('a.png', 'image/png', png()))])
s, h, _ = req(farmer, '/groups/' + slug); check('group post appears in group', 'Group post about dates' in h)
s, h, _ = req(buyer, '/questions'); check('group post not in public list', 'Group post about dates' not in h)
s, h, _ = req(buyer, '/ask'); s, _, hd = req(buyer, '/ask', {'csrf': csrf(h), 'crop': 'date', 'title': 'Public date question', 'body': 'When is the best time to prune date palms?', 'tag': 'pruning'}, files=[('photos[]', ('a.png', 'image/png', png()))])
qurl = (hd.get('Location') or '').replace(BASE, ''); check('question created', '/questions/' in qurl, qurl)
s, h, _ = req(buyer, '/questions?tag=pruning'); check('tag filter', 'Public date question' in h)

# --- answers: follow, notification, helpful, best, safety note, AI
s, h, _ = req(farmer, qurl)
s, _, _ = req(farmer, qurl, {'csrf': csrf(h), 'act': 'answer', 'body': 'Spray 5 ml per litre of pesticide every week.'})
s, h, _ = req(farmer, qurl); check('safety note on unverified chem mention', 'Safety note' in h or 'تنبيه أمان' in h)
s, h, _ = req(buyer, '/notifications'); check('asker notified of answer', 'Public date question' in h)
aid = re.search(r'name="aid" value="(\d+)"', h) or re.search(r'name="aid" value="(\d+)"', req(buyer, qurl)[1]); aid = aid.group(1)
s, h, _ = req(buyer, qurl); s, _, _ = req(buyer, qurl, {'csrf': csrf(h), 'act': 'helpful', 'aid': aid}); s, _, _ = req(buyer, qurl, {'csrf': csrf(h), 'act': 'best', 'aid': aid})
s, h, _ = req(buyer, qurl); check('helpful counted and best answer shown', '(1)' in h and ('Best answer' in h or 'أفضل إجابة' in h))
s, _, _ = req(buyer, qurl, {'csrf': csrf(h), 'act': 'ai'}); s, h, _ = req(buyer, qurl); check('AI answer labelled not reviewed', 'not yet reviewed' in h or 'لم يراجعه' in h)
s, h, _ = req(adm, qurl)
check('admin without panel approval has no AI confirmation button', s == 200 and 'value="aiconfirm"' not in h)
req(adm, qurl, {'csrf': csrf(h), 'act': 'aiconfirm'})
s, h, _ = req(buyer, qurl)
check('admin rights alone cannot confirm AI answers', 'not yet reviewed' in h or 'لم يراجعه' in h)
from post_reader import run_post_reader
run_post_reader(qurl)

# --- heal your plant
s, h, _ = req(farmer, '/heal')
s, _, hd = req(farmer, '/heal', {'csrf': csrf(h), 'crop': 'date', 'note': 'brown spots', 'consent': '1'}, files=[('photos[]', ('d.png', 'image/png', png()))])
durl = (hd.get('Location') or '').replace(BASE, ''); check('diagnosis created', '/heal/' in durl, durl)
s, h, _ = req(farmer, durl); check('diagnosis page: AI label, treatments, shops', s == 200 and ('AI suggestion' in h or 'اقتراح' in h)
    and 'class="advice"' in h and '/heal/shops' in h and not re.search(r'\d+\s*ml\s*(/|per)', h))
check('diagnosis page 200', s == 200)
s, h, _ = req(farmer, '/heal/mine'); check('my diagnoses lists it', durl in h)
s, _, _ = req(farmer, durl, {'csrf': csrf(h), 'act': 'request'}) if False else (0, 0, 0)

# --- verified shop + share
s, h, _ = req(adm, '/admin'); check('admin page', s == 200)

# An existing licensed seller can list without a second shop application.
db = sqlite3.connect(os.path.join(os.path.dirname(__file__), '..', 'data', 'test.sqlite'))
eid = db.execute("SELECT id FROM users WHERE email='f3@example.com'").fetchone()[0]
db.execute("UPDATE users SET seller_verified=1 WHERE id=?", (eid,))
db.commit()
s, h, _ = req(farmer, '/sell')
check('existing licensed seller can post directly', s == 200 and 'name="category"' in h)

# --- listings: order flow, mark sold
s, _, hd = req(farmer, '/sell', {'csrf': csrf(h), 'category': 'plants', 'title': 'Date seedlings', 'price': '2', 'unit': 'piece', 'wilayat': 'barka', 'description': 'Healthy khalas seedlings available.'}, files=[('photos[]', ('a.png', 'image/png', png()))])
lurl = (hd.get('Location') or '').replace(BASE, ''); check('listing created', '/market/' in lurl, lurl); lid = lurl.rsplit('/', 1)[-1]
s, h, _ = req(buyer, lurl); check('listing shows order + tap buttons', '/orders/new/' + lid in h and 'tap=1' in h)
s, h, _ = req(buyer, '/orders/new/' + lid); s, _, hd = req(buyer, '/orders/new/' + lid, {'csrf': csrf(h), 'qty': '10', 'note': 'pickup'})
ourl = (hd.get('Location') or '').replace(BASE, ''); check('order created', '/orders/' in ourl, ourl)
s, h, _ = req(farmer, ourl); s, _, _ = req(farmer, ourl, {'csrf': csrf(h), 'act': 'accept'})
s, h, _ = req(farmer, ourl); s, _, _ = req(farmer, ourl, {'csrf': csrf(h), 'act': 'confirm'}); s, h, _ = req(buyer, ourl); check('one-sided confirm not complete', 'Waiting' not in h and 'confirm the deal' in h or 'أؤكد' in h)
s, _, _ = req(buyer, ourl, {'csrf': csrf(h), 'act': 'confirm'}); s, h, _ = req(buyer, ourl); check('order completes after both confirm', 'Completed' in h or 'مكتمل' in h)
s, h, _ = req(farmer, '/my-listings'); check('my listings page lists listing', 'Date seedlings' in h)
s, _, _ = req(farmer, '/my-listings', {'csrf': csrf(h), 'id': lid, 'act': 'sold'}); s, h, _ = req(buyer, lurl); check('mark sold', 'Sold' in h or 'تم البيع' in h)
check('stranger cannot view order', req(signup('x3@example.com', 'Stranger', '99000039'), ourl)[0] == 404)

# --- Expert privileges and paid quotes require a matching panel decision.
db.execute("UPDATE users SET expert_level='certified', expert_title='Agronomist' WHERE id=?", (eid,))
db.commit()
check('legacy expert title alone does not publish a profile', req(buyer, f'/expert/{eid}')[0] == 404)
s, h, _ = req(farmer, qurl)
req(farmer, qurl, {'csrf': csrf(h), 'act': 'aiconfirm'})
check('legacy title cannot confirm AI answers', db.execute(
    'SELECT ai_status FROM questions WHERE id=?', (qurl.rsplit('/', 1)[-1],)).fetchone() == ('ai',))
db.execute("INSERT OR REPLACE INTO user_prefs(user_id,k,v) VALUES (?, 'expert_approved_level', 'certified')", (eid,))
db.commit()
s, h, _ = req(buyer, '/experts')
check('approved expert listed in paid directory', s == 200 and 'Farmer Three' in h)
s, h, _ = req(buyer, '/growers')
check('expert separate from experienced growers', s == 200 and 'Farmer Three' not in h)
s, h, _ = req(farmer, qurl)
check('approved expert can see AI confirmation button', s == 200 and 'value="aiconfirm"' in h)
req(farmer, qurl, {'csrf': csrf(h), 'act': 'aiconfirm'})
s, h, _ = req(buyer, qurl)
check('approved expert confirms AI answer', 'confirmed by an expert' in h or 'أكّده خبير' in h)
s, h, _ = req(buyer, f'/growers/{eid}/request'); s, h2, _ = req(buyer, f'/growers/{eid}/request', {'csrf': csrf(h), 'job': 'Please inspect my date farm in Nizwa.'}); check('request needs risk acceptance', 'must accept' in h2 or 'يجب الموافقة' in h2)
s, _, hd = req(buyer, f'/growers/{eid}/request', {'csrf': csrf(h), 'job': 'Please inspect my date farm in Nizwa.', 'risk': '1'}); qu = (hd.get('Location') or '').replace(BASE, ''); check('quote request created', '/quotes/' in qu, qu)
s, h, _ = req(farmer, qu); s, _, _ = req(farmer, qu, {'csrf': csrf(h), 'act': 'quote', 'price': 'OMR 30', 'date': 'Monday'})
s, h, _ = req(buyer, qu); s, _, _ = req(buyer, qu, {'csrf': csrf(h), 'act': 'accept'})
for who in (farmer, buyer):
    s, h, _ = req(who, qu); req(who, qu, {'csrf': csrf(h), 'act': 'done'})
s, h, _ = req(buyer, qu); check('job done after both confirm; review form', ('Review the expert' in h or 'قيّم الخبير' in h))
s, _, _ = req(buyer, qu, {'csrf': csrf(h), 'act': 'review', 'rating': '5', 'body': 'Great'}); s, h, _ = req(buyer, '/experts'); check('review shows rating', '★ 5.0' in h)

# --- notification settings
s, h, _ = req(farmer, '/notifications/settings'); s, _, _ = req(farmer, '/notifications/settings', {'csrf': csrf(h), 'mute_all': '1', 'quiet_from': '22', 'quiet_to': '6'})
s, h, _ = req(farmer, '/notifications/settings'); check('settings saved', 'checked' in h)

# --- alerts
db.execute("INSERT INTO alerts (kind,wilayat,title_ar,title_en,body_ar,body_en,starts_at,ends_at,created_at) VALUES ('ministry','','تنبيه تجريبي','Test pest alert','x','y',1,0,1)"); db.commit()
s, h, _ = req(buyer, '/'); check('alert strip on home', 'Test pest alert' in h or 'تنبيه تجريبي' in h)
s, h, _ = req(buyer, '/alerts'); check('alerts page', 'Test pest alert' in h or 'تنبيه تجريبي' in h)
from forum_delete import run_forum_delete
run_forum_delete(farmer, buyer, slug, db)
from market_areas import run_market_areas
run_market_areas(farmer, buyer, db)
from listing_website import run_listing_website
run_listing_website(farmer, buyer, db)
from signup_levels import run_signup_levels
run_signup_levels(db, buyer)
from wilayat_options import run_wilayat_options
run_wilayat_options(buyer, adm, eid)
db.close()
done()
