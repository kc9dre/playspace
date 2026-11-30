<?php
require_once __DIR__.'/lib/auth.php';
$user = ps_user();
ps_header('Privacy Policy', $user, false, [
  'public'      => true,
  'canonical'   => '/privacy.php',
  'full_title'  => 'Privacy Policy — Play Space | Auto-Delete Verification & Strict Discretion',
  'description' => 'How Play Space protects member privacy: immediate auto-deletion of ID and selfie verification images, hidden email and birth date, zero ad trackers, and self-service data deletion.',
]);
?>
<h1>Privacy Policy</h1>
<div class="card" style="border: 1px solid var(--gold);">
  <h2 style="margin-top: 0;">Our Binding Data Guarantee: Never Sold &amp; Strictly Limited Use</h2>
  <p style="margin-bottom: 0;">
    <b>Play Space will NEVER sell, rent, trade, license, or share your personal data with data brokers, advertisers, or any third party for commercial purposes.</b> All verification information and live-camera captures are used <b>strictly and exclusively</b> to verify legal <b>18+ age eligibility</b> and <b>Sex Offender (SO) registry status</b>, and both images are permanently deleted the moment that check is completed.
  </p>
</div>
<div class="card">
  <h2>1. Strictly Restricted Account Information</h2>
  <ul>
    <li><b>Never Shown to Other Members:</b> Your email address, exact date of birth, and password hash are strictly restricted internal account records and are never displayed on your profile or exposed to other members.</li>
    <li><b>Zero Legal-Name or Address Storage:</b> Play Space never enters or stores your legal name, home address, or government ID number in our database.</li>
    <li><b>Optional Profile Details:</b> Display name, bio, role, category toggles, and an optional whole-years age toggle (<b>off by default</b>) are completely under your control.</li>
  </ul>

  <h2>2. Live-Camera Verification &amp; Immediate Auto-Delete</h2>
  <p>During one-time manual verification, an administrator compares your live selfie to your government ID photo, verifies you are 18+, and checks the legal name and state/ZIP visible on your ID against public sex offender registries (such as <code>nsopw.gov</code>).</p>
  <p><b>Immediate Image Purge:</b> Verification images sit in a locked directory inaccessible by web URL, and the moment a final decision is made (Approve, Deny, or Permanent Ban), both the ID photo and selfie JPEG are permanently deleted from server storage.</p>

  <h2>3. Strict Access Controls Across the App</h2>
  <ul>
    <li><b>Private Direct Messages &amp; Groups:</b> Only members of a conversation can view or poll its messages — neither linked partners nor other members have access to your private DMs.</li>
    <li><b>Invite-Only Events:</b> Private invite-only events are hidden from members who were not invited.</li>
    <li><b>Category Isolation:</b> Sensitive categories (such as Swingers and Kink) are hidden by default unless you explicitly turn them on in your profile.</li>
    <li><b>Shared-PC &amp; Referrer Protection:</b> Logged-in pages disable local browser disk caching (<code>no-store</code>) so logging out protects your privacy on shared computers, and <code>Referrer-Policy: no-referrer</code> prevents external links from leaking Play Space URLs.</li>
  </ul>

  <h2>4. Self-Service Data Export &amp; Account Deletion</h2>
  <p>From your <a href="/profile.php">Profile</a> page at any time, you can:</p>
  <ul>
    <li><b>Download My Data (JSON):</b> Export a full copy of your profile, posts, ads, events, partner links, and sent messages.</li>
    <li><b>Delete My Account &amp; Erase All Data:</b> Permanently delete your account and cascade-erase all your profile info, posts, ads, partner links, and messages.</li>
  </ul>

  <h2>5. No Ad Trackers &amp; Personal Health Info Notice</h2>
  <p>Play Space uses zero third-party ad networks, data brokers, or tracking pixels — only a single strictly-necessary first-party login session cookie. Play Space is an adult social community (not a medical provider or healthcare entity) and collects zero structured medical/STI records; please never post medical records or anyone else's personal or health information.</p>
</div>
<?php ps_footer(); ?>
