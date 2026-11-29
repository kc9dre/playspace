# What still needs a lawyer / provider before REAL beta users
This build is ready to TEST. It is not yet ready to launch to real strangers. Do not block the build on these — block the public launch on them.

## Must-do before real beta users sign up
1. **Lawyer hour (adult site, KY/IN):** age-verification law in Kentucky and Indiana (27 states require it in 2026; click-through "I'm 18" is not enough), 18 U.S.C. 2257 record-keeping, FOSTA-SESTA, state fines, and whether manual human review of a live ID + selfie is sufficient for a closed beta vs. a dedicated provider. Get this in writing before real IDs are submitted.
2. **Terms + Privacy Policy live on beta.play-space.net:** 18+ only, verification + auto-delete promise, no fake profiles, no non-consensual content, report/block, no ads, no paid content, what data is kept (verified yes/no, DOB/age, verified date) and what is deleted. A draft is in the beta launch pack; a lawyer must review it.
3. **Age-verification provider decision for scale:** manual review is the beta check (free, David reviews). For scale, first providers to check — after their adult-site acceptable-use policy — are Veriff ($0.80/check, $49/mo min) and Stripe Identity ($1.50/check, first 50 free). Do not integrate a provider until it confirms adult sites are allowed.
4. **New-device / password-reset re-verify:** policy is set (live selfie only, on new device or after password reset). This build does NOT yet fingerprint devices — implement that before public launch, or re-verify will rely on the honor system.
5. **Moderation human side:** report/block buttons exist in the design and a reports table exists in the DB, but there is no triage UI or process yet. Before real users: who reviews reports, how fast, what gets a ban, and how a banned user is told.
6. **Data handling:** verification images are stored in private/ and auto-deleted on a final decision, but they sit on shared hosting until then. Confirm with the lawyer whether that storage, and the retention on Hold, is acceptable, and confirm ViceTemple's terms allow this content on the Play Bunny plan.
7. **No real IDs in testing:** test accounts must use fake / obviously-not-real test images, never a real government ID, until the lawyer items above are done.

## Already handled in this build (for the lawyer to confirm, not re-decide)
- Live camera only, no uploads; back camera ID, front camera selfie; selfie compared to ID photo; DOB 18+.
- Verification once at registration; login is username/password after that.
- Auto-delete ID + selfie after a pass (and on deny); keep only verified/DOB-age/verified date.
- Manual review queue separate from profile; admin-only; deny with reason for resubmit.
- No fake ads/profiles, clean and ad-free, no nudity on public profiles, explicit photos only in DMs between verified opted-in adults, no OnlyFans-style paid content, toy interaction beta-only.
