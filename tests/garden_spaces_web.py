"""Exercise garden selection with the disposable Stage 4 members."""
import json
from lib import check, csrf, req


def run_garden_spaces(member, other, db):
    req(member, '/lang/en')

    def read(path):
        status, page, _ = req(member, path)
        assert status == 200 and csrf(page), (path, status)
        return page

    def save(path, **fields):
        return req(member, path, dict(fields, csrf=csrf(read(path))))[0]

    def place(key):
        row = db.execute("SELECT content FROM garden_map_options WHERE user_id=? AND option_name='place'",
                         (key,)).fetchone()
        return json.loads(row[0]) if row else {}

    def plant(name):
        return dict(act='plant', plant_ref='REPEAT-1', name_en=name, crop='mango', qty='1')

    signup_owner = db.execute("SELECT id FROM users WHERE email='s4b@example.com'").fetchone()[0]
    check('first garden keeps the supplied signup location without sharing weather',
          place(signup_owner).get('wilayat') == 'muscat' and not db.execute(
              'SELECT 1 FROM garden_sites WHERE user_id=?', (signup_owner,)).fetchone())
    create = '/garden/new'
    inventory = '/garden/plants'
    layout = '/garden/layout'
    switch = '/garden/switch'
    new_form = read(create)
    check('new gardens go directly to wilayat selection', 'name="wilayat"' in new_form and
          all('name="' + key + '"' not in new_form for key in ('place_mode', 'lat', 'lon', 'custom')))
    check('new gardens require a wilayat even with coordinates',
          save(create, name='Without wilayat', place_mode='manual', lat='23.61', lon='58.59', consent='1') == 200
          and not db.execute("SELECT 1 FROM garden_profiles WHERE name='Without wilayat'").fetchone())
    coast = dict(wilayat='muscat', town='g289311')
    hills = dict(place_mode='town', wilayat='hamra', town='jabal_shams')
    check('garden creation requires a location', save(create, name='Missing place', place_mode='town') == 200
          and not db.execute("SELECT 1 FROM garden_profiles WHERE name='Missing place'").fetchone())
    save(inventory, **plant('Coastal sapling'))
    check('name and locate the existing garden', save(create, name='Coastal plot', **coast) == 302
          and 'Coastal sapling' in read(inventory))
    owner = db.execute("SELECT user_id FROM garden_profiles WHERE name='Coastal plot'").fetchone()[0]
    check('create a second garden with its own location', save(create, name='Hill plot', **hills) == 302)
    second = db.execute("SELECT id FROM garden_spaces WHERE owner_id=?", (owner,)).fetchone()[0]
    check('two distinct saved places without weather consent',
          place(owner).get('town') == coast['town'] and place(-second).get('town') == hills['town']
          and not db.execute('SELECT 1 FROM garden_sites WHERE user_id IN (?,?)', (owner, -second)).fetchone())
    check('second garden permits same plant reference', save(inventory, **plant('Hill sapling')) == 302
          and 'Hill sapling' in read(inventory) and 'Coastal sapling' not in read(inventory))
    check('map offers profile editing', 'name="act" value="profile"' in read(layout))
    status = save(layout, act='profile', name='Valley plot', elevation='560',
                  place_mode='town', wilayat='nizwa', town='')
    check('editing map changes only selected location and basics', status == 302
          and db.execute('SELECT name,elevation FROM garden_profiles WHERE user_id=?', (-second,)).fetchone()
          == ('Valley plot', '560') and place(-second).get('wilayat') == 'nizwa'
          and place(owner).get('town') == coast['town'])
    stale = csrf(read(inventory))
    check('switch to primary garden', req(member, switch, dict(csrf=stale, garden_id='0'))[0] == 302)
    status = req(member, inventory, dict(plant('Stale write'), plant_ref='STALE-1', csrf=stale))[0]
    check('stale tab cannot save to another garden', status == 400
          and not db.execute("SELECT 1 FROM garden_plants WHERE plant_ref='STALE-1'").fetchone())
    for path in [inventory, '/heal']:
        page = read(path)
        check('only primary plants shown in ' + path, 'Coastal sapling' in page and 'Hill sapling' not in page)
    second_plant = db.execute("SELECT id FROM garden_plants WHERE user_id=? AND plant_ref='REPEAT-1'",
                              (-second,)).fetchone()[0]
    detail = '/garden/plant/' + str(second_plant)
    check('inactive garden plant cannot be opened', req(member, detail)[0] == 404)
    status = req(other, switch, dict(csrf=csrf(req(other, '/garden')[1]), garden_id=second))[0]
    check('another account cannot select this garden', status == 403 and 'Valley plot' not in req(other, '/garden')[1])
    status = req(member, switch, dict(csrf=csrf(read(layout)), garden_id=second, back='layout'))
    check('switch back to second garden from map', status[0] == 302 and status[2].get('Location') == layout
          and 'Hill sapling' in read(detail) and 'Coastal sapling' not in read('/heal'))
