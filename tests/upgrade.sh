#!/bin/bash
# Upgrade a filled database from an earlier release to this one, the way the live site does it: old code, then new code, same data.
set -euo pipefail
old=$1; here=$PWD; work=$(mktemp -d)
[[ ${GITHUB_ACTIONS:-} == true && ! -e bidar-config.php ]]
case "$UPGRADE_IMAGE" in
    mariadb:*) client=mariadb ;;
    mysql:*) client=mysql ;;
    *) exit 1 ;;
esac
# Only the disposable CI container receives the random administrator credential.
export MYSQL_ROOT_PASSWORD=$(openssl rand -hex 24) MYSQL_PASSWORD=$(openssl rand -hex 24)
container=$(docker run -d --rm -p 127.0.0.1:3306:3306 -e MYSQL_DATABASE=bidar -e MYSQL_USER=bidar \
    -e MYSQL_PASSWORD -e MYSQL_ROOT_PASSWORD -e MYSQL_ROOT_HOST=localhost "$UPGRADE_IMAGE")
unset MYSQL_ROOT_PASSWORD
trap 'docker stop "$container" >/dev/null' EXIT
admin() { docker exec -i "$container" sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec "$1" -uroot' sh "$client"; }
git archive "$old" app public tests | tar -x -C "$work"
cat > "$work/bidar-config.php" <<'P'
<?php
return ['db_driver'=>'mysql','db_host'=>'127.0.0.1','db_name'=>'bidar','db_user'=>'bidar','db_pass'=>getenv('MYSQL_PASSWORD'),'base_url'=>'http://127.0.0.1:8099','install_key'=>'local-test-key-123456','debug'=>true,'ai_mock'=>true,
 'mail_from'=>'notifications@example.com','mail_transport'=>static fn($to,$s,$body,$h,$e)=>file_put_contents('/tmp/mail.jsonl',json_encode([$to,$body])."\n",FILE_APPEND)!==false];
P
for i in $(seq 60); do php -r 'new PDO("mysql:host=127.0.0.1;dbname=bidar","bidar",getenv("MYSQL_PASSWORD"));' 2>/dev/null && break; sleep 1; done
php -r '$d=new PDO("mysql:host=127.0.0.1;dbname=bidar","bidar",getenv("MYSQL_PASSWORD")); foreach($d->query("select version(), @@sql_mode, @@collation_database")->fetch(3) as $x) echo $x,"\n";'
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
    if i==0:
        s,h,_=req(c,'/sell')
        s,_,hd=req(c,'/sell',dict(csrf=csrf(h),category='plants',title='Legacy lime saplings',
                                description='Healthy saplings in Barka.',wilayat='barka',unit='tree',price='3'))
        assert s==302 and hd['Location'].startswith('/market/')
print('old version filled')
P
stop
cp "$work/bidar-config.php" bidar-config.php
# Leave the original populated v5 database intact for the full HTTP upgrade below.
mkdir "$work/failed"
git archive c26840a6e5cc384ef5403a588c264f8da3116d96 app | tar -x -C "$work/failed"
cp "$work/bidar-config.php" "$work/failed/"
admin <<'SQL'
CREATE DATABASE bidar_partial;
GRANT SELECT,INSERT,UPDATE,DELETE,CREATE,INDEX ON bidar_partial.* TO 'bidar'@'%';
SQL
partial() { php tests/upgrade_partial.php "$@" ; }
partial reproduce "$work/failed"
partial denied
# Stage only one column, with an existing value the repair must keep.
admin <<'SQL'
USE bidar_partial;
ALTER TABLE garden_plants ADD COLUMN age_band VARCHAR(12) NOT NULL DEFAULT '';
UPDATE garden_plants SET age_band='mid';
SQL
partial half
if [[ $client == mariadb ]]; then
    { echo 'USE bidar_partial;'; cat ops/schema6-mariadb.sql ops/schema6-mariadb.sql; } | admin
else
    partial sql | admin
fi
# Force both workers past the initial version check before either can migrate.
partial visit "$work" first & first=$!
partial visit "$work" second & second=$!
wait "$first"; wait "$second"
partial verify
serve "$here"
python3 -B - "$here" <<'P'
import sys; sys.path.insert(0, sys.argv[1] + '/tests')
from lib import *
g=client()
for p in ['/','/about','/crops','/crops/date','/library','/questions','/questions/1','/market','/groups','/experts','/heal','/login','/signup','/care','/search?s=lime','/ask/similar?s=palm']:
    s,h,_=req(g,p); check('visitor '+p, s==200, (s, re.sub(r'<[^>]+>',' ',h)[-900:]))
c=client(); s,h,_=req(c,'/login'); s,_,_=req(c,'/login',{'csrf':csrf(h),'id':'a@example.com','password':'a-long-password-1'}); check('member can log in',s==302)
for p in ['/','/garden','/garden/plants','/garden/plant/1','/garden/tasks','/garden/zones','/garden/lab','/garden/plan','/garden/layout','/garden/forecast','/heal','/ask','/seller/apply','/account','/notifications','/my-crops','/my-listings','/quotes','/search?s=date']:
    s,h,_=req(c,p); check('member '+p, s==200, (s, re.sub(r'<[^>]+>',' ',h)[-900:]))
s,_,hd=req(c,'/sell')
check('existing member needs approval for new listings', s==302 and hd.get('Location')=='/seller/apply')
s,h,_=req(g,'/market')
check('existing listing remains public after upgrade', s==200 and 'Legacy lime saplings' in h)
s,h,_=req(c,'/garden'); check('older plants are joined', h.count('class="plantcard"')==3, h.count('class="plantcard"'))
s,h,_=req(c,'/'); m=re.search(r'value="care"><input type="hidden" name="id" value="([^"]+)"',h); s,_,_=req(c,'/garden/do',{'csrf':csrf(h),'src':'care','id':m[1] if m else '','act':'done'}); check('task can be done',s==302 and bool(m),s)
c=login_admin()
for p in ['/admin','/admin?tab=users','/admin?tab=dashboard','/admin?tab=review','/heal/expert']:
    s,h,_=req(c,p); check('admin '+p, s==200, s)
done()
P
stop
