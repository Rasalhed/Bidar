import re
from lib import req, csrf, check, client

def run_garden_checks(u, v, db):
    guest = client()
    req(guest, '/lang/en')
    paths = ['', '/', '/profile', '/plants', '/tasks', '/watering', '/pruning', '/nutrition',
             '/sheet?language=bn', '/plan', '/lab', '/forecast', '/layout', '/zones']
    for suffix in paths:
        path = '/garden' + suffix
        for body in [None, {'act':'profile','name':'Guest'}]:
            s, h, hd = req(guest, path, body)
            check('garden guest gate '+('GET ' if body is None else 'POST ')+path,
                  s == 302 and hd.get('Location') == '/login' and not h
                  and 'no-store' in hd.get('Cache-Control', ''), s)
    member = client()
    req(member, '/lang/en')
    req(member, '/garden/plan')
    _, login, _ = req(member, '/login')
    s, _, hd = req(member,'/login',{'id':'s4@example.com','password':'a-long-password-1','csrf':csrf(login)})
    check('login returns member to requested garden tool',s==302 and hd.get('Location')=='/garden/plan')
    s, h, _ = req(member, '/garden/plan')
    check('member can open requested tool',s==200 and 'Seasonal and annual programmes' in h)
    req(member,'/logout',{'csrf':csrf(h)})
    s, _, hd = req(member, '/garden')
    check('logout closes garden access',s==302 and hd.get('Location')=='/login')
    req(u, '/lang/en')
    req(v, '/lang/en')
    def save(c,path,fields):
        s,h,_ = req(c,path)
        if s != 200:
            check('garden form exists '+path,False,s)
            return s
        s,_,_ = req(c,path,dict(fields,csrf=csrf(h)))
        return s
    s=save(u,'/garden/profile',{'act':'profile','name':'Test private garden','location':'Mountain test','elevation':'1900','water_source':'Tap','soil':'Test pending','irrigation':'Unmapped valves','visit_schedule':'Weekly'})
    check('save garden profile',s==302,s)
    s,h,hd=req(u,'/garden/profile')
    check('garden profile persists and is not cacheable', s==200 and 'Test private garden' in h and 'no-store' in (hd.get('Cache-Control') or ''))
    s,h,_=req(v,'/garden/profile')
    check('profile private across accounts',s==200 and 'Test private garden' not in h)
    s=save(u,'/garden/plants',{'act':'plant','plant_ref':'TEST-P1','name_en':'Pomegranate','name_ar':'رمان','name_bn':'ডালিম','qty':'7','age':'9 years','crop':'pomegranate','irrigation_group':'Zone 1'})
    check('save inventory',s==302,s)
    s,h,_=req(u,'/garden/plants')
    check('inventory persists and three plant names visible',s==200 and 'TEST-P1' in h and 'ডালিম' in h and 'رمان' in h)
    plant=db.execute("select id from garden_plants where plant_ref='TEST-P1'").fetchone()
    check('plant stored in DB',plant is not None)
    if plant:
        s=save(v,'/garden/plants',{'act':'delete_plant','id':plant[0]})
        check('foreign plant cannot be deleted',db.execute("select id from garden_plants where id=?",(plant[0],)).fetchone() is not None)
        s,h,_=req(v,'/garden/plants?edit='+str(plant[0]))
        check('foreign plant cannot be read via edit',s==200 and 'TEST-P1' not in h)
    s=save(u,'/garden/watering',{'act':'observation','observed_date':'2026-01-01','rain':'yes','moisture':'standing','notes':'Test standing water'})
    check('save rain and moisture observation',s==302,s)
    s,h,_=req(u,'/garden/watering')
    check('standing water review notice',s==200 and 'pause irrigation' in h and 'Test standing water' in h)
    s=save(u,'/garden/tasks',{'act':'task','category':'watering','template_key':'inspect_water','plant_ref':'TEST-P1','due_date':'2027-01-04','notes':'Owner check only'})
    check('save multilingual planning task',s==302,s)
    s,h,_=req(u,'/garden/tasks')
    check('task calendar contains saved check',s==200 and 'Check root-zone moisture' in h and 'Owner check only' in h)
    s,h,_=req(u,'/garden/sheet?from=2027-01-01&to=2027-01-07&language=bn')
    check('Bengali sheet has task and plant name',s==200 and 'মালির কাজের তালিকা' in h and 'ডালিম' in h and 'শিকড়ের এলাকার আর্দ্রতা' in h)
    s,h,_=req(u,'/garden/sheet?from=2027-01-01&to=2027-01-07&language=ar')
    check('Arabic sheet has task',s==200 and 'ورقة مهام عامل الحديقة' in h and 'افحص رطوبة منطقة الجذور' in h)
    s,h,_=req(v,'/garden/sheet?from=2027-01-01&to=2027-01-07&language=en')
    check('foreign task sheet private',s==200 and 'Owner check only' not in h and 'TEST-P1' not in h)
    task=db.execute("select id from garden_tasks where title='Check root-zone moisture, recent rain and irrigation outlets'").fetchone()
    check('task stored',task is not None)
    if task:
        s=save(v,'/garden/tasks',{'act':'complete_task','id':task[0]})
        check('foreign task cannot be completed',db.execute("select completed_at from garden_tasks where id=?",(task[0],)).fetchone()[0]==0)
        s=save(u,'/garden/tasks',{'act':'complete_task','id':task[0]})
        check('task completion saved',db.execute("select completed_at from garden_tasks where id=?",(task[0],)).fetchone()[0]>0)
        s=save(u,'/garden/tasks',{'act':'reopen_task','id':task[0]})
        check('task reopened',db.execute("select completed_at from garden_tasks where id=?",(task[0],)).fetchone()[0]==0)
        s,_,_=req(u,'/garden/tasks',{'act':'delete_task','id':task[0]})
        check('garden mutations require CSRF',s==400,s)
    s=save(u,'/garden/tasks',{'act':'task','category':'watering','template_key':'inspect_water','due_date':'2027-02-30'})
    check('invalid task date rejected',s==302 and db.execute("select count(*) from garden_tasks where due_date='2027-02-30'").fetchone()[0]==0)
    s,h,_=req(u,'/garden')
    check('garden overview shows inventory and tasks',s==200 and 'Plants recorded' in h and '>7<' in h)
    s,h,_=req(guest,'/menu')
    check('guest garden menu only offers sign-in',s==200 and 'Sign in to manage your garden' in h and '/garden/watering' not in h)
    s, h, _ = req(u, '/menu')
    check('member garden menu shows private tools',s==200 and '/garden/watering' in h)
