<?php require_once __DIR__.'/lib/auth.php'; ps_require_login(); $user=ps_user(); $db=ps_db();
if($_SERVER['REQUEST_METHOD']==='POST'){ ps_check_csrf();
  $db->prepare('UPDATE profiles SET display_name=?,bio=?,role=?,cat_cruising=?,cat_fwb=?,cat_social=?,cat_swingers=?,cat_kink=?,explicit_optin=? WHERE user_id=?')
  ->execute([$_POST['display_name']??$user['username'],$_POST['bio']??'',$_POST['role']??'',!empty($_POST['cat_cruising']),!empty($_POST['cat_fwb']),!empty($_POST['cat_social']),!empty($_POST['cat_swingers']),!empty($_POST['cat_kink']),!empty($_POST['explicit_optin']),$user['id']]); $user=ps_user(); }
$links=$db->prepare("SELECT pl.*,u.username FROM partner_links pl JOIN users u ON u.id=CASE WHEN pl.requester_id=? THEN pl.partner_id ELSE pl.requester_id END WHERE (pl.requester_id=? OR pl.partner_id=?) AND pl.status='accepted'");
$links->execute([$user['id'],$user['id'],$user['id']]); $links=$links->fetchAll();
ps_header('Profile',$user); ?>
<h1><?=ps_e($user['display_name']??$user['username'])?></h1>
<p><?=ps_e($user['verified']?'Verified ✓':'Not verified yet')?> — DOB <?=ps_e($user['dob'])?><?php if($user['verified_at']) echo ' — verified '.ps_e($user['verified_at']); ?></p>
<form method="post"><input type="hidden" name="csrf" value="<?=ps_csrf()?>">
<label>Display name<input name="display_name" value="<?=ps_e($user['display_name']??'')?>"></label>
<label>Bio<textarea name="bio"><?=ps_e($user['bio']??'')?></textarea></label>
<label>Role / looking for<input name="role" value="<?=ps_e($user['role']??'')?>"></label>
<p>Categories — only what you turn on is shown to you:<br>
<label><input type="checkbox" name="cat_cruising" value="1" <?=!empty($user['cat_cruising'])?'checked':''?>> Cruising</label><br>
<label><input type="checkbox" name="cat_fwb" value="1" <?=!empty($user['cat_fwb'])?'checked':''?>> FWB</label><br>
<label><input type="checkbox" name="cat_social" value="1" <?=!empty($user['cat_social'])?'checked':''?>> Social</label><br>
<label><input type="checkbox" name="cat_swingers" value="1" <?=!empty($user['cat_swingers'])?'checked':''?>> Swingers</label><br>
<label><input type="checkbox" name="cat_kink" value="1" <?=!empty($user['cat_kink'])?'checked':''?>> Kink</label></p>
<label><input type="checkbox" name="explicit_optin" value="1" <?=!empty($user['explicit_optin'])?'checked':''?>> Opt in to explicit private messages (verified adults only)</label>
<button>Save profile</button></form>
<h2>Linked partners</h2>
<?php foreach($links as $l) echo '<p class="card">Partnered with '.ps_e($l['username']).' — Verified linked partner. Read-only view: '.($l['read_only_view']?'ON':'OFF (default)').'</p>'; ?>
<?php if(!$links) echo '<p class="muted">No linked partners yet. Partner linking is separate: pick a verified member, send a request, they accept privately. Either side can unlink anytime. Multiple partners supported.</p>'; ?>
<p class="muted">Public profile pic is not required to be a face pic. Your verification selfie is private and never posted.</p>
<?php ps_footer(); ?>
