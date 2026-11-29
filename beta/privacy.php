<?php
require_once __DIR__.'/lib/auth.php';
$user = ps_user();
ps_header('Privacy Policy', $user);
?>
<h1>Privacy Policy</h1>
<div class="card">
  <h2>1. Information We Collect</h2>
  <ul>
    <li><b>Account Details:</b> Username, email address, password hash (encrypted via bcrypt/Argon2), and date of birth.</li>
    <li><b>Profile Details:</b> Display name, bio, role description, and category preferences (Cruising, FWB, Social, Swingers, Kink, and Explicit Messaging opt-in).</li>
    <li><b>Verification Artifacts (Temporary):</b> A live camera capture of a government-issued photo ID and a live facial selfie captured directly through your browser or device camera.</li>
  </ul>

  <h2>2. The Auto-Delete Guarantee</h2>
  <p>We do not store your physical ID or selfie photos long-term. As soon as your verification submission is reviewed and a determination is made (approved or definitively denied), both image files are permanently purged from the storage filesystem.</p>
  <p><b>What remains on record:</b></p>
  <ul>
    <li>Verified status: <code>Yes</code> or <code>No</code></li>
    <li>Date of birth & verified age</li>
    <li>Timestamp of verification</li>
  </ul>

  <h2>3. How Your Data Is Protected</h2>
  <ul>
    <li><b>Discreet Storage:</b> Verification files awaiting review are stored in access-restricted directories blocked from public HTTP access.</li>
    <li><b>No Third-Party Ad Trackers:</b> We do not sell your personal information or behavioral data to third-party ad networks or brokers.</li>
    <li><b>Private Messages:</b> Conversations and shared media are restricted strictly to authorized participants in each conversation.</li>
  </ul>

  <h2>4. Category & Visibility Controls</h2>
  <p>You have complete control over your feed and profile visibility through category toggles. By default, sensitive subcategories (such as Swingers and Kink) are hidden until you choose to activate them. Explicit messaging requires mutual opt-in.</p>

  <h2>5. Your Rights & Unlinking</h2>
  <p>You may edit your profile information, toggle visibility categories, or disconnect any linked partners at any time.</p>
</div>
<?php ps_footer(); ?>
