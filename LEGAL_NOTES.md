# What still needs a lawyer / provider before REAL public users
This build is ready to TEST. Do not open public sign-ups to strangers until the legal review items below are cleared.

## Must-do before public launch
1. **Lawyer hour (adult site, KY/IN + EU/GDPR):**
   - U.S. state age-verification laws in Kentucky and Indiana (27 states require it in 2026), 18 U.S.C. 2257 record-keeping, FOSTA-SESTA, and whether manual human review of a live ID + selfie is sufficient for initial launch vs. a dedicated provider.
   - **GDPR controller contact & Art. 49 / SCC check:** Because ViceTemple hosts the server in **Amsterdam, Netherlands (EU)** while admin review happens from the U.S., have counsel confirm the Data Controller contact address/email to list in `/privacy.php` (GDPR Art. 13(1)(a)) and confirm cross-border admin review disclosures (GDPR Art. 49(1)(a) explicit consent / SCCs with ViceTemple DPA).
2. **HIPAA & Consumer Health Data Rules:**
   - **HIPAA does NOT apply** to Play Space because Play Space is not a healthcare provider, health plan, or clearinghouse ("Covered Entity") or "Business Associate" — **never market Play Space as "HIPAA compliant"** (the FTC treats false HIPAA claims by consumer apps as deceptive).
   - **What DOES apply:** State consumer health privacy laws (e.g., WA My Health My Data Act) and GDPR Art. 9 if you ever collect structured sexual-health/STI fields. Keep Play Space free of structured STI/HIV database fields (as built now), and have counsel review Section 6 of `/privacy.php`.
3. **Terms + Privacy Policy lawyer sign-off:** `/terms.php` and `/privacy.php` cover 18+ only, verification + auto-delete promise, sex offender registry screening + non-warranty disclaimer, GDPR Art. 6/9/15/17/20 rights, strictly-necessary cookies, non-HIPAA notice, and exact data retained.
4. **Sex Offender Registry screening & liability disclaimer review:** Confirm non-warranty safety disclaimer in `/terms.php` and non-FCRA user-safety screening compliance.
5. **Age-verification + Registry API provider decision for scale:** Veriff ($0.80/check, $49/mo min) or Stripe Identity ($1.50/check, first 50 free), plus in-memory registry API at scale.
6. **New-device / password-reset re-verify:** Add device fingerprinting before wide public scale.
7. **Moderation SLA & human process:** Document response-time targets and NCMEC / law-enforcement escalation procedures.
8. **No real IDs in testing:** Test accounts must use fake / blank test images until counsel clears items 1–4.

## Technical GDPR & Privacy Controls Already Built Into the Code
- **DOB Hidden & Data Minimization (`profile.php`):** Exact `DOB` (`YYYY-MM-DD`) is never displayed on any profile (not even own profile) and is excluded from member profile SQL queries; age-in-years display is opt-in (`OFF` by default).
- **GDPR Art. 15 & 20 Self-Service Export (`profile.php`):** One-click **Download My Data (JSON)** exports the user's complete account, profile, posts, ads, cruise listings, events, partner links, and sent messages.
- **GDPR Art. 17 Self-Service Erasure (`profile.php`):** Self-service **Delete My Account & Erase All Data** purges verification directories, reports filed, and cascade-deletes the user and all associated content.
- **GDPR Art. 7 & Art. 9(2)(a) Explicit Unbundled Consent (`auth/register.php`):** Separate explicit consent checkbox for adult community & verification processing with `privacy_consent_at` timestamp stored in `users`.
- **Anti-Indexing & Header Hardening (`.htaccess` & `robots.txt`):** `Referrer-Policy: no-referrer`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Permissions-Policy: camera=(self), microphone=(), geolocation=()`, and `robots.txt` blocking crawlers from member areas.
- **Strictly-Necessary Cookie Only (`lib/auth.php`):** `HttpOnly`, `SameSite=Lax`, `Secure` session cookie; zero ad/analytics trackers.
