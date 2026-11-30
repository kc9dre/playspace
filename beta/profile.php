<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

$msg = '';
$err = '';

// Check if viewing another member's profile: ?u=username
$view_username = trim($_GET['u'] ?? '');
$is_own_profile = empty($view_username) || (strtolower($view_username) === strtolower($user['username']));

// -------------------------------------------------------------------------
// POST HANDLERS (Own profile actions)
// -------------------------------------------------------------------------
if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();
  $action = $_POST['action'] ?? 'save_profile';

  // 1. Save profile details & category toggles
  if($action === 'save_profile'){
    $disp = trim($_POST['display_name'] ?? '');
    if($disp === '') $disp = $user['username'];
    $db->prepare('UPDATE profiles SET display_name=?, bio=?, role=?, cat_cruising=?, cat_fwb=?, cat_social=?, cat_swingers=?, cat_kink=?, explicit_optin=? WHERE user_id=?')
      ->execute([
        $disp,
        $_POST['bio'] ?? '',
        $_POST['role'] ?? '',
        !empty($_POST['cat_cruising']) ? 1 : 0,
        !empty($_POST['cat_fwb']) ? 1 : 0,
        !empty($_POST['cat_social']) ? 1 : 0,
        !empty($_POST['cat_swingers']) ? 1 : 0,
        !empty($_POST['cat_kink']) ? 1 : 0,
        !empty($_POST['explicit_optin']) ? 1 : 0,
        $user['id']
      ]);
    $msg = 'Profile updated.';
    $user = ps_user(); // Refresh
  }

  // 2. Send partner link request
  elseif($action === 'request_partner'){
    $target_name = trim($_POST['partner_username'] ?? '');
    if(strtolower($target_name) === strtolower($user['username'])){
      $err = 'You cannot partner-link with yourself.';
    } else {
      $su = $db->prepare('SELECT id, verified FROM users WHERE username=? LIMIT 1');
      $su->execute([$target_name]);
      $target = $su->fetch();
      if(!$target){
        $err = 'User not found.';
      } elseif(!$target['verified']){
        $err = 'Member must be verified before partner linking.';
      } else {
        // Check if an existing link or pending request already exists
        $chk = $db->prepare('SELECT id, status FROM partner_links WHERE (requester_id=? AND partner_id=?) OR (requester_id=? AND partner_id=?)');
        $chk->execute([$user['id'], $target['id'], $target['id'], $user['id']]);
        $existing = $chk->fetch();
        if($existing){
          if($existing['status'] === 'accepted') $err = 'You are already linked with this partner.';
          elseif($existing['status'] === 'pending') $err = 'A partner request is already pending between you.';
          else {
            // Re-open if previously declined
            $db->prepare("UPDATE partner_links SET requester_id=?, partner_id=?, status='pending' WHERE id=?")
              ->execute([$user['id'], $target['id'], $existing['id']]);
            $msg = 'Partner link request sent to ' . ps_e($target_name) . '.';
          }
        } else {
          $db->prepare("INSERT INTO partner_links(requester_id, partner_id, status) VALUES(?, ?, 'pending')")
            ->execute([$user['id'], $target['id']]);
          $msg = 'Partner link request sent to ' . ps_e($target_name) . '.';
        }
      }
    }
  }

  // 3. Accept partner link request
  elseif($action === 'accept_partner'){
    $link_id = (int)($_POST['link_id'] ?? 0);
    $upd = $db->prepare("UPDATE partner_links SET status='accepted' WHERE id=? AND partner_id=? AND status='pending'");
    $upd->execute([$link_id, $user['id']]);
    if($upd->rowCount() > 0) $msg = 'Partner link accepted!';
  }

  // 4. Decline partner link request
  elseif($action === 'decline_partner'){
    $link_id = (int)($_POST['link_id'] ?? 0);
    $db->prepare("UPDATE partner_links SET status='declined' WHERE id=? AND partner_id=?")->execute([$link_id, $user['id']]);
    $msg = 'Partner request declined.';
  }

  // 5. Cancel outgoing partner link request
  elseif($action === 'cancel_partner_request'){
    $link_id = (int)($_POST['link_id'] ?? 0);
    $db->prepare("DELETE FROM partner_links WHERE id=? AND requester_id=? AND status='pending'")->execute([$link_id, $user['id']]);
    $msg = 'Partner request cancelled.';
  }

  // 6. Toggle read-only view for linked partner
  elseif($action === 'toggle_read_only'){
    $link_id = (int)($_POST['link_id'] ?? 0);
    $cur = $db->prepare("SELECT read_only_view FROM partner_links WHERE id=? AND (requester_id=? OR partner_id=?) AND status='accepted'");
    $cur->execute([$link_id, $user['id'], $user['id']]);
    $row = $cur->fetch();
    if($row){
      $new_val = $row['read_only_view'] ? 0 : 1;
      $db->prepare("UPDATE partner_links SET read_only_view=? WHERE id=?")->execute([$new_val, $link_id]);
      $msg = 'Partner read-only view toggled to ' . ($new_val ? 'ON' : 'OFF') . '.';
    }
  }

  // 7. Unlink partner (two-tap/confirmed)
  elseif($action === 'unlink_partner'){
    $link_id = (int)($_POST['link_id'] ?? 0);
    $db->prepare("DELETE FROM partner_links WHERE id=? AND (requester_id=? OR partner_id=?)")->execute([$link_id, $user['id'], $user['id']]);
    $msg = 'Partner unlinked.';
  }
}

