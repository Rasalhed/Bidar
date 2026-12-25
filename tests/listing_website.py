"""Public website links and owner-only edits on the disposable marketplace."""
from html import escape
from urllib.parse import urlsplit

from lib import check, client, csrf, req


def run_listing_website(farmer, buyer, db):
    form = req(farmer, '/sell')[1]
    title = 'Nursery website trial'
    data = dict(csrf=csrf(form), category='plants', title=title, wilayat='barka',
                description='Grafted lime trees at our nursery.')
    status, html, _ = req(farmer, '/sell', dict(data, website='javascript:alert(1)'))
    check('listing website rejects unsafe schemes and preserves the draft',
          'name="website"' in form and status == 200 and 'id="e-website"' in html and title in html
          and not db.execute('SELECT id FROM listings WHERE title=?', (title,)).fetchone())

    domain = 'www.nursery.example/plants?variety=lime&size=small'
    address = 'https://' + domain
    check('public contact fields are opt-in and excluded from saved drafts',
          all('name="'+k+'"' in form for k in ('contact_phone', 'contact_email'))
          and form.count('data-no-draft') >= 3)
    email = 'farm+orders@example.org'
    status, _, headers = req(farmer, '/sell', dict(data, website=domain, contact_phone='٢٤٤٤ ٤٤٤٤', contact_email=email))
    path = urlsplit(headers.get('Location', '')).path
    assert status == 302 and path.startswith('/market/'), (status, path)
    lid = path.split('/')[-1]

    def saved():
        return db.execute('SELECT website,wilayat,status FROM listings WHERE id=?', (lid,)).fetchone()

    guest = client()
    link = f'href="{escape(address)}"'
    html = req(guest, path)[1]
    check('bare domains use HTTPS and link text shows the public destination',
          saved() == (address, 'barka', 'active') and link in html and '>www.nursery.example<' in html
          and 'noopener noreferrer nofollow ugc' in html)

    def contacts():
        return db.execute('SELECT contact_phone,contact_email FROM listings WHERE id=?', (lid,)).fetchone()

    account = db.execute('SELECT u.phone,u.email FROM users u JOIN listings l ON u.id=l.user_id WHERE l.id=?',
                         (lid,)).fetchone()
    check('public listing phone and email do not reveal the account contacts',
          contacts() == ('+96824444444', email) and 'href="tel:+96824444444"' in html
          and f'href="mailto:{email}"' in html and not any(v and v in html for v in account))
    tap = req(buyer, path + '?tap=1')[1]
    check('WhatsApp uses the listing number while one is public',
          'wa.me/96824444444?' in tap and (not account[0] or account[0] not in tap))

    edit = '/my-listings?areas=' + lid
    page = req(farmer, edit)[1]
    update = dict(act='areas', id=lid, csrf=csrf(page), wilayat='muscat')
    check('the editor shows only saved listing contact values',
          all(f'value="{escape(v)}"' in page for v in (address, *contacts())))
    check('another member cannot change the website',
          req(buyer, edit, dict(update, website='', contact_email='', contact_phone='', csrf=csrf(req(buyer, '/account')[1])))[0] == 404
          and saved() == (address, 'barka', 'active'))
    invalid = ('ftp://example.org', 'https://seller@example.org', '//example.org',
               'https://example.org/' + 'x' * 500, 'https://example.org/" onclick="bad')
    check('invalid links block the entire listing update',
          all('id="e-website"' in req(farmer, edit, dict(update, website=url))[1] for url in invalid)
          and saved() == (address, 'barka', 'active'))
    invalid_contact = dict(update, contact_phone='00968call12345678', contact_email='x@example.org\r\nBcc:test@example.org')
    html = req(farmer, edit, invalid_contact)[1]
    check('invalid phones and mail header injections leave all fields unchanged',
          'id="e-contact_phone"' in html and 'id="e-contact_email"' in html
          and saved() == (address, 'barka', 'active') and contacts() == ('+96824444444', email))
    check('older coverage forms preserve the saved website',
          req(farmer, edit, update)[0] == 302 and saved() == (address, 'muscat', 'active'))
    replacement = 'https://grower.example/catalogue'
    check('owner can replace the website',
          req(farmer, edit, dict(update, website=replacement))[0] == 302 and replacement in req(buyer, path)[1])
    check('omitting phone and email does not clear them', contacts() == ('+96824444444', email))
    replace = dict(update, contact_phone='+968 2456 1234', contact_email='shop@example.org')
    check('owner can replace the public number and email',
          req(farmer, edit, replace)[0] == 302 and contacts() == ('+96824561234', 'shop@example.org'))
    remove = dict(update, website='', contact_phone='', contact_email='')
    check('owner can remove all public contacts without affecting the listing',
          req(farmer, edit, remove)[0] == 302 and saved() == ('', 'muscat', 'active') and contacts() == ('', ''))
    html = req(guest, path)[1]
    check('clearing listing contacts restores the original contact gate',
          all(v not in html for v in ('grower.example', 'href="tel:', 'shop@example.org', '24561234', *account) if v)
          and (not account[0] or f'wa.me/{account[0]}?' in req(buyer, path + '?tap=1')[1]))
