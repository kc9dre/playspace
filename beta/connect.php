<?php require_once __DIR__.'/lib/auth.php'; ps_require_login(); ps_require_verified(); $user=ps_user(); $db=ps_db();
if($_SERVER['REQUEST_METHOD']==='POST'){ ps_check_csrf(); $db->prepare('INSERT INTO connect_ads(user_id,title,body,participating) VALUES(?,?,?,?)')->execute([$user['id'],$_POST['title']??'',$_POST['body']??'',$_POST['participating']??'']); }
$rows=$db->query("SELECT c.*,u.username FROM connect_ads c JOIN users u ON u.id=c.user_id ORDER BY c.created_at DESC LIMIT 50")->fetchAll();
$members=$db->query("SELECT u.username,p.display_name FROM users u JOIN profiles p ON p.user_id=u.id WHERE u.verified=1 ORDER BY u.username LIMIT 100")->fetchAll();
ps_header('Connect',$user); ?><h1>Connect</h1>
<form method="post"><input type="hidden" name="csrf" value="<?=ps_csrf()?>"><label>Headline<input name="title" required></label><label>About you / looking for<textarea name="body" required></textarea></label><label>Who's participating? (solo by default)<input name="participating" placeholder="Just me"></label><button>Post ad</button></form>
<h2>Verified members</h2><?php foreach($members as $m) echo '<span class="pill">'.ps_e($m['display_name']??$m['username']).'</span> '; ?>
<?php foreach($rows as $r): ?><div class="card"><b><?=ps_e($r['username'])?></b> — <?=ps_e($r['title'])?><br><?=nl2br(ps_e($r['body']))?></div><?php endforeach; ?>
<?php ps_footer(); ?>
