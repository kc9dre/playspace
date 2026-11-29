# Play Space beta — architecture for ViceTemple (shared cPanel, PHP/MySQL)

## Why this stack
ViceTemple Play Bunny is shared cPanel hosting: Apache + PHP + MySQL/MariaDB, no Node, no long-running process, no root. So the real app is rebuilt as plain PHP 7.4+/8.x (no framework, no Composer) + MySQL via PDO, with vanilla JS. That is the only stack that runs as-is in that environment and can be uploaded by FTP and tested at beta.play-space.net.
The Muse fullstack artifact (slug `play-space`) cannot be exported to this stack — different runtime, different DB. This is a port, not an export. Feature parity is intentional, not code reuse.

## Request flow
```
beta.play-space.net (Apache, .htaccess forces HTTPS)
  index.php / feed.php / cruise.php / connect.php / events.php / messages.php / profile.php
  auth/{register,login,logout}.php
  verify.php          — live-camera capture + submit for review
  admin/review.php    — David-only manual review queue
  lib/db.php          — PDO, config(), CSRF, escaping
  lib/auth.php        — session, ps_user(), gates, ps_purge_verification_files(), header/footer
  assets/style.css    — black + gold, phone-first, max-width 640px
  assets/app.js       — getUserMedia capture only, no file input anywhere
  private/verification/<uid>/  — ID + selfie JPEGs, .htaccess: Require all denied
  uploads/            — reserved, .htaccess denied (no public uploads in beta)
```

## Database (sql/schema.sql, utf8mb4, InnoDB)
- users: username/email unique, password_hash, dob, is_admin, verified, verified_at, verification_status (none/pending/approved/denied/hold)
- profiles: display_name, bio, role, cat_cruising/fwb/social (default on), cat_swingers/kink (default off), explicit_optin (default off)
- verification_submissions: user_id, id_type, id_path, selfie_path (NULL after purge), status (in_review/approved/denied/hold), deny_reason, submitted_at, reviewed_at, reviewed_by
- posts, cruise_listings, connect_ads, events + event_rsvps
- partner_links: requester/partner, status pending/accepted/declined, read_only_view (default 0, no DM access ever)
- conversations (dm/community/group) + conversation_members + messages
- reports: reporter, target_type/id, reason, status open/reviewed/actioned

## Verification — the exact rules, in code
1. Live camera only. verify.php has NO `<input type=file>`. app.js uses getUserMedia: back camera (`facingMode: environment`) for ID, front camera (`user`) for selfie, canvas → JPEG blob → POST to verify.php?action=upload.
2. Once at registration: unauthenticated users go to register; logged-in unverified users are redirected to /verify.php; verified users go to /feed.php. Login is username/password after that.
3. Re-verify only on a new device or after a password reset — that is a policy gate, not yet a device-fingerprint check in this build; add it before public launch (see LEGAL_NOTES).
4. Manual review: submissions land `in_review`. admin/review.php is David-only (is_admin). It shows username, DOB/age, submitted time, and View ID / View selfie links that stream the file through PHP (never a public URL). Approve / Deny / Hold.
5. Auto-delete: ps_purge_verification_files() unlinks both JPEGs and NULLs their paths on Approve AND on Deny. Only verified yes/no, DOB (users.dob), age, and verified_at remain. Hold is the only state that keeps images, for genuinely ambiguous face matches.
6. Deny with reason: reason is stored and shown on the member's Verify screen so they can resubmit.

## Security notes (beta-grade, not launch-grade)
- password_hash / password_verify, PDO prepared statements everywhere, htmlspecialchars on output, CSRF token on all POSTs, session_regenerate_id on login.
- Verification images are outside the web-accessible path in effect (private/ + Require all denied; served only via admin/review.php after an is_admin check).
- .htaccess forces HTTPS, disables directory listing, denies config.php.
- Known gaps before real users: no rate limiting / login throttling, no device fingerprint for the new-device re-verify rule, no email verification, no 2FA, no audit log, no automated ID-document check (manual review is the check for beta, by design).
- PHP version: target 8.1+ on cPanel (MultiPHP Manager). If cPanel is on 7.4, this code still runs (no 8-only syntax used, except `??` which is 7+).

## What was deliberately NOT ported yet
- Partner-link request/accept UI (schema + profile display done; request flow is next)
- DM/group-chat creation UI (community chat works end-to-end; 1-to-1/group creation is schema-ready)
- Toy interaction (note only, beta-only, opt-in — as specified)
- Report triage UI (reports table exists; admin review is verification-only for now)
