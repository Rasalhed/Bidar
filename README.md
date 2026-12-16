# Bidar · بيدار — Release 1 (trial version)

Arabic-first (English second) farming-community website for Oman: Q&A forum with photo posts, free classified listings, knowledge guides and expert profiles.
Owner: Future Foods LLC (CR 1315594). Built from the Bidar strategy and the 14-screen prototype.

**Stack:** plain PHP 8.1+ and MySQL/MariaDB (SQLite for local testing). No framework, no Composer, no build step — it runs on ordinary cPanel hosting such as Krystal. It is an installable web app (PWA); no App Store / Google Play.

## What Release 1 contains
| Area | What it does |
|---|---|
| Accounts | Sign-up (name, email, mobile, wilayat, role), login by email or mobile, password reset by email, delete-my-account |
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
python3 tests/stage2.py; python3 tests/stage3.py; python3 tests/stage4.py   # Daleeluk, Heal/community/orders, admin/search
```
Then open http://127.0.0.1:8099/install?key=local-test-key-123456

## Deploy on Krystal through GitHub (cPanel Git Version Control)
1. **GitHub:** create an empty **private** repository (e.g. `bidar`). Push this folder to it (commands below).
2. **Krystal cPanel → MySQL Databases:** create a database and a user, give the user ALL privileges. Note the three names and the password.
3. **cPanel → MultiPHP Manager:** set PHP **8.2 or 8.3** for the domain. **MultiPHP INI Editor:** `upload_max_filesize = 8M`, `post_max_size = 40M`, `max_file_uploads = 20`. Make sure `pdo_mysql`, `gd`, `mbstring` are enabled (Select PHP Version → Extensions).
4. **The domain:** use a domain or subdomain whose document root is its own folder (e.g. `public_html` of the main domain, or a subdomain such as `beta.yourdomain.com`). Do not install into a sub-folder of another site.
5. **Config file (outside the web folder):** in cPanel File Manager, go to your home folder (`/home/CPANELUSER/`, one level above `public_html`), copy `config.sample.php` there as **`bidar-config.php`** and fill in the database details, `base_url` (https://…), `mail_from`, `contact_email` and a long random `install_key`.
6. **Connect GitHub:** cPanel → *SSH Access → Manage SSH Keys → Generate* a key and **Authorize** it. View the **public** key and add it in GitHub → repository → *Settings → Deploy keys → Add* (read-only). In cPanel → **Git Version Control → Create → Clone**, use the SSH clone URL of the repository (`git@github.com:YOURNAME/bidar.git`).
7. **Edit `.cpanel.yml`** in the repository (two path lines: your cPanel username and the document-root folder), commit and push.
8. cPanel → Git Version Control → *Manage* → **Deploy HEAD Commit**. (After the first time: *Update from Remote*, then *Deploy HEAD Commit*.)
9. Open `https://YOURDOMAIN/install?key=YOUR_INSTALL_KEY` once: it creates the tables and asks for the first admin account (12+ character password). Then **delete the `install_key` line** from `bidar-config.php`.
10. Log in as admin → *Admin*. Turn on HTTPS (AutoSSL in cPanel) before inviting anyone.

Each later change: push to GitHub → Update from Remote → Deploy HEAD Commit. The deploy copies `app/` to `~/bidar_app` and `public/` to the document root; photos in `uploads/` and `bidar-config.php` are never overwritten.

### Push this folder to GitHub
```
cd bidar
git remote add origin git@github.com:YOURNAME/bidar.git      # or the https URL
git push -u origin main
```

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
- No automated email verification of addresses and no SMS: login is by email or mobile + password.
- Google Fonts (Almarai) are loaded from Google; self-host the font later if you want zero third-party requests.
- This is a first release built to the strategy; expect to refine wording, screens and rules after the founding-member test group.


## Daily reminders (cPanel Cron Jobs)

Care reminders, shop follow-ups and the weekly summary are sent by one script. In cPanel > Cron Jobs add, once a day:

    /usr/local/bin/php /home/<cpanel-user>/bidar_app/bin/cron.php

## AI helper

Photo diagnosis, lab-report reading, Ask-AI and Translate need `ai_key` in `~/bidar-config.php` (Anthropic API key). Without it these buttons are hidden and photos go to the experts' review queue instead. AI never gives pesticide doses or fertiliser amounts (enforced in the prompt and by a scrubber).
