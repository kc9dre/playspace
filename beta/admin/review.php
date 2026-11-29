<?php require_once __DIR__.'/../lib/auth.php'; ps_require_admin(); $user=ps_user(); $db=ps_db();
// Serve a verification image to admin only, never a public URL.
if(($_GET['img']??'') && ($_GET['sub']??'')){
  $s=$db->prepare('SELECT * FROM verification_submissions WHERE id=?'); $s->execute([(int)$_GET['sub']]); $r=$s->fetch();
  $path = ($_GET['img']==='selfie') ? ($r['selfie_path']??'') : ($r['id_path']??'');
  if(!$r || !$path || !file_exists($path)){ http_response_code(404); exit; }
  header('Content-Type: image/jpeg'); readfile($path); exit; }
if($_SERVER['REQUEST_METHOD']==='POST'){ ps_check_csrf(); $id=(int)($_POST['sub_id']??0); $act=$_POST['action']??'';
  $s=$db->prepare('SELECT * FROM verification_submissions WHERE id=?'); $s->execute([$id]); $r=$s->fetch();
  if($r){ if($act==='approve'){ $db->prepare("UPDATE users SET verified=1,verified_at=NOW(),verification_status='approved' WHERE id=?")->execute([$r['user_id']]);
      $db->prepare("UPDATE verification_submissions SET status='approved',reviewed_at=NOW(),reviewed_by=? WHERE id=?")->execute([$user['id'],$id]);
      ps_purge_verification_files($id); }
    elseif($act==='deny'){ $db->prepare("UPDATE users SET verification_status='denied' WHERE id=?")->execute([$r['user_id']]);
      $db->prepare("UPDATE verification_submissions SET status='denied',deny_reason=?,reviewed_at=NOW(),reviewed_by=? WHERE id=?")->execute([$_POST['reason']??'',$user['id'],$id]);
      ps_purge_verification_files($id); }
    elseif($act==='hold'){ $db->prepare("UPDATE verification_submissions SET status='hold' WHERE id=?")->execute([$id]); } } }
$rows=$db->query("SELECT v.*,u.username,u.dob,TIMESTAMPDIFF(YEAR,u.dob,CURDATE()) AS age FROM verification_submissions v JOIN users u ON u.id=v.user_id WHERE v.status IN ('in_review','hold') ORDER BY v.submitted_at")->fetchAll();
$GLOBALS['ps_pending']=count($rows); ps_header('Verification review — admin only',$user); ?>
<h1>Verification review</h1>
<p style="margin-bottom: 16px;">
  <a class="btn btn-ghost" href="/admin/reports.php">View Community Reports &rarr;</a>
</p>
<p class="muted">Separate from your profile. Compare the live selfie to the ID photo, check DOB is 18+. Approve or deny — either decision auto-deletes both images immediately. Hold keeps images only while genuinely ambiguous.</p>
<?php if(!$rows) echo '<p>No pending verifications.</p>'; ?>
<?php foreach($rows as $r): ?><div class="card">
<b><?=ps_e($r['username'])?></b> — DOB <?=ps_e($r['dob'])?> (age <?=ps_e($r['age'])?>) — submitted <?=ps_e($r['submitted_at'])?> — <?=ps_e($r['status'])?><br>
<a class="btn btn-ghost" href="?img=id&sub=<?=$r['id']?>" target="_blank">View ID</a>
<a class="btn btn-ghost" href="?img=selfie&sub=<?=$r['id']?>" target="_blank">View selfie</a>
<form method="post" style="margin-top:10px"><input type="hidden" name="csrf" value="<?=ps_csrf()?>"><input type="hidden" name="sub_id" value="<?=$r['id']?>">
<label>Deny reason (shown to member so they can resubmit)<input name="reason"></label>
<button name="action" value="approve">Approve</button>
<button name="action" value="deny" class="btn-ghost">Deny</button>
<button name="action" value="hold" class="btn-ghost">Hold</button></form></div><?php endforeach; ?>
<?php ps_footer(); ?>
