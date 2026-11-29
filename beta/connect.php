<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

$partners = ps_get_partners($user['id']);

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();
  
  // Build participating string from solo / partners
  $part = 'Just me';
  if(!empty($_POST['participating_partners']) && is_array($_POST['participating_partners'])){
    $names = array_map('trim', $_POST['participating_partners']);
    if(!empty($names)) $part = implode(', ', $names);
  } elseif(!empty($_POST['participating_custom'])){
    $part = trim($_POST['participating_custom']);
  }

  $db->prepare('INSERT INTO connect_ads(user_id, title, body, participating) VALUES(?, ?, ?, ?)')
    ->execute([$user['id'], $_POST['title'] ?? '', $_POST['body'] ?? '', $part]);
  header('Location: /connect.php');
  exit;
}

$rows = $db->query("
  SELECT c.*, u.username, p.display_name
  FROM connect_ads c
  JOIN users u ON u.id = c.user_id
  LEFT JOIN profiles p ON p.user_id = u.id
  ORDER BY c.created_at DESC
  LIMIT 50
")->fetchAll();

$members = $db->query("
  SELECT u.id, u.username, p.display_name
  FROM users u
  LEFT JOIN profiles p ON p.user_id = u.id
  WHERE u.verified = 1 AND u.id != {$user['id']}
  ORDER BY u.username
  LIMIT 100
")->fetchAll();

ps_header('Connect', $user);
?>
<h1>Connect</h1>

<!-- Post Connect Ad Form -->
<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
  <label>Headline
    <input name="title" required placeholder="e.g. Seeking ongoing discreet FWB">
  </label>
  <label>About you / what you are looking for
    <textarea name="body" required rows="3" placeholder="Describe your interests, boundaries, and ideal connection…"></textarea>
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

  <button>Post Connect Ad</button>
</form>

<!-- Verified Members Directory -->
<h2>Verified Members</h2>
<div style="margin-bottom: 20px; display: flex; flex-wrap: wrap; gap: 8px;">
  <?php foreach($members as $m): ?>
    <div class="pill" style="padding: 4px 10px; display: inline-flex; align-items: center; gap: 6px;">
      <a href="/profile.php?u=<?=urlencode($m['username'])?>" style="text-decoration: none; font-weight: bold;">
        <?=ps_e($m['display_name'] ?: $m['username'])?>
      </a>
      <a href="/messages.php?dm=<?=$m['id']?>" title="Send Message" style="font-size: 12px; text-decoration: underline;">
        Message
      </a>
    </div>
  <?php endforeach; ?>
  <?php if(empty($members)) echo '<p class="muted">No other verified members listed yet.</p>'; ?>
</div>

<!-- Connect Ads Feed -->
<h2>Personal Ads</h2>
<?php foreach($rows as $r):
  $isSelf = ((int)$r['user_id'] === (int)$user['id']);
?>
  <div class="card">
    <div style="display: flex; justify-content: space-between; align-items: baseline;">
      <b>
        <a href="/profile.php?u=<?=urlencode($r['username'])?>"><?=ps_e($r['display_name'] ?: $r['username'])?></a>
        &mdash; <?=ps_e($r['title'])?>
      </b>
      <span class="muted" style="font-size: 12px;"><?=ps_e($r['created_at'])?></span>
    </div>

    <div style="margin: 8px 0; white-space: pre-wrap;"><?=nl2br(ps_e($r['body']))?></div>

    <?php if($r['participating']): ?>
      <span class="pill" style="font-size: 12px;">With <?=ps_e($r['participating'])?> &bull; participating</span>
    <?php endif; ?>

    <div style="margin-top: 10px; display: flex; gap: 12px; font-size: 13px;">
      <?php if(!$isSelf): ?>
        <a class="btn btn-ghost" style="padding: 4px 10px; font-size: 12px;" href="/messages.php?dm=<?=$r['user_id']?>">Message Member</a>
        <a class="muted" style="align-self: center;" href="/report.php?type=ad&id=<?=$r['id']?>">Report</a>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php if(empty($rows)) echo '<p class="muted">No ads posted yet. Be the first to share one above.</p>'; ?>

<?php ps_footer(); ?>
