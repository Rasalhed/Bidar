#!/bin/bash
set -euo pipefail
runner=$PWD/ops/krystal-release
web_rules=$PWD/public/.htaccess
export HOME=$(mktemp -d)
trap 'rm -rf "$HOME"' EXIT
cd "$HOME"
mkdir -p src/app src/bin src/public/uploads bidar-ops repositories
cd src
git init -q -b main
git config user.name test
git config user.email test@example.invalid
echo '<?php echo 1;' > app/bootstrap.php
cp app/bootstrap.php bin/cron.php
cp app/bootstrap.php public/index.php
echo unsafe > public/.htaccess
echo unsafe > public/uploads/photo
git add . && git commit -qm first
first=$(git rev-parse HEAD)
cd ..
git clone -q src repositories/Bidar
cp -r src/app bidar_app
cp -r src/bin bidar_app/bin
cp -r src/public public_html
cp "$web_rules" public_html/.htaccess
echo keep > public_html/uploads/photo
echo keep > bidar-config.php
echo keep > bidar-db.php
echo keep > public_html/unmanaged
echo "$first" > bidar-deployed.txt
echo '<?php echo 2;' > src/public/index.php
echo '<?php' > src/app/new.php
git -C src add . && git -C src commit -qm second
second=$(git -C src rev-parse HEAD)
release() { SSH_ORIGINAL_COMMAND="$*" bash "$runner"; }
if release deploy "$first"; then exit 1; fi
if release shell "$second"; then exit 1; fi
sed '/Require all denied/d' "$web_rules" > public_html/.htaccess
if release check "$second"; then exit 1; fi
cp "$web_rules" public_html/.htaccess
release check "$second"
grep -q 'echo 1' public_html/index.php
release deploy "$second"
cmp src/public/index.php public_html/index.php
release deploy "$second"
release rollback "$second"
grep -q 'echo 1' public_html/index.php
[[ ! -f bidar_app/new.php && $(cat bidar-deployed.txt) == "$first" ]]
cmp "$web_rules" public_html/.htaccess
for item in public_html/uploads/photo bidar-config.php bidar-db.php public_html/unmanaged; do grep -qx keep "$item"; done
echo local > bidar_app/new.php
if release deploy "$second"; then exit 1; fi
grep -qx local bidar_app/new.php
# Force an error after a real write and exercise the recovery trap.
rm bidar_app/new.php
sed '/^apply "\$next" ||/a exit 1' "$runner" > fault
if SSH_ORIGINAL_COMMAND="deploy $second" bash fault; then exit 1; fi
grep -q 'echo 1' public_html/index.php
[[ ! -e bidar_app/new.php && ! -e bidar-ops/pending && $(cat bidar-deployed.txt) == "$first" ]]
grep -q 'original files restored' bidar-ops/history
