<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
$user = ps_user();
$db = ps_db();

// AJAX capture upload: live camera only. $_FILES here comes from a camera-captured blob, never a file picker (no <input type=file> in this app).
if(($_GET['action'] ?? '') === 'upload' && $_SERVER['REQUEST_METHOD'] === 'POST'){
  header('Content-Type: application/json');
  ps_check_csrf();
  $field = ($_POST['field'] ?? '') === 'selfie' ? 'selfie' : 'id';
  $f = $_FILES[$field] ?? $_FILES['capture'] ?? null;
  if(!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5*1024*1024){
    echo json_encode(['ok'=>false, 'error'=>'Capture failed or image too large. Please retake.']);
    exit;
  }
  $info = @getimagesize($f['tmp_name']);
  if(!$info || $info[2] !== IMAGETYPE_JPEG){
    echo json_encode(['ok'=>false, 'error'=>'Not a valid JPEG camera capture.']);
    exit;
  }
  $dir = __DIR__.'/private/verification/'.$user['id'];
  if(!is_dir($dir)) mkdir($dir, 0700, true);
  $path = $dir.'/'.$field.'.jpg';
  move_uploaded_file($f['tmp_name'], $path);

  $chk = $db->prepare('SELECT id FROM verification_submissions WHERE user_id=? AND status IN (\'in_review\',\'hold\') ORDER BY id DESC LIMIT 1');
  $chk->execute([$user['id']]);
  $ex = $chk->fetch();
  if($ex){
    $db->prepare("UPDATE verification_submissions SET " . ($field==='id' ? 'id_path=?' : 'selfie_path=?') . " WHERE id=?")
      ->execute([$path, $ex['id']]);
  } else {
    $db->prepare('INSERT INTO verification_submissions(user_id, id_path, selfie_path) VALUES(?, ?, ?)')
      ->execute([$user['id'], $field==='id'?$path:null, $field==='selfie'?$path:null]);
  }
  echo json_encode(['ok'=>true]);
  exit;
}

$msg = '';
if($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['submit_review'])){
  ps_check_csrf();
  $s = $db->prepare('SELECT * FROM verification_submissions WHERE user_id=? ORDER BY id DESC LIMIT 1');
  $s->execute([$user['id']]);
  $r = $s->fetch();
  if($r && $r['id_path'] && $r['selfie_path']){
    $db->prepare("UPDATE users SET verification_status='pending' WHERE id=?")->execute([$user['id']]);
    $db->prepare("UPDATE verification_submissions SET status='in_review' WHERE id=?")->execute([$r['id']]);
    $msg = 'Submitted for manual review! Administrator David will review your verification shortly.';
    $user = ps_user();
  } else {
    $msg = 'Please capture both your Government ID (back camera) and your live selfie (front camera) before submitting.';
  }
}

// Fetch any recent deny reason
$deny_reason = '';
if($user['verification_status'] === 'denied'){
  $dr_stmt = $db->prepare("SELECT deny_reason FROM verification_submissions WHERE user_id=? AND status='denied' ORDER BY id DESC LIMIT 1");
  $dr_stmt->execute([$user['id']]);
  $deny_reason = $dr_stmt->fetchColumn() ?: '';
}

ps_header('Verify — Live Camera Only', $user);
?>
<h1>Age Verification &mdash; Live Camera Only</h1>
<div class="card">
  <p>
    <b>Back camera</b> for your government photo ID. <b>Front camera</b> for a live facial selfie.
  </p>
  <p class="muted">
    No library uploads, screenshots, or files are accepted. Media is captured directly in your browser. After a decision, both your ID photo and selfie are immediately purged from our servers.
  </p>
</div>

<?php if(!empty($msg)): ?>
  <div class="card" style="border: 1px solid var(--gold);"><p><b><?=ps_e($msg)?></b></p></div>
<?php endif; ?>

<div class="card" style="margin-bottom: 20px;">
  <p>
    Current Verification Status: 
    <b style="color: <?= $user['verified'] ? '#28a745' : 'var(--gold)' ?>;">
      <?=ps_e(ucfirst($user['verification_status']))?>
    </b>
    <?php if($user['verified']): ?>
      &bull; Verified on <?=ps_e($user['verified_at'])?>
      <br><br><a class="btn" href="/feed.php">Enter Play Space &rarr;</a>
    <?php endif; ?>
  </p>

  <?php if($user['verification_status'] === 'denied'): ?>
    <div style="border-left: 3px solid #ff6b6b; padding-left: 10px; margin: 10px 0;">
      <b style="color: #ff6b6b;">Previous submission was denied.</b><br>
      <?php if($deny_reason): ?>
        <b>Reason:</b> <?=ps_e($deny_reason)?><br>
      <?php endif; ?>
      <span class="muted">Please ensure good lighting and clear camera focus, then resubmit below.</span>
    </div>
  <?php elseif($user['verification_status'] === 'pending'): ?>
    <p class="muted">Your submission is in the queue for manual review. You will be able to access the community once approved.</p>
  <?php endif; ?>
</div>

<?php if(!$user['verified']): ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
    
    <div class="card">
      <h2>1. Government ID &mdash; Back Camera</h2>
      <p class="muted">Show name, photo, and Date of Birth clearly. Ensure no glare.</p>
      <video id="vidId" playsinline style="max-height: 260px; object-fit: cover;"></video>
      <div style="margin-top: 8px; display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="button" onclick="startCamera(document.getElementById('vidId'),'environment')">Start Back Camera</button>
        <button type="button" onclick="submitCapture(document.getElementById('vidId'),'id',document.getElementById('sId'))">Capture ID</button>
        <span id="sId" style="align-self: center; font-weight: bold; color: var(--gold);"></span>
      </div>
    </div>

    <div class="card">
      <h2>2. Live Facial Selfie &mdash; Front Camera</h2>
      <p class="muted">Look straight into the camera. Face must match your ID photo.</p>
      <video id="vidSelfie" playsinline style="max-height: 260px; object-fit: cover;"></video>
      <div style="margin-top: 8px; display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="button" onclick="startCamera(document.getElementById('vidSelfie'),'user')">Start Front Camera</button>
        <button type="button" onclick="submitCapture(document.getElementById('vidSelfie'),'selfie',document.getElementById('sSelfie'))">Capture Selfie</button>
        <span id="sSelfie" style="align-self: center; font-weight: bold; color: var(--gold);"></span>
      </div>
    </div>

    <p style="margin-top: 16px;">
      <button name="submit_review" value="1" style="width: 100%; padding: 14px; font-size: 16px;">
        Submit Verification for Manual Review
      </button>
    </p>
  </form>
<?php endif; ?>

<script src="/assets/app.js"></script>
<?php ps_footer(); ?>
