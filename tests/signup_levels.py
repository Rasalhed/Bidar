"""Exercise signup, email verification and the separate application paths."""

from html.parser import HTMLParser

from lib import check, client, csrf, req, signup_code


class LevelInputs(HTMLParser):
    def __init__(self, html):
        super().__init__()
        self.options = {}
        self.names = set()
        self.applications = set()
        self.section = None
        self.depth = 0
        self.feed(html)

    def handle_starttag(self, tag, attrs):
        fields = dict(attrs)
        if fields.get('id') == 'applications' and 'hidden' not in fields:
            self.section = tag
        if tag == self.section:
            self.depth += 1
        if self.depth and tag == 'a' and 'hidden' not in fields:
            self.applications.add(fields.get('href'))
        if tag in ('input', 'select', 'textarea'):
            self.names.add(fields.get('name'))
        if tag == 'input' and fields.get('name') == 'requested_level' and fields.get('type') == 'radio':
            self.options[fields['value']] = 'checked' in fields

    def handle_endtag(self, tag):
        if tag == self.section:
            self.depth -= 1
            if not self.depth:
                self.section = None


def check_applications(c, db, uid, label):
    paths = {'field': '/expert/apply?level=field', 'certified': '/expert/apply?level=certified',
             'seller': '/seller/apply'}
    status, html, _ = req(c, '/account')
    account = LevelInputs(html)
    check(label + ' account links to all three applications',
          status == 200 and set(paths.values()) <= account.applications)
    for role, path in paths.items():
        status, html, _ = req(c, path)
        form = LevelInputs(html)
        if role == 'seller':
            check(label + ' can open the seller form', status == 200 and 'shop_name' in form.names)
        else:
            check(label + ' can open the ' + role + ' form with the correct level selected',
                  status == 200 and form.options == {'field': role == 'field', 'certified': role == 'certified'})
    check(label + ' opening applications creates no request',
          not db.execute('SELECT 1 FROM verif_requests WHERE user_id=?', (uid,)).fetchone())


def run_signup_levels(db, visitor):
    # Other HTTP suites share one loopback IP and the same disposable SQLite fixture.
    db.execute("DELETE FROM throttle WHERE k='signup:127.0.0.1'")
    db.commit()
    choices = {'member': True, 'experienced': False}
    form = dict(name='Test Applicant', contact='invalid-level@example.com', wilayat='muscat',
                password='long-test-password', terms='1')
    c = client()
    status, html, _ = req(c, '/signup')
    signup = LevelInputs(html)
    check('signup defaults to member with no occupation field',
          status == 200 and signup.options == choices and not {'kind', 'occupation'} & signup.names)
    check('signup includes a guide to applying after membership', 'application-guide' in html)
    check('seller applications require membership', req(client(), '/seller/apply')[2].get('Location') == '/login')
    invalid = [{'requested_level': level} for level in ('administrator', 'field', 'certified', 'seller')]
    for field in invalid + [{'requested_level[]': 'certified'}]:
        status, html, _ = req(c, '/signup', dict(form, csrf=csrf(html), **field))
        check('malformed or restricted signup level rejected: ' + str(field), status == 200 and
              set(LevelInputs(html).options) == set(choices) and not db.execute(
                  'SELECT 1 FROM users WHERE email=?', (form['contact'],)).fetchone())
    check('invalid level never reaches a code challenge',
          req(c, '/signup?step=verify')[2].get('Location') == '/signup')

    forged = dict(kind='farmer', expert_level='certified', expert_approved_level='certified',
                  founding_expert='1', is_admin='1', seller_verified='1', shop_name='Fake shop')
    for label, level, start, destination in (
            ('member', 'member', '/signup', '/'),
            ('experienced', 'experienced', '/signup', '/growers'),
            ('expert-entry', 'member', '/signup?expert=1', '/expert/apply')):
        c = client()
        name = 'Signup ' + label
        email = f'signup-{label}@example.com'
        status, html, _ = req(c, start)
        signup = LevelInputs(html)
        check(label + ' offers only the two membership choices',
              status == 200 and set(signup.options) == set(choices) and not {'kind', 'occupation'} & signup.names)
        status, _, headers = req(c, start, dict(form, csrf=csrf(html), requested_level=level,
                                                name=name, contact=email, **forged))
        step = headers.get('Location')
        check(label + ' waits for email code before account creation', status == 302 and
              step == '/signup?step=verify' and not db.execute('SELECT 1 FROM users WHERE email=?', (email,)).fetchone())
        if step != '/signup?step=verify':
            continue
        status, html, _ = req(c, step)
        check(label + ' shows verification form', status == 200 and 'one-time-code' in html)
        code = signup_code(email)
        if label == 'member':
            wrong = '000000' if code != '000000' else '111111'
            status, html, _ = req(c, step, dict(csrf=csrf(html), code=wrong))
            check('incorrect email code cannot create an account', status == 200 and
                  not db.execute('SELECT 1 FROM users WHERE email=?', (email,)).fetchone())
        # A second submission cannot replace the original membership choice with a privileged one.
        status, _, headers = req(c, step, dict(csrf=csrf(html), code=code,
                                               requested_level='administrator', **forged))
        check(label + ' goes to ' + destination, status == 302 and headers.get('Location') == destination)
        row = db.execute('SELECT id FROM users WHERE email=?', (email,)).fetchone()
        check(label + ' email verification creates the account', row is not None)
        if not row:
            continue
        uid = row[0]
        status, html, _ = req(c, destination)
        check(label + ' destination opens', status == 200)
        if label != 'expert-entry':
            check(label + ' welcome links to applications after email verification',
                  'href="/account#applications"' in html)
        check_applications(c, db, uid, label)
        flags = db.execute('SELECT kind,expert_level,is_admin,seller_verified,shop_name FROM users WHERE id=?',
                           (uid,)).fetchone()
        prefs = dict(db.execute('SELECT k,v FROM user_prefs WHERE user_id=?', (uid,)))
        check(label + ' ignores occupation and cannot self-approve expert or seller status',
              flags == (level, '', 0, 0, '') and prefs.get('requested_level') == level
              and not prefs.get('expert_approved_level') and prefs.get('founding_expert') != '1')
        check(label + ' cannot access admin', req(c, '/admin')[0] == 403)
        for path in (f'/expert/{uid}', f'/growers/{uid}/request', f'/growers/{uid}/help'):
            check(label + ' cannot be reached directly at ' + path, req(visitor, path)[0] == 404)
        for path in ('/experts', '/growers'):
            status, html, _ = req(visitor, path)
            check(label + ' signup alone earns no listing on ' + path, status == 200 and name not in html)
