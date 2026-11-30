<?php
require_once __DIR__.'/lib/auth.php';
$user = ps_user();
ps_header('Terms of Service', $user, false, [
  'public'      => true,
  'canonical'   => '/terms.php',
  'full_title'  => 'Terms of Service — Play Space (18+ Verified Adult Community)',
  'description' => 'Read the Play Space Terms of Service: strictly 18+ live-camera verification, zero fake profiles, sex offender registry screening, free messaging, and community safety rules.',
]);
?>
<h1>Terms of Service</h1>
<div class="card">
  <h2>1. Age Requirement (Strictly 18+)</h2>
  <p>Play Space is exclusively for legal adults aged 18 and older. Any attempt by a minor to access the platform, or any attempt by an adult to facilitate minor access, will result in immediate permanent termination and reporting to the appropriate law enforcement authorities (including NCMEC).</p>

  <h2>2. Sex Offender Registry Prohibition &amp; Member Eligibility</h2>
  <p>By creating an account or using Play Space, you represent and warrant that you have never been convicted of any felony sexual offense or any crime involving a minor, and that you are <b>not</b> registered — nor required to register — on any local, state, federal, territorial, tribal, or international sex offender registry. Any match discovered during verification or afterward results in an immediate, permanent ban.</p>

  <h2>3. Live Camera Verification &amp; Safety Screening Disclaimer</h2>
  <p>All members must complete a mandatory, one-time live-camera verification using a government-issued photo ID and a live facial selfie. Uploading pre-recorded media or files from a camera roll is strictly prohibited and blocked by the system.</p>
  <p>During verification, Play Space checks the legal name and jurisdiction visible on your ID against public sex offender registries (including the U.S. Department of Justice Dru Sjodin National Sex Offender Public Website, NSOPW). <b>Important Disclaimer:</b> Public sex offender registries have statutory, reporting, and tier limitations; not all offenders appear in public databases; and Play Space does not conduct comprehensive criminal background checks or continuous criminal monitoring. Verification on Play Space confirms 18+ ID/selfie review and a point-in-time public registry check only — it is <b>not</b> an endorsement, guarantee, or warranty of any member's criminal history, character, or safety. Always exercise independent judgment and personal safety precautions when interacting online or meeting in person.</p>

  <h2>4. Never-Sold Data Guarantee, Strict Limited Use &amp; Auto-Delete Policy</h2>
  <p><b>Your personal data will NEVER be sold, rented, traded, or monetized under any circumstances.</b> Information presented during verification is used <b>solely and exclusively</b> to verify legal <b>18+ age</b> and <b>Sex Offender (SO) registry status</b>. Play Space never saves your legal name, street address, or ID number into our database, and upon review and final decision (approval, denial, or permanent ban), your submitted ID photo and facial selfie are immediately and permanently erased from our servers. Only your verified status (Yes/No), registry-screened flag and timestamp, private date of birth, and verification timestamp are retained.</p>

  <h2>5. Authentic Community — No Fake Profiles or Bots</h2>
  <p>Play Space is built for real human connections. Automated accounts, bots, commercial spam, commercial advertisements, deceptive identities, and fake listings are strictly prohibited.</p>

  <h2>6. Public Content &amp; Media Guidelines</h2>
  <p><b>Public profiles, feeds, listings, and event posts must remain free of explicit nudity.</b> Faceless profile images are permitted for member discretion. Explicit photos and intimate discussions are strictly confined to private direct messages (DMs) between verified adults who have mutually opted in.</p>

  <h2>7. Non-Commercial &amp; Clean Platform</h2>
  <p>Play Space does not feature third-party advertisements, credit/coin monetization systems, or paywalled creator content (such as OnlyFans-style subscriptions). Messaging and platform features are free for verified members.</p>

  <h2>8. Partner Linking</h2>
  <p>Members may link profiles with partners. Accounts remain completely distinct and never merge. Either partner may sever the link at any time with a two-tap confirmation. Partner read-only visibility is off by default and never grants access to private direct messages.</p>

  <h2>9. Zero Tolerance for Non-Consensual Content</h2>
  <p>Sharing non-consensual imagery, harassment, stalking, or non-consensual sexual content will lead to an immediate permanent ban and preservation of evidence for legal referral.</p>
</div>
<?php ps_footer(); ?>
