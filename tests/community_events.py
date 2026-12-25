"""Community event discovery, moderation and registration using the Stage 4 accounts."""
import datetime as dt
import time
from lib import check, client, csrf, req


def run_community_events(admin, organiser, attendee, db):
    queue = '/admin?tab=events'
    form = '/events/new'
    guest = client()
    req(guest, '/lang/en')

    def row(sql, *args):
        return db.execute(sql, args).fetchone()

    def public():
        return req(guest, '/events')[1]

    def review(act, key, **extra):
        return req(admin, queue, dict(csrf=csrf(req(admin, queue)[1]), act=act, id=key, **extra))

    def submit(title, offset, **fields):
        day = dt.datetime.now(dt.timezone(dt.timedelta(hours=4))).date() + dt.timedelta(days=offset)
        data = dict(title=title, body='Learn together at a local orchard.', organiser='Orchard Club',
                    place='Barka', date=day.isoformat(), time='09:30',
                    end_date=(day + dt.timedelta(days=1)).isoformat(),
                    website='https://orchards.example.org/', csrf=csrf(req(organiser, form)[1]))
        req(organiser, form, dict(data, **fields))
        return row('SELECT id FROM event_submissions WHERE title=? AND status=?', title, 'pending')

    nav = req(guest, '/groups')[1].partition('data-community-sections')[2].partition('</nav>')[0]
    check('Events appears in the Community tab row', 'href="/events"' in nav)
    check('public event calendar, signed-in applications', 'href="/events/new"' in public()
          and req(guest, form)[2].get('Location') == '/login')
    check('invalid registration URL refused before review',
          not submit('Unsafe signup', 7, registration_url='javascript:alert(1)'))

    title = 'Pruning open day'
    link = 'https://orchards.example.org/book'
    proposed = submit(title, 30, registration_url=link, featured=1, status='approved')
    check('submission goes only to admin review', proposed and title in req(admin, queue)[1]
          and title not in public() and title not in req(attendee, '/events')[1]
          and not row('SELECT id FROM events WHERE title_en=? OR title_ar=?', title, title))
    if not proposed:
        return
    key = proposed[0]
    status, _, _ = req(organiser, queue, dict(act='event_approve', id=key, csrf=csrf(req(organiser, form)[1])))
    check('organisers cannot approve themselves', status in (302, 403) and title not in public())
    review('event_approve', key, featured=1)
    featured = row("SELECT event_id FROM event_submissions WHERE id=? AND status='approved'", key)
    check('admin can approve a featured event', featured and featured[0])
    if not featured:
        return
    review('event_approve', key, featured=1)
    check('repeated approval publishes only once', row('SELECT COUNT(*) FROM events WHERE title_en=? OR title_ar=?', title, title) == (1,))

    other = submit('Grafting workshop', 10)
    check('submission can omit external registration', bool(other))
    if not other:
        return
    review('event_approve', other[0])
    event = row('SELECT event_id FROM event_submissions WHERE id=?', other[0])[0]
    register = f'/events/register?id={event}'
    roster = f'/events/attendees?id={event}'
    first, second = f'id="event-{featured[0]}"', f'id="event-{event}"'
    html = public()
    check('featured event precedes earlier upcoming date without duplication',
          html.count(first) == html.count(second) == 1
          and 0 < html.find('id="featured-events"') < html.index(first) < html.find('id="upcoming-events"')
          < html.index(second) < html.find('href="/events/new"'))
    check('calendar offers both registration routes', f'href="{link}"' in html and register in html)
    check('in-app signup needs login', req(guest, register)[2].get('Location') == '/login')
    review('event_feature', featured[0], featured=0)
    html = public()
    check('removing feature restores chronological order',
          0 < html.find('id="upcoming-events"') < html.find(second) < html.find(first))
    token = csrf(req(attendee, register)[1])

    def registrations():
        return row('SELECT COUNT(*) FROM event_registrations WHERE event_id=?', event)[0]

    check('registration requires a valid session token',
          req(attendee, register, dict(act='register', csrf='broken'))[0] == 400 and registrations() == 0)
    for _ in range(2):
        req(attendee, register, dict(act='register', csrf=token))
    check('repeat confirmation creates one registration', registrations() == 1)
    email = 's4b@example.com'
    check('only organiser and admin can see attendee addresses',
          all(email in req(c, roster)[1] for c in (organiser, admin))
          and email not in public() and req(attendee, roster)[0] in (302, 403, 404))
    req(attendee, register, dict(act='cancel', csrf=token))
    check('member can withdraw registration', registrations() == 0)

    rejected = submit('Declined orchard visit', 20)
    if rejected:
        review('event_reject', rejected[0])
    check('rejected applications stay off calendar', rejected and 'Declined orchard visit' not in public()
          and row('SELECT status FROM event_submissions WHERE id=?', rejected[0]) == ('rejected',))

    # Change only these two fixtures, keeping the real system clock and sessions.
    now = int(time.time())
    with db:
        for event_id, age in [(featured[0], 3), (event, 1)]:
            end = now - age * 86400
            db.execute('UPDATE events SET starts_at=? WHERE id=?', (end - 86400, event_id))
            db.execute('UPDATE event_details SET ends_at=? WHERE event_id=?', (end, event_id))
    html = public()
    check('past events are newest first and no longer accept registrations',
          html.count(first) == html.count(second) == 1
          and 0 < html.find('id="past-events"') < html.index(second) < html.index(first)
          and register not in html and link not in html)
    req(attendee, register, dict(act='register', csrf=token))
    check('old form cannot register after event ends', registrations() == 0)
    for event_id in (event, featured[0]):
        review('event_del', event_id)
    check('admin can remove events from archive', 'Grafting workshop' not in public() and title not in public())
