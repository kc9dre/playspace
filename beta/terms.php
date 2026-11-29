<?php
require_once __DIR__.'/lib/auth.php';
$user = ps_user();
ps_header('Terms of Service', $user);
?>
<h1>Terms of Service</h1>
<div class="card">
  <h2>1. Age Requirement (Strictly 18+)</h2>
  <p>Play Space is exclusively for legal adults aged 18 and older. Any attempt by a minor to access the platform, or any attempt by an adult to facilitate minor access, will result in immediate permanent termination and reporting to the appropriate law enforcement authorities (including NCMEC).</p>

  <h2>2. Live Camera Age Verification</h2>
  <p>All members must complete a mandatory, one-time live-camera age verification using a government-issued photo ID and a live facial selfie. Uploading pre-recorded media or files from a camera roll is strictly prohibited and blocked by the system.</p>

  <h2>3. Complete Privacy & Auto-Delete Policy</h2>
  <p>Your privacy is paramount. Upon review and decision (approval or definitive denial), your submitted ID photo and facial selfie are immediately and permanently erased from our servers. Only your verified status (Yes/No), date of birth, age, and verification timestamp are retained.</p>

  <h2>4. Authentic Community — No Fake Profiles or Bots</h2>
  <p>Play Space is built for real human connections. Automated accounts, bots, commercial spam, commercial advertisements, deceptive identities, and fake listings are strictly prohibited.</p>

  <h2>5. Public Content & Media Guidelines</h2>
  <p><b>Public profiles, feeds, listings, and event posts must remain free of explicit nudity.</b> Faceless profile images are permitted for member discretion. Explicit photos and intimate discussions are strictly confined to private direct messages (DMs) between verified adults who have mutually opted in.</p>

  <h2>6. Non-Commercial & Clean Platform</h2>
  <p>Play Space does not feature third-party advertisements, credit/coin monetization systems, or paywalled creator content (such as OnlyFans-style subscriptions). Messaging and platform features are free for verified members.</p>

  <h2>7. Partner Linking</h2>
  <p>Members may link profiles with partners. Accounts remain completely distinct and never merge. Either partner may sever the link at any time with a two-tap confirmation. Partner read-only visibility is off by default and never grants access to private direct messages.</p>

  <h2>8. Zero Tolerance for Non-Consensual Content</h2>
  <p>Sharing non-consensual imagery, harassment, stalking, or non-consensual sexual content will lead to an immediate ban and preservation of evidence for legal referral.</p>
</div>
<?php ps_footer(); ?>
