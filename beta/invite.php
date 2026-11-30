<?php
// Discreet / Stealth Invite Endpoint:
// Returns HTTP 200 (never 301/302) so iMessage, SMS/RCS, WhatsApp, Discord, and Signal
// link-preview crawlers display ONLY neutral "Private Invite" text with zero adult imagery on lock screens,
// while real browsers immediately navigate to the main site via JS.
require_once __DIR__.'/lib/db.php';
$c = ps_config();
$base_url = rtrim($c['site_url'] ?? 'https://play-space.net', '/');
$invite_url = $base_url . '/invite.php';
$target_url = $base_url . '/';
header('Cache-Control: no-store, no-cache, must-revalidate');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Private Invite</title>
  <meta name="robots" content="noindex, nofollow, noarchive">
  <meta name="description" content="Tap to open your private invitation.">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="PS">
  <meta property="og:title" content="Private Invite">
  <meta property="og:description" content="Tap to open your private invitation.">
  <meta property="og:url" content="<?=ps_e($invite_url)?>">
  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="Private Invite">
  <meta name="twitter:description" content="Tap to open your private invitation.">
  <script>window.location.replace(<?=json_encode($target_url)?>);</script>
</head>
<body style="margin:0;background:#0d0d0d;color:#f2f2f2;font:16px/1.5 system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;">
  <noscript>
    <p><a href="<?=ps_e($target_url)?>" style="color:#d4af37;font-weight:bold;">Continue to Invitation &rarr;</a></p>
  </noscript>
</body>
</html>