// -------------------------------------------------------------------------
// RENDER: VIEWING ANOTHER MEMBER'S PROFILE
// -------------------------------------------------------------------------
if(!$is_own_profile){
  $stmt = $db->prepare("SELECT u.id, u.username, u.dob, u.verified, u.verified_at, p.* FROM users u LEFT JOIN profiles p ON p.user_id=u.id WHERE u.username=?");
  $stmt->execute([$view_username]);
  $member = $stmt->fetch();

  if(!$member){
    ps_header('Profile Not Found', $user);
    echo '<h1>Member Not Found</h1><p><a href="/connect.php">&larr; Back to Connect</a></p>';
    ps_footer();
    exit;
  }

  $m_partners = ps_get_partners($member['id']);

  ps_header($member['display_name'] ?: $member['username'], $user);
?>
  <p><a href="/connect.php">&larr; Back to Directory</a></p>
  <h1><?=ps_e($member['display_name'] ?: $member['username'])?></h1>
  <p>
    <span class="badge" style="background:#28a745; color:#fff;">Verified Member ✓</span>
    <?php if($member['role']): ?> &bull; <b><?=ps_e($member['role'])?></b><?php endif; ?>
  </p>

  <div class="card">
    <b>About:</b>
    <p><?=nl2br(ps_e($member['bio'] ?: 'No bio provided yet.'))?></p>

    <b>Categories:</b>
    <p>
      <?php if(!empty($member['cat_cruising'])) echo '<span class="pill">Cruising</span> '; ?>
      <?php if(!empty($member['cat_fwb'])) echo '<span class="pill">FWB</span> '; ?>
      <?php if(!empty($member['cat_social'])) echo '<span class="pill">Social</span> '; ?>
      <?php if(!empty($member['cat_swingers'])) echo '<span class="pill">Swingers</span> '; ?>
      <?php if(!empty($member['cat_kink'])) echo '<span class="pill">Kink</span> '; ?>
    </p>

    <?php if(!empty($m_partners)): ?>
      <b>Linked Partners:</b>
      <p>
        <?php foreach($m_partners as $lp): ?>
          <span class="pill">Partnered with <?=ps_e($lp['display_name'] ?: $lp['username'])?></span>
        <?php endforeach; ?>
      </p>
    <?php endif; ?>

    <div style="margin-top: 16px; display: flex; gap: 10px; flex-wrap: wrap;">
      <a class="btn" href="/messages.php?dm=<?=$member['id']?>">Direct Message</a>
      
      <form method="post" style="display:inline;">
        <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
        <input type="hidden" name="action" value="request_partner">
        <input type="hidden" name="partner_username" value="<?=ps_e($member['username'])?>">
        <button class="btn btn-ghost">Request Partner Link</button>
      </form>

      <a class="muted" style="margin-top: 10px; font-size: 13px;" href="/report.php?type=user&id=<?=$member['id']?>">Report Profile</a>
    </div>
  </div>
<?php
  ps_footer();
  exit;
}

