<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

$msg = !empty($_GET['saved']) ? 'Profile updated.' : '';
$err = '';

// Safe UTF-8 string length clamp (works even if PHP mbstring extension is disabled on shared cPanel)
function ps_clip($str, $max){
  $str = trim((string)$str);
  if(function_exists('mb_substr')) return mb_substr($str, 0, $max, 'UTF-8');
  return substr($str, 0, $max);
}

// Check if viewing another member's profile: ?u=username
$view_username = trim($_GET['u'] ?? '');
$is_own_profile = empty($view_username) || (strtolower($view_username) === strtolower($user['username']));

// -------------------------------------------------------------------------
// POST HANDLERS
// -------------------------------------------------------------------------
if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();
  $action = $_POST['action'] ?? 'save_profile';
  try {

  // GDPR Art. 15 & 20: Right of Access & Data Portability (Machine-readable JSON export)
  if($action === 'export_my_data'){
    $uid = (int)$user['id'];
    $export = [
      'exported_at_utc' => gmdate('Y-m-d\TH:i:s\Z'),
      'platform'        => 'Play Space (https://play-space.net)',
      'account'         => [
        'id'                  => $uid,
        'username'            => $user['username'],
        'email'               => $user['email'],
        'dob_on_record'       => $user['dob'],
        'verified_18_plus'    => (bool)$user['verified'],
        'verified_at'         => $user['verified_at'],
        'sor_checked'         => !empty($user['sor_checked']),
        'sor_checked_at'      => $user['sor_checked_at'] ?? null,
        'privacy_consent_at'  => $user['privacy_consent_at'] ?? null,
        'created_at'          => $user['created_at'],
      ],
      'profile' => [
        'display_name'   => $user['display_name'],
        'bio'            => $user['bio'],
        'role'           => $user['role'],
        'show_age'       => !empty($user['age_display']),
        'cat_cruising'   => !empty($user['cat_cruising']),
        'cat_fwb'        => !empty($user['cat_fwb']),
        'cat_social'     => !empty($user['cat_social']),
        'cat_swingers'   => !empty($user['cat_swingers']),
        'cat_kink'       => !empty($user['cat_kink']),
        'explicit_optin' => !empty($user['explicit_optin']),
      ],
    ];

    $q = function($sql) use ($db, $uid){
      $st = $db->prepare($sql);
      $st->execute([$uid]);
      return $st->fetchAll();
    };
    $export['posts']           = $q('SELECT id, body, tags, participating, created_at FROM posts WHERE user_id=? ORDER BY id DESC');
    $export['cruise_listings'] = $q('SELECT id, title, area, created_at FROM cruise_listings WHERE user_id=? ORDER BY id DESC');
    $export['connect_ads']     = $q('SELECT id, title, body, participating, created_at FROM connect_ads WHERE user_id=? ORDER BY id DESC');
    $export['events_hosted']   = $q('SELECT id, title, area, event_date, visibility, created_at FROM events WHERE user_id=? ORDER BY id DESC');
    $export['messages_sent']   = $q('SELECT id, conversation_id, body, created_at FROM messages WHERE user_id=? ORDER BY id DESC');
    $export['partner_links']   = ps_get_partners($uid);

    $fname = 'play-space-data-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $user['username']) . '.json';
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
  }

  // GDPR Art. 17: Right to Erasure ("Delete My Account & All Data")
  elseif($action === 'delete_my_account'){
    if(trim($_POST['confirm_delete'] ?? '') !== 'DELETE'){
      $err = 'Type DELETE in all caps to confirm permanent account and data erasure.';
    } elseif(!empty($user['is_banned'])){
      $err = 'Banned accounts cannot erase safety enforcement records.';
    } else {
      $uid = (int)$user['id'];
      // Purge any remaining verification files/folder if present
      $vdir = __DIR__ . '/private/verification/' . $uid;
      if(is_dir($vdir)){
        foreach(glob($vdir . '/*') ?: [] as $f){ if(is_file($f)) @unlink($f); }
        @rmdir($vdir);
      }
      $db->prepare('DELETE FROM reports WHERE reporter_id=?')->execute([$uid]);
      // ON DELETE CASCADE erases profiles, verification_submissions, posts, cruise_listings, connect_ads, events, event_rsvps, partner_links, conversation_members, messages
      $db->prepare('DELETE FROM users WHERE id=? AND is_banned=0')->execute([$uid]);
      $_SESSION = [];
      if(session_status() === PHP_SESSION_ACTIVE) @session_destroy();
      header('Location: /?account_deleted=1');
      exit;
    }
  }

  // 1. Save profile details & category toggles
  elseif($action === 'save_profile'){
    $disp = ps_clip($_POST['display_name'] ?? '', 120);
    if($disp === '') $disp = ps_clip($user['username'], 120);
    $bio  = trim((string)($_POST['bio'] ?? ''));
    $role = ps_save_role_tags($_POST['role_tags'] ?? [], $_POST['custom_tags'] ?? '', $user['id']);
    $age_disp = !empty($_POST['age_display']) ? 1 : 0;
    $c_cruise = !empty($_POST['cat_cruising']) ? 1 : 0;
    $c_fwb    = !empty($_POST['cat_fwb']) ? 1 : 0;
    $c_social = !empty($_POST['cat_social']) ? 1 : 0;
    $c_swing  = !empty($_POST['cat_swingers']) ? 1 : 0;
    $c_kink   = !empty($_POST['cat_kink']) ? 1 : 0;
    $exp_opt  = !empty($_POST['explicit_optin']) ? 1 : 0;

    try {
      $stmt_save = $db->prepare("
        INSERT INTO profiles (user_id, display_name, bio, role, age_display, cat_cruising, cat_fwb, cat_social, cat_swingers, cat_kink, explicit_optin, setup_completed)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE
          display_name=VALUES(display_name),
          bio=VALUES(bio),
          role=VALUES(role),
          age_display=VALUES(age_display),
          cat_cruising=VALUES(cat_cruising),
          cat_fwb=VALUES(cat_fwb),
          cat_social=VALUES(cat_social),
          cat_swingers=VALUES(cat_swingers),
          cat_kink=VALUES(cat_kink),
          explicit_optin=VALUES(explicit_optin),
          setup_completed=1
      ");
      $stmt_save->execute([
        $user['id'], $disp, $bio, $role, $age_disp,
        $c_cruise, $c_fwb, $c_social, $c_swing, $c_kink, $exp_opt
      ]);
    } catch (PDOException $pe) {
      // Fallback if live DB still has legacy VARCHAR(40)/VARCHAR(80) or missing age_display column
      $db->prepare('UPDATE profiles SET display_name=?, bio=?, role=?, cat_cruising=?, cat_fwb=?, cat_social=?, cat_swingers=?, cat_kink=?, explicit_optin=? WHERE user_id=?')
        ->execute([
          ps_clip($disp, 80), $bio, ps_clip($role, 40),
          $c_cruise, $c_fwb, $c_social, $c_swing, $c_kink, $exp_opt, $user['id']
        ]);
    }
    header('Location: /profile.php?saved=1');
    exit;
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
        $chk = $db->prepare('SELECT id, status FROM partner_links WHERE (requester_id=? AND partner_id=?) OR (requester_id=? AND partner_id=?)');
        $chk->execute([$user['id'], $target['id'], $target['id'], $user['id']]);
        $existing = $chk->fetch();
        if($existing){
          if($existing['status'] === 'accepted') $err = 'You are already linked with this partner.';
          elseif($existing['status'] === 'pending') $err = 'A partner request is already pending between you.';
          else {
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
  } catch (Throwable $ex) {
    $err = 'Could not save changes (DB error ' . $ex->getCode() . '). Please try shorter text or refresh.';
  }
}

// -------------------------------------------------------------------------
// RENDER: VIEWING ANOTHER MEMBER'S PROFILE (DOB is never queried or exposed)
// -------------------------------------------------------------------------
if(!$is_own_profile){
  $stmt = $db->prepare("
    SELECT u.id, u.username, u.verified,
      CASE WHEN p.age_display = 1 THEN TIMESTAMPDIFF(YEAR, u.dob, CURDATE()) ELSE NULL END AS public_age,
      p.display_name, p.bio, p.role, p.cat_cruising, p.cat_fwb, p.cat_social, p.cat_swingers, p.cat_kink
    FROM users u
    LEFT JOIN profiles p ON p.user_id = u.id
    WHERE u.username = ? AND u.is_banned = 0
  ");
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
    <span class="badge" style="background:#28a745; color:#fff;">Verified 18+ ✓</span>
    <?php if(!empty($member['public_age'])): ?> &bull; Age <?=(int)$member['public_age']?><?php endif; ?>
  </p>
  <?php $m_role_tags = ps_parse_role_tags($member['role'] ?? ''); if(!empty($m_role_tags)): ?>
    <p style="margin-top: -6px;">
      <?php foreach($m_role_tags as $mrt): ?>
        <span class="pill"><?=ps_e($mrt)?></span>
      <?php endforeach; ?>
    </p>
  <?php endif; ?>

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

      <a class="muted" style="align-self: center; font-size: 13px;" href="/report.php?type=user&amp;id=<?=$member['id']?>">Report Profile</a>
    </div>
  </div>
<?php
  ps_footer();
  exit;
}

// -------------------------------------------------------------------------
// RENDER: OWN PROFILE (Exact DOB is hidden by design for privacy)
// -------------------------------------------------------------------------
$accepted_partners = ps_get_partners($user['id']);

$in_reqs = $db->prepare("
  SELECT pl.id AS link_id, u.username, p.display_name, pl.created_at
  FROM partner_links pl
  JOIN users u ON u.id = pl.requester_id
  LEFT JOIN profiles p ON p.user_id = u.id
  WHERE pl.partner_id = ? AND pl.status = 'pending'
");
$in_reqs->execute([$user['id']]);
$incoming = $in_reqs->fetchAll();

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
<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
  <p style="margin: 0;">
    <span class="badge" style="background:#28a745; color:#fff;"><?=ps_e($user['verified'] ? 'Verified 18+ ✓' : 'Unverified')?></span>
    <span class="muted"> &bull; Email &amp; birth date are strictly hidden from all members</span>
  </p>
  <a class="btn btn-ghost" style="padding: 6px 12px; min-height: 34px; font-size: 13px;" href="/setup.php">Guided Profile Setup</a>
</div>

<?php if($msg): ?><p style="color: #28a745; font-weight: bold;"><?=ps_e($msg)?></p><?php endif; ?>
<?php if($err): ?><p style="color: #dc3545; font-weight: bold;"><?=ps_e($err)?></p><?php endif; ?>

<div class="split-layout">
  <section style="min-width: 0;">
    <!-- Edit Profile Form -->
    <form method="post" class="card" style="margin-top: 0;">
      <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
      <input type="hidden" name="action" value="save_profile">

      <label>Display Name
        <input name="display_name" maxlength="120" value="<?=ps_e($user['display_name'] ?? '')?>">
      </label>

      <label>Bio / About You <span class="muted" style="font-weight:normal; font-size:12px;">(Do not post medical records or third-party personal info)</span>
        <textarea name="bio" rows="3"><?=ps_e($user['bio'] ?? '')?></textarea>
      </label>

      <label>Role / Seeking Tags <span class="muted" style="font-weight:normal; font-size:12px;">(Tap to select, or add new tags below for everyone)</span></label>
      <?php
        $all_role_tags = ps_get_role_tags();
        $my_tag_keys = array_map('strtolower', ps_parse_role_tags($user['role'] ?? ''));
      ?>
      <div class="setup-chips" style="margin: 6px 0 12px;">
        <?php foreach($all_role_tags as $rt):
          $checked = in_array(strtolower($rt['tag']), $my_tag_keys, true);
        ?>
          <label class="setup-chip">
            <input type="checkbox" name="role_tags[]" value="<?=ps_e($rt['tag'])?>" <?=$checked ? 'checked' : ''?>>
            <span><?=ps_e($rt['tag'])?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <label>+ Add New Tag(s) <span class="muted" style="font-weight:normal; font-size:12px;">(comma-separated — becomes available to other members)</span>
        <input name="custom_tags" maxlength="120" placeholder="e.g. Weekend Only, Good Listener, Night Owl">
      </label>

      <label style="display: block; margin: 8px 0 12px;">
        <input type="checkbox" name="age_display" value="1" <?=!empty($user['age_display'])?'checked':''?>>
        Show my age in years on my profile <span class="muted" style="font-weight:normal;">(your exact birth date is never shown)</span>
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

    <!-- GDPR Self-Service Data Rights (Art. 15, 17, 20) -->
    <div class="card">
      <h2 style="margin-top: 0;">Privacy &amp; Your Data Rights</h2>
      <p class="muted" style="font-size: 13px;">
        Your exact date of birth is kept strictly private for 18+ compliance and is never displayed on profiles. You may download a full machine-readable copy of your data or permanently erase your account and all content at any time.
      </p>

      <form method="post" style="margin-bottom: 12px;">
        <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
        <input type="hidden" name="action" value="export_my_data">
        <button class="btn-ghost">Download My Data (JSON)</button>
      </form>

      <details style="margin-top: 10px;">
        <summary style="cursor: pointer; color: #ff6b6b; font-size: 14px; font-weight: 600;">Delete My Account &amp; Erase All Data</summary>
        <form method="post" style="margin-top: 10px;" onsubmit="return confirm('Permanently delete your account, profile, posts, ads, partner links, and messages? This cannot be undone.');">
          <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
          <input type="hidden" name="action" value="delete_my_account">
          <label style="font-size: 13px;">Type <code>DELETE</code> to confirm permanent erasure
            <input name="confirm_delete" required placeholder="DELETE" autocomplete="off">
          </label>
          <button style="background: #dc3545; color: #fff;">Permanently Erase My Account</button>
        </form>
      </details>
    </div>
  </section>

  <aside style="min-width: 0;">
    <h2 style="margin-top: 0;">Linked Partners</h2>
    <p class="muted">
      Partner linking allows couples or poly groups to link profiles. Accounts never merge, and either partner can unlink anytime. Partner read-only access never gives access to private DMs.
    </p>

    <?php if(!empty($incoming)): ?>
      <div class="card" style="border: 1px solid var(--gold);">
        <b>Pending Partner Requests Received:</b>
        <?php foreach($incoming as $inc): ?>
          <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 8px; gap: 8px; flex-wrap: wrap;">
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

    <!-- Discreet Stealth Invite Card -->
    <div class="card" style="margin-top: 14px;">
      <h3 style="margin-top: 0;">Invite Discreetly (Stealth Preview)</h3>
      <p class="muted" style="font-size: 13px; margin-top: 0;">
        Text or DM this link to a partner or trusted friend. On lock screens (iMessage, SMS, WhatsApp), it shows only <b>"Private Invite"</b> with zero adult words or photos.
      </p>
      <input id="stealthInviteInput" readonly value="<?=ps_e(rtrim((ps_config()['site_url'] ?? 'https://play-space.net'), '/') . '/invite.php')?>" onclick="this.select()" style="font-size: 14px; margin-bottom: 10px;">
      <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="button" onclick="var u=document.getElementById('stealthInviteInput').value,s=document.getElementById('copyInviteStatus');navigator.clipboard.writeText(u).then(function(){s.textContent='Copied ✓';setTimeout(function(){s.textContent='';},2500);});">Copy Discreet Link</button>
        <button type="button" class="btn-ghost" onclick="var u=document.getElementById('stealthInviteInput').value;if(navigator.share){navigator.share({title:'Private Invite',url:u}).catch(function(){});}else{navigator.clipboard.writeText(u);}">Share</button>
        <span id="copyInviteStatus" style="align-self: center; font-size: 13px; font-weight: bold; color: var(--gold);"></span>
      </div>
    </div>

    <p class="muted" style="font-size: 13px; margin-top: 20px;">
      Public profile pic is not required to be a face pic. Your verification selfie is private and never posted.
    </p>
  </aside>
</div>

<?php ps_footer(); ?>
