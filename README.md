# Bidar · بيدار — Release 1 (trial version)

Arabic-first (English second) farming-community website for Oman: Q&A forum with photo posts, free classified listings, knowledge guides and expert profiles.
Owner: Future Foods LLC (CR 1315594). Built from the Bidar strategy and the 14-screen prototype.

**Interface:** five phone tabs (Today, My plants, Diagnose, Community, Market); visitors get Daleeluk in place of My plants. See [the interface guide](docs/interface.md) before changing a screen.

**Stack:** plain PHP 8.1+ and MySQL/MariaDB (SQLite for local testing). No framework, no Composer, no build step — it runs on ordinary cPanel hosting such as Krystal. It is an installable web app (PWA); no App Store / Google Play.

## What Release 1 contains
| Area | What it does |
|---|---|
| Accounts | Sign-up with email verification (name, email, mobile, wilayat, role), login by email or mobile, password reset by email, delete-my-account |
| Questions | Ask with up to 4 photos, answer with up to 2 photos, search/filter by crop and wilayat, report button |
| Market | Free listings (plants, products, supplies, pesticides & fertilisers), up to 5 photos, WhatsApp/phone shown **only to logged-in members** |
| Chemicals rule | Pesticide/fertiliser listings only from admin-verified sellers, must show the Ministry registration number, and wait for admin approval |
| Guides | Written in the admin area (Arabic + English), topics, author = expert |
| Experts | Admin sets "Certified expert" / "Field master"; badge, profile page, answers shown first |
| Admin | Reports, pending chemical listings, users (verify experts/sellers, ban), guides, hide/show content |
| Languages | Arabic default (RTL), English full; switch any time |
| Safety | Password hashing, CSRF tokens, prepared SQL statements, output escaping, login throttling, photo re-encoding (removes GPS/EXIF), no script execution in uploads, security headers |

**Not in Release 1 (by decision):** Ask-AI, Bidar Order, Care Programme, weather alerts, payments/commission, in-app messaging, calls/video, auto-translation.

## Try it on your computer (optional)
```
cp tests/ci-config.php bidar-config.php
php -S 127.0.0.1:8099 -t public tests/router.php
python3 -I tests/smoke.py        # base end-to-end checks
python3 tests/stage2.py; python3 tests/stage3.py; python3 tests/stage4.py   # Daleeluk, Heal/community/orders, admin/search, rebuilt journeys
```
Then open http://127.0.0.1:8099/install?key=local-test-key-123456

## Deploy on Krystal

For thebidar.com use the [Krystal release procedure](docs/krystal-releases.md). GitHub Actions deploys a successful push to main. The cPanel Deploy HEAD action is disabled. The site is public. Preserve the rewrite and private-file access rules in the live `.htaccess`.

On a fresh installation, create a MySQL database and user. Select PHP 8.2 or 8.3 with pdo_mysql, gd, mbstring, curl and sodium. Allow 8 MB per upload, 40 MB per request and 20 files. Place the private `bidar-config.php` one level above the document root, alongside `bidar_app/`. Use the sample for database details, HTTPS base URL, mail settings and a random installation key. Open `/install?key=YOUR_INSTALL_KEY` over HTTPS, create the first Bidar admin and remove the installation key from the private configuration.

## Email verification

New members enter the six-digit code in the same browser within 15 minutes. A code allows five attempts. A resend is available after one minute and replaces the old code in that browser. Bidar creates the account only after verification. Existing members keep their logins.

Set a working domain mailbox in the private `mail_from` setting. Signups, password resets, reply and marketplace alerts and weekly summaries use the same sender. The test configuration captures messages in `data/mail.jsonl` on the test machine. Never use the test configuration on a public server.

## Running the trial
- **Verify an expert:** Admin → Users → search → set *Expert level* → Save. Then they can fill their profile in *My account*.
- **Verify a licensed shop:** check CR and shop permit, then Admin → Users → tick *Verified licensed seller* (and shop name). Their pesticide/fertiliser listings still wait in *Admin → Pending listings* until you approve them one by one.
- **Guides:** Admin → Guides. Write them with certified experts; never put doses.
- **Reports:** Admin → Reports → *Hide* or *Dismiss*.

## Before real members join — checklist
- [ ] Lawyer reviews the Terms and Privacy texts (`app/lang/*.php`: `terms_body`, `privacy_body`) and the sandbox wording.
- [ ] Native Arabic reader checks all Arabic text (`app/lang/ar.php`).
- [ ] HTTPS on; `debug` is `false`; `install_key` removed.
- [ ] Decide where data is hosted (Krystal data-centre location) against the data-protection rule for member data; update the Privacy text accordingly.
- [ ] Send a test password-reset email (cPanel mail; add SPF/DKIM for the sending domain).
- [ ] Check cPanel backups include the database and `uploads/`.
- [ ] Seed content: 15–20 real questions/answers and the first guides from the founding experts.

## Honest limits
- Tested here on PHP 8.3 with SQLite (37 end-to-end checks pass). The MySQL path uses the same portable SQL but **was not run against a live MySQL server**; the installer in step 9 will show any problem immediately.
- Signup verifies email addresses only. Members can log in with an email address or mobile number and a password.
- The Almarai font is served from Bidar's own site (licence: docs/almarai-font-licence.txt). Pages make no third-party requests.
- This is a first release built to the strategy; expect to refine wording, screens and rules after the founding-member test group.


## Daily reminders (cPanel Cron Jobs)

Care reminders, shop follow-ups and the weekly summary are sent by one script. In cPanel > Cron Jobs add, once a day:

    cd /home/<cpanel-user>/bidar_app/bin && /usr/local/bin/php cron.php

## AI helper

Photo diagnosis, lab-report reading, Ask-AI and Translate need `ai_key` in `~/bidar-config.php` (Anthropic API key). Without it these buttons are hidden and photos go to the experts' review queue instead. AI never gives pesticide doses or fertiliser amounts (enforced in the prompt and by a scrubber).
