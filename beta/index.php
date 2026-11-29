<?php
require_once __DIR__.'/lib/auth.php';
$user = ps_user();
if($user){
  if($user['verified']){
    header('Location: /feed.php');
    exit;
  }
  header('Location: /verify.php');
  exit;
}
ps_header('Authentic Adult Community & Cruising — 18+');
?>
<h1>Play Space</h1>
<p style="font-size: 18px; color: var(--gold); margin-top: -6px;">
  An authentic, 18+ spicy social community &mdash; real people only, free messaging, no coins, no ads.
</p>

<div style="margin: 20px 0; display: flex; gap: 12px; flex-wrap: wrap;">
  <a class="btn" href="/auth/register.php" style="padding: 12px 24px; font-size: 16px;">Create Account (18+)</a>
  <a class="btn btn-ghost" href="/auth/login.php" style="padding: 12px 24px; font-size: 16px;">Log In</a>
</div>

<div class="card">
  <h2>The Play Space Standard</h2>
  <ul>
    <li><b>100% Verified Adults (18+):</b> Mandatory live-camera verification. No bots, no fake profiles, no commercial scams.</li>
    <li><b>Auto-Delete Privacy Guarantee:</b> Your government ID and selfie are automatically purged from our servers the moment a verification decision is made.</li>
    <li><b>Truly Free Messaging:</b> No coins, no token fees, no paywalled chat, and no subscription paywalls.</li>
    <li><b>Discreet & Safe:</b> Public feeds and profiles remain non-explicit. Intimate media is strictly confined to private direct messages between verified adults who have mutually opted in.</li>
    <li><b>Partner & Poly Linking:</b> Link profiles with your significant other(s) while keeping completely independent accounts.</li>
  </ul>
</div>

<div class="card" style="margin-top: 16px;">
  <p class="muted" style="margin: 0; font-size: 14px;">
    By joining, you confirm that you are at least 18 years of age and agree to our
    <a href="/terms.php">Terms of Service</a> and <a href="/privacy.php">Privacy Policy</a>.
  </p>
</div>

<?php ps_footer(); ?>
