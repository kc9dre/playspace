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
  elseif(empty($_POST['consent_gdpr'])) $err='Explicit privacy consent is required to process adult community and verification data.';
  else {
    try {
      $db=ps_db();
      $db->prepare('INSERT INTO users(username,email,password_hash,dob,privacy_consent_at) VALUES(?,?,?,?,NOW())')
        ->execute([$u,$e,password_hash($_POST['password'],PASSWORD_DEFAULT),$dob]);
      $id=$db->lastInsertId();
      $db->prepare('INSERT INTO profiles(user_id,display_name,age_display) VALUES(?,?,0)')->execute([$id,$u]);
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
<p class="muted">18+ only. Your exact date of birth is kept strictly private (never shown on profiles) and is used solely to verify 18+ eligibility against your live-camera ID before your ID and selfie images are permanently deleted.</p>
<?php if($err) echo '<p><b style="color:#ff6b6b;">'.ps_e($err).'</b></p>'; ?>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?=ps_csrf()?>">
<label>Username<input name="username" required></label>
<label>Email<input type="email" name="email" required></label>
<label>Date of birth <span class="muted" style="font-weight:normal;">(private — never displayed on your profile)</span><input type="date" name="dob" required></label>
<label>Password<input type="password" name="password" required minlength="8"></label>

<label style="display:block; margin: 12px 0;">
  <input type="checkbox" name="attest_safety" value="1" required>
  I confirm that I am at least 18 years old, I am <b>not</b> required to register as a sex offender in any jurisdiction, and I agree to the <a href="/terms.php" target="_blank">Terms of Service</a>.
</label>

<label style="display:block; margin: 12px 0;">
  <input type="checkbox" name="consent_gdpr" value="1" required>
  <b>Explicit Privacy Consent (GDPR Art. 9):</b> I explicitly consent to Play Space processing my account details, adult community preferences, and temporary live-camera verification images (auto-deleted upon review) under the <a href="/privacy.php" target="_blank">Privacy Policy</a>, knowing I can download or erase my data at any time.
</label>

<button>Sign up</button></form>
<?php ps_footer(); ?>
