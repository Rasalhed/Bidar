#!/bin/bash
# Upgrade a filled database from an earlier release to this one, the way the live site does it: old code, then new code, same data.
set -euo pipefail
old=$1; here=$PWD; work=$(mktemp -d)
git archive "$old" app public tests | tar -x -C "$work"
cat > "$work/bidar-config.php" <<'P'
<?php
return ['db_driver'=>'mysql','db_host'=>'127.0.0.1','db_name'=>'bidar','db_user'=>'bidar','db_pass'=>'ephemeral-ci-only','base_url'=>'http://127.0.0.1:8099','install_key'=>'local-test-key-123456','debug'=>true,'ai_mock'=>true,
 'mail_from'=>'notifications@example.com','mail_transport'=>static fn($to,$s,$body,$h,$e)=>file_put_contents('/tmp/mail.jsonl',json_encode([$to,$body])."\n",FILE_APPEND)!==false];
P
for i in $(seq 60); do php -r 'new PDO("mysql:host=127.0.0.1;dbname=bidar","bidar","ephemeral-ci-only");' 2>/dev/null && break; sleep 1; done
php -r '$d=new PDO("mysql:host=127.0.0.1;dbname=bidar","bidar","ephemeral-ci-only"); foreach($d->query("select version(), @@sql_mode, @@collation_database")->fetch(3) as $x) echo $x,"\n";'
serve() { (cd "$1" && exec php -S 127.0.0.1:8099 -t public tests/router.php >/tmp/server.log 2>&1) & sleep 2; }
stop() { pkill -f 127.0.0.1:8099 || true; sleep 1; }
serve "$work"
python3 -B - "$here" <<'P'
import sys; sys.path.insert(0, sys.argv[1] + '/tests')
from lib import *
import json
K='local-test-key-123456'
a=client(); s,h,_=req(a,'/install?key='+K); s,h,_=req(a,'/install?key='+K,{'csrf':csrf(h),'key':K,'name':'Admin','email':'admin@example.com','phone':'99112233','password':'a-very-long-admin-pass'}); assert s==302,(s,h[:400])
c=client()
for i,(e,crops) in enumerate([('a@example.com',['date','mango']),('b@example.com',['lemon'])]):
    c=client(); s,h,_=req(c,'/signup'); s,_,_=req(c,'/signup',{'csrf':csrf(h),'name':'سالم','email':e,'phone':'9900000%d'%i,'wilayat':'barka','kind':'farmer','password':'a-long-password-1','terms':'1'}); assert s==302
    code=[re.search(r'^(\d{6})$',json.loads(l)[1],re.M)[1] for l in open('/tmp/mail.jsonl') if json.loads(l)[0]==e][-1]
    s,h,_=req(c,'/verify-email'); s,_,_=req(c,'/verify-email',{'csrf':csrf(h),'code':code}); assert s==302
    s,h,_=req(c,'/my-crops'); req(c,'/my-crops',{'csrf':csrf(h),'crops[]':crops})
    s,h,_=req(c,'/care'); req(c,'/care',{'csrf':csrf(h),'act':'add','crop':'date','qty':'12','age':'old','irrigation':'flood','water':'falaj'})
    s,h,_=req(c,'/garden/plants'); req(c,'/garden/plants',{'csrf':csrf(h),'act':'plant','plant_ref':'P1','name_ar':'ليمون','qty':'2','crop':'lemon'})
    s,h,_=req(c,'/ask'); s,_,hd=req(c,'/ask',{'csrf':csrf(h),'crop':'date','title':'سؤال عن النخيل','body':'السعف يصفرّ منذ أسبوع تقريباً.'}); assert s==302
print('old version filled')
P
stop; cp "$work/bidar-config.php" bidar-config.php; serve "$here"
python3 -B - "$here" <<'P'
import sys; sys.path.insert(0, sys.argv[1] + '/tests')
from lib import *
g=client()
for p in ['/','/about','/crops','/crops/date','/library','/questions','/questions/1','/market','/groups','/experts','/heal','/login','/signup','/care','/search?s=lime','/ask/similar?s=palm']:
    s,h,_=req(g,p); check('visitor '+p, s==200, (s, re.sub(r'<[^>]+>',' ',h)[-900:]))
c=client(); s,h,_=req(c,'/login'); s,_,_=req(c,'/login',{'csrf':csrf(h),'id':'a@example.com','password':'a-long-password-1'}); check('member can log in',s==302)
for p in ['/','/garden','/garden/plants','/garden/plant/1','/garden/tasks','/garden/zones','/garden/lab','/garden/plan','/garden/layout','/garden/forecast','/heal','/ask','/sell','/account','/notifications','/my-crops','/my-listings','/quotes','/search?s=date']:
    s,h,_=req(c,p); check('member '+p, s==200, (s, re.sub(r'<[^>]+>',' ',h)[-900:]))
s,h,_=req(c,'/garden'); check('older plants are joined', h.count('class="plantcard"')==3, h.count('class="plantcard"'))
s,h,_=req(c,'/'); m=re.search(r'value="care"><input type="hidden" name="id" value="([^"]+)"',h); s,_,_=req(c,'/garden/do',{'csrf':csrf(h),'src':'care','id':m[1] if m else '','act':'done'}); check('task can be done',s==302 and bool(m),s)
c=login_admin()
for p in ['/admin','/admin?tab=users','/admin?tab=dashboard','/admin?tab=review','/heal/expert']:
    s,h,_=req(c,p); check('admin '+p, s==200, s)
done()
P
stop
