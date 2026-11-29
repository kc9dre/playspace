# Play Space — Main Site Build (PHP/MySQL)

An authentic, private, 18+ adult social platform designed specifically for shared cPanel hosting on ViceTemple.

**Domain:** `https://play-space.net`  
**Hosting Environment:** ViceTemple Play Bunny shared cPanel (Apache + PHP 8.1+ + MariaDB/MySQL via PDO, vanilla JS).

---

## What is in this repository
- `beta/` — The complete deployable application. Upload the contents of this directory directly into `public_html/` on ViceTemple.
- `sql/schema.sql` — MySQL 5.7+ / MariaDB schema with 13 tables. Import into phpMyAdmin.
- `ARCHITECTURE.md` — Application architecture, security model, and request lifecycle.
- `DEPLOY_CHECKLIST.md` — Exact step-by-step instructions for deploying to `play-space.net`.
- `LEGAL_NOTES.md` — Legal compliance, age verification laws, FOSTA-SESTA, and 18 U.S.C. 2257 guidance.

---

## Features Implemented
1. **Authentication & Age Gates**:
   - Register, login, logout with bcrypt/password_hash.
   - Strict 18+ date of birth validation upon registration.
2. **Mandatory Live-Camera Verification**:
   - Zero file upload inputs (`<input type=file>` blocked).
   - In-browser live camera capture: back camera for government ID, front camera for live facial selfie.
   - Admin review queue (`/admin/review.php`) with advisory review and reason tracking.
   - **Auto-Delete Guarantee**: ID and selfie images are permanently unlinked and deleted from storage immediately upon approval or definitive denial.
3. **Profiles & Category Filtering**:
   - Opt-in category toggles: Cruising, FWB, Social (on by default); Swingers and Kink (hidden until enabled).
   - Explicit messaging opt-in toggle (required for intimate 1-to-1 DMs).
   - Partner Linking: Request, accept, decline, and two-tap unlink. Poly/multiple partner support.
   - Read-only partner visibility toggle.
4. **Communication & Feeds**:
   - **Messages (`/messages.php`)**: 1-to-1 Direct Messaging (DMs), "Louisville Playground" community chat, and private group chat creation.
   - **Feed (`/feed.php`)**: Community posts with tag filtering and partner participation selector ("Who's participating?").
   - **Cruise (`/cruise.php`)**: Spontaneous cruising and meetup listings by general area.
   - **Connect (`/connect.php`)**: Verified member directory and personal ads.
   - **Events (`/events.php`)**: Public and invite-only event scheduling with RSVPs.
5. **Safety, Terms & Moderation**:
   - Dedicated Terms of Service (`/terms.php`) and Privacy Policy (`/privacy.php`).
   - Community reporting system (`/report.php`) on posts, ads, messages, events, and members.
   - Admin moderation triage queue (`/admin/reports.php`) with dismiss, delete content, and member ban actions.
