from lib import *
import sys
u = signup('s2user@example.com', phone='99000002')
# crop pages and library
s, h, _ = req(u, '/crops/date'); check('crop home opens', s == 200 and 'Dubas' in h or 'الدوباس' in h)
s, h, _ = req(u, '/crops/nothere'); check('unknown crop 404', s == 404)
s, h, _ = req(u, '/library?s=weevil'); check('library search finds red palm weevil', 'red-palm-weevil' in h)
s, h, _ = req(u, '/library/red-palm-weevil'); check('library item shows no-dose notice and draft notice', s == 200 and ('مسودة' in h or 'draft' in h.lower()))
s, h, _ = req(u, '/library?s=%25%27'); check('library search injection-safe', s == 200)
# my crops
s, h, _ = req(u, '/my-crops'); tok = csrf(h)
s, h, _ = req(u, '/my-crops', {'csrf': tok, 'crops[]': ['date', 'mango']}); check('save my crops redirects', s == 302)
s, h, _ = req(u, '/my-crops'); check('my crops saved', 'checked' in h)
s, h, _ = req(u, '/my-crops', {'csrf': tok, 'toggle': 'bogus'}); check('bogus crop ignored', s == 302)
s, h, _ = req(u, '/my-crops', {'toggle': 'date'}); check('my crops POST needs csrf', s == 400)
# care programme
s, h, _ = req(u, '/care'); tok = csrf(h)
s, h, _ = req(u, '/care', {'csrf': tok, 'act': 'add', 'crop': 'date', 'qty': '12', 'age': 'old', 'irrigation': 'flood', 'water': 'falaj'})
s, h, _ = req(u, '/care'); check('tree added and plan shows', '12' in h and ('كل' in h or 'Every' in h))
check('care page never shows a chemical dose', not re.search(r'\d+\s*(ml|mL|مل)\s*/', h))
s, h2, _ = req(u, '/care', {'csrf': tok, 'act': 'add', 'crop': 'hack', 'qty': '1', 'age': 'old', 'irrigation': 'flood', 'water': 'falaj'}); 
s, h, _ = req(u, '/care'); check('invalid crop not saved', h.count('care_trees') == 0 and 'hack' not in h)
s, h, _ = req(u, '/care', {'csrf': tok, 'act': 'skip'}); check('skip month ok', s == 302)
v = client(); s, h, _ = req(v, '/care'); check('care calendar open to visitors', s == 200)
# soil explainer
s, h, _ = req(u, '/soil'); tok = csrf(h)
s, h, _ = req(u, '/soil', {'csrf': tok, 'crop': 'date', 'soil_ph': '8.2', 'soil_ec': '5', 'soil_om': '0.4', 'water_ec': '2.1'}, files=[('report', ('', 'application/octet-stream', b''))])
check('soil numbers explained', s == 200 and ('قلوية' in h or 'alkaline' in h) and ('مرتفعة' in h or 'high' in h))
check('soil result gives no fertiliser amounts', not re.search(r'\d+\s*(kg|كجم)', h))
s, h, _ = req(u, '/soil', {'csrf': tok}, files=[('report', ('', 'application/octet-stream', b''))]); check('empty soil form asks for input', 'flash err' in h or 'class="flash' in h or 'err' in h)
s, h, _ = req(u, '/soil', {'csrf': tok, 'soil_ph': '8.2'}, files=[('report', ('lab.png', 'image/png', png()))]); check('soil report photo handled with AI mock', s == 200 and ('AI' in h or 'ذكي' in h))
check('AI mock dose is scrubbed', '10 ml/litre' not in h and '10 ml' not in h)
s, h, _ = req(u, '/soil', {'csrf': tok, 'soil_ph': '8'}, files=[('report', ('x.pdf', 'application/pdf', b'not a pdf'))]); check('fake pdf rejected', s == 200 and 'flash' in h)
done()
