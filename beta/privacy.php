<?php
require_once __DIR__.'/lib/auth.php';
$user = ps_user();
ps_header('Privacy Policy', $user);
?>
<h1>Privacy Policy</h1>
<div class="card">
  <h2>1. Data Minimization &amp; What We Collect</h2>
  <ul>
    <li><b>Account Details:</b> Username, email address, password hash (one-way bcrypt/Argon2), date of birth (kept strictly private for 18+ compliance — never displayed on profiles), and privacy-consent timestamp.</li>
    <li><b>Profile &amp; Community Content:</b> Display name, optional bio/role, optional age-in-years visibility toggle (off by default), category preferences (Cruising, FWB, Social, Swingers, Kink, Explicit DM opt-in), posts, ads, events, partner links, and messages you choose to send.</li>
    <li><b>Temporary Verification Captures:</b> A live camera capture of your government photo ID and a live facial selfie used solely for one-time 18+ and safety verification.</li>
  </ul>

  <h2>2. Verification, Registry Check &amp; Auto-Delete Guarantee</h2>
  <p>During one-time manual verification, an administrator compares your live selfie to your ID photo, verifies you are 18+, and checks the legal name and state/ZIP visible on your ID against public sex offender registries (such as <code>nsopw.gov</code>).</p>
  <p><b>Zero Legal-Name Retention &amp; Immediate Erasure:</b> Play Space never enters or stores your legal name, street address, or ID document number in our database. Immediately upon a verification decision (approval, denial, or permanent ban), both the ID image and selfie JPEG are permanently deleted from server storage. Only <code>verified</code> (Yes/No), <code>sor_checked</code> (Yes/No + timestamp), private <code>DOB</code>, and <code>verified_at</code> remain.</p>

  <h2>3. GDPR Disclosures (Lawful Basis, Art. 9 Special Category Data &amp; EU Hosting)</h2>
  <ul>
    <li><b>Lawful Bases (GDPR Art. 6):</b> Account operation (`Art. 6(1)(b)` contract), 18+ age-verification compliance (`Art. 6(1)(c)` legal obligation), platform security and anti-abuse enforcement (`Art. 6(1)(f)` legitimate interests), and explicit consent (`Art. 6(1)(a)`).</li>
    <li><b>Special Category Data (GDPR Art. 9(2)(a)):</b> Because Play Space is an adult lifestyle community (data concerning sex life/orientation) and temporarily inspects facial/ID images during verification, processing relies on your separate, explicit affirmative consent collected at sign-up, which you may withdraw at any time by deleting your account.</li>
    <li><b>Hosting &amp; International Access:</b> Application servers and databases are hosted in <b>Amsterdam, Netherlands (EU)</b> (ViceTemple), with administrative moderation operated from the United States over encrypted HTTPS connections.</li>
    <li><b>Retention:</b> Active account and community data are retained until you delete them or erase your account. Safety-ban flags on banned accounts are retained under `Art. 6(1)(f)` / `Art. 17(3)(e)` strictly to prevent banned offenders from re-registering.</li>
  </ul>

  <h2>4. Your GDPR &amp; Privacy Rights (Self-Service in Profile)</h2>
  <p>Regardless of where you live, Play Space provides built-in self-service controls on your <a href="/profile.php">Profile</a> page:</p>
  <ul>
    <li><b>Right of Access &amp; Data Portability (Art. 15 &amp; 20):</b> Click <b>Download My Data (JSON)</b> on your Profile at any time for a complete machine-readable export of your data.</li>
    <li><b>Right to Rectification (Art. 16):</b> Edit your profile, category toggles, and age visibility at any time.</li>
    <li><b>Right to Erasure &amp; Withdrawal of Consent (Art. 17 &amp; 7(3)):</b> Use <b>Delete My Account &amp; Erase All Data</b> on your Profile to permanently cascade-delete your account, profile, posts, ads, partner links, and messages.</li>
    <li><b>Supervisory Authority:</b> EU/EEA and UK residents also have the right to lodge a complaint with their local Data Protection Authority (such as the Dutch <i>Autoriteit Persoonsgegevens</i>).</li>
  </ul>

  <h2>5. Strictly Necessary Cookies Only (No Ad or Analytics Trackers)</h2>
  <p>Play Space uses <b>zero</b> third-party advertising, behavioral profiling, or analytics cookies. We set only a single strictly-necessary first-party session cookie (<code>PHPSESSID</code>, <code>HttpOnly</code>, <code>SameSite=Lax</code>, <code>Secure</code> over HTTPS) to keep you authenticated across your devices.</p>

  <h2>6. Health Information &amp; Non-HIPAA Notice</h2>
  <p>Play Space is an adult social platform and is <b>not</b> a healthcare provider, health plan, or "Covered Entity" / "Business Associate" under the U.S. Health Insurance Portability and Accountability Act (<b>HIPAA</b>). Play Space does <b>not</b> request, verify, or store medical charts or structured STI/HIV health records. Any personal health details you voluntarily mention in a bio, post, or message are governed by this Privacy Policy rather than HIPAA — please never post identifiable medical records or any third party's health information.</p>
</div>
<?php ps_footer(); ?>
