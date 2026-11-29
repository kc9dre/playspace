<?php require_once __DIR__.'/lib/auth.php'; ps_require_login(); ps_require_verified(); $user=ps_user(); $db=ps_db();
if($_SERVER['REQUEST_METHOD']==='POST'){ ps_check_csrf();
  if(!empty($_POST['rsvp'])){ $db->prepare('INSERT IGNORE INTO event_rsvps(event_id,user_id) VALUES(?,?)')->execute([(int)$_POST['rsvp'],$user['id']]); }
  else { $db->prepare('INSERT INTO events(user_id,title,area,event_date,visibility) VALUES(?,?,?,?,?)')->execute([$user['id'],$_POST['title']??'',$_POST['area']??'',$_POST['event_date']?:null,$_POST['visibility']??'public']); } }
$rows=$db->query("SELECT e.*,u.username,(SELECT COUNT(*) FROM event_rsvps r WHERE r.event_id=e.id) AS rsvps FROM events e JOIN users u ON u.id=e.user_id ORDER BY e.event_date IS NULL, e.event_date LIMIT 50")->fetchAll();
ps_header('Events',$user); ?><h1>Events</h1>
<form method="post"><input type="hidden" name="csrf" value="<?=ps_csrf()?>"><label>Title<input name="title" required></label><label>Area only — never exact address<input name="area"></label><label>Date<input type="date" name="event_date"></label><label>Visibility<select name="visibility"><option value="public">Public</option><option value="invite_only">Invite-only</option></select></label><button>Plan an event</button></form>
<?php foreach($rows as $r): ?><div class="card"><b><?=ps_e($r['title'])?></b> — host <?=ps_e($r['username'])?> · <?=ps_e($r['area'])?> · <?=ps_e($r['event_date'])?> · <?=ps_e($r['visibility'])?> · <?=ps_e($r['rsvps'])?> RSVPs
<form method="post"><input type="hidden" name="csrf" value="<?=ps_csrf()?>"><button name="rsvp" value="<?=$r['id']?>">RSVP</button></form></div><?php endforeach; ?>
<?php ps_footer(); ?>
