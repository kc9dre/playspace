<?php require_once __DIR__.'/../lib/auth.php';
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  ps_check_csrf();
  ps_ensure_sor_schema();
  $u=trim($_POST['username']??'');
  $e=trim($_POST['email']??'');
  $dob=$_POST['dob']??'';
  $age = $dob ? (int)((time()-strtotime($dob))/31557600) : 0;
  if(!preg_match('/^[a-zA-Z0-9_]{3,40}$/',$u)) $err='Username: 3-40 letters, numbers or _.';
  elseif($age<18) $err='You must be 18 or older. DOB is checked against your ID at verification.';
  elseif(strlen($_POST['password']??'')<8) $err='Password must be at least 8 characters.';
  elseif(empty($_POST['attest_safety'])) $err='You must confirm the 18+ and sex-offender-registry eligibility attestation.';
  else {
    try {
      $db=ps_db();
      $db->prepare('INSERT INTO users(username,email,password_hash,dob) VALUES(?,?,?,?)')
        ->execute([$u,$e,password_hash($_POST['password'],PASSWORD_DEFAULT),$dob]);
      $id=$db->lastInsertId();
      $db->prepare('INSERT INTO profiles(user_id,display_name) VALUES(?,?)')->execute([$id,$u]);
      $_SESSION['uid']=$id;
      session_regenerate_id(true);
      header('Location: /verify.php');
      exit;
    } catch(PDOException $ex){
      $err='That username or email is already registered or ineligible.';
    }
  }
}
$user=ps_user(); ps_header('Sign up',$user); ?>
<h1>Create your account</h1>
<p class="muted">18+ only. After sign-up you verify once with a live camera — back camera for your government ID, front camera for a live selfie. Your legal name on the ID is also checked against public sex offender registries before both images are auto-deleted.</p>
<?php if($err) echo '<p><b style="color:#ff6b6b;">'.ps_e($err).'</b></p>'; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=ps_csrf()?>">
<label>Username<input name="username" required></label>
<label>Email<input type="email" name="email" required></label>
<label>Date of birth<input type="date" name="dob" required></label>
<label>Password<input type="password" name="password" required minlength="8"></label>
<label style="display:block; margin: 12px 0;">
  <input type="checkbox" name="attest_safety" value="1" required style="width:auto; margin-right:8px;">
  I confirm that I am at least 18 years old, I am <b>not</b> required to register as a sex offender in any jurisdiction, and I agree to the <a href="/terms.php" target="_blank">Terms of Service</a> and <a href="/privacy.php" target="_blank">Privacy Policy</a>.
</label>
<button>Sign up</button></form>
<?php ps_footer(); ?>
