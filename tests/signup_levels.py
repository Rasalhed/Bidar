"""Exercise the real signup and verification handlers with the local test mailbox."""

from html.parser import HTMLParser

from lib import check, client, csrf, req, signup_code


class LevelInputs(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.options = {}
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        fields = dict(attrs)
        if tag == 'input' and fields.get('name') == 'requested_level' and fields.get('type') == 'radio':
            self.options[fields['value']] = 'checked' in fields


def run_signup_levels(db, visitor):
    # Other HTTP suites share one loopback IP and the same disposable SQLite fixture.
    db.execute("DELETE FROM throttle WHERE k='signup:127.0.0.1'")
    db.commit()
    destinations = {'member': '/', 'experienced': '/growers',
                    'field': '/expert/apply', 'certified': '/expert/apply'}
    form = dict(name='Test Applicant', contact='invalid-level@example.com', wilayat='muscat',
                kind='farmer', password='long-test-password', terms='1')
    c = client()
    status, html, _ = req(c, '/signup')
    check('signup offers four levels and defaults to member', status == 200 and
          LevelInputs(html).options == {level: level == 'member' for level in destinations})
    for field in ({'requested_level': 'administrator'}, {'requested_level[]': 'certified'}):
        status, html, _ = req(c, '/signup', dict(form, csrf=csrf(html), **field))
        check('malformed signup level rejected: ' + str(field), status == 200 and
              bool(LevelInputs(html).options) and not db.execute(
                  'SELECT 1 FROM users WHERE email=?', (form['contact'],)).fetchone())
    check('invalid level never reaches a code challenge',
          req(c, '/signup?step=verify')[2].get('Location') == '/signup')

    forged = dict(expert_level='certified', expert_approved_level='certified', founding_expert='1', is_admin='1')
    for level, destination in destinations.items():
        c = client()
        name = 'Signup ' + level
        email = f'signup-{level}@example.com'
        _, html, _ = req(c, '/signup')
        status, _, headers = req(c, '/signup', dict(form, csrf=csrf(html), requested_level=level,
                                                    name=name, contact=email, **forged))
        step = headers.get('Location')
        check(level + ' waits for email code before account creation', status == 302 and
              step == '/signup?step=verify' and not db.execute('SELECT 1 FROM users WHERE email=?', (email,)).fetchone())
        if step != '/signup?step=verify':
            continue
        status, html, _ = req(c, step)
        check(level + ' shows verification form', status == 200 and 'one-time-code' in html)
        # Only the level submitted with signup should survive verification.
        status, _, headers = req(c, step, dict(csrf=csrf(html), code=signup_code(email),
                                               requested_level='administrator', **forged))
        check(level + ' goes to ' + destination, status == 302 and headers.get('Location') == destination)
        uid, title, admin = db.execute('SELECT id,expert_level,is_admin FROM users WHERE email=?', (email,)).fetchone()
        prefs = dict(db.execute('SELECT k,v FROM user_prefs WHERE user_id=?', (uid,)))
        check(level + ' records intent only', prefs.get('requested_level') == level and title == '' and not admin
              and not prefs.get('expert_approved_level') and prefs.get('founding_expert') != '1')
        status, html, _ = req(c, destination)
        check(level + ' destination opens', status == 200)
        if destination == '/expert/apply':
            check(level + ' application preselects signup choice',
                  LevelInputs(html).options == {'field': level == 'field', 'certified': level == 'certified'})
        check(level + ' cannot access admin', req(c, '/admin')[0] == 403)
        for path in (f'/expert/{uid}', f'/growers/{uid}/request', f'/growers/{uid}/help'):
            check(level + ' cannot be reached directly at ' + path, req(visitor, path)[0] == 404)
        for path in ('/experts', '/growers'):
            status, html, _ = req(visitor, path)
            check(level + ' signup alone earns no listing on ' + path, status == 200 and name not in html)
