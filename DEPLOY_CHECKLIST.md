# Deploy checklist — play-space.net (Main Site) on ViceTemple
Do NOT do this while driving. Do it from a computer / on Wi-Fi, with the cPanel login already saved.

---

## 0. Before you start
- [ ] cPanel login works: https://web1.viceshared.com:2083/ — user `playspac`. Use your saved Secure Vault password (never paste passwords in chat).
- [ ] This build folder is on your machine: `beta/` + `sql/schema.sql`.

---

## 1. Preserve the Existing Prototype Mockup
- In cPanel > **File Manager**, navigate into `public_html`.
- Rename the existing `index.html` to `index.mockup.bak`.
- *This ensures your original static prototype mockup is safely preserved while the real application takes over.*

---

## 2. Create the Database (cPanel)
- In cPanel > **MySQL Databases**:
  1. Create DB: `playspac_main` (or `playspac_psbeta`).
  2. Create User: `playspac_main` with a strong password (save it in Secure Vault).
  3. Add User to Database with **ALL PRIVILEGES**.
- In cPanel > **phpMyAdmin**:
  1. Select the database you just created.
  2. Go to the **Import** tab.
  3. Choose `sql/schema.sql` from your machine and click **Go**.
  4. Confirm all 13 tables are created (`users`, `profiles`, `verification_submissions`, `posts`, `cruise_listings`, `connect_ads`, `events`, `event_rsvps`, `partner_links`, `conversations`, `conversation_members`, `messages`, `reports`).

---

## 3. Upload the Application
- Via FTP (`muse@play-space.net`) or cPanel **File Manager**:
  - Open `public_html/`.
  - Upload the **CONTENTS of `beta/`** directly into `public_html/`:
    - `index.php`, `feed.php`, `cruise.php`, `connect.php`, `events.php`, `messages.php`, `profile.php`, `verify.php`, `terms.php`, `privacy.php`, `report.php`
    - Folders: `admin/`, `auth/`, `lib/`, `assets/`, `private/`, `uploads/`
    - Hidden file: `.htaccess`
  - Upload `config.php.example`.

---

## 4. Configure on the Server (cPanel File Manager)
- Inside `public_html/`, copy or rename `config.php.example` to `config.php`.
- Edit `config.php` in place:
  ```php
  <?php
  return [
    'db_host'   => 'localhost',
    'db_name'   => 'playspac_main',
    'db_user'   => 'playspac_main',
    'db_pass'   => 'YOUR_ACTUAL_DB_PASSWORD',
    'site_name' => 'Play Space',
    'site_url'  => 'https://play-space.net',
  ];
  ```
- Set folder permissions:
  - `private/` &rarr; `0700` (or `0755` if `0700` restricts PHP execution).
  - PHP/HTML files &rarr; `0644`.

---

## 5. SSL — AutoSSL
- In cPanel > **SSL/TLS Status**:
  - Select `play-space.net` (and `www.play-space.net`).
  - Click **Run AutoSSL** and wait for the green padlock / certificate installed.
- Test in your browser: `https://play-space.net` loads over HTTPS with a secure padlock.

---

## 6. First Admin Account (David)
1. Open `https://play-space.net/auth/register.php` in your browser.
2. Create your account with your username, email, and DOB (18+).
3. In cPanel > **phpMyAdmin**, open the `users` table and run:
   ```sql
   UPDATE users SET is_admin=1, verified=1, verification_status='approved' WHERE username='YOUR_USERNAME';
   ```
4. Log out and log back in. You will now see the **Review** and **Reports** moderation tabs in the navigation header!

---

## 7. Verification & Smoke Test
1. **Camera Verification**:
   - Register a second test user account on a mobile phone.
   - It will land on `/verify.php`.
   - Test Back Camera ID capture + Front Camera selfie capture &rarr; Submit.
2. **Admin Review Queue**:
   - Log into your admin account on your PC &rarr; go to `/admin/review.php`.
   - Click "View ID" and "View Selfie" (confirm they display securely).
   - Click **Approve**.
   - Check server filesystem: verify that both ID and selfie JPEGs have been automatically erased from `private/verification/<uid>/`!
3. **Core Features**:
   - **Messages**: Post in "Louisville Playground" community chat, and test 1-to-1 DMs.
   - **Profile & Partner Linking**: Send a partner request between accounts, accept it, toggle read-only view.
   - **Feed, Cruise, Connect, Events**: Create a test post, cruise listing, ad, and event RSVP.
