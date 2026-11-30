# What still needs a lawyer / provider before REAL public users
This build is ready to TEST. Do not open public sign-ups to strangers until the legal review items below are cleared.

## Must-do before public launch
1. **Lawyer hour (adult site, KY/IN):** age-verification law in Kentucky and Indiana (27 states require it in 2026; click-through "I'm 18" is not enough), 18 U.S.C. 2257 record-keeping, FOSTA-SESTA, state fines, and whether manual human review of a live ID + selfie is sufficient for an initial launch vs. a dedicated provider. Get this in writing before real stranger IDs are submitted.
2. **Terms + Privacy Policy lawyer sign-off:** `/terms.php` and `/privacy.php` are now live in the codebase covering 18+ only, verification + auto-delete promise, sex offender registry screening + non-warranty disclaimer, no fake profiles, no non-consensual content, report/block, no ads, no paid content, and exact data retained (`verified`, `sor_checked` + timestamp, `DOB`/age, `verified_at`). Have counsel review and approve final wording.
3. **Sex Offender Registry screening & liability disclaimer review:** Confirm with counsel that (a) the non-warranty safety disclaimer in `/terms.php` properly protects Play Space from any implied "safe-person guarantee" claim when performing point-in-time NSOPW checks, and (b) user-safety registry screening for a social platform does not implicate FCRA (which governs employment/housing/credit) and complies with NSOPW conditions of use.
4. **Age-verification + Registry API provider decision for scale:** Manual review + manual NSOPW check is the current free workflow (`admin/review.php`). For scale, check adult-site acceptable-use policies on Veriff ($0.80/check, $49/mo min) and Stripe Identity ($1.50/check, first 50 free), paired with an in-memory public-registry API (e.g. Offenders.io / Authenticate.com) that routes any name+DOB match to `Hold` for human photo comparison without storing legal names.
5. **New-device / password-reset re-verify:** Policy is set (live selfie only, on new device or after password reset). Device fingerprinting is still needed before wide public scale.
6. **Moderation SLA & human process:** Report button (`/report.php`) and Admin Reports Triage (`/admin/reports.php`) are built, including permanent ban (`is_banned=1`). Document response-time targets and NCMEC / law-enforcement escalation procedures before onboarding real strangers.
7. **Data handling on shared hosting:** Verification images sit in `private/` (`0700` + `Require all denied`) and are auto-deleted immediately on Approve, Deny, or Permanent Ban, but sit on shared hosting briefly while `in_review` or `hold`. Confirm with counsel and ViceTemple's Play Bunny AUP.
8. **No real IDs in testing:** Test accounts must use fake / blank test images, never a real government ID, until counsel clears items 1–3.

## Already handled in this build (for counsel to confirm)
- Live camera only, zero `<input type="file">` anywhere; back camera ID, front camera selfie; selfie compared to ID photo; DOB 18+.
- Mandatory NSOPW Sex Offender Registry check checkbox gate in `admin/review.php` before any member can be approved, plus one-click Permanent Ban (`is_banned=1`) that locks the username/email and purges images immediately.
- Zero legal-name or street-address storage in MySQL; auto-delete of ID + selfie JPEGs on Approve, Deny, and Permanent Ban.
- Mandatory 18+ & non-registered-offender attestation checkbox at registration (`/auth/register.php`).
- Clean and ad-free, no nudity on public profiles, explicit photos only in DMs between verified opted-in adults, no OnlyFans-style paid content.
