<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
$user = ps_user();
$db = ps_db();

// Lightweight status check so an open PC tab unlocks automatically if the user verifies from their phone!
if(($_GET['action'] ?? '') === 'status'){
  header('Content-Type: application/json');
  echo json_encode([
    'verified' => (bool)$user['verified'],
    'status'   => $user['verification_status'],
  ]);
  exit;
}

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
    $msg = 'Submitted for manual review! Your phone and PC sessions will unlock automatically once approved.';
    $user = ps_user();
  } else {
    $msg = 'Please capture both your Government ID and your live selfie before submitting.';
  }
}

// Fetch any recent deny reason
$deny_reason = '';
if($user['verification_status'] === 'denied'){
  $dr_stmt = $db->prepare("SELECT deny_reason FROM verification_submissions WHERE user_id=? AND status='denied' ORDER BY id DESC LIMIT 1");
  $dr_stmt->execute([$user['id']]);
  $deny_reason = $dr_stmt->fetchColumn() ?: '';
}

ps_header('Verify — Live Camera Only', $user, true);
?>
<h1>Age Verification &mdash; Live Camera Only</h1>
<div class="card">
  <p>
    <b>Step 1:</b> Government photo ID (rear camera on phone, or webcam on PC). <b>Step 2:</b> Live facial selfie.
  </p>
  <p style="margin: 8px 0; color: var(--gold); font-size: 14px;">
    <b>Privacy Guarantee:</b> Your data is <b>never sold</b> and is used <b>exclusively</b> to verify 18+ age and Sex Offender (SO) registry status &mdash; both images are permanently deleted immediately upon review.
  </p>
  <p class="muted" style="margin-bottom: 0;">
    <b>On a PC without a sharp webcam?</b> Stay signed in right here, log into <code>play-space.net</code> on your phone to snap your ID &amp; selfie, and this PC screen will unlock automatically as soon as you're approved! No photo-library uploads or files are ever accepted, and both images auto-delete upon decision.
  </p>
</div>

<?php if(!empty($msg)): ?>
  <div class="card" style="border: 1px solid var(--gold);"><p style="margin:0;"><b><?=ps_e($msg)?></b></p></div>
<?php endif; ?>

<div class="card" style="margin-bottom: 20px;">
  <p style="margin: 0;">
    Current Verification Status:
    <b id="verStatusText" style="color: <?= $user['verified'] ? '#28a745' : 'var(--gold)' ?>;">
      <?=ps_e(ucfirst($user['verification_status']))?>
    </b>
    <?php if($user['verified']): ?>
      &bull; Verified on <?=ps_e($user['verified_at'])?>
      <br><br><a class="btn" href="/feed.php">Enter Play Space &rarr;</a>
    <?php endif; ?>
  </p>

  <?php if($user['verification_status'] === 'denied'): ?>
    <div style="border-left: 3px solid #ff6b6b; padding-left: 10px; margin: 10px 0 0;">
      <b style="color: #ff6b6b;">Previous submission was denied.</b><br>
      <?php if($deny_reason): ?>
        <b>Reason:</b> <?=ps_e($deny_reason)?><br>
      <?php endif; ?>
      <span class="muted">Please ensure good lighting and clear camera focus, then resubmit below.</span>
    </div>
  <?php elseif($user['verification_status'] === 'pending'): ?>
    <p class="muted" style="margin: 8px 0 0;">Your submission is in the manual review queue. Keep this tab open or check back shortly &mdash; it will enter Play Space automatically once approved.</p>
  <?php endif; ?>
</div>

<?php if(!$user['verified']): ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?=ps_csrf()?>">

    <div class="split-layout">
      <div class="card" style="margin: 0;">
        <h2 style="margin-top: 0;">1. Government ID</h2>
        <p class="muted">Show name, photo, and Date of Birth clearly with no glare.</p>
        <video id="vidId" playsinline style="max-height: 260px; object-fit: cover;"></video>
        <div style="margin-top: 10px; display: flex; gap: 8px; flex-wrap: wrap;">
          <button type="button" onclick="startCamera(document.getElementById('vidId'),'environment',document.getElementById('sId'))">Start Camera (ID)</button>
          <button type="button" class="btn-ghost" onclick="submitCapture(document.getElementById('vidId'),'id',document.getElementById('sId'))">Capture ID</button>
        </div>
        <p id="sId" style="margin: 8px 0 0; font-size: 13px; font-weight: bold; color: var(--gold);"></p>
      </div>

      <div class="card" style="margin: 0;">
        <h2 style="margin-top: 0;">2. Live Facial Selfie</h2>
        <p class="muted">Look straight into the camera so your face matches your ID.</p>
        <video id="vidSelfie" playsinline style="max-height: 260px; object-fit: cover;"></video>
        <div style="margin-top: 10px; display: flex; gap: 8px; flex-wrap: wrap;">
          <button type="button" onclick="startCamera(document.getElementById('vidSelfie'),'user',document.getElementById('sSelfie'))">Start Camera (Selfie)</button>
          <button type="button" class="btn-ghost" onclick="submitCapture(document.getElementById('vidSelfie'),'selfie',document.getElementById('sSelfie'))">Capture Selfie</button>
        </div>
        <p id="sSelfie" style="margin: 8px 0 0; font-size: 13px; font-weight: bold; color: var(--gold);"></p>
      </div>
    </div>

    <p style="margin-top: 18px;">
      <button name="submit_review" value="1" style="width: 100%; padding: 14px; font-size: 16px;">
        Submit Verification for Manual Review
      </button>
    </p>
  </form>

  <script>
  // Cross-device auto-unlock: if user completes verification on their phone while PC tab is open, auto-enter Feed!
  setInterval(function(){
    if(document.visibilityState !== 'visible') return;
    fetch('/verify.php?action=status', {credentials: 'same-origin'})
      .then(function(r){ return r.json(); })
      .then(function(d){
        if(d && d.verified){
          window.location.href = '/feed.php';
        } else if(d && d.status){
          var el = document.getElementById('verStatusText');
          if(el) el.textContent = d.status.charAt(0).toUpperCase() + d.status.slice(1);
        }
      })
      .catch(function(){});
  }, 6000);
  </script>
<?php endif; ?>

<script src="/assets/app.js"></script>
<?php ps_footer(); ?>
