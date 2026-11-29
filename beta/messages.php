<?php require_once __DIR__.'/lib/auth.php'; ps_require_login(); ps_require_verified(); $user=ps_user(); $db=ps_db();
if($_SERVER['REQUEST_METHOD']==='POST'){ ps_check_csrf(); $cid=(int)($_POST['conversation_id']??0);
  $chk=$db->prepare('SELECT 1 FROM conversation_members WHERE conversation_id=? AND user_id=?'); $chk->execute([$cid,$user['id']]);
  if($chk->fetch()) $db->prepare('INSERT INTO messages(conversation_id,user_id,body) VALUES(?,?,?)')->execute([$cid,$user['id'],$_POST['body']??'']); }
// Community chat: create once, all verified members are members.
$db->exec("INSERT IGNORE INTO conversations(id,kind,name) VALUES(1,'community','Louisville Playground')");
$db->prepare('INSERT IGNORE INTO conversation_members(conversation_id,user_id) VALUES(1,?)')->execute([$user['id']]);
$cid=(int)($_GET['c']??1);
$convs=$db->prepare("SELECT c.* FROM conversations c JOIN conversation_members m ON m.conversation_id=c.id WHERE m.user_id=? ORDER BY c.id"); $convs->execute([$user['id']]); $convs=$convs->fetchAll();
$msgs=$db->prepare("SELECT m.*,u.username FROM messages m JOIN users u ON u.id=m.user_id WHERE m.conversation_id=? ORDER BY m.created_at DESC LIMIT 50"); $msgs->execute([$cid]); $msgs=array_reverse($msgs->fetchAll());
ps_header('Messages',$user); ?><h1>Messages</h1>
<p><?php foreach($convs as $c) echo '<a class="pill" href="?c='.$c['id'].'">'.ps_e($c['name']?:$c['kind']).'</a> '; ?></p>
<p class="muted">Free 1-to-1 DMs, wide community chat, and private invite-only group chats. Explicit photos only in DMs between verified, opted-in adults. Report/block any non-consensual content.</p>
<?php foreach($msgs as $m): ?><div class="card"><b><?=ps_e($m['username'])?></b> <span class="muted"><?=ps_e($m['created_at'])?></span><br><?=nl2br(ps_e($m['body']))?></div><?php endforeach; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=ps_csrf()?>"><input type="hidden" name="conversation_id" value="<?=$cid?>"><textarea name="body" required placeholder="Message…"></textarea><button>Send</button></form>
<?php ps_footer(); ?>