// -------------------------------------------------------------------------
// RENDER: OWN PROFILE
// -------------------------------------------------------------------------

// Query accepted partners
$accepted_partners = ps_get_partners($user['id']);

// Query incoming pending requests
$in_reqs = $db->prepare("
  SELECT pl.id AS link_id, u.username, p.display_name, pl.created_at
  FROM partner_links pl
  JOIN users u ON u.id = pl.requester_id
  LEFT JOIN profiles p ON p.user_id = u.id
  WHERE pl.partner_id = ? AND pl.status = 'pending'
");
$in_reqs->execute([$user['id']]);
$incoming = $in_reqs->fetchAll();

// Query outgoing pending requests
$out_reqs = $db->prepare("
  SELECT pl.id AS link_id, u.username, p.display_name, pl.created_at
  FROM partner_links pl
  JOIN users u ON u.id = pl.partner_id
  LEFT JOIN profiles p ON p.user_id = u.id
  WHERE pl.requester_id = ? AND pl.status = 'pending'
");
$out_reqs->execute([$user['id']]);
$outgoing = $out_reqs->fetchAll();

ps_header('Profile', $user, true);
?>
<h1><?=ps_e($user['display_name'] ?: $user['username'])?></h1>
<p>
  <?=ps_e($user['verified'] ? 'Verified Member ✓' : 'Not verified yet')?>
  &bull; DOB: <?=ps_e($user['dob'])?>
  <?php if($user['verified_at']) echo ' &bull; Verified on ' . ps_e(date('M j, Y', strtotime($user['verified_at']))); ?>
</p>

<?php if($msg): ?><p style="color: #28a745; font-weight: bold;"><?=ps_e($msg)?></p><?php endif; ?>
<?php if($err): ?><p style="color: #dc3545; font-weight: bold;"><?=ps_e($err)?></p><?php endif; ?>

<div class="split-layout">
<section style="min-width:0;">
<!-- Edit Profile Form -->
<form method="post" class="card" style="margin-top:0;">
  <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
  <input type="hidden" name="action" value="save_profile">
  
  <label>Display Name
    <input name="display_name" value="<?=ps_e($user['display_name'] ?? '')?>">
  </label>
  
  <label>Bio / About You
    <textarea name="bio" rows="3"><?=ps_e($user['bio'] ?? '')?></textarea>
  </label>
  
  <label>Role / Seeking
    <input name="role" value="<?=ps_e($user['role'] ?? '')?>" placeholder="e.g. Switch, Explorer, Discreet">
  </label>

  <p><b>Categories</b> &mdash; only what you turn on is visible to you:<br>
    <label><input type="checkbox" name="cat_cruising" value="1" <?=!empty($user['cat_cruising'])?'checked':''?>> Cruising</label><br>
    <label><input type="checkbox" name="cat_fwb" value="1" <?=!empty($user['cat_fwb'])?'checked':''?>> FWB</label><br>
    <label><input type="checkbox" name="cat_social" value="1" <?=!empty($user['cat_social'])?'checked':''?>> Social</label><br>
    <label><input type="checkbox" name="cat_swingers" value="1" <?=!empty($user['cat_swingers'])?'checked':''?>> Swingers</label><br>
    <label><input type="checkbox" name="cat_kink" value="1" <?=!empty($user['cat_kink'])?'checked':''?>> Kink</label>
  </p>

  <label style="border-top: 1px solid var(--line); padding-top: 10px; display: block;">
    <input type="checkbox" name="explicit_optin" value="1" <?=!empty($user['explicit_optin'])?'checked':''?>>
    Opt in to explicit direct messaging (verified adults only, mutually agreed)
  </label>

  <p><button>Save Profile</button></p>
</form>
</section>

<aside style="min-width:0;">
<!-- Partner Linking Section -->
<h2 style="margin-top:0;">Linked Partners</h2>
<p class="muted">
  Partner linking allows couples or poly groups to link profiles. Accounts never merge, and either partner can unlink anytime. Partner read-only access never gives access to private DMs.
</p>

<!-- Incoming Requests -->
<?php if(!empty($incoming)): ?>
  <div class="card" style="border: 1px solid var(--gold);">
    <b>Pending Partner Requests Received:</b>
    <?php foreach($incoming as $inc): ?>
      <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 8px;">
        <span><b><?=ps_e($inc['display_name'] ?: $inc['username'])?></b> (@<?=ps_e($inc['username'])?>)</span>
        <div style="display: flex; gap: 6px;">
          <form method="post" style="display: inline;">
            <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
            <input type="hidden" name="action" value="accept_partner">
            <input type="hidden" name="link_id" value="<?=$inc['link_id']?>">
            <button class="btn" style="padding: 6px 12px;">Accept</button>
          </form>
          <form method="post" style="display: inline;">
            <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
            <input type="hidden" name="action" value="decline_partner">
            <input type="hidden" name="link_id" value="<?=$inc['link_id']?>">
            <button class="btn btn-ghost" style="padding: 6px 12px;">Decline</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Outgoing Pending Requests -->
<?php if(!empty($outgoing)): ?>
  <div class="card">
    <b>Outgoing Partner Requests (Pending Acceptance):</b>
    <?php foreach($outgoing as $out): ?>
      <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 8px;">
        <span>Pending with <b><?=ps_e($out['display_name'] ?: $out['username'])?></b></span>
        <form method="post" style="display: inline;">
          <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
          <input type="hidden" name="action" value="cancel_partner_request">
          <input type="hidden" name="link_id" value="<?=$out['link_id']?>">
          <button class="btn btn-ghost" style="padding: 5px 10px; font-size: 13px;">Cancel</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<!-- Accepted Partners -->
<?php if(!empty($accepted_partners)): ?>
  <?php foreach($accepted_partners as $l): ?>
    <div class="card">
      <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
        <div>
          <b><?=ps_e($l['display_name'] ?: $l['username'])?></b> (@<?=ps_e($l['username'])?>)
          <br><span class="muted" style="font-size: 13px;">Read-only view of your posts: <?= $l['read_only_view'] ? '<b style="color:var(--gold)">ON</b>' : 'OFF (default)' ?></span>
        </div>
        <div style="display: flex; gap: 6px;">
          <form method="post" style="display: inline;">
            <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
            <input type="hidden" name="action" value="toggle_read_only">
            <input type="hidden" name="link_id" value="<?=$l['id']?>">
            <button class="btn btn-ghost" style="padding: 6px 10px; font-size: 12px;">
              <?= $l['read_only_view'] ? 'Turn Read-Only OFF' : 'Turn Read-Only ON' ?>
            </button>
          </form>

          <form method="post" style="display: inline;" onsubmit="return confirm('Unlink partner? This will disconnect your profiles immediately.');">
            <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
            <input type="hidden" name="action" value="unlink_partner">
            <input type="hidden" name="link_id" value="<?=$l['id']?>">
            <button class="btn btn-ghost" style="padding: 6px 10px; font-size: 12px; color: #ff6b6b; border-color: #ff6b6b;">Unlink</button>
          </form>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
<?php else: ?>
  <p class="muted">No linked partners yet.</p>
<?php endif; ?>

<!-- Send Partner Request Form -->
<details class="card" style="margin-top: 14px;">
  <summary style="cursor: pointer; color: var(--gold); font-weight: bold;">+ Link a Significant Other / Partner</summary>
  <form method="post" style="margin-top: 12px;">
    <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
    <input type="hidden" name="action" value="request_partner">
    <label>Partner's exact username
      <input name="partner_username" required placeholder="Enter their username">
    </label>
    <button>Send Partner Request</button>
  </form>
</details>

<p class="muted" style="font-size: 13px; margin-top: 20px;">
  Public profile pic is not required to be a face pic. Your verification selfie is private and never posted.
</p>
</aside>
</div>

<?php ps_footer(); ?>
