<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();
  $db->prepare('INSERT INTO cruise_listings(user_id, title, area) VALUES(?, ?, ?)')
    ->execute([$user['id'], $_POST['title'] ?? '', $_POST['area'] ?? '']);
  header('Location: /cruise.php');
  exit;
}

$rows = $db->query("
  SELECT c.*, u.username, p.display_name
  FROM cruise_listings c
  JOIN users u ON u.id = c.user_id
  LEFT JOIN profiles p ON p.user_id = u.id
  ORDER BY c.created_at DESC
  LIMIT 50
")->fetchAll();

ps_header('Cruise', $user);
?>
<h1>Cruise</h1>
<p class="muted">Live or spontaneous meetups. Never post exact residential addresses &mdash; general landmarks or public cruising areas only.</p>

<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
  <label>Where / What
    <input name="title" placeholder="e.g. Near Central Park benches, looking to connect" required>
  </label>
  <label>Area / Landmark (general vicinity)
    <input name="area" placeholder="e.g. Downtown / 4th Street">
  </label>
  <button>Post Cruise Listing</button>
</form>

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

    <?php if($r['area']): ?>
      <div style="margin-top: 4px;"><span class="pill">📍 <?=ps_e($r['area'])?></span></div>
    <?php endif; ?>

    <div style="margin-top: 10px; display: flex; gap: 12px; font-size: 13px;">
      <?php if(!$isSelf): ?>
        <a class="btn btn-ghost" style="padding: 4px 10px; font-size: 12px;" href="/messages.php?dm=<?=$r['user_id']?>">Message Member</a>
        <a class="muted" style="align-self: center;" href="/report.php?type=cruise&id=<?=$r['id']?>">Report</a>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php if(empty($rows)) echo '<p class="muted">No active cruise listings right now.</p>'; ?>

<?php ps_footer(); ?>
