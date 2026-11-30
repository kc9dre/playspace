<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

// Live cross-device polling endpoint (?ajax_poll=1&c=<cid>&after=<last_msg_id>)
if(!empty($_GET['ajax_poll'])){
  header('Content-Type: application/json');
  $cid = (int)($_GET['c'] ?? 0);
  $after = (int)($_GET['after'] ?? 0);
  $chk = $db->prepare('SELECT 1 FROM conversation_members WHERE conversation_id=? AND user_id=?');
  $chk->execute([$cid, $user['id']]);
  if(!$chk->fetch()){
    echo json_encode(['ok' => false]);
    exit;
  }
  $st = $db->prepare("
    SELECT m.id, m.user_id, m.body, m.created_at, u.username, p.display_name
    FROM messages m
    JOIN users u ON u.id = m.user_id
    LEFT JOIN profiles p ON p.user_id = u.id
    WHERE m.conversation_id = ? AND m.id > ?
    ORDER BY m.id ASC
    LIMIT 50
  ");
  $st->execute([$cid, $after]);
  $out = [];
  foreach($st->fetchAll() as $row){
    $out[] = [
      'id'         => (int)$row['id'],
      'author'     => $row['display_name'] ?: $row['username'],
      'body'       => $row['body'],
      'created_at' => $row['created_at'],
      'is_self'    => ((int)$row['user_id'] === (int)$user['id']),
    ];
  }
  echo json_encode(['ok' => true, 'messages' => $out]);
  exit;
}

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
    $chk_u = $db->prepare('SELECT id FROM users WHERE id=? AND verified=1');
    $chk_u->execute([$target_uid]);
    if($chk_u->fetch()){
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
$last_msg_id = 0;
if($current_conv){
  $msgs_stmt = $db->prepare("
    SELECT m.*, u.username, p.display_name
    FROM messages m
    JOIN users u ON u.id = m.user_id
    LEFT JOIN profiles p ON p.user_id = u.id
    WHERE m.conversation_id = ?
    ORDER BY m.id DESC
    LIMIT 60
  ");
  $msgs_stmt->execute([$cid]);
  $msgs = array_reverse($msgs_stmt->fetchAll());
  foreach($msgs as $m){
    if((int)$m['id'] > $last_msg_id) $last_msg_id = (int)$m['id'];
  }
}

ps_header('Messages', $user, true);
?>
<h1>Messages</h1>

<div class="chat-shell">
  <!-- Left Sidebar on PC / Top Strip on Phone -->
  <aside class="chat-sidebar">
    <div class="conv-list">
      <?php foreach($convs as $c):
        $isActive = ((int)$c['id'] === $cid);
        if($c['kind'] === 'community'){
          $label = 'Community: ' . ($c['name'] ?: 'General');
        } elseif($c['kind'] === 'dm'){
          $label = 'DM: ' . ($c['dm_partner_display'] ?: ($c['dm_partner_username'] ?: 'Direct Message'));
        } else {
          $label = 'Group: ' . ($c['name'] ?: 'Private Group');
        }
      ?>
        <a class="conv-item <?= $isActive ? 'active' : '' ?>" href="?c=<?=$c['id']?>">
          <?=ps_e($label)?>
        </a>
      <?php endforeach; ?>
    </div>

    <details class="card" style="margin-top: 14px;">
      <summary style="cursor: pointer; font-weight: bold; color: var(--gold);">+ New Private Group</summary>
      <form method="post" style="margin-top: 12px;">
        <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
        <input type="hidden" name="action" value="create_group">
        <label>Group Name
          <input name="group_name" required placeholder="e.g. Weekend Crew">
        </label>
        <label>Verified Usernames (comma-separated)
          <input name="member_usernames" placeholder="e.g. member1, member2">
        </label>
        <button style="width: 100%;">Create Group</button>
      </form>
    </details>
  </aside>

  <!-- Active Conversation Thread + Composer -->
  <section style="min-width: 0;">
    <?php if($current_conv): ?>
      <div class="card" style="padding: 10px 14px; margin-top: 0; margin-bottom: 12px; background: #1a1829;">
        <b>
          <?php
            if($current_conv['kind'] === 'community') echo ps_e($current_conv['name']) . ' (Community Chat)';
            elseif($current_conv['kind'] === 'dm') {
              echo 'Direct Message with ' . ps_e($current_conv['dm_partner_display'] ?: $current_conv['dm_partner_username']);
              if(!empty($current_conv['dm_partner_explicit']) && !empty($user['explicit_optin'])){
                echo ' &bull; <span class="badge" style="background:#28a745;color:#fff;">Explicit Opt-in Active</span>';
              } elseif(empty($user['explicit_optin'])){
                echo ' &bull; <span class="muted" style="font-weight:normal; font-size:13px;">(Enable Explicit Opt-in in Profile for intimate chat)</span>';
              }
            } else {
              echo 'Group: ' . ps_e($current_conv['name']);
            }
          ?>
        </b>
      </div>
    <?php endif; ?>

    <div id="msgList" class="msg-scroll" style="min-height: 240px; margin-bottom: 12px;">
      <?php if(empty($msgs)): ?>
        <p id="emptyChatHint" class="muted">No messages in this chat yet. Start the conversation below!</p>
      <?php else: ?>
        <?php foreach($msgs as $m):
          $isSelf = ((int)$m['user_id'] === (int)$user['id']);
        ?>
          <div class="card" style="margin: 8px 0; border-left: 3px solid <?= $isSelf ? 'var(--accent)' : 'var(--line)' ?>;">
            <div style="display: flex; justify-content: space-between; align-items: baseline;">
              <span>
                <b><?=ps_e($m['display_name'] ?: $m['username'])?></b>
                <span class="muted" style="font-size: 12px; margin-left: 6px;"><?=ps_e($m['created_at'])?></span>
              </span>
              <?php if(!$isSelf): ?>
                <a class="muted" style="font-size: 11px;" href="/report.php?type=message&amp;id=<?=$m['id']?>">Report</a>
              <?php endif; ?>
            </div>
            <div style="margin-top: 6px; white-space: pre-wrap;"><?=nl2br(ps_e($m['body']))?></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <?php if($current_conv): ?>
      <form id="msgForm" method="post" style="margin-bottom: 12px;">
        <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
        <input type="hidden" name="conversation_id" value="<?=$cid?>">
        <textarea id="msgBody" name="body" required placeholder="Write a message… (Enter to send on PC, Shift+Enter for new line)" rows="2" style="margin-bottom: 8px;"></textarea>
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
          <button>Send Message</button>
          <span class="muted" style="font-size: 12px;">Synced live across your phone &amp; PC</span>
        </div>
      </form>
    <?php endif; ?>

    <p class="muted" style="font-size: 13px; margin-top: 12px;">
      Free 1-to-1 DMs and private invite-only group chats. No coins, no fees. Explicit photos only in private messages between verified adults who have mutually opted in.
    </p>
  </section>
</div>

<?php if($current_conv): ?>
<script>
(function(){
  var cid = <?=(int)$cid?>;
  var lastId = <?=(int)$last_msg_id?>;
  var list = document.getElementById('msgList');
  var box = document.getElementById('msgBody');
  var form = document.getElementById('msgForm');
  if(list) list.scrollTop = list.scrollHeight;

  // Desktop convenience: Enter sends, Shift+Enter inserts newline (on screens >= 900px)
  if(box && form){
    box.addEventListener('keydown', function(e){
      if(e.key === 'Enter' && !e.shiftKey && window.innerWidth >= 900){
        if(box.value.trim() !== ''){
          e.preventDefault();
          form.submit();
        }
      }
    });
  }

  // Poll every 4s while tab is visible so messages sent from Phone or PC appear live on both devices
  setInterval(function(){
    if(document.visibilityState !== 'visible') return;
    fetch('/messages.php?ajax_poll=1&c=' + cid + '&after=' + lastId, {credentials: 'same-origin'})
      .then(function(r){ return r.json(); })
      .then(function(data){
        if(!data || !data.ok || !data.messages || !data.messages.length) return;
        var hint = document.getElementById('emptyChatHint');
        if(hint) hint.remove();
        data.messages.forEach(function(m){
          if(m.id <= lastId) return;
          lastId = m.id;
          var card = document.createElement('div');
          card.className = 'card';
          card.style.margin = '8px 0';
          card.style.borderLeft = '3px solid ' + (m.is_self ? 'var(--accent)' : 'var(--line)');

          var head = document.createElement('div');
          head.style.display = 'flex';
          head.style.justifyContent = 'space-between';
          head.style.alignItems = 'baseline';

          var left = document.createElement('span');
          var b = document.createElement('b');
          b.textContent = m.author;
          var ts = document.createElement('span');
          ts.className = 'muted';
          ts.style.fontSize = '12px';
          ts.style.marginLeft = '6px';
          ts.textContent = m.created_at;
          left.appendChild(b);
          left.appendChild(ts);
          head.appendChild(left);

          if(!m.is_self){
            var rep = document.createElement('a');
            rep.className = 'muted';
            rep.style.fontSize = '11px';
            rep.href = '/report.php?type=message&id=' + m.id;
            rep.textContent = 'Report';
            head.appendChild(rep);
          }

          var body = document.createElement('div');
          body.style.marginTop = '6px';
          body.style.whiteSpace = 'pre-wrap';
          body.textContent = m.body;

          card.appendChild(head);
          card.appendChild(body);
          list.appendChild(card);
        });
        list.scrollTop = list.scrollHeight;
      })
      .catch(function(){});
  }, 4000);
})();
</script>
<?php endif; ?>

<?php ps_footer(); ?>
