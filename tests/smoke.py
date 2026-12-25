#!/usr/bin/env python3
"""End-to-end smoke test against a locally running Bidar (php -S 127.0.0.1:8099 -t public public/index.php).
Uses the sqlite test config. Run: python3 -I tests/smoke.py"""
import re, sys, io, json, uuid, urllib.request, urllib.parse, http.cookiejar, struct, zlib
sys.path.insert(0, __import__('os').path.dirname(__file__))
from lib import signup, signup_code, verify_signup
from pathlib import Path

BASE = 'http://127.0.0.1:8099'
KEY = 'local-test-key-123456'
fails = []

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None

def client():
    jar = http.cookiejar.CookieJar()
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), NoRedirect)

def req(c, path, data=None, files=None):
    url = BASE + path
    body = None; headers = {}
    if files:
        b = uuid.uuid4().hex; parts = []
        for k, v in (data or {}).items():
            vs = v if isinstance(v, list) else [v]
            for x in vs: parts.append(f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{x}\r\n'.encode())
        for k, (fn, ct, content) in files:
            parts.append(f'--{b}\r\nContent-Disposition: form-data; name="{k}"; filename="{fn}"\r\nContent-Type: {ct}\r\n\r\n'.encode() + content + b'\r\n')
        parts.append(f'--{b}--\r\n'.encode()); body = b''.join(parts)
        headers['Content-Type'] = f'multipart/form-data; boundary={b}'
    elif data is not None:
        body = urllib.parse.urlencode(data, doseq=True).encode()
    try:
        r = c.open(urllib.request.Request(url, data=body, headers=headers))
        return r.status, r.read().decode('utf8', 'replace'), r.headers
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode('utf8', 'replace'), e.headers

def csrf(html):
    m = re.search(r'name="csrf" value="([0-9a-f]+)"', html); return m.group(1) if m else ''

def check(name, cond, extra=''):
    print(('PASS ' if cond else 'FAIL ') + name + (' — ' + extra if (extra and not cond) else ''))
    if not cond: fails.append(name)

def png(w=40, h=30):
    raw = b''.join(b'\x00' + bytes([30, 91, 58] * w) for _ in range(h))
    def ch(t, d): return struct.pack('>I', len(d)) + t + d + struct.pack('>I', zlib.crc32(t + d) & 0xffffffff)
    return b'\x89PNG\r\n\x1a\n' + ch(b'IHDR', struct.pack('>IIBBBBB', w, h, 8, 2, 0, 0, 0)) + ch(b'IDAT', zlib.compress(raw)) + ch(b'IEND', b'')

# --- install + admin
a = client()
s, h, _ = req(a, f'/install?key={KEY}')
check('installer page shows admin form', s == 200 and 'Create admin' in h)
s, h, _ = req(a, f'/install?key={KEY}', {'csrf': csrf(h), 'key': KEY, 'name': 'Admin Ali', 'email': 'admin@example.com', 'phone': '99112233', 'password': 'a-very-long-admin-pass'})
check('admin created (redirect)', s == 302)
s, h, _ = req(a, '/login'); 
s, h, _ = req(a, '/login', {'csrf': csrf(h), 'id': 'admin@example.com', 'password': 'a-very-long-admin-pass'})
check('admin login', s == 302)
s, h, _ = req(a, '/admin'); check('admin page loads', s == 200 and 'class="queue"' in h)

# --- signup rules
u = client()
s, h, _ = req(u, '/signup'); tok = csrf(h)
check('one bilingual contact field', 'name="contact"' in h and 'name="phone"' not in h and 'name="email"' not in h)
check('Arabic footer country', 'شركة غذاء المستقبل ذ.م.م، سلطنة عُمان' in h)
trial = dict(csrf=tok, name='Signup test', contact='٩١٢٣٤٥٦٧', wilayat='muscat', password='abcdefgh', terms='1')
mailbox = Path(__file__).resolve().parents[1] / 'data' / 'mail.jsonl'
mail_before = mailbox.read_bytes() if mailbox.exists() else b''
s, msg, _ = req(u, '/signup', trial)
check('phone entry in Arabic asks for email', s == 200 and 'التحقق عبر الرسائل النصية غير متاح' in msg and 'id="f-contact" aria-invalid="true"' in msg)
english = client()
req(english, '/lang/en')
_, initial, _ = req(english, '/signup')
check('English footer country', 'Future Foods LLC, Sultanate of Oman' in initial)
for payload in [dict(contact='+968 9123-4567'), dict(contact='', phone='91234567')]:
    form = dict(trial, csrf=csrf(initial), **payload)
    if not form['contact']: del form['contact']
    s, msg, _ = req(english, '/signup', form)
    check('SMS unavailable with email instructions', s == 200 and 'SMS verification is currently unavailable. Please use your email address' in msg and 'aria-invalid="true"' in msg)
for short in ['1234567', 'ابجدهوز', '🍎🍎🍎🍎']:
    s, msg, _ = req(english, '/signup', dict(trial, csrf=csrf(initial), contact='short@example.com', password=short))
    check('eight characters required regardless of byte length', s == 200 and 'id="f-password" aria-invalid="true"' in msg)
check('invalid signup sends no mail', (mailbox.read_bytes() if mailbox.exists() else b'') == mail_before)
s, h, _ = req(u, '/signup', {'csrf': tok, 'name': 'x', 'email': 'bad', 'phone': '1', 'wilayat': 'muscat', 'kind': 'farmer', 'password': 'short'})
check('signup validation errors shown', s == 200 and 'flash err' in h)
s, h, _ = req(u, '/signup', {'csrf': 'wrong', 'name': 'Salim', 'email': 's@example.com', 'phone': '91234567', 'wilayat': 'barka', 'kind': 'farmer', 'password': 'password123', 'terms': '1'})
check('signup rejects bad CSRF', s == 400)
s, h, _ = req(u, '/signup'); tok = csrf(h)
s, h, hd = req(u, '/signup', {'csrf': tok, 'name': 'Salim <script>alert(1)</script>', 'email': 'salim@example.com', 'phone': '91234567', 'wilayat': 'barka', 'kind': 'farmer', 'password': 'password123', 'terms': '1'})
check('signup requires verification within signup', s == 302 and hd['Location'] == '/signup?step=verify')
s, h, _ = req(u, '/verify-email')
code = signup_code('salim@example.com')
check('Arabic verification form hides code', s == 200 and 'رمز التأكيد' in h and code not in re.sub(r'[a-f0-9]{32,}', '', h))
check('new member has no access yet', req(u, '/account')[0] == 302)
other = client()
_, login_form, _ = req(other, '/login')
for identifier in ['salim@example.com', '91234567']:
    check('no login before verification: ' + identifier, req(other, '/login', {'csrf': csrf(login_form), 'id': identifier, 'password': 'password123'})[0] == 200)
check('a different browser cannot claim a code', req(other, '/verify-email', {'csrf': csrf(login_form), 'code': code})[2].get('Location') == '/signup')
check('verification rejects invalid CSRF', req(u, '/verify-email', {'csrf':'invalid','code':code})[0] == 400)
s, err, _ = req(u, '/verify-email', {'csrf':csrf(h),'code':str((int(code)+1)%1000000).zfill(6)})
check('wrong code keeps account locked', s == 200 and 'flash err' in err and req(u, '/account')[0] == 302)
s, err, _ = req(u, '/verify-email', {'csrf':csrf(h),'act':'resend'})
check('resend cooldown preserves original code', s == 200 and 'flash err' in err)
verify_signup(u, 'salim@example.com')
s, h, _ = req(u, '/account')
check('XSS in name is escaped', '<script>alert(1)</script>' not in h and '&lt;script&gt;' in h)

# --- ask with photo
s, h, _ = req(u, '/ask'); tok = csrf(h)
s, h, hd = req(u, '/ask', {'csrf': tok, 'crop': 'date', 'title': 'Yellow leaves on my palm', 'body': 'The lower fronds turn yellow since two weeks.', 'wilayat': 'barka'}, files=[('photos[]', ('leaf.png', 'image/png', png()))])
check('question posted (redirect)', s == 302, str(s))
qurl = hd.get('Location') if hd else ''
s, h, _ = req(u, qurl or '/questions/1')
check('question page shows photo', s == 200 and '/uploads/' in h and 'Yellow leaves' in h)
img = re.search(r'/uploads/[^"]+\.jpg', h)
if img:
    s2 = urllib.request.urlopen(BASE + img.group(0)); check('uploaded photo is JPEG', s2.read(2) == b'\xff\xd8')
s, h, _ = req(u, '/ask'); tok = csrf(h)
s, h, _ = req(u, '/ask', {'csrf': tok, 'crop': 'date', 'title': 'Bad file', 'body': 'Uploading a php file renamed to jpg.'}, files=[('photos[]', ('x.jpg', 'image/jpeg', b'<?php echo 1;'))])
check('non-image upload rejected', s == 200 and 'flash err' in h)

# --- answer, expert badge
s, h, _ = req(u, qurl or '/questions/1'); tok = csrf(h)
s, h, _ = req(u, qurl or '/questions/1', {'csrf': tok, 'act': 'answer', 'body': 'Could be nutrient deficiency.'}, files=[])
# empty files => urlencoded path; handled as normal post
check('answer posted', s == 302, str(s))
s, h, _ = req(a, '/admin?tab=users&s=salim'); uid = re.search(r'name="id" value="(\d+)"', h)
tok = csrf(h)
s, h, _ = req(a, '/admin?tab=users', {'csrf': tok, 'act': 'user', 'id': uid.group(1), 'expert_level': 'certified', 'panel_agronomists': '2'})
s, h, _ = req(a, '/experts'); check('verified expert listed', 'Salim' in h and 'badge ok' in h)

# Seller approval and the additional licence for restricted goods are separate decisions.
review = '/admin?tab=verify'
certificate = [('cr_certificate', ('registration.png', 'image/png', png()))]
for path, fields in [('/seller/apply', dict(shop_name='Salim Garden', note='We sell citrus seedlings.')),
                     ('/verify', dict(kind='seller', note='Synthetic agricultural supply licence.'))]:
    s, form, _ = req(u, path)
    check(path + ' asks for a CR number and certificate', s == 200 and 'name="cr_number"' in form
          and 'name="cr_certificate"' in form and 'multipart/form-data' in form)
    s, _, _ = req(u, path, dict(fields, csrf=csrf(form), cr_number='٧١٨٤٩٣٢'), files=certificate)
    check(path + ' accepts a certificate and Arabic digits', s == 302)
    s, queue, _ = req(a, review)
    request = re.search(r'name="id" value="(\d+)"', queue)
    check(path + ' asks the reviewer to enter the registered name and check the CR', s == 200 and request
          and '7184932' in queue and 'name="cr_checked"' in queue and 'name="registered_name"' in queue
          and '/uploads/' not in queue)
    s, _, _ = req(a, review, dict(csrf=csrf(queue), id=request.group(1), act='verif_ok',
                                 cr_checked='1', registered_name='Salim Trading'))
    check(path + ' approval retires the request', s == 302 and '7184932' not in req(a, review)[1])

# --- listings
s, h, _ = req(u, '/sell'); tok = csrf(h)
s, h, hd = req(u, '/sell', {'csrf': tok, 'category': 'plants', 'title': 'Lemon seedlings', 'price': '1.5', 'unit': 'tree', 'wilayat': 'barka', 'description': 'Grafted lemon seedlings, 60 cm tall.', 'pickup[]': ['pickup']}, files=[('photos[]', ('a.png', 'image/png', png()))])
check('listing posted', s == 302, str(s))
lurl = hd.get('Location')
s, h, _ = req(client(), lurl); check('visitor sees listing but not phone', s == 200 and '91234567' not in h and 'login' in h)
check('public listing shows shop, registered seller and CR number',
      all(value in h for value in ('Salim Garden', 'Salim Trading', '7184932')))
check('public listing excludes private seller evidence', '/admin/seller-document' not in h
      and 'Synthetic agricultural supply licence.' not in h and 'We sell citrus seedlings.' not in h)
_o = signup('other-smoke@example.com', 'Other', '99000077')
s, h, _ = req(_o, lurl); check('number hidden until tap', 'wa.me/96891234567' not in h)
s, h, _ = req(_o, lurl + '?tap=1'); check('member sees WhatsApp contact after tap', 'wa.me/96891234567' in h)
# chemical listing: pending + needs reg no
s, h, _ = req(u, '/sell'); tok = csrf(h)
s, h, _ = req(u, '/sell', {'csrf': tok, 'category': 'chem', 'title': 'Insecticide X', 'price': '3', 'unit': 'litre', 'wilayat': 'barka', 'description': 'Registered product for palms.', 'ministry_reg': ''})
check('chem listing without reg number rejected', s == 200 and 'flash err' in h)
s, h, _ = req(u, '/sell'); tok = csrf(h)
s, h, hd = req(u, '/sell', {'csrf': tok, 'category': 'chem', 'title': 'Insecticide X', 'price': '3', 'unit': 'litre', 'wilayat': 'barka', 'description': 'Registered product for palms.', 'ministry_reg': 'MAF-12345'})
check('verified seller chem listing goes to pending', s == 302 and hd.get('Location', '').endswith('/account'))
s, h, _ = req(client(), '/market?cat=chem'); check('pending chem hidden from public', 'Insecticide X' not in h)
s, h, _ = req(a, '/admin?tab=listings'); lid = re.search(r'name="id" value="(\d+)"', h)
check('admin sees pending chem listing', bool(lid))
s, h, _ = req(a, '/admin?tab=listings', {'csrf': csrf(h), 'act': 'approve', 'id': lid.group(1)})
s, h, _ = req(client(), '/market?cat=chem'); check('approved chem visible with reg no on detail', 'Insecticide X' in h)
# Email verification, seller approval and chemical licensing are separate.
n = client(); req(n, '/lang/en'); s, h, _ = req(n, '/signup')
s, h, hd = req(n, '/signup', {'csrf': csrf(h), 'name': 'Nasser', 'contact': 'n@example.com', 'wilayat': 'sohar', 'kind': 'hobbyist', 'password': 'ابجدهوزح', 'terms': '1'})
check('email only and exactly eight Arabic characters accepted', s == 302 and hd.get('Location') == '/signup?step=verify')
s, h, _ = req(n, '/signup?step=verify')
check('English verification form', 'Verify your email' in h and 'autocomplete="one-time-code"' in h and 'action="/signup?step=verify"' in h)
mail = next(body for to, body in map(json.loads, mailbox.read_text().splitlines()) if to == 'n@example.com')
check('signup email contains exactly one six-digit code and no link', len(re.findall(r'^[0-9]{6}$', mail, re.M)) == 1 and 'http' not in mail and '/verify' not in mail)
arabic_code = signup_code('n@example.com').translate(str.maketrans('0123456789', '٠١٢٣٤٥٦٧٨٩'))
check('accept Arabic digits', req(n, '/signup?step=verify', {'csrf':csrf(h), 'code':arabic_code})[2].get('Location') == '/')
s, profile, _ = req(n, '/account')
check('no phone required on profile', s == 200 and 'name="phone" type="tel" value=""' in profile and not re.search(r'name="phone"[^>]*required',profile))
req(n, '/account', {'csrf':csrf(profile), 'act':'profile', 'name':'Nasser Garden', 'phone':'', 'wilayat':'muscat'})
check('profile changes save without phone', 'Nasser Garden' in req(n, '/account')[1])
login_email = client()
_, login_view, _ = req(login_email, '/login')
check('digits in an email never match another member’s phone', req(login_email, '/login', {'csrf':csrf(login_view), 'id':'91234567@example.com','password':'password123'})[0] == 200)
check('email-only member can sign in', req(login_email, '/login', {'csrf':csrf(login_view), 'id':'n@example.com','password':'ابجدهوزح'})[0] == 302)
s, _, hd = req(n, '/sell')
check('new seller needs admin approval', s == 302 and hd.get('Location') == '/seller/apply')
s, application, _ = req(n, '/seller/apply')
palms = {'category': 'plants', 'title': 'Young palms', 'price': '5', 'unit': 'tree', 'wilayat': 'sohar',
         'description': 'Palms ready for planting.', 'pickup[]': ['pickup']}
check('seller gate retains CSRF protection', req(n, '/sell', dict(palms, csrf='bad'))[0] == 400)
shop = dict(csrf=csrf(application), shop_name='Nasser Nursery', note='We grow young palms in Sohar.',
            cr_number='8264973', registered_name='Unreviewed Name')
check('ordinary shop requires a certificate', req(n, '/seller/apply', shop)[0] == 200)
check('shop cannot omit its CR number', req(n, '/seller/apply', dict(shop, cr_number=''), files=certificate)[0] == 200)
check('shop rejects a malformed CR number', req(n, '/seller/apply', dict(shop, cr_number='82A4973'), files=certificate)[0] == 200)
check('invalid shop submissions stay out of review', 'Nasser Nursery' not in req(a, review)[1])
s, _, hd = req(n, '/seller/apply', shop, files=certificate)
check('seller application submitted', s == 302 and hd.get('Location') == '/seller/apply')
s, _, hd = req(n, '/sell', dict(palms, csrf=csrf(req(n, '/account')[1]), seller_verified='1', shop_name='Nasser Nursery'))
check('pending seller cannot post directly or self-approve', s == 302 and hd.get('Location') == '/seller/apply'
      and 'Young palms' not in req(client(), '/market')[1])
s, queue, _ = req(a, '/admin?tab=verify')
request = re.search(r'Nasser Nursery.*?name="id" value="(\d+)"', queue, re.S)
check('shop application reaches admin review without a self-approved name',
      s == 200 and bool(request) and 'Unreviewed Name' not in queue)
decision = dict(csrf=csrf(queue), act='verif_ok', id=request.group(1), registered_name='Nasser Trading')
req(a, review, decision)
check('unchecked CR cannot unlock ordinary listings', 'Nasser Nursery' in req(a, review)[1]
      and req(n, '/sell')[2].get('Location') == '/seller/apply')
for invalid in ('', 'Nasser\nTrading'):
    req(a, review, dict(decision, cr_checked='1', registered_name=invalid))
    check('shop stays pending without a valid registered name', 'Nasser Nursery' in req(a, review)[1]
          and req(n, '/sell')[2].get('Location') == '/seller/apply')
s, _, hd = req(a, review, dict(decision, cr_checked='1'))
check('admin accepts seller application', s == 302)
s, h, _ = req(n, '/sell')
check('approval unlocks listing form', s == 200 and 'name="category"' in h)
s, _, hd = req(n, '/sell', dict(palms, csrf=csrf(h)))
check('approved email-only seller can post', s == 302 and hd.get('Location', '').startswith('/market/'))
req(_o, '/lang/en')
s, item, _ = req(_o, hd['Location'] + '?tap=1')
check('ordinary listing shows the approved business details alongside the shop name',
      all(value in item for value in ('Nasser Nursery', 'Nasser Trading', '8264973')) and 'Unreviewed Name' not in item)
check('no empty seller contact links', s == 200 and 'The seller hasn’t added a phone number.' in item and 'href="tel:+"' not in item)
s, h, _ = req(n, '/sell'); s, h, _ = req(n, '/sell', {'csrf': csrf(h), 'category': 'chem', 'title': 'Pesticide', 'wilayat': 'sohar', 'description': 'Some pesticide to sell now.', 'ministry_reg': 'ABC-1'})
check('shop approval alone cannot list chemicals', s == 200 and 'flash err' in h)

# --- guides
s, h, _ = req(a, '/admin?tab=guides'); tok = csrf(h)
s, h, _ = req(a, '/admin?tab=guides', {'csrf': tok, 'act': 'guide', 'id': '0', 'slug': 'read-the-label', 'topic': 'pests', 'title_ar': 'كيف تقرأ ملصق المبيد', 'title_en': 'How to read a label', 'body_ar': 'نص تجريبي', 'body_en': 'Test text', 'published': '1'})
s, h, _ = req(client(), '/guides'); check('published guide listed (Arabic)', 'كيف تقرأ ملصق المبيد' in h)
s, h, _ = req(client(), '/guides/read-the-label'); check('guide page opens', s == 200 and 'نص تجريبي' in h)

# --- language, errors, access control
e = client(); s, h, _ = req(e, '/lang/en'); s, h, _ = req(e, '/'); check('English UI after /lang/en', 'dir="ltr"' in h and 'Grow with confidence.' in h)
s, h, _ = req(client(), '/'); check('Arabic is the default', 'dir="rtl"' in h and 'ازرع بثقة.' in h and 'أنت من يقرر مشاركة معلوماتك' in h)
s, h, _ = req(client(), '/nope'); check('404 page', s == 404)
s, h, _ = req(client(), '/admin'); check('admin requires login (redirect)', s == 302)
s, h, _ = req(u, '/admin'); check('member gets 403 on admin', s == 403)
s, h, _ = req(client(), '/questions/9999'); check('unknown question 404', s == 404)
s, h, _ = req(client(), '/ask'); check('ask requires login', s == 302)
s, h, _ = req(client(), "/questions?s=%27%20OR%201%3D1--"); check('search is injection-safe', s == 200)
s, h, _ = req(client(), '/uploads/../bidar-config.php'); check('config not served', 'install_key' not in h)
s, h, _ = req(client(), '/manifest.webmanifest'); check('manifest json', json.loads(h)['short_name'] == 'بيدار')
s, h, _ = req(client(), '/sitemap.xml'); check('sitemap lists question', '/questions/1' in h)

# --- login throttle + open redirect
t = client(); s, h, _ = req(t, '/login')
for i in range(9):
    s, h, _ = req(t, '/login', {'csrf': csrf(h), 'id': 'salim@example.com', 'password': 'wrong-pass-' + str(i)})
    if s == 200: h2 = h
check('login throttled after repeated failures', 'flash err' in h and (s == 200))
print('\n%d failure(s)' % len(fails)); sys.exit(1 if fails else 0)
