<?php
session_start();
require_once __DIR__.'/db.php';

function ps_user(){
  if(empty($_SESSION['uid'])) return null;
  ps_ensure_sor_schema();
  $s=ps_db()->prepare('SELECT u.*,p.display_name,p.bio,p.role,p.height_in,p.age_display,p.cat_cruising,p.cat_fwb,p.cat_social,p.cat_swingers,p.cat_kink,p.explicit_optin FROM users u LEFT JOIN profiles p ON p.user_id=u.id WHERE u.id=?');
  $s->execute([$_SESSION['uid']]);
  $row = $s->fetch() ?: null;
  if($row && !empty($row['is_banned'])){
    $_SESSION = [];
    if(session_status() === PHP_SESSION_ACTIVE) @session_destroy();
    return null;
  }
  return $row;
}

function ps_require_login(){
  if(!ps_user()){ header('Location: /auth/login.php'); exit; }
}

function ps_require_verified(){
  $u=ps_user();
  if(!$u || !$u['verified']){ header('Location: /verify.php'); exit; }
}

function ps_require_admin(){
  $u=ps_user();
  if(!$u || !$u['is_admin']){ http_response_code(403); die('Admin only.'); }
}

// Delete ID+selfie blobs on a final decision; keep only verified flag, DOB (on users), verified_at.
function ps_purge_verification_files($submission_id){
  $db=ps_db();
  $s=$db->prepare('SELECT id_path,selfie_path FROM verification_submissions WHERE id=?');
  $s->execute([$submission_id]);
  $r=$s->fetch();
  if($r){
    foreach(['id_path','selfie_path'] as $k){
      if(!empty($r[$k]) && file_exists($r[$k])) @unlink($r[$k]);
    }
    $db->prepare('UPDATE verification_submissions SET id_path=NULL,selfie_path=NULL WHERE id=?')->execute([$submission_id]);
  }
}

// Helper: fetch accepted partners for a user
function ps_get_partners($user_id){
  $db=ps_db();
  $s=$db->prepare("SELECT pl.*, u.id AS partner_uid, u.username, p.display_name FROM partner_links pl JOIN users u ON u.id=CASE WHEN pl.requester_id=? THEN pl.partner_id ELSE pl.requester_id END LEFT JOIN profiles p ON p.user_id=u.id WHERE (pl.requester_id=? OR pl.partner_id=?) AND pl.status='accepted'");
  $s->execute([$user_id, $user_id, $user_id]);
  return $s->fetchAll();
}

function ps_header($title, $user=null){
  $c=ps_config();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?=ps_e($title)?> — <?=ps_e($c['site_name']??'Play Space')?></title>
  <link rel="icon" type="image/png" href="/assets/favicon.png">
  <link rel="apple-touch-icon" href="/assets/favicon.png">
  <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="top">
  <a class="brand" href="/">
    <img class="brand-logo" src="/assets/logo.png" alt="">
    <span><?=ps_e($c['site_name']??'Play Space')?></span>
  </a>
  <nav>
    <?php if($user): ?>
      <a href="/feed.php">Feed</a>
      <a href="/cruise.php">Cruise</a>
      <a href="/connect.php">Connect</a>
      <a href="/events.php">Events</a>
      <a href="/messages.php">Messages</a>
      <a href="/profile.php">Profile</a>
      <?php if($user['is_admin']): ?>
        <a href="/admin/review.php">Review <span class="badge"><?=ps_e($GLOBALS['ps_pending']??'')?></span></a>
        <a href="/admin/reports.php">Reports</a>
      <?php endif; ?>
      <a href="/auth/logout.php">Log out</a>
    <?php else: ?>
      <a href="/auth/login.php">Log in</a>
      <a href="/auth/register.php">Sign up</a>
    <?php endif; ?>
  </nav>
</header>
<main class="wrap">
<?php
}

function ps_footer(){
?>
</main>
<footer class="foot">
  <p><b style="color:var(--gold);">Play Space</b> &mdash; Where real adults come to play &mdash; verified &amp; free.</p>
  <p>18+ only &bull; No ads &bull; No coins &bull; No fake profiles</p>
  <p><a href="/terms.php">Terms of Service</a> &bull; <a href="/privacy.php">Privacy Policy</a></p>
</footer>
</body>
</html>
<?php
}
