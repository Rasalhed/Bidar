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
    check('chat explains one-time partner sharing', 'AI chat is optional.' in html and 'AI processing partners' in html and 'OpenAI' not in html)
    for policy in ('/terms', '/privacy'):
        text = req(user, policy)[1]
        check(policy + ' describes optional AI partner sharing', 'AI chat is optional. With your one-time permission' in text
              and 'our AI processing partners' in text and 'OpenAI' not in text)
    token = csrf(html)
    hub = req(user, '/expert-advice')[1]
    check('expert hub includes the AI composer between booking and guides',
          0 < hub.find('Book an Expert') < hub.find('id="ea-question"') < hub.find('id="guides"'))
    draft = dict(csrf=token, act='prepare', question='Private draft <seedling>')
    check('draft handoff requires CSRF', req(user, path, dict(draft, csrf='bad'))[0] == 400)
    s, _, hd = req(user, path, draft)
    start = path + '?start=1'
    check('draft opens in private chat without question in URL', s == 302 and hd.get('Location') == start)
    prepared = req(user, start)[1]
    check('draft is escaped, editable, and consumed once',
          'Private draft &lt;seedling&gt;</textarea>' in prepared and 'Private draft' not in req(user, start)[1])
    data = dict(csrf=token, act='send', message='A private garden question <script>test</script>', seq='0')
    check('CSRF enforced on chat', req(user, path, dict(data, csrf='bad'))[0] == 400)
    check('explicit consent required', req(user, path, data)[0] == 200)
    check('a legacy one-shot checkbox grants no ongoing permission', req(user,path,dict(data,consent='1'))[0]==200)
    bad = [('plan', ('plan.png', 'image/png', b'not an image'))]
    check('mislabelled drawing rejected', req(user,path,data,bad)[0]==200)
    s,_,headers = req(user,path,dict(data,chat_terms='1'))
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
    check('one-time choice applies across conversations', 'name="chat_terms"' not in html and 'name="chat_terms"' not in req(user,path)[1])
    check('chat permission is private to the account', 'name="chat_terms"' in req(other,path)[1])
    setting=dict(csrf=token,act='chat_terms')
    check('withdraw chat permission in account',req(user,'/account',setting)[0]==302)
    check('voice respects withdrawal even from a stale form',req(user,path,dict(data,act='voice',chat_terms='1'),clip)[0]==422)
    check('enable permission for voice and messages',req(user,'/account',dict(setting,chat_terms='1'))[0]==302)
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

    import lib, urllib.parse, urllib.request
    follow = dict(data, seq=2, message='What next? <seedling>', inline=1)
    request = urllib.request.Request(lib.BASE+thread, data=urllib.parse.urlencode(follow).encode(), headers={'X-Bidar':'form'})
    with user.open(request) as response:
        result = json.load(response)
    check('inline chat returns the updated conversation, escaped, with a fresh sequence',
          result['location'] == thread+'#reply' and 'What next? &lt;seedling&gt;' in result['chat']
          and 'A private garden question' in result['chat'] and 'name="seq" value="3"' in result['chat'])
    s,_,_=req(user,thread,dict(csrf=token,act='delete'))
    check('delete conversation preserves garden',s==302 and 'A private garden question' not in req(user,path)[1] and counts()[1]==before[1]+1)

    # A synthetic map section, supplied twice, produces one private preview without an AI call.
    import base64, zlib, io, zipfile
    path = '/garden/import'
    check('farm files require sign-in', req(client(), path)[0]==302)
    text = ['DEMO / BIDAR PLANT MAP PART 01 OF 01','Trial','1 individual plant','A1','PL-1','CELL',
            'PLANT LABEL / ID, NAME, RECORDED AGE','QTY','A1','PL-1   Orange   1y','1']
    stream = base64.a85encode(zlib.compress(' '.join(f'({t}) Tj' for t in text).encode()))+b'~>'
    pdf = (b'%%PDF-1.7\n1 0 obj\n<</Filter[/ASCII85Decode/FlateDecode]/Length %d>>\nstream\n'%len(stream)
           +stream+b'\nendstream\nendobj\n%%EOF')
    archive = io.BytesIO()
    with zipfile.ZipFile(archive,'w',zipfile.ZIP_DEFLATED) as z: z.writestr('section.pdf',pdf)
    docs = [('files[]',('plan.pdf','application/pdf',pdf)),('files[]',('maps.zip','application/zip',archive.getvalue()))]
    base = counts()
    s,_,hd = req(user,path,dict(csrf=token,act='preview'),docs)
    check('PDF and ZIP share a preview',s==302 and hd.get('Location')==path+'?review=1')
    _,html,_ = req(user,path+'?review=1')
    check('deduplicated preview and no write',html.count('PL-1')==1 and '1 year' in html and counts()==base)
    check('another member cannot read this draft','PL-1' not in req(other,path+'?review=1')[1])

    # This member has a map and an outstanding import preview in the disposable site.
    delete = '/garden/delete'
    check('delete garden requires sign-in',req(client(),delete)[0]==302)
    check('delete is available from the map and import',all('href="'+delete+'"' in req(user,p)[1] for p in ('/garden/layout',path)))
    s,html,hd = req(user,delete)
    check('review is private and read-only',s==200 and 'no-store' in hd.get('Cache-Control','') and counts()==base)
    form = dict(act='delete_garden',confirm='1',token=re.search(r'name="token" value="([a-f0-9]+)"',html)[1])
    check('missing CSRF rejected',req(user,delete,form)[0]==400 and counts()==base)
    s,_,hd = req(user,delete,dict(form,csrf=csrf(html)))
    check('confirmed deletion opens fresh import',s==302 and hd.get('Location')==path and counts()==[0,0,0,0])
    check('cleared garden has no pending upload','PL-1' not in req(user,path+'?review=1')[1])
    check('fresh upload allowed',req(user,path,dict(csrf=token,act='preview'),docs)[0]==302 and 'PL-1' in req(user,path+'?review=1')[1])
