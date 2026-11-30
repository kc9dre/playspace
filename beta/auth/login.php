<?php require_once __DIR__.'/../lib/auth.php';
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  ps_check_csrf();
  ps_ensure_sor_schema();
  $s=ps_db()->prepare('SELECT * FROM users WHERE username=? OR email=?');
  $s->execute([$_POST['login']??'', $_POST['login']??'']);
  $u=$s->fetch();
  if($u && password_verify($_POST['password']??'', $u['password_hash'])){
    if(!empty($u['is_banned'])){
      $err='This account has been permanently banned under Play Space safety policies.';
    } else {
      $_SESSION['uid']=$u['id'];
      session_regenerate_id(true);
      header('Location: '.($u['verified']?'/feed.php':'/verify.php'));
      exit;
    }
  } else {
    $err='Wrong username/email or password.';
  }
}
$user=ps_user();
ps_header('Log in', $user, false, [
  'public'      => true,
  'canonical'   => '/auth/login.php',
  'full_title'  => 'Member Log In — Play Space',
  'description' => 'Log in to Play Space — where real verified adults (18+) connect with free messaging, zero coins, and zero ads.',
]); ?>
<h1>Log in</h1><?php if($err) echo '<p><b style="color:#ff6b6b;">'.ps_e($err).'</b></p>'; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=ps_csrf()?>">
<label>Username or email<input name="login" required></label>
<label>Password<input type="password" name="password" required></label>
<button>Log in</button></form>
<p class="muted">Verification is once at registration. You only re-verify with a live selfie on a new device or after a password reset.</p>
<?php ps_footer(); ?>
