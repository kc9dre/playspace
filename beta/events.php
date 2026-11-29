<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();
  if(!empty($_POST['rsvp_toggle'])){
    $eid = (int)$_POST['rsvp_toggle'];
    $chk = $db->prepare('SELECT 1 FROM event_rsvps WHERE event_id=? AND user_id=?');
    $chk->execute([$eid, $user['id']]);
    if($chk->fetch()){
      $db->prepare('DELETE FROM event_rsvps WHERE event_id=? AND user_id=?')->execute([$eid, $user['id']]);
    } else {
      $db->prepare('INSERT IGNORE INTO event_rsvps(event_id, user_id) VALUES(?, ?)')->execute([$eid, $user['id']]);
    }
  } else {
    $title = trim($_POST['title'] ?? '');
    if($title !== ''){
      $db->prepare('INSERT INTO events(user_id, title, area, event_date, visibility) VALUES(?, ?, ?, ?, ?)')
        ->execute([$user['id'], $title, $_POST['area'] ?? '', $_POST['event_date'] ?: null, $_POST['visibility'] ?? 'public']);
    }
  }
  header('Location: /events.php');
  exit;
}

$rows = $db->query("
  SELECT e.*, u.username, p.display_name,
    (SELECT COUNT(*) FROM event_rsvps r WHERE r.event_id = e.id) AS rsvps,
    (SELECT COUNT(*) FROM event_rsvps r WHERE r.event_id = e.id AND r.user_id = {$user['id']}) AS has_rsvped
  FROM events e
  JOIN users u ON u.id = e.user_id
  LEFT JOIN profiles p ON p.user_id = u.id
  ORDER BY e.event_date IS NULL, e.event_date ASC, e.created_at DESC
  LIMIT 50
")->fetchAll();

ps_header('Events', $user);
?>
<h1>Events</h1>

<form method="post" class="card">
  <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
  <label>Event Title
    <input name="title" required placeholder="e.g. Private Kink / Munch Night">
  </label>
  <label>Area / Neighborhood (Never exact residential address)
    <input name="area" placeholder="e.g. Highlands / Bardstown Rd">
  </label>
  <label>Date
    <input type="date" name="event_date">
  </label>
  <label>Visibility
    <select name="visibility">
      <option value="public">Public to verified members</option>
      <option value="invite_only">Invite-only</option>
    </select>
  </label>
  <button>Create Event</button>
</form>

<?php foreach($rows as $r):
  $isSelf = ((int)$r['user_id'] === (int)$user['id']);
  $hasRsvped = ((int)$r['has_rsvped'] > 0);
?>
  <div class="card">
    <div style="display: flex; justify-content: space-between; align-items: baseline;">
      <b><?=ps_e($r['title'])?></b>
      <span class="muted" style="font-size: 13px;">
        📅 <?=ps_e($r['event_date'] ?: 'TBD')?> &bull; 👥 <?=ps_e($r['rsvps'])?> RSVPs
      </span>
    </div>

    <p style="margin: 6px 0;">
      Host: <a href="/profile.php?u=<?=urlencode($r['username'])?>"><?=ps_e($r['display_name'] ?: $r['username'])?></a>
      <?php if($r['area']): ?> &bull; 📍 <?=ps_e($r['area'])?><?php endif; ?>
      &bull; <span class="pill" style="font-size: 11px;"><?=ps_e($r['visibility'])?></span>
    </p>

    <div style="margin-top: 10px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
      <form method="post" style="display: inline;">
        <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
        <input type="hidden" name="rsvp_toggle" value="<?=$r['id']?>">
        <button class="<?= $hasRsvped ? 'btn-ghost' : 'btn' ?>" style="padding: 6px 14px; font-size: 13px;">
          <?= $hasRsvped ? '✓ Attending (Cancel RSVP)' : 'RSVP to Attend' ?>
        </button>
      </form>

      <?php if(!$isSelf): ?>
        <a class="btn btn-ghost" style="padding: 6px 12px; font-size: 13px;" href="/messages.php?dm=<?=$r['user_id']?>">Message Host</a>
        <a class="muted" style="font-size: 12px;" href="/report.php?type=event&id=<?=$r['id']?>">Report</a>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>

<?php if(empty($rows)) echo '<p class="muted">No events planned yet. Schedule one above.</p>'; ?>

<?php ps_footer(); ?>
