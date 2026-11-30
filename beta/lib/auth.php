<?php
$ps_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
@ini_set('session.gc_maxlifetime', '2592000'); // 30-day multi-device persistence
if (PHP_VERSION_ID >= 70300) {
  session_set_cookie_params([
    'lifetime' => 2592000,
    'path'     => '/',
    'secure'   => $ps_https,
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
} else {
  session_set_cookie_params(2592000, '/; samesite=Lax', '', $ps_https, true);
}
session_start();
require_once __DIR__.'/db.php';

function ps_user(){
  if(empty($_SESSION['uid'])) return null;
  ps_ensure_sor_schema();
  $s=ps_db()->prepare('SELECT u.*,p.display_name,p.bio,p.role,p.height_in,p.age_display,p.cat_cruising,p.cat_fwb,p.cat_social,p.cat_swingers,p.cat_kink,p.explicit_optin,p.setup_completed FROM users u LEFT JOIN profiles p ON p.user_id=u.id WHERE u.id=?');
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

function ps_nav_active($needle){
  $cur = $_SERVER['SCRIPT_NAME'] ?? '';
  return (strpos($cur, $needle) !== false) ? 'active' : '';
}

function ps_get_role_tags(){
  ps_ensure_sor_schema();
  try {
    return ps_db()->query('SELECT id, tag, tag_key, use_count FROM role_tags ORDER BY use_count DESC, tag ASC LIMIT 120')->fetchAll();
  } catch (Throwable $e) {
    return [];
  }
}

function ps_parse_role_tags($role_str){
  $role_str = trim((string)$role_str);
  if($role_str === '') return [];
  $parts = preg_split('/\s*(?:•|\x{2022}|,|\|)\s*/u', $role_str);
  $out = [];
  foreach($parts as $p){
    $p = trim($p);
    if($p !== '') $out[] = $p;
  }
  return $out;
}

function ps_save_role_tags($selected_arr, $custom_raw, $user_id){
  ps_ensure_sor_schema();
  $db = ps_db();
  $items = [];
  if(is_array($selected_arr)){
    foreach($selected_arr as $s) $items[] = (string)$s;
  }
  $custom_raw = trim((string)$custom_raw);
  if($custom_raw !== ''){
    foreach(explode(',', $custom_raw) as $c) $items[] = trim($c);
  }

  $clean = [];
  $seen = [];
  foreach($items as $raw){
    // Allow letters, numbers, spaces, /, -, &, +, '
    $t = preg_replace('/[^\p{L}\p{N}\s\/\-\&\+\']/u', '', trim($raw));
    $t = preg_replace('/\s+/', ' ', $t);
    $t = function_exists('mb_substr') ? mb_substr($t, 0, 36, 'UTF-8') : substr($t, 0, 36);
    $t = trim($t);
    if($t === '' || strlen($t) < 2) continue;
    $k = function_exists('mb_strtolower') ? mb_strtolower($t, 'UTF-8') : strtolower($t);
    if(isset($seen[$k])) continue;
    $seen[$k] = true;
    $clean[] = [$t, $k];
  }

  $ins = $db->prepare('INSERT INTO role_tags (tag, tag_key, created_by, use_count) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE use_count = use_count + 1');
  $out_tags = [];
  foreach($clean as $pair){
    try {
      $ins->execute([$pair[0], $pair[1], (int)$user_id]);
    } catch (Throwable $e) {}
    $out_tags[] = $pair[0];
  }

  $joined = implode(' • ', $out_tags);
  return function_exists('mb_substr') ? mb_substr($joined, 0, 500, 'UTF-8') : substr($joined, 0, 500);
}

function ps_header($title, $user=null, $wide=false, $seo=[]){
  if($user){
    header('Cache-Control: private, no-store, no-cache, must-revalidate');
  }
  $c = ps_config();
  $site_name = $c['site_name'] ?? 'Play Space';
  $base_url = rtrim($c['site_url'] ?? 'https://play-space.net', '/');
  $is_public = !$user && !empty($seo['public']);
  $full_title = $seo['full_title'] ?? ($title . ' — ' . $site_name);
  $desc = $seo['description'] ?? 'Play Space is an authentic 18+ verified adult social community — real people, free messaging, cruising, FWB, social, swingers, and kink connections with zero bots, zero coins, and zero ads.';
  $canon_path = $seo['canonical'] ?? '/';
  $canon_url = $base_url . $canon_path;
  $og_img = $base_url . '/assets/og-card.jpg';
  $GLOBALS['_ps_header_user'] = $user;
  $pending_ver = $GLOBALS['ps_pending'] ?? null;
  $open_rep = null;
  if($user && !empty($user['is_admin'])){
    try {
      $db = ps_db();
      if($pending_ver === null){
        $pending_ver = (int)$db->query("SELECT COUNT(*) FROM verification_submissions v JOIN users u ON u.id=v.user_id WHERE v.status IN ('in_review','hold') AND u.is_banned=0")->fetchColumn();
      }
      $open_rep = (int)$db->query("SELECT COUNT(*) FROM reports WHERE status='open'")->fetchColumn();
    } catch(Exception $e) {}
  }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <title><?=ps_e($full_title)?></title>
  <meta name="theme-color" content="#0a0a10">
  <meta name="rating" content="adult">
  <meta name="RATING" content="RTA-5042-1996-1400-1577-RTA">
  <?php if($is_public): ?>
    <meta name="robots" content="index, follow, max-image-preview:large">
    <meta name="description" content="<?=ps_e($desc)?>">
    <link rel="canonical" href="<?=ps_e($canon_url)?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?=ps_e($site_name)?>">
    <meta property="og:title" content="<?=ps_e($full_title)?>">
    <meta property="og:description" content="<?=ps_e($desc)?>">
    <meta property="og:url" content="<?=ps_e($canon_url)?>">
    <meta property="og:image" content="<?=ps_e($og_img)?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Play Space — Where real adults come to play — verified &amp; free.">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?=ps_e($full_title)?>">
    <meta name="twitter:description" content="<?=ps_e($desc)?>">
    <meta name="twitter:image" content="<?=ps_e($og_img)?>">
    <?php if(!empty($seo['json_ld'])): ?>
      <script type="application/ld+json"><?=$seo['json_ld']?></script>
    <?php endif; ?>
  <?php else: ?>
    <meta name="robots" content="noindex, nofollow, noarchive">
  <?php endif; ?>
  <link rel="icon" type="image/png" href="/assets/favicon.png">
  <link rel="apple-touch-icon" href="/assets/favicon.png">
  <link rel="stylesheet" href="/assets/style.css">
</head>
<body class="<?=$user ? 'has-dock' : ''?>">
<header class="top">
  <div class="top-inner">
    <a class="brand" href="/">
      <img class="brand-logo" src="/assets/logo.png" alt="">
      <span><?=ps_e($c['site_name']??'Play Space')?></span>
    </a>
    <?php if($user): ?>
      <nav class="desktop-tabs" aria-label="Main navigation">
        <a class="<?=ps_nav_active('/feed.php')?>" href="/feed.php">Feed</a>
        <a class="<?=ps_nav_active('/cruise.php')?>" href="/cruise.php">Cruise</a>
        <a class="<?=ps_nav_active('/connect.php')?>" href="/connect.php">Connect</a>
        <a class="<?=ps_nav_active('/events.php')?>" href="/events.php">Events</a>
        <a class="<?=ps_nav_active('/messages.php')?>" href="/messages.php">Messages</a>
        <a class="<?=ps_nav_active('/profile.php')?>" href="/profile.php">Profile</a>
      </nav>
      <div class="top-util">
        <?php if($user['is_admin']): ?>
          <a class="<?=ps_nav_active('/admin/review.php')?>" href="/admin/review.php">Review<?php if(!empty($pending_ver)): ?> <span class="badge"><?=(int)$pending_ver?></span><?php endif; ?></a>
          <a class="<?=ps_nav_active('/admin/reports.php')?>" href="/admin/reports.php">Reports<?php if(!empty($open_rep)): ?> <span class="badge"><?=(int)$open_rep?></span><?php endif; ?></a>
        <?php endif; ?>
        <a class="logout-link" href="/auth/logout.php">Log out</a>
      </div>
    <?php else: ?>
      <nav class="top-util">
        <a href="/auth/login.php">Log in</a>
        <a class="btn" style="padding:7px 14px; font-size:13px;" href="/auth/register.php">Sign up</a>
      </nav>
    <?php endif; ?>
  </div>
</header>
<main class="wrap <?=$wide ? 'wrap-wide' : ''?>">
<?php
}

function ps_footer(){
  $user = $GLOBALS['_ps_header_user'] ?? null;
?>
</main>
<footer class="foot">
  <p><b style="color:var(--gold);">Play Space</b> &mdash; Where real adults come to play &mdash; verified &amp; free.</p>
  <p>18+ only &bull; Data is never sold &bull; No ads &bull; No coins &bull; No fake profiles</p>
  <p><a href="/terms.php">Terms of Service</a> &bull; <a href="/privacy.php">Privacy Policy</a></p>
</footer>
<?php if($user): ?>
<nav class="mobile-dock" aria-label="Mobile navigation">
  <a class="<?=ps_nav_active('/feed.php')?>" href="/feed.php">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5z"/></svg>
    <span>Feed</span>
  </a>
  <a class="<?=ps_nav_active('/cruise.php')?>" href="/cruise.php">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-5.6-7-11a7 7 0 1 1 14 0c0 5.4-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
    <span>Cruise</span>
  </a>
  <a class="<?=ps_nav_active('/connect.php')?>" href="/connect.php">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    <span>Connect</span>
  </a>
  <a class="<?=ps_nav_active('/events.php')?>" href="/events.php">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
    <span>Events</span>
  </a>
  <a class="<?=ps_nav_active('/messages.php')?>" href="/messages.php">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    <span>Chat</span>
  </a>
  <a class="<?=ps_nav_active('/profile.php')?>" href="/profile.php">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
    <span>Profile</span>
  </a>
</nav>
<?php endif; ?>
</body>
</html>
<?php
}
