# Play Space — ViceTemple beta build
Test in the actual hosting environment, not on Muse hosting.

**Hosting:** ViceTemple Play Bunny shared, Amsterdam, $6/mo. Server 185.224.82.164, cPanel https://web1.viceshared.com:2083/, user playspac, domain play-space.net, nameservers ns1/ns2.vicerocks.com.
**Live now (do not touch):** play-space.net serves the static prototype as index.html in public_html.
**Beta target:** beta.play-space.net — this build, uploaded to the beta subdomain document root.

## What is in this folder
- `beta/` — the deployable app. Upload its CONTENTS (not the `beta` folder itself) to the beta subdomain doc root.
- `sql/schema.sql` — MySQL schema. Import in phpMyAdmin after creating the DB.
- `ARCHITECTURE.md` — file + database plan.
- `DEPLOY_CHECKLIST.md` — exact upload / subdomain / DNS / AutoSSL steps.
- `LEGAL_NOTES.md` — what still needs a lawyer / provider before real beta users. Not a blocker for building/testing, a blocker for launching to real people.

## Status
Core working: auth (register/login/logout, password_hash), profiles + category toggles, Feed, Cruise, Connect, Events + RSVPs, Messages (community chat seeded, DMs/groups in schema), partner-link schema + read-only flag, live-camera-only verification submission, manual admin review queue with approve/deny/hold + auto-delete of ID/selfie on final decision.
NOT yet in this build: partner-link request/accept UI (schema + profile display only), DM/group-chat creation UI (community chat works; 1-to-1/group creation is schema-ready), toy interaction (beta-only note only, as specified), report handling UI (reports table exists).
NOT lint-checked locally: no `php` binary in this VM. Run `php -l` on the server / check cPanel error log after first upload — see DEPLOY_CHECKLIST step 7.
No passwords in this folder. config.php here is a placeholder — fill the real one on the server, never commit/upload real credentials.
Nothing has been uploaded to cPanel. Nothing on play-space.net has been changed.
