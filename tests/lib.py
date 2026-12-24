import urllib.request, urllib.parse, urllib.error, http.cookiejar, re, uuid, struct, zlib
BASE = 'http://127.0.0.1:8099'
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None
def client():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()), NoRedirect())
def req(c, path, data=None, files=None):
    url = BASE + path; body = None; headers = {}
    if files:
        b = uuid.uuid4().hex; parts = []
        for k, v in (data or {}).items():
            for x in (v if isinstance(v, list) else [v]): parts.append(f'--{b}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{x}\r\n'.encode())
        for k, (fn, ct, content) in files:
            parts.append(f'--{b}\r\nContent-Disposition: form-data; name="{k}"; filename="{fn}"\r\nContent-Type: {ct}\r\n\r\n'.encode() + content + b'\r\n')
        parts.append(f'--{b}--\r\n'.encode()); body = b''.join(parts); headers['Content-Type'] = f'multipart/form-data; boundary={b}'
    elif data is not None: body = urllib.parse.urlencode(data, doseq=True).encode()
    try:
        r = c.open(urllib.request.Request(url, data=body, headers=headers)); return r.status, r.read().decode('utf8', 'replace'), r.headers
    except urllib.error.HTTPError as e: return e.code, e.read().decode('utf8', 'replace'), e.headers
def csrf(h):
    m = re.search(r'name="csrf" value="([0-9a-f]+)"', h); return m.group(1) if m else ''
def png(w=40, h=30):
    raw = b''.join(b'\x00' + bytes([30, 91, 58] * w) for _ in range(h))
    def ch(t, d): return struct.pack('>I', len(d)) + t + d + struct.pack('>I', zlib.crc32(t + d) & 0xffffffff)
    return b'\x89PNG\r\n\x1a\n' + ch(b'IHDR', struct.pack('>IIBBBBB', w, h, 8, 2, 0, 0, 0)) + ch(b'IDAT', zlib.compress(raw)) + ch(b'IEND', b'')
FAILS = []
def check(name, cond, extra=''):
    print(('PASS ' if cond else 'FAIL ') + name + (' — ' + str(extra) if (extra and not cond) else ''))
    if not cond: FAILS.append(name)
def signup_code(email):
    import json, pathlib
    mailbox = pathlib.Path(__file__).resolve().parents[1] / 'data' / 'mail.jsonl'
    for line in reversed(mailbox.read_text().splitlines()):
        to, body = json.loads(line)
        match = re.search(r'^([0-9]{6})$', body, re.M)
        if match and to == email:
            return match.group(1)
    raise AssertionError('No signup email in test mailbox')

def verify_signup(c, email):
    s, h, _ = req(c, '/verify-email')
    assert s == 200 and 'one-time-code' in h
    s, _, hd = req(c, '/verify-email', {'csrf': csrf(h), 'code': signup_code(email)})
    assert s == 302 and hd['Location'].startswith('/')  # '/', or the page they were asked to join from

def signup(email, name='Test User', phone='99000001', wilayat='muscat'):
    c = client(); s, h, _ = req(c, '/signup')
    s, h, _ = req(c, '/signup', {'csrf': csrf(h), 'name': name, 'email': email, 'phone': phone, 'wilayat': wilayat, 'kind': 'farmer', 'password': 'a-long-password-1', 'terms': '1'})
    assert s == 302
    verify_signup(c, email)
    return c
def login_admin():
    c = client(); s, h, _ = req(c, '/login'); s, h, _ = req(c, '/login', {'csrf': csrf(h), 'id': 'admin@example.com', 'password': 'a-very-long-admin-pass'}); return c
def done():
    print(f'\n{len(FAILS)} failure(s)'); raise SystemExit(1 if FAILS else 0)
