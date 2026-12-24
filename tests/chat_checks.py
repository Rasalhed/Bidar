"""Run against the disposable stage 4 service with the existing OpenAI fixture."""
import json
from lib import check, client, req, csrf, png, re

def run_chat_checks(user, other, db):
    path = '/garden/chat'
    check('chat requires sign-in', req(client(), path)[0] == 302)
    req(user, '/lang/en')
    s, html, headers = req(user, path)
    check('chat is private and has voice and map entry points', s == 200 and 'chat-mic' in html and 'chat-plan' in html
          and 'no-store' in headers.get('Cache-Control',''))
    token = csrf(html)
    data = dict(csrf=token, act='send', message='A private garden question <script>test</script>', seq='0')
    check('CSRF enforced on chat', req(user, path, dict(data, csrf='bad'))[0] == 400)
    check('explicit consent required', req(user, path, data)[0] == 200)
    data['consent'] = '1'
    bad = [('plan', ('plan.png', 'image/png', b'not an image'))]
    check('mislabelled drawing rejected', req(user,path,data,bad)[0]==200)
    s,_,headers = req(user,path,data)
    check('message creates a conversation',s==302)
    thread = headers['Location'].split('#')[0]
    s,html,_ = req(user, thread)
    check('escaped chat history', 'A private garden question &lt;script&gt;' in html and '<script>test</script>' not in html)
    check('private chat ownership', 'A private garden question' not in req(other,thread)[1])
    check('stale reply rejected',req(user,thread,data)[0]==200)
    check('voice rejects disguised image',req(user,path,dict(data,act='voice'),[('voice',('mic.webm','audio/webm',png()))])[0]==422)
    # Empty PCM container, no generated speech or live transcription.
    empty_wave = bytes.fromhex('524946462400000057415645666d74201000000001000100401f0000803e0000020010006461746100000000')
    clip=[('voice',('sample.wav','audio/wav',empty_wave))]
    check('voice consent required',req(user,path,dict(data,act='voice',consent=''),clip)[0]==422)
    s,body,_ = req(user,path,dict(data,act='voice'),clip)
    check('transcript is editable before submission', s==200 and bool(json.loads(body)['text']) and
          db.execute('select count(*) from garden_chat_turns').fetchone()[0]==1)
    img = [('plan', ('plan.png', 'image/png', png()))]
    s,_,headers=req(user,thread,dict(data, message='', context='1',seq=1),img)
    check('plan uploaded in same conversation',s==302 and headers['Location'].split('#')[0]==thread)
    _,html,_=req(user,thread)
    check('draft is editable', 'data-marker="1"' in html and 'data-marker="2"' in html and 'A private garden question' in html)
    turn = re.search(r'name="turn" value="(\d+)"',html)[1]
    uid=db.execute('SELECT user_id FROM garden_chat_turns WHERE id=?',(turn,)).fetchone()[0]
    def counts():
        return [db.execute('SELECT COUNT(*) FROM '+t+' WHERE user_id=?',(uid,)).fetchone()[0]
                for t in ['garden_plants','garden_map','garden_landmarks','garden_runs']]
    before=counts()
    fields=dict(csrf=token,act='apply',turn=turn)
    for i,(cell,kind,label) in enumerate([('J7','plant','North grove'),('K7','water','Well')]):
        for key,value in dict(use='1',kind=kind,cell=cell,label=label,qty=3,crop='date').items():
            fields[f'items[{i}][{key}]']=value
    check('explicit approval required',req(user,thread,fields)[0]==200 and counts()==before)
    fields['reviewed']='1'
    check('another member cannot approve',req(other,thread,dict(fields,csrf=csrf(req(other,path)[1])))[0]==200 and counts()==before)
    check('collision rolls back entire plan',req(user,thread,{**fields,'items[1][cell]':'J7'})[0]==200 and counts()==before)
    check('invalid reference rolls back',req(user,thread,{**fields,'items[0][plant]':'2147483647'})[0]==200 and counts()==before)
    s,_,headers=req(user,thread,fields)
    check('agreed positions added once, no device runs',s==302 and headers['Location']=='/garden/layout'
          and counts()==[before[0]+1,before[1]+1,before[2]+1,before[3]])
    check('new plants unassigned to valves',db.execute('select zone_id from garden_map where user_id=? and x=10 and y=7',(uid,)).fetchone()==(0,))
    check('draft replay blocked',req(user,thread,fields)[0]==200 and counts()[0]==before[0]+1)
    _,html,_=req(user,'/garden/layout')
    check('reviewed labels appear on map','North grove' in html and 'Well' in html)
    s,_,_=req(user,path,dict(data,message='Map from PDF'),[('plan',('sketch.pdf','application/pdf',b'%PDF-1.5\n%%EOF'))])
    check('PDF attachment path',s==302)
    s,_,_=req(user,thread,dict(csrf=token,act='delete'))
    check('delete conversation preserves garden',s==302 and 'A private garden question' not in req(user,path)[1] and counts()[1]==before[1]+1)
