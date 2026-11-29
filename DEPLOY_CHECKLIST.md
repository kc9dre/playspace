# Deploy checklist — beta.play-space.net on ViceTemple
Do NOT do this while driving. Do it from a computer / on Wi-Fi, with the cPanel login already saved.
Nothing here changes play-space.net (the live prototype). Beta is a separate subdomain.

## 0. Before you start
- [ ] cPanel login works: https://web1.viceshared.com:2083/ — user playspac. Use the saved Secure Vault login, never paste the password in chat.
- [ ] This build folder is on your machine: `vicetemple-build/beta/` + `vicetemple-build/sql/schema.sql`

## 1. Create the subdomain (cPanel)
- cPanel > Domains > Subdomains (or Domains > Create a New Domain)
- Subdomain: `beta` — Domain: `play-space.net` — Document Root: leave the default (usually `public_html/beta.play-space.net` or `public_html/beta`) and NOTE which one it is.
- DNS is already on ViceTemple nameservers (ns1/ns2.vicerocks.com), so a cPanel subdomain creates its DNS automatically. No Squarespace change needed.
- Wait / check: https://beta.play-space.net should load (probably a cPanel default / 403 until files are uploaded).

## 2. Create the database (cPanel)
- cPanel > MySQL Databases: create DB `playspac_psbeta`, create user `playspac_psbeta` with a strong password (save it in Secure Vault, not in chat), add user to DB with ALL PRIVILEGES.
- cPanel > phpMyAdmin > select `playspac_psbeta` > Import > choose `sql/schema.sql` > Go. Confirm all 13 tables exist.

## 3. Upload the app (FTP — use the `muse` FTP account, NOT the cPanel login)
- FTP to the server, go to the beta subdomain document root from step 1.
- Upload the CONTENTS of `beta/` into that root — i.e. `index.php`, `feed.php`, `verify.php`, `lib/`, `auth/`, `admin/`, `assets/`, `private/`, `uploads/`, `.htaccess` — not a folder called `beta` inside it.
- Upload `config.php.example` as well for reference, but DO NOT upload a real `config.php` from your machine.

## 4. Configure on the server (cPanel > File Manager, edit in place)
- In the beta doc root, rename/copy `config.php.example` to `config.php` (or edit the placeholder `config.php` already there) and fill ONLY: db_name `playspac_psbeta`, db_user `playspac_psbeta`, db_pass (from step 2), site_url `https://beta.play-space.net`.
- Set permissions: `private/` 0700 (or 0755 if 0700 breaks uploads — test it), files 0644.
- Delete / do not leave any file containing a real password outside config.php.

## 5. SSL — AutoSSL
- cPanel > SSL/TLS Status > select `beta.play-space.net` > Run AutoSSL. Wait for "AutoSSL certificate installed" / green.
- Also run AutoSSL for `play-space.net` itself if https still shows a cert warning there.
- Test https://beta.play-space.net — padlock, no warning. The .htaccess already forces HTTPS.

## 6. First admin account (you)
- Open https://beta.play-space.net/auth/register.php — create YOUR account (username, email, DOB 18+).
- phpMyAdmin > users table > `UPDATE users SET is_admin=1 WHERE username='YOUR_USERNAME';`
- Log out / log in again. You should now see the "Review" tab.

## 7. Smoke test (in order — this is the actual-environment test)
- [ ] `php -l` on the server if you have Terminal/SSH, or just load each page and watch cPanel > Metrics > Errors.
- [ ] Register a TEST account (different email) on your phone. It should land on /verify.php, not the Feed.
- [ ] On the test phone: Start back camera → Capture ID, Start front camera → Capture selfie, Submit for manual review. If the camera permission is blocked, the page must say camera-only — no upload fallback should appear anywhere.
- [ ] Log in as admin (your account) > Review tab > pending card shows test user, DOB/age, View ID / View selfie work, Approve → test account becomes verified, and the two image files are GONE from private/verification/<test-uid>/.
- [ ] Test a Deny with a reason on a second test submission — member sees the reason, can resubmit.
- [ ] Feed: post, Cruise: post a listing, Connect: post an ad, Events: create + RSVP, Messages: post in Louisville Playground community chat. All from the test account, visible after reload.
- [ ] Log in with username/password only (no selfie) — confirms once-at-registration.
- [ ] If any page is a 500: cPanel > Metrics > Errors first. Common cause on shared hosting: `php_value` lines in .htaccess — delete those two lines and retry.
- [ ] Check play-space.net still shows the prototype (index.html untouched).

## 8. If the smoke test passes
- Beta is testable in its real environment. Invite the first 2-3 testers, manually review each one, and keep the invite list in `beta-invite-list.md`.
- Do NOT open sign-ups publicly until LEGAL_NOTES.md items are done (lawyer, terms/privacy live on the site, moderation process).
