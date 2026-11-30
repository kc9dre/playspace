<?php
require_once __DIR__.'/../lib/auth.php';
ps_require_admin();
$user = ps_user();
$db = ps_db();
ps_ensure_sor_schema();

// Serve a verification image to admin only, never a public URL.
if(($_GET['img'] ?? '') && ($_GET['sub'] ?? '')){
  $s = $db->prepare('SELECT * FROM verification_submissions WHERE id=?');
  $s->execute([(int)$_GET['sub']]);
  $r = $s->fetch();
  $path = ($_GET['img'] === 'selfie') ? ($r['selfie_path'] ?? '') : ($r['id_path'] ?? '');
  if(!$r || !$path || !file_exists($path)){ http_response_code(404); exit; }
  header('Content-Type: image/jpeg');
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  readfile($path);
  exit;
}

$msg = '';
$err = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();
  $id = (int)($_POST['sub_id'] ?? 0);
  $act = $_POST['action'] ?? '';
  $s = $db->prepare('SELECT * FROM verification_submissions WHERE id=?');
  $s->execute([$id]);
  $r = $s->fetch();

  if($r){
    if($act === 'approve'){
      if(empty($_POST['sor_confirmed'])){
        $err = 'Cannot approve yet: you must check the legal name on the ID against the NSOPW Sex Offender Registry and check the confirmation box first.';
      } else {
        $db->prepare("UPDATE users SET verified=1, verified_at=NOW(), verification_status='approved', sor_checked=1, sor_checked_at=NOW() WHERE id=?")
          ->execute([$r['user_id']]);
        $db->prepare("UPDATE verification_submissions SET status='approved', sor_checked=1, reviewed_at=NOW(), reviewed_by=? WHERE id=?")
          ->execute([$user['id'], $id]);
        ps_purge_verification_files($id);
        $msg = 'Member approved, NSOPW check recorded, and ID + selfie images permanently deleted.';
      }
    }
    elseif($act === 'deny'){
      $db->prepare("UPDATE users SET verification_status='denied' WHERE id=?")->execute([$r['user_id']]);
      $db->prepare("UPDATE verification_submissions SET status='denied', deny_reason=?, reviewed_at=NOW(), reviewed_by=? WHERE id=?")
        ->execute([trim($_POST['reason'] ?? ''), $user['id'], $id]);
      ps_purge_verification_files($id);
      $msg = 'Submission denied (member may resubmit) and ID + selfie images permanently deleted.';
    }
    elseif($act === 'ban_registry'){
      $ban_note = trim($_POST['reason'] ?? '') ?: 'Failed mandatory safety / registry / age screening';
      $db->prepare("UPDATE users SET verified=0, verification_status='denied', is_banned=1, ban_reason=?, sor_checked=1, sor_checked_at=NOW() WHERE id=?")
        ->execute([$ban_note, $r['user_id']]);
      $db->prepare("UPDATE verification_submissions SET status='denied', sor_checked=1, deny_reason='Account permanently ineligible under Play Space safety policies.', reviewed_at=NOW(), reviewed_by=? WHERE id=?")
        ->execute([$user['id'], $id]);
      ps_purge_verification_files($id);
      $msg = 'Account permanently banned and ID + selfie images immediately deleted.';
    }
    elseif($act === 'hold'){
      $db->prepare("UPDATE verification_submissions SET status='hold' WHERE id=?")->execute([$id]);
      $msg = 'Submission placed on Hold.';
    }
  }
}

$rows = $db->query("
  SELECT v.*, u.username, u.dob, TIMESTAMPDIFF(YEAR, u.dob, CURDATE()) AS age
  FROM verification_submissions v
  JOIN users u ON u.id = v.user_id
  WHERE v.status IN ('in_review', 'hold') AND u.is_banned = 0
  ORDER BY v.submitted_at
")->fetchAll();

$GLOBALS['ps_pending'] = count($rows);
ps_header('Verification review — admin only', $user);
?>
<h1>Verification &amp; Registry Review</h1>
<p style="margin-bottom: 16px;">
  <a class="btn btn-ghost" href="/admin/reports.php">View Community Reports &rarr;</a>
</p>
<p class="muted">
  Separate from your profile. For every submission: (1) compare the live selfie to the government ID photo and verify DOB is 18+, and (2) search the legal First + Last Name (and State/ZIP) shown on the ID in the U.S. DOJ NSOPW Sex Offender Registry. Never type or save their legal name anywhere in Play Space. Approve, Deny, or Permanent Ban all auto-delete both images immediately.
</p>

<?php if($msg): ?><div class="card" style="border: 1px solid #28a745; color: #28a745; font-weight: bold;"><?=ps_e($msg)?></div><?php endif; ?>
<?php if($err): ?><div class="card" style="border: 1px solid #ff6b6b; color: #ff6b6b; font-weight: bold;"><?=ps_e($err)?></div><?php endif; ?>

<?php if(!$rows): ?>
  <p>No pending verifications.</p>
<?php endif; ?>

<?php foreach($rows as $r): ?>
  <div class="card">
    <div>
      <b><?=ps_e($r['username'])?></b> &mdash; DOB <?=ps_e($r['dob'])?> (age <?=ps_e($r['age'])?>) &mdash; submitted <?=ps_e($r['submitted_at'])?> &mdash; <span class="pill"><?=ps_e($r['status'])?></span>
    </div>

    <div style="margin-top: 10px; display: flex; gap: 8px; flex-wrap: wrap;">
      <a class="btn btn-ghost" href="?img=id&amp;sub=<?=$r['id']?>" target="_blank">1. View ID</a>
      <a class="btn btn-ghost" href="?img=selfie&amp;sub=<?=$r['id']?>" target="_blank">2. View Selfie</a>
      <a class="btn btn-ghost" href="https://www.nsopw.gov/" target="_blank" rel="noopener noreferrer">3. Search DOJ NSOPW (50 States) &#8599;</a>
      <a class="btn btn-ghost" style="font-size: 12px; padding: 8px 12px;" href="http://kspsor.state.ky.us/" target="_blank" rel="noopener noreferrer">KY Registry &#8599;</a>
      <a class="btn btn-ghost" style="font-size: 12px; padding: 8px 12px;" href="https://www.icrimewatch.net/indiana.php" target="_blank" rel="noopener noreferrer">IN Registry &#8599;</a>
    </div>

    <form method="post" style="margin-top: 14px; border-top: 1px solid var(--line); padding-top: 12px;">
      <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
      <input type="hidden" name="sub_id" value="<?=$r['id']?>">

      <label style="display: block; margin-bottom: 10px; color: var(--gold);">
        <input type="checkbox" name="sor_confirmed" value="1" style="width: auto; margin: 0 8px 0 0;">
        NSOPW Sex Offender Registry checked (no match) &amp; 18+ live ID/selfie verified
      </label>

      <label>Deny / internal ban note (deny reason is shown to member on normal Deny so they can resubmit)
        <input name="reason" placeholder="e.g. Glare on ID DOB — please retake clearly">
      </label>

      <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <button name="action" value="approve">Approve &amp; Purge Images</button>
        <button name="action" value="deny" class="btn-ghost">Deny (Allow Resubmit)</button>
        <button name="action" value="hold" class="btn-ghost">Hold</button>
        <button name="action" value="ban_registry" style="background: #dc3545; color: #fff;" onclick="return confirm('Permanently ban this account/email (Registry match or underage) and immediately purge both images?');">
          Permanent Ban (Registry Match / Underage)
        </button>
      </div>
    </form>
  </div>
<?php endforeach; ?>
<?php ps_footer(); ?>
