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
    <li><b>Verification Artifacts (Temporary Only):</b> A live camera capture of a government-issued photo ID and a live facial selfie captured directly through your browser or device camera.</li>
  </ul>

  <h2>2. Age Verification, Public Registry Check &amp; Auto-Delete Guarantee</h2>
  <p>During your one-time manual verification, an administrator compares your live selfie to your government ID photo, verifies you are 18+, and checks the legal name and state/ZIP visible on your ID against public sex offender registries (such as the U.S. DOJ National Sex Offender Public Website, <code>nsopw.gov</code>).</p>
  <p><b>Zero Legal-Name Storage &amp; Immediate Image Deletion:</b> Play Space never enters or stores your legal name, street address, or government ID number in our database. As soon as your verification submission is reviewed and a final determination is made (approved, denied, or banned), both image files are permanently purged from the server filesystem.</p>
  <p><b>What remains on record:</b></p>
  <ul>
    <li>Verified status: <code>Yes</code> or <code>No</code></li>
    <li>Public sex offender registry check completed flag (<code>Yes</code>/<code>No</code>) &amp; timestamp</li>
    <li>Date of birth &amp; verified age</li>
    <li>Timestamp of verification</li>
  </ul>

  <h2>3. How Your Data Is Protected</h2>
  <ul>
    <li><b>Discreet Storage:</b> Verification files awaiting review are stored in access-restricted directories blocked from public HTTP access and streamed only to authenticated administrators.</li>
    <li><b>No Third-Party Ad Trackers:</b> We do not sell your personal information or behavioral data to third-party ad networks or data brokers.</li>
    <li><b>Private Messages:</b> Conversations and shared media are restricted strictly to authorized participants in each conversation.</li>
  </ul>

  <h2>4. Category &amp; Visibility Controls</h2>
  <p>You have complete control over your feed and profile visibility through category toggles. By default, sensitive subcategories (such as Swingers and Kink) are hidden until you choose to activate them. Explicit messaging requires mutual opt-in.</p>

  <h2>5. Your Rights &amp; Unlinking</h2>
  <p>You may edit your profile information, toggle visibility categories, or disconnect any linked partners at any time.</p>
</div>
<?php ps_footer(); ?>
