<?php
require_once __DIR__.'/../lib/auth.php';
ps_require_admin();
$user = ps_user();
$db = ps_db();

$msg = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();
  $rid = (int)($_POST['report_id'] ?? 0);
  $act = $_POST['action'] ?? '';

  $rep_stmt = $db->prepare('SELECT * FROM reports WHERE id=?');
  $rep_stmt->execute([$rid]);
  $r = $rep_stmt->fetch();

  if($r){
    if($act === 'dismiss' || $act === 'review'){
      $db->prepare("UPDATE reports SET status='reviewed' WHERE id=?")->execute([$rid]);
      $msg = "Report #$rid marked as reviewed.";
    } elseif($act === 'delete_content'){
      $t_type = $r['target_type'];
      $t_id = (int)$r['target_id'];
      if($t_type === 'post') $db->prepare('DELETE FROM posts WHERE id=?')->execute([$t_id]);
      elseif($t_type === 'ad') $db->prepare('DELETE FROM connect_ads WHERE id=?')->execute([$t_id]);
      elseif($t_type === 'message') $db->prepare('DELETE FROM messages WHERE id=?')->execute([$t_id]);
      elseif($t_type === 'cruise') $db->prepare('DELETE FROM cruise_listings WHERE id=?')->execute([$t_id]);
      elseif($t_type === 'event') $db->prepare('DELETE FROM events WHERE id=?')->execute([$t_id]);

      $db->prepare("UPDATE reports SET status='actioned' WHERE id=?")->execute([$rid]);
      $msg = "Reported $t_type #$t_id deleted and report closed.";
    } elseif($act === 'ban_user'){
      $t_type = $r['target_type'];
      $t_id = (int)$r['target_id'];
      $target_user_id = 0;
      if($t_type === 'user') $target_user_id = $t_id;
      elseif($t_type === 'post') $target_user_id = (int)$db->query("SELECT user_id FROM posts WHERE id=$t_id")->fetchColumn();
      elseif($t_type === 'ad') $target_user_id = (int)$db->query("SELECT user_id FROM connect_ads WHERE id=$t_id")->fetchColumn();
      elseif($t_type === 'message') $target_user_id = (int)$db->query("SELECT user_id FROM messages WHERE id=$t_id")->fetchColumn();

      if($target_user_id > 0 && $target_user_id !== (int)$user['id']){
        ps_ensure_sor_schema();
        $db->prepare("UPDATE users SET verified=0, verification_status='denied', is_banned=1, ban_reason='Banned via moderation report' WHERE id=?")->execute([$target_user_id]);
        $db->prepare("UPDATE reports SET status='actioned' WHERE id=?")->execute([$rid]);
        $msg = "User #$target_user_id permanently banned and report actioned.";
      }
    }
  }

  // Allow admin to delete an inappropriate/spammy user-submitted role tag
  if(!empty($_POST['delete_role_tag_id'])){
    $tid = (int)$_POST['delete_role_tag_id'];
    $db->prepare('DELETE FROM role_tags WHERE id=?')->execute([$tid]);
    $msg = "Community role tag #$tid deleted.";
  }
}

$reports = $db->query("
  SELECT r.*, u.username AS reporter_username
  FROM reports r
  JOIN users u ON u.id = r.reporter_id
  WHERE r.status = 'open'
  ORDER BY r.created_at DESC
")->fetchAll();

ps_header('Moderation Reports — Admin', $user);
?>
<h1>Moderation & Reports Triage</h1>
<p class="muted">Review community reports. Content must comply with adult consent, 18+ age verification, and no public nudity.</p>

<?php if($msg): ?><p style="color: #28a745; font-weight: bold;"><?=ps_e($msg)?></p><?php endif; ?>

<?php if(empty($reports)): ?>
  <p>No open reports &mdash; all caught up!</p>
<?php else: ?>
  <?php foreach($reports as $r): ?>
    <div class="card" style="border-left: 3px solid #ff6b6b;">
      <div style="display: flex; justify-content: space-between; align-items: baseline;">
        <b>Report #<?=$r['id']?> &mdash; <?=ps_e(strtoupper($r['target_type']))?> #<?=$r['target_id']?></b>
        <span class="muted" style="font-size: 12px;"><?=ps_e($r['created_at'])?></span>
      </div>

      <p style="margin: 6px 0;">
        Reported by: <b><?=ps_e($r['reporter_username'])?></b>
      </p>

      <div class="card" style="background: #111; margin: 8px 0;">
        <b>Reason:</b><br>
        <?=nl2br(ps_e($r['reason']))?>
      </div>

      <form method="post" style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px;">
        <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
        <input type="hidden" name="report_id" value="<?=$r['id']?>">
        
        <button name="action" value="review" class="btn-ghost" style="padding: 6px 12px; font-size: 13px;">Dismiss / Mark Reviewed</button>
        <button name="action" value="delete_content" style="padding: 6px 12px; font-size: 13px; background: #e0a800; color: #000;">Delete Target Content</button>
        <button name="action" value="ban_user" style="padding: 6px 12px; font-size: 13px; background: #dc3545; color: #fff;" onclick="return confirm('Ban and unverify this member?');">Ban Author / Member</button>
      </form>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<details class="card" style="margin-top: 24px;">
  <summary style="cursor: pointer; color: var(--gold); font-weight: bold;">Manage Shared Role / Seeking Tags</summary>
  <p class="muted" style="font-size: 13px;">Delete any spammy or inappropriate member-created tags.</p>
  <div style="display: flex; flex-wrap: wrap; gap: 8px;">
    <?php foreach(ps_get_role_tags() as $rt): ?>
      <form method="post" style="display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--line); padding: 4px 10px; border-radius: 999px;" onsubmit="return confirm('Delete tag <?=ps_e($rt['tag'])?>?');">
        <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
        <input type="hidden" name="delete_role_tag_id" value="<?=$rt['id']?>">
        <span style="font-size: 13px;"><?=ps_e($rt['tag'])?> <span class="muted">(<?=(int)$rt['use_count']?>)</span></span>
        <button style="padding: 2px 7px; min-height: 22px; font-size: 11px; background: #dc3545; color: #fff;">&times;</button>
      </form>
    <?php endforeach; ?>
  </div>
</details>

<p style="margin-top: 24px;">
  <a class="btn btn-ghost" href="/admin/review.php">&larr; Back to Verification Queue</a>
</p>

<?php ps_footer(); ?>
