<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

// Show the guided interview setup once for brand-new verified members with an empty profile
if(empty($user['setup_completed']) && trim((string)($user['bio'] ?? '')) === '' && trim((string)($user['role'] ?? '')) === ''){
  header('Location: /setup.php');
  exit;
}

$partners = ps_get_partners($user['id']);

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();
  $part = 'Just me';
  if(!empty($_POST['participating_partners']) && is_array($_POST['participating_partners'])){
    $names = array_map('trim', $_POST['participating_partners']);
    if(!empty($names)) $part = implode(', ', $names);
  } elseif(!empty($_POST['participating_custom'])){
    $part = trim($_POST['participating_custom']);
  }

  $body = trim($_POST['body'] ?? '');
  if($body !== ''){
    $db->prepare('INSERT INTO posts(user_id, body, tags, participating) VALUES(?, ?, ?, ?)')
      ->execute([$user['id'], $body, $_POST['tags'] ?? '', $part]);
  }
  header('Location: /feed.php');
  exit;
}

$raw_posts = $db->query("
  SELECT p.*, u.username, pr.display_name
  FROM posts p
  JOIN users u ON u.id = p.user_id
  LEFT JOIN profiles pr ON pr.user_id = u.id
  WHERE u.is_banned = 0
  ORDER BY p.created_at DESC
  LIMIT 80
")->fetchAll();

// Filter posts by the viewer's enabled category toggles (Swingers & Kink are opt-in only)
$posts = [];
foreach($raw_posts as $rp){
  if((int)$rp['user_id'] !== (int)$user['id'] && trim($rp['tags'] ?? '') !== ''){
    $tl = strtolower($rp['tags']);
    if(strpos($tl, 'kink') !== false && empty($user['cat_kink'])) continue;
    if(strpos($tl, 'swinger') !== false && empty($user['cat_swingers'])) continue;
    if(strpos($tl, 'cruis') !== false && empty($user['cat_cruising'])) continue;
    if(strpos($tl, 'fwb') !== false && empty($user['cat_fwb'])) continue;
    if(strpos($tl, 'social') !== false && empty($user['cat_social'])) continue;
  }
  $posts[] = $rp;
  if(count($posts) >= 50) break;
}

ps_header('Feed', $user);
?>
<h1>Feed</h1>

<!-- Create Post Form -->
<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
  <textarea name="body" placeholder="Share something with the community…" required rows="3"></textarea>
  
  <label>Tags (e.g. cruising, fwb, social, kink)
    <input name="tags" placeholder="e.g. social, fwb">
  </label>

  <label>Who's participating? (Solo by default)</label>
  <div style="margin-bottom: 12px; font-size: 14px;">
    <?php if(!empty($partners)): ?>
      <label style="font-weight: normal; margin-right: 12px;">
        <input type="checkbox" name="participating_custom" value="Just me" checked> Solo (Just me)
      </label>
      <?php foreach($partners as $lp): ?>
        <label style="font-weight: normal; margin-right: 12px;">
          <input type="checkbox" name="participating_partners[]" value="<?=ps_e($lp['display_name'] ?: $lp['username'])?>">
          With <?=ps_e($lp['display_name'] ?: $lp['username'])?>
        </label>
      <?php endforeach; ?>
    <?php else: ?>
      <input name="participating_custom" value="Just me" placeholder="Just me">
    <?php endif; ?>
  </div>

  <button>Share Post</button>
</form>

<!-- Posts Stream -->
<?php foreach($posts as $p):
  $isSelf = ((int)$p['user_id'] === (int)$user['id']);
?>
  <div class="card">
    <div style="display: flex; justify-content: space-between; align-items: baseline;">
      <b>
        <a href="/profile.php?u=<?=urlencode($p['username'])?>"><?=ps_e($p['display_name'] ?: $p['username'])?></a>
      </b>
      <span class="muted" style="font-size: 12px;"><?=ps_e($p['created_at'])?></span>
    </div>

    <div style="margin: 8px 0; white-space: pre-wrap;"><?=nl2br(ps_e($p['body']))?></div>

    <?php if($p['participating'] && $p['participating'] !== 'Just me'): ?>
      <span class="pill" style="font-size: 12px;">With <?=ps_e($p['participating'])?> &bull; participating</span>
    <?php endif; ?>

    <?php if($p['tags']): ?>
      <span class="muted" style="font-size: 13px; margin-left: 6px;">#<?=ps_e($p['tags'])?></span>
    <?php endif; ?>

    <div style="margin-top: 10px; display: flex; gap: 12px; font-size: 13px;">
      <?php if(!$isSelf): ?>
        <a class="btn btn-ghost" style="padding: 4px 10px; font-size: 12px;" href="/messages.php?dm=<?=$p['user_id']?>">Message</a>
        <a class="muted" style="align-self: center;" href="/report.php?type=post&id=<?=$p['id']?>">Report</a>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php if(empty($posts)) echo '<p class="muted">No posts yet &mdash; be the first to share one above.</p>'; ?>

<?php ps_footer(); ?>
