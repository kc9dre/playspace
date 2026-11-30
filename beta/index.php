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
$ld = json_encode([
  '@context' => 'https://schema.org',
  '@graph'   => [
    [
      '@type'       => 'WebSite',
      'name'        => 'Play Space',
      'alternateName' => 'PlaySpace',
      'url'         => 'https://play-space.net/',
      'description' => 'Where real adults come to play — verified & free. Authentic 18+ adult social community with live-camera verification, free messaging, zero bots, zero coins, and zero ads.',
    ],
    [
      '@type'  => 'Organization',
      'name'   => 'Play Space',
      'url'    => 'https://play-space.net/',
      'logo'   => 'https://play-space.net/assets/logo.png',
      'slogan' => 'Where real adults come to play — verified & free.',
    ],
  ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

ps_header('Where real adults come to play — verified & free', null, false, [
  'public'      => true,
  'canonical'   => '/',
  'full_title'  => 'Play Space — 18+ Verified Adult Social Community | Free Messaging, Zero Bots',
  'description' => 'Where real adults come to play — verified & free. Join Play Space, the 18+ live-verified adult social, FWB, cruising, swingers, and kink community with free DMs, zero coins, and zero fake profiles.',
  'json_ld'     => $ld,
]);
?>
<?php if(!empty($_GET['account_deleted'])): ?>
  <div class="card" style="border: 1px solid #28a745; text-align: center;">
    <b style="color: #28a745;">Your account and personal data have been permanently erased.</b>
  </div>
<?php endif; ?>
<div class="hero-brand">
  <img class="hero-logo" src="/assets/logo.png" alt="Play Space">
  <h1 class="hero-title">PLAY SPACE</h1>
  <p class="hero-tagline">Where real adults come to play &mdash; verified &amp; free.</p>
  <div class="hero-cta">
    <a class="btn" href="/auth/register.php" style="padding: 12px 26px; font-size: 16px;">Create Account (18+)</a>
    <a class="btn btn-ghost" href="/auth/login.php" style="padding: 12px 26px; font-size: 16px;">Log In</a>
  </div>
</div>

<div class="card">
  <h2>The Play Space Standard</h2>
  <ul>
    <li><b>100% Verified Adults (18+):</b> Mandatory live-camera ID &amp; selfie check plus public sex offender registry screening. No bots, no fake profiles, no commercial scams.</li>
    <li><b>Never Sold &amp; Auto-Delete Guarantee:</b> Your data is <b>never sold</b> and verification info is used <b>only</b> to verify 18+ age and Sex Offender registry status &mdash; your ID and selfie are permanently erased the moment a decision is made.</li>
    <li><b>Truly Free Messaging:</b> No coins, no token fees, no paywalled chat, and no creator subscriptions.</li>
    <li><b>Discreet &amp; Safe:</b> Public feeds and profiles remain non-explicit. Intimate media is strictly confined to private direct messages between verified adults who have mutually opted in.</li>
    <li><b>Partner &amp; Poly Linking:</b> Link profiles with your significant other(s) while keeping completely independent accounts.</li>
  </ul>
</div>

<div class="card" style="margin-top: 16px;">
  <p class="muted" style="margin: 0; font-size: 14px;">
    By joining, you confirm that you are at least 18 years of age and agree to our
    <a href="/terms.php">Terms of Service</a> and <a href="/privacy.php">Privacy Policy</a>.
  </p>
</div>

<?php ps_footer(); ?>
