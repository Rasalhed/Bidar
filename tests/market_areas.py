"""Exercise listing coverage through the seller and buyer interfaces."""
import re
from urllib.parse import urlsplit

from lib import check, csrf, png, req


def run_market_areas(farmer, buyer, db):
    form = req(farmer, '/sell')[1]
    single, several, nationwide = 'Basil pots local trial', 'Mint trays regional trial', 'Lime seeds national trial'

    def controls(html):
        return all(re.search(r'''\bname=["']''' + re.escape(key) + r'''["']''', html)
                   for key in ('all_wilayats', 'wilayats[]'))

    def sell(title, fields):
        data = dict(csrf=csrf(form), category='plants', title=title, price='2', unit='piece',
                    description='Available from our trial nursery.')
        status, _, headers = req(farmer, '/sell', {**data, **fields}, [('photos[]', ('leaf.png', 'image/png', png()))])
        path = urlsplit(headers.get('Location', '')).path
        assert status == 302 and re.fullmatch(r'/market/\d+', path), (title, status, path)
        return path.split('/')[-1]

    def results(area=''):
        status, html, _ = req(buyer, '/market' + ('?w=' + area if area else ''))
        assert status == 200
        return tuple(html.count(title) for title in (single, several, nationwide))

    check('seller can choose all wilayats or individual areas', controls(form))
    sell(single, {'wilayat': 'barka'})
    listing = sell(several, {'wilayats[]': ['muscat', 'barka']})
    sell(nationwide, {'all_wilayats': '1'})
    local_ids = re.findall(r'name="wilayats\[\]" value="([^"]+)"', form)
    check('all 63 wilayats are selectable', len(set(local_ids)) == 63)
    check('multiple areas share one listing record',
          db.execute('SELECT COUNT(*) FROM listings WHERE title=?', (several,)).fetchone()[0] == 1)
    check('each listing appears once in the full market', results() == (1, 1, 1))
    check('original single area and both selected areas filter independently',
          results('barka') == (1, 1, 1) and results('muscat') == (0, 1, 1))
    check('only nationwide listing reaches other wilayats', results('salalah') == (0, 0, 1))

    edit = '/my-listings?areas=' + listing
    status, page, _ = req(farmer, edit)
    check('owner can open the listing area editor', status == 200 and controls(page))
    update = {'act': 'areas', 'id': listing, 'csrf': csrf(page), 'wilayats[]': ['salalah']}
    check('area change requires CSRF', req(farmer, edit, dict(update, csrf=''))[0] == 400)
    status, _, _ = req(buyer, edit, dict(update, csrf=csrf(req(buyer, '/account')[1])))
    check('another member cannot change coverage', status == 404 and results('salalah') == (0, 0, 1))
    req(farmer, edit, {**update, 'wilayats[]': ['salalah', 'invalid-area']})
    req(farmer, edit, {**update, 'wilayats[]': []})
    check('invalid area leaves the entire selection intact',
          results('barka') == (1, 1, 1) and results('muscat') == (0, 1, 1) and results('salalah') == (0, 0, 1))
    status, _, headers = req(farmer, edit, update)
    check('owner can replace all selected areas without duplicating the listing',
          status == 302 and urlsplit(headers.get('Location', '')).path == '/my-listings'
          and results('barka') == (1, 0, 1) and results('muscat') == (0, 0, 1)
          and results('salalah') == (0, 1, 1) and results() == (1, 1, 1))
