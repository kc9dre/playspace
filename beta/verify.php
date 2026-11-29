<?php require_once __DIR__.'/lib/auth.php'; ps_require_login(); $user=ps_user();
// AJAX capture upload: live camera only. $_FILES here comes from a camera-captured blob, never a file picker (no <input type=file> in this app).
if(($_GET['action']??'')==='upload' && $_SERVER['REQUEST_METHOD']==='POST'){
  header('Content-Type: application/json'); ps_check_csrf();
  $field = ($_POST['field']??'')==='selfie' ? 'selfie' : 'id';
  // Field name is set by JS from the camera step, not by a file input.
  $f = $_FILES[$field] ?? $_FILES['capture'] ?? null;
  if(!$f || $f['error']!==UPLOAD_ERR_OK || $f['size']>5*1024*1024){ echo json_encode(['ok'=>false,'error'=>'Capture failed. Try again.']); exit; }
  $info=getimagesize($f['tmp_name']); if(!$info || $info[2]!==IMAGETYPE_JPEG){ echo json_encode(['ok'=>false,'error'=>'Not a camera JPEG.']); exit; }
  $dir=__DIR__.'/private/verification/'.$user['id']; if(!is_dir($dir)) mkdir($dir,0700,true);
  $path=$dir.'/'.$field.'.jpg'; move_uploaded_file($f['tmp_name'],$path);
  $db=ps_db(); $chk=$db->prepare('SELECT id FROM verification_submissions WHERE user_id=? AND status IN (\'in_review\',\'hold\') ORDER BY id DESC LIMIT 1'); $chk->execute([$user['id']]); $ex=$chk->fetch();
  if($ex){ $db->prepare("UPDATE verification_submissions SET ".($field==='id'?'id_path=?':'selfie_path=?')." WHERE id=?")->execute([$path,$ex['id']]); }
  else { $db->prepare('INSERT INTO verification_submissions(user_id,id_path,selfie_path) VALUES(?,?,?)')->execute([$user['id'], $field==='id'?$path:null, $field==='selfie'?$path:null]); }
  echo json_encode(['ok'=>true]); exit; }
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['submit_review']??'')){ ps_check_csrf();
  $db=ps_db(); $s=$db->prepare('SELECT * FROM verification_submissions WHERE user_id=? ORDER BY id DESC LIMIT 1'); $s->execute([$user['id']]); $r=$s->fetch();
  if($r && $r['id_path'] && $r['selfie_path']){ $db->prepare("UPDATE users SET verification_status='pending' WHERE id=?")->execute([$user['id']]);
    $db->prepare("UPDATE verification_submissions SET status='in_review' WHERE id=?")->execute([$r['id']]); $msg='Submitted for manual review. David will approve or deny it — you will see the result here.'; }
  else $msg='Capture both your ID (back camera) and your live selfie (front camera) first.'; }
ps_header('Verify — live camera only',$user); ?>
<h1>Verify, live camera only</h1>
<p>Back camera for your government ID. Front camera for a live selfie. Nothing is uploaded from your library — the camera captures it in this page. Your selfie is compared to your ID photo and your DOB is checked 18+.</p>
<p class="muted">After a pass, your ID pic and selfie are auto-deleted. Only verified yes/no, your DOB/age, and the verification date are kept.</p>
<?php if(!empty($msg)) echo '<p><b>'.ps_e($msg).'</b></p>'; ?>
<p>Status: <b><?=ps_e($user['verification_status'])?></b><?php if($user['verified']) echo ' — verified '.ps_e($user['verified_at']); ?></p>
<?php if($user['verification_status']==='denied'): ?><p><b>Denied.</b> Check the reason in your review and resubmit with a live capture.</p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=ps_csrf()?>">
<h2>1. Government ID — back camera</h2>
<video id="vidId" playsinline></video><br>
<button type="button" onclick="startCamera(document.getElementById('vidId'),'environment')">Start back camera</button>
<button type="button" onclick="submitCapture(document.getElementById('vidId'),'id',document.getElementById('sId'))">Capture ID</button>
<span id="sId"></span>
<h2>2. Live selfie — front camera</h2>
<video id="vidSelfie" playsinline></video><br>
<button type="button" onclick="startCamera(document.getElementById('vidSelfie'),'user')">Start front camera</button>
<button type="button" onclick="submitCapture(document.getElementById('vidSelfie'),'selfie',document.getElementById('sSelfie'))">Capture selfie</button>
<span id="sSelfie"></span>
<p><button name="submit_review" value="1">Submit for manual review</button></p></form>
<script src="/assets/app.js"></script>
<?php ps_footer(); ?>
