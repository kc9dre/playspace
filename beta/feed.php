<?php require_once __DIR__.'/lib/auth.php'; ps_require_login(); ps_require_verified(); $user=ps_user(); $db=ps_db();
if($_SERVER['REQUEST_METHOD']==='POST'){ ps_check_csrf(); $db->prepare('INSERT INTO posts(user_id,body,tags,participating) VALUES(?,?,?,?)')->execute([$user['id'],$_POST['body']??'',$_POST['tags']??'',$_POST['participating']??'']); }
$posts=$db->query("SELECT p.*,u.username FROM posts p JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 50")->fetchAll();
ps_header('Feed',$user); ?>
<h1>Feed</h1>
<form method="post"><input type="hidden" name="csrf" value="<?=ps_csrf()?>">
<textarea name="body" placeholder="Share something…" required></textarea>
<label>Tags (e.g. cruising, fwb, social)<input name="tags"></label>
<label>Who's participating? (solo by default — linked partners only)<input name="participating" placeholder="Just me"></label>
<button>Post</button></form>
<?php foreach($posts as $p): ?><div class="card"><b><?=ps_e($p['username'])?></b> <span class="muted"><?=ps_e($p['created_at'])?></span><br><?=nl2br(ps_e($p['body']))?><?php if($p['participating']) echo '<br><span class="pill">With '.ps_e($p['participating']).' · participating</span>'; ?><?php if($p['tags']) echo '<br><span class="muted">'.ps_e($p['tags']).'</span>'; ?></div><?php endforeach; ?>
<?php if(!$posts) echo '<p class="muted">No posts yet — be the first.</p>'; ps_footer(); ?>
