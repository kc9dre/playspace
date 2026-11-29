<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

// 1. Ensure the default community chat exists and the user is a member
$db->exec("INSERT IGNORE INTO conversations(id,kind,name) VALUES(1,'community','Louisville Playground')");
$db->prepare('INSERT IGNORE INTO conversation_members(conversation_id,user_id) VALUES(1,?)')->execute([$user['id']]);

// 2. Start or open a 1-to-1 DM if requested (?dm=<user_id> or ?dm_user=<username>)
if(!empty($_GET['dm']) || !empty($_GET['dm_user'])){
  $target_uid = 0;
  if(!empty($_GET['dm'])){
    $target_uid = (int)$_GET['dm'];
  } else {
    $su = $db->prepare('SELECT id FROM users WHERE username=? LIMIT 1');
    $su->execute([trim($_GET['dm_user'])]);
    $target_uid = (int)($su->fetchColumn() ?: 0);
  }

  if($target_uid > 0 && $target_uid !== (int)$user['id']){
    // Verify target user exists and is verified
    $chk_u = $db->prepare('SELECT id FROM users WHERE id=? AND verified=1');
    $chk_u->execute([$target_uid]);
    if($chk_u->fetch()){
      // Check if a 1-to-1 DM already exists between these two users
      $find_dm = $db->prepare("
        SELECT c.id FROM conversations c
        JOIN conversation_members m1 ON m1.conversation_id = c.id AND m1.user_id = ?
        JOIN conversation_members m2 ON m2.conversation_id = c.id AND m2.user_id = ?
        WHERE c.kind = 'dm'
        LIMIT 1
      ");
      $find_dm->execute([$user['id'], $target_uid]);
      $existing_cid = $find_dm->fetchColumn();

      if($existing_cid){
        header('Location: /messages.php?c=' . $existing_cid);
        exit;
      } else {
        // Create new DM conversation
        $db->prepare("INSERT INTO conversations(kind, name) VALUES('dm', '')")->execute();
        $new_cid = $db->lastInsertId();
        $add_m = $db->prepare("INSERT INTO conversation_members(conversation_id, user_id) VALUES(?, ?)");
        $add_m->execute([$new_cid, $user['id']]);
        $add_m->execute([$new_cid, $target_uid]);
        header('Location: /messages.php?c=' . $new_cid);
        exit;
      }
    }
  }
}

// 3. Handle Create Group Chat POST
if($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action']) && $_POST['action'] === 'create_group'){
  ps_check_csrf();
  $gname = trim($_POST['group_name'] ?? '');
  if($gname !== ''){
    $db->prepare("INSERT INTO conversations(kind, name) VALUES('group', ?)")->execute([$gname]);
    $gid = $db->lastInsertId();
    $db->prepare("INSERT INTO conversation_members(conversation_id, user_id) VALUES(?, ?)")->execute([$gid, $user['id']]);

    // Add optional comma-separated members
    $members_raw = trim($_POST['member_usernames'] ?? '');
    if($members_raw !== ''){
      $names = array_map('trim', explode(',', $members_raw));
      foreach($names as $n){
        if($n === '' || strtolower($n) === strtolower($user['username'])) continue;
        $su = $db->prepare("SELECT id FROM users WHERE username=? AND verified=1");
        $su->execute([$n]);
        $uid = $su->fetchColumn();
        if($uid){
          $db->prepare("INSERT IGNORE INTO conversation_members(conversation_id, user_id) VALUES(?, ?)")->execute([$gid, $uid]);
        }
      }
    }
    header('Location: /messages.php?c=' . $gid);
    exit;
  }
}

// 4. Handle sending a message POST
if($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST['action'])){
  ps_check_csrf();
  $cid = (int)($_POST['conversation_id'] ?? 0);
  $chk = $db->prepare('SELECT 1 FROM conversation_members WHERE conversation_id=? AND user_id=?');
  $chk->execute([$cid, $user['id']]);
  if($chk->fetch()){
    $body = trim($_POST['body'] ?? '');
    if($body !== ''){
      $db->prepare('INSERT INTO messages(conversation_id, user_id, body) VALUES(?, ?, ?)')->execute([$cid, $user['id'], $body]);
    }
  }
  header('Location: /messages.php?c=' . $cid);
  exit;
}

