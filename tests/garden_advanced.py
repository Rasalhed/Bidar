"""Owner workflows on the disposable CI garden. No network providers or physical hardware."""
import datetime as dt
import json, re, time
from lib import req, csrf, check, client, png

def run_advanced(u, v, db):
    zone = dt.timezone(dt.timedelta(hours=4))
    now = int(time.time())
    local = dt.datetime.fromtimestamp(now, zone)
    today = local.date()
    def read(path, who=u):
        status, html, headers = req(who, '/garden/' + path)
        assert status == 200 and 'no-store' in headers['Cache-Control'], (path, status)
        return html
    def save(path, act, who=u, files=None, **kwargs):
        status, _, _ = req(who, '/garden/'+path, dict(kwargs, act=act, csrf=csrf(read(path,who))), files)
        assert status == 302, (path,act,status)
    def row(sql,*args):
        return db.execute(sql,args).fetchone()
    uid, plant = row("SELECT user_id,id FROM garden_plants WHERE plant_ref='TEST-P1'")
    for page in ['forecast','layout','zones','lab','plan']:
        check('guest blocked '+page, req(client(),'/garden/'+page)[0]==302)
        check('csrf required '+page, req(u,'/garden/'+page,{'act':'invalid'})[0]==400)
    draft = dict(plant_id=plant, months=12, start=today.isoformat(), method='ai')
    save('plan','draft',**draft)
    check('no AI call without consent', not row('SELECT id FROM garden_plans'))
    save('plan','draft',v,consent='1',**draft)
    check('foreign plant unavailable for plans', not row('SELECT id FROM garden_plans'))
    save('plan','draft',consent='1',**draft)
    plan,items,source,ev = row('SELECT id,items,source,evidence FROM garden_plans WHERE user_id=?',uid)
    check('annual programme has 12 months',len({x['day'][:7] for x in json.loads(items)})==12 and source=='simulation')
    check('explicit AI fields exclude notes and private references','Unmapped' not in ev and 'Test private' not in ev and 'TEST-P1' not in ev)
    check('AI uses existing quota',row("SELECT COUNT(*) FROM ai_log WHERE kind='garden_plan' AND user_id=?",uid)[0]==1)
    before=row('SELECT COUNT(*) FROM garden_tasks WHERE user_id=?',uid)[0]
    args={'id':plan,'include[]':['0','1']}
    save('plan','approve_plan',v,**args)
    check('other owner cannot accept a draft',row('SELECT approved_at FROM garden_plans WHERE id=?',plan)[0]==0)
    save('plan','approve_plan',**args)
    save('plan','approve_plan',**args)
    check('selected tasks created exactly once',row('SELECT COUNT(*) FROM garden_tasks WHERE user_id=?',uid)[0]==before+2)
    save('plan','draft',plant_id=plant,months=3,method='guide',start=today.isoformat())
    plan2, items = row('SELECT id,items FROM garden_plans ORDER BY id DESC LIMIT 1')
    check('season spans three months',len({x['day'][:7] for x in json.loads(items)})==3)
    save('lab','extract',consent=1,files=[('report',('lab.png','image/png',png()))])
    check('AI lab preview needs owner review','value="7.2"' in read('lab') and not row('SELECT id FROM garden_lab'))
    lab=dict(source='Private site lab',measured=today.isoformat(),verified=1,water_ec='0.6')
    save('lab','sample',soil_ph=19,**lab)
    check('invalid pH refused',not row('SELECT id FROM garden_lab'))
    save('lab','sample',soil_ph=7.4,**lab)
    lab_id=row('SELECT id FROM garden_lab')[0]
    check('lab analysis private','Private site lab' in read('lab') and 'Private site lab' not in read('lab',v))
    save('plan','approve_plan',id=plan2,**{'include[]':['0']})
    check('changed evidence blocks stale draft',row('SELECT approved_at FROM garden_plans WHERE id=?',plan2)[0]==0)
    calc=dict(id=lab_id,nutrient='N',target_g=10,pct=20,verified=1,product='Test input')
    save('lab','fertiliser',v,ceiling_g=60,**calc)
    save('lab','fertiliser',ceiling_g=49,**calc)
    check('reject foreign test and label overflow',not row('SELECT id FROM garden_calcs'))
    save('lab','fertiliser',ceiling_g=60,**calc)
    check('mass conversion',row('SELECT product_g FROM garden_calcs')[0]==50)
    grid='23.60,58.40'
    def forecast(rain=0, stale=False):
        series={str(now-now%3600+i*3600):[rain if i==0 else 0,24] for i in range(61)}
        db.execute('INSERT OR REPLACE INTO garden_forecasts VALUES (?,?,?,?)',(grid,now-(50000 if stale else 0),now,json.dumps(series)))
        db.commit()
    forecast(3)
    save('forecast','connect',lat='23.601',lon='58.402',consent=1)
    check('only rounded weather grid is retained',row('SELECT grid_key FROM garden_sites WHERE user_id=?',uid)[0]==grid)
    save('tasks','task',category='watering',title='Custom watering',due_date=today.isoformat())
    task=row("SELECT id FROM garden_tasks WHERE title='Custom watering'")[0]
    check('wet forecast suggests postponement','Approve new date' in read('forecast'))
    later=(today+dt.timedelta(days=1)).isoformat()
    shift=dict(id=task,old_day=today.isoformat(),new_day=later,issued=now)
    save('forecast','shift',v,**shift)
    check('foreign approval rejected',row('SELECT due_date FROM garden_tasks WHERE id=?',task)[0]==today.isoformat())
    save('forecast','shift',**shift)
    check('approved weather change audited',row('SELECT due_date FROM garden_tasks WHERE id=?',task)[0]==later and row('SELECT rain_mm FROM garden_shifts')[0]==3)
    params=dict(name='Valve A',area=2,depth=20,capacity=33,trigger=20,target=25,flow=100,efficiency=80,max_minutes=60)
    save('zones','zone',**params)
    check('unverified settings rejected',not row('SELECT id FROM garden_zones'))
    save('zones','zone',verified=1,**params)
    zid=row('SELECT id FROM garden_zones')[0]
    save('layout','place',plant_id=plant,zone_id=zid,x=2,y=3)
    save('layout','place',v,plant_id=plant,zone_id=zid,x=4,y=4)
    check('map links plant to a valve for just the owner',row('SELECT x,y,zone_id FROM garden_map')==(2,3,zid) and 'TEST-P1' not in read('layout',v))
    save('zones','pair',id=zid)
    paired=read('zones')
    match=re.search(r'class="garden-secret" dir="ltr">([a-f0-9]{64})',paired)
    check('pairing credential displayed once',bool(match) and match[1] not in read('zones') and match[1]!=row('SELECT secret_hash FROM garden_zones')[0])
    save('zones','sample',id=zid,vwc=15,rain_mm=0,standing='no')
    check('earlier standing water blocks run','Pause and check drainage' in read('zones'))
    save('watering','observation',observed_date=today.isoformat(),rain='none',moisture='dry')
    check('anticipated rain holds run','Rain forecast' in read('zones'))
    forecast(stale=True)
    check('stale forecast holds run','Refresh weather' in read('zones'))
    forecast()
    sample=row('SELECT id FROM garden_samples WHERE zone_id=?',zid)[0]
    check('verified deficit and runtime','50 L' in read('zones') and '30 min' in read('zones'))
    schedule=dict(id=zid,start=(local+dt.timedelta(minutes=15)).strftime('%Y-%m-%dT%H:%M'),sample_id=sample,approve='1')
    save('zones','schedule',seconds=3600,**schedule)
    check('tampered duration rejected',not row('SELECT id FROM garden_runs'))
    save('zones','schedule',seconds=1800,**schedule)
    save('zones','schedule',seconds=1800,**schedule)
    check('schedule saved once',row('SELECT COUNT(*) FROM garden_runs WHERE user_id=?',uid)[0]==1)
    check('approved irrigation on calendar','Awaiting local confirmation' in read('tasks'))
    forecast(2)
    check('on hold in calendar','On hold' in read('tasks'))
    check('new rain holds approved schedule','Held or expired' in read('zones'))
    save('zones','revoke',id=zid)
    check('revocation clears token',row('SELECT secret_hash FROM garden_zones')[0] is None)
    check('device route refuses insecure form',req(u,'/garden/device',{'action':'reading'})[0]==400)
    for lang in ['ar','en','bn']:
        assert 'garden-print' in read('sheet?language='+lang)
    req(u,'/lang/ar')
    check('all new modules render in Arabic',all('dir="rtl"' in read(t) for t in ['lab','plan','layout','zones','forecast']))
    req(u,'/lang/en')
    save('forecast','disconnect')
    check('disconnection removes personal location',not row('SELECT user_id FROM garden_sites WHERE user_id=?',uid))

    from garden_import_checks import check_imports
    check_imports(u,v,db,uid)
    # Remove only this synthetic CI account, including all of its private garden records.
    status, _, _ = req(u, '/account', dict(act='delete_account', confirm='DELETE', csrf=csrf(req(u, '/account')[1])))
    check('fixture owner deleted',status==302 and not row('SELECT id FROM users WHERE id=?',uid))
    tables=[t[0] for t in db.execute("SELECT name FROM sqlite_master WHERE type='table' AND name LIKE 'garden_%' AND name!='garden_forecasts'")]
    check('no garden records left for deleted owner',len(tables)>=13 and all(
        not row('SELECT 1 FROM '+table+' WHERE user_id=?',uid) for table in tables))
