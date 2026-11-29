<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

$target_type = $_GET['type'] ?? ($_POST['target_type'] ?? 'user');
$target_id = (int)($_GET['id'] ?? ($_POST['target_id'] ?? 0));
$submitted = false;
$err = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();
  $reason = trim($_POST['reason'] ?? '');
  if($reason === ''){
    $err = 'Please provide details for your report.';
  } else {
    $db->prepare("INSERT INTO reports(reporter_id, target_type, target_id, reason, status) VALUES(?, ?, ?, ?, 'open')")
      ->execute([$user['id'], $target_type, $target_id, $reason]);
    $submitted = true;
  }
}

ps_header('Report Content or Member', $user);
?>
<h1>Report Content or Member</h1>

<?php if($submitted): ?>
  <div class="card" style="border: 1px solid #28a745;">
    <h2 style="color: #28a745; margin-top: 0;">Thank you. Report received.</h2>
    <p>Our moderation team reviews reports promptly. We take privacy, consent, age compliance, and member safety very seriously.</p>
    <p><a class="btn" href="/feed.php">Return to Feed</a></p>
  </div>
<?php else: ?>
  <div class="card">
    <p class="muted">
      Reports are confidential and reviewed directly by administration. Non-consensual content, underage attempts, harassment, or commercial spam will result in immediate bans.
    </p>

    <?php if($err): ?><p style="color: #ff6b6b; font-weight: bold;"><?=ps_e($err)?></p><?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
      <input type="hidden" name="target_type" value="<?=ps_e($target_type)?>">
      <input type="hidden" name="target_id" value="<?=$target_id?>">

      <p>Reporting: <b><?=ps_e(ucfirst($target_type))?> #<?=$target_id?></b></p>

      <label>Reason for report
        <select name="reason_category" style="margin-bottom: 8px;">
          <option value="Non-consensual media / behavior">Non-consensual media or behavior</option>
          <option value="Underage suspicion">Suspected underage (under 18)</option>
          <option value="Commercial spam / scam / bot">Commercial spam, bot, or financial scam</option>
          <option value="Public nudity (violates public guidelines)">Public nudity on feed/profile (public areas must be non-explicit)</option>
          <option value="Harassment / Hate speech">Harassment, hate speech, or threats</option>
          <option value="Other">Other policy violation</option>
        </select>
      </label>

      <label>Additional Details / Explanation
        <textarea name="reason" required rows="4" placeholder="Please provide specific details to help administrators review this case…"></textarea>
      </label>

      <button style="background: #ff6b6b; color: #fff;">Submit Report</button>
      <a class="btn btn-ghost" href="/feed.php" style="margin-left: 8px;">Cancel</a>
    </form>
  </div>
<?php endif; ?>

<?php ps_footer(); ?>
