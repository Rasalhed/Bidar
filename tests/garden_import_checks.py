import json
from lib import client, req, csrf, check

def check_imports(owner, other, db, uid):
    path='/garden/data'
    def page(who=owner, suffix=''):
        status, html, headers=req(who,path+suffix)
        assert status==200 and 'no-store' in headers['Cache-Control'],(status,html[:250])
        return html
    def post(act, who=owner, **fields):
        status,html,h=req(who,path,dict(fields,act=act,csrf=csrf(page(who))))
        assert status==302,(status,html[:250])
        return h['Location']
    def preview(rows,mode='json',**kw):
        loc=post('preview',source_label='Test visit',mode=mode,records=json.dumps(rows) if mode=='json' else rows,**kw)
        assert 'review=' in loc,(loc,page()[:300])
        return int(loc.split('review=')[1])
    def apply(job, indices,who=owner,**fields):
        post('apply',who,id=job,approve=1,**{'take[]':indices},**fields)
    def export(who=owner):
        s,body,h=req(who,'/garden/export')
        assert s==200 and 'no-store' in h['Cache-Control']
        return json.loads(body)
    check('register and download private',all(req(client(),p)[0]==302 for p in [path,'/garden/export']))
    check('import CSRF enforced',req(owner,path,{'act':'preview'})[0]==400)
    raw='kind,ref,name_en,position,qty,name\nposition,B1,,,,Bed\nplant,PRIVATE-47A,Lime,B1,1,\nplant,PRIVATE-47B,Mint,B1,1,\noutlet,T1,,B1,,'
    job=preview(raw,'csv')
    check('preview changes nothing','PRIVATE-47A' in page(suffix='?review='+str(job)) and 'PRIVATE-47A' not in str(export()))
    apply(job,[0,1,2,3],other)
    check('private preview blocked','PRIVATE-47A' not in page(other,'?review='+str(job)) and 'PRIVATE-47A' not in str(export()) and db.execute('select state from garden_imports where id=?',(job,)).fetchone()[0]=='pending')
    apply(job,[0,1,2,3])
    apply(job,[0,1,2,3])
    apply(preview(raw,'csv'),[0,1,2,3])
    rows=export()
    check('shared positions count once',len([r for r in rows if r.get('position')=='B1'])==3 and sum(r.get('qty',0) for r in rows if r.get('position')=='B1')==2)
    check('replay safe',db.execute('select count(*) from garden_revisions where user_id=?',(uid,)).fetchone()[0]==4)
    check('registered on map','PRIVATE-47B' in req(owner,'/garden/layout')[1])
    check('records isolated','PRIVATE-47A' not in str(export(other)))
    a=preview([dict(kind='plant',ref='PRIVATE-47A',qty=9)])
    b=preview([dict(kind='plant',ref='PRIVATE-47A',qty=3)])
    apply(b,[0])
    apply(a,[0])
    check('stale approval rejected',next(r for r in export() if r['ref']=='PRIVATE-47A')['qty']==3)
    job=preview([dict(kind='batch',ref='veg',name='Bean',season='spring'),dict(kind='occupancy',ref='use',batch='veg',position='missing')])
    apply(job,[0,1])
    check('broken relationships roll back','veg' not in [r['ref'] for r in export()])
    apply(job,[0,1],**{'edit[1]':json.dumps(dict(kind='occupancy',ref='use',batch='veg',position='B1'))})
    check('seasonal use separate',any(r['kind']=='occupancy' and r['batch']=='veg' for r in export()))
    check('AI consent required','review=' not in post('preview',mode='ai',source_label='visit',records='a lime'))
    job=preview('a lime','ai',consent='1')
    check('existing AI preview with no automatic writes','DEMO-1' in page(suffix='?review='+str(job)) and 'DEMO-1' not in str(export()))
    check('manual site form', 'fields[elevation_m]' in page(suffix='?type=site'))
    loc=post('single',source_label='Visit',**{'fields[kind]':'site','fields[ref]':'N1','fields[name]':'=1+1','fields[elevation_m]':'0'})
    apply(int(loc.split('review=')[1]),[0])
    check('CSV neutralises formulas',"'=1+1" in req(owner,'/garden/export?format=csv')[1])
    check('elevation zero distinct from missing',next(r for r in export() if r['ref']=='N1')['elevation_m']==0)
    post('discard',id=job)
    check('discarded preview unavailable','DEMO-1' not in page(suffix='?review='+str(job)))