// 5. Load conversations the current user belongs to
$convs_stmt = $db->prepare("
  SELECT c.*,
    (SELECT u.username FROM conversation_members cm JOIN users u ON u.id = cm.user_id WHERE cm.conversation_id = c.id AND cm.user_id != ? LIMIT 1) AS dm_partner_username,
    (SELECT p.display_name FROM conversation_members cm JOIN profiles p ON p.user_id = cm.user_id WHERE cm.conversation_id = c.id AND cm.user_id != ? LIMIT 1) AS dm_partner_display,
    (SELECT p.explicit_optin FROM conversation_members cm JOIN profiles p ON p.user_id = cm.user_id WHERE cm.conversation_id = c.id AND cm.user_id != ? LIMIT 1) AS dm_partner_explicit
  FROM conversations c
  JOIN conversation_members m ON m.conversation_id = c.id
  WHERE m.user_id = ?
  ORDER BY c.kind = 'community' DESC, c.id DESC
");
$convs_stmt->execute([$user['id'], $user['id'], $user['id'], $user['id']]);
$convs = $convs_stmt->fetchAll();

// Determine current conversation
$cid = (int)($_GET['c'] ?? 1);
$current_conv = null;
foreach($convs as $c){
  if((int)$c['id'] === $cid){
    $current_conv = $c;
    break;
  }
}
if(!$current_conv && !empty($convs)){
  $current_conv = $convs[0];
  $cid = (int)$current_conv['id'];
}

// Fetch messages for active conversation
$msgs = [];
if($current_conv){
  $msgs_stmt = $db->prepare("
    SELECT m.*, u.username, p.display_name
    FROM messages m
    JOIN users u ON u.id = m.user_id
    LEFT JOIN profiles p ON p.user_id = u.id
    WHERE m.conversation_id = ?
    ORDER BY m.created_at DESC
    LIMIT 60
  ");
  $msgs_stmt->execute([$cid]);
  $msgs = array_reverse($msgs_stmt->fetchAll());
}

ps_header('Messages', $user);
?>
<h1>Messages</h1>

<!-- Conversation Tabs / Pills -->
<div style="margin-bottom: 16px; display: flex; flex-wrap: wrap; gap: 6px;">
  <?php foreach($convs as $c):
    $isActive = ((int)$c['id'] === $cid);
    $label = '';
    if($c['kind'] === 'community'){
      $label = '🌍 ' . ($c['name'] ?: 'Community');
    } elseif($c['kind'] === 'dm'){
      $label = '💬 ' . ($c['dm_partner_display'] ?: ($c['dm_partner_username'] ?: 'Direct Message'));
    } else {
      $label = '👥 ' . ($c['name'] ?: 'Group');
    }
  ?>
    <a class="pill" style="<?= $isActive ? 'background: var(--gold); color: #000; font-weight: bold;' : '' ?>" href="?c=<?=$c['id']?>">
      <?=ps_e($label)?>
    </a>
  <?php endforeach; ?>
</div>

<!-- Active Conversation Header -->
<?php if($current_conv): ?>
  <div class="card" style="padding: 10px 14px; margin-bottom: 12px; background: #1f1f1f;">
    <b>
      <?php
        if($current_conv['kind'] === 'community') echo '🌍 Louisville Playground (Community)';
        elseif($current_conv['kind'] === 'dm') {
          echo '💬 Direct Message with ' . ps_e($current_conv['dm_partner_display'] ?: $current_conv['dm_partner_username']);
          if(!empty($current_conv['dm_partner_explicit']) && !empty($user['explicit_optin'])){
            echo ' &bull; <span class="badge" style="background:#28a745;color:#fff;">Explicit Opt-in Active</span>';
          } elseif(empty($user['explicit_optin'])){
            echo ' &bull; <span class="muted">(Turn on Explicit Opt-in in your profile for intimate chat)</span>';
          }
        } else {
          echo '👥 Group: ' . ps_e($current_conv['name']);
        }
      ?>
    </b>
  </div>
<?php endif; ?>

<!-- Message History -->
<div style="min-height: 240px; margin-bottom: 12px;">
  <?php if(empty($msgs)): ?>
    <p class="muted">No messages in this chat yet. Start the conversation below!</p>
  <?php else: ?>
    <?php foreach($msgs as $m):
      $isSelf = ((int)$m['user_id'] === (int)$user['id']);
    ?>
      <div class="card" style="margin: 8px 0; border-left: 3px solid <?= $isSelf ? 'var(--gold)' : '#444' ?>;">
        <div style="display: flex; justify-content: space-between; align-items: baseline;">
          <span>
            <b><?=ps_e($m['display_name'] ?: $m['username'])?></b>
            <span class="muted" style="font-size: 12px; margin-left: 6px;"><?=ps_e($m['created_at'])?></span>
          </span>
          <?php if(!$isSelf): ?>
            <a class="muted" style="font-size: 11px;" href="/report.php?type=message&id=<?=$m['id']?>">Report</a>
          <?php endif; ?>
        </div>
        <div style="margin-top: 6px; white-space: pre-wrap;"><?=nl2br(ps_e($m['body']))?></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Send Message Form -->
<?php if($current_conv): ?>
  <form method="post" style="margin-bottom: 24px;">
    <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
    <input type="hidden" name="conversation_id" value="<?=$cid?>">
    <textarea name="body" required placeholder="Write a message…" rows="2" style="margin-bottom: 8px;"></textarea>
    <button>Send Message</button>
  </form>
<?php endif; ?>

<!-- Create Private Group Chat Option -->
<details class="card" style="margin-top: 24px;">
  <summary style="cursor: pointer; font-weight: bold; color: var(--gold);">Create Private Group Chat</summary>
  <form method="post" style="margin-top: 12px;">
    <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
    <input type="hidden" name="action" value="create_group">
    <label>Group Name
      <input name="group_name" required placeholder="e.g. Weekend Crew">
    </label>
    <label>Add Verified Members (comma-separated usernames)
      <input name="member_usernames" placeholder="e.g. member1, member2">
    </label>
    <button>Create Group</button>
  </form>
</details>

<p class="muted" style="font-size: 13px; margin-top: 16px;">
  Free 1-to-1 DMs and private invite-only group chats. No coins, no fees. Explicit photos only in private messages between verified adults who have mutually opted in.
</p>

<?php ps_footer(); ?>
