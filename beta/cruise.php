<?php require_once __DIR__.'/lib/auth.php'; ps_require_login(); ps_require_verified(); $user=ps_user(); $db=ps_db();
if($_SERVER['REQUEST_METHOD']==='POST'){ ps_check_csrf(); $db->prepare('INSERT INTO cruise_listings(user_id,title,area) VALUES(?,?,?)')->execute([$user['id'],$_POST['title']??'',$_POST['area']??'']); }
$rows=$db->query("SELECT c.*,u.username FROM cruise_listings c JOIN users u ON u.id=c.user_id ORDER BY c.created_at DESC LIMIT 50")->fetchAll();
ps_header('Cruise',$user); ?><h1>Cruise</h1>
<form method="post"><input type="hidden" name="csrf" value="<?=ps_csrf()?>"><label>Where / what<input name="title" placeholder="e.g. At Metro Station right now" required></label><label>Area (never exact address)<input name="area"></label><button>Post a cruise listing</button></form>
<?php foreach($rows as $r): ?><div class="card"><b><?=ps_e($r['username'])?></b> — <?=ps_e($r['title'])?> <span class="muted"><?=ps_e($r['area'])?> · <?=ps_e($r['created_at'])?></span></div><?php endforeach; ?>
<?php ps_footer(); ?>
