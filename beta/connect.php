<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

$partners = ps_get_partners($user['id']);

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();

  $part = 'Just me';
  if(!empty($_POST['participating_partners']) && is_array($_POST['participating_partners'])){
    $names = array_map('trim', $_POST['participating_partners']);
    if(!empty($names)) $part = implode(', ', $names);
  } elseif(!empty($_POST['participating_custom'])){
    $part = trim($_POST['participating_custom']);
  }

  $db->prepare('INSERT INTO connect_ads(user_id, title, body, participating) VALUES(?, ?, ?, ?)')
    ->execute([$user['id'], $_POST['title'] ?? '', $_POST['body'] ?? '', $part]);
  header('Location: /connect.php');
  exit;
}

$rows = $db->query("
  SELECT c.*, u.username, p.display_name
  FROM connect_ads c
  JOIN users u ON u.id = c.user_id
  LEFT JOIN profiles p ON p.user_id = u.id
  ORDER BY c.created_at DESC
  LIMIT 50
")->fetchAll();

$members = $db->query("
  SELECT u.id, u.username, p.display_name
  FROM users u
  LEFT JOIN profiles p ON p.user_id = u.id
  WHERE u.verified = 1 AND u.id != {$user['id']}
  ORDER BY u.username
  LIMIT 100
")->fetchAll();

ps_header('Connect', $user, true);
?>
<h1>Connect</h1>

<div class="split-layout">
  <!-- Main Column: Compose Ad + Personal Ads Stream -->
  <section style="min-width: 0;">
    <form method="post" class="card" style="margin-top: 0;">
      <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
      <label>Headline
        <input name="title" required placeholder="e.g. Seeking ongoing discreet FWB">
      </label>
      <label>About you / what you are looking for
        <textarea name="body" required rows="3" placeholder="Describe your interests, boundaries, and ideal connection…"></textarea>
      </label>

      <label>Who's participating? (Solo by default)</label>
      <div style="margin-bottom: 12px; font-size: 14px;">
        <?php if(!empty($partners)): ?>
          <label style="font-weight: normal; margin-right: 12px;">
            <input type="checkbox" name="participating_custom" value="Just me" checked> Solo (Just me)
          </label>
          <?php foreach($partners as $lp): ?>
            <label style="font-weight: normal; margin-right: 12px;">
              <input type="checkbox" name="participating_partners[]" value="<?=ps_e($lp['display_name'] ?: $lp['username'])?>">
              With <?=ps_e($lp['display_name'] ?: $lp['username'])?>
            </label>
          <?php endforeach; ?>
        <?php else: ?>
          <input name="participating_custom" value="Just me" placeholder="Just me">
        <?php endif; ?>
      </div>

      <button>Post Connect Ad</button>
    </form>

    <h2>Personal Ads</h2>
    <?php foreach($rows as $r):
      $isSelf = ((int)$r['user_id'] === (int)$user['id']);
    ?>
      <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: baseline;">
          <b>
            <a href="/profile.php?u=<?=urlencode($r['username'])?>"><?=ps_e($r['display_name'] ?: $r['username'])?></a>
            &mdash; <?=ps_e($r['title'])?>
          </b>
          <span class="muted" style="font-size: 12px;"><?=ps_e($r['created_at'])?></span>
        </div>

        <div style="margin: 8px 0; white-space: pre-wrap;"><?=nl2br(ps_e($r['body']))?></div>

        <?php if($r['participating']): ?>
          <span class="pill" style="font-size: 12px;">With <?=ps_e($r['participating'])?> &bull; participating</span>
        <?php endif; ?>

        <div style="margin-top: 10px; display: flex; gap: 12px; font-size: 13px;">
          <?php if(!$isSelf): ?>
            <a class="btn btn-ghost" style="padding: 4px 10px; min-height: 32px; font-size: 12px;" href="/messages.php?dm=<?=$r['user_id']?>">Message Member</a>
            <a class="muted" style="align-self: center;" href="/report.php?type=ad&amp;id=<?=$r['id']?>">Report</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>

    <?php if(empty($rows)) echo '<p class="muted">No ads posted yet. Be the first to share one above.</p>'; ?>
  </section>

  <!-- Right Column on PC / Stacked Below on Phone: Verified Members Directory -->
  <aside class="card" style="margin-top: 0;">
    <h2 style="margin-top: 0;">Verified Members</h2>
    <div style="display: flex; flex-wrap: wrap; gap: 8px;">
      <?php foreach($members as $m): ?>
        <div class="pill" style="padding: 5px 12px; display: inline-flex; align-items: center; gap: 8px;">
          <a href="/profile.php?u=<?=urlencode($m['username'])?>" style="text-decoration: none; font-weight: bold;">
            <?=ps_e($m['display_name'] ?: $m['username'])?>
          </a>
          <a href="/messages.php?dm=<?=$m['id']?>" title="Send Message" style="font-size: 12px; text-decoration: underline;">
            DM
          </a>
        </div>
      <?php endforeach; ?>
      <?php if(empty($members)) echo '<p class="muted" style="margin:0;">No other verified members listed yet.</p>'; ?>
    </div>

    <div style="border-top: 1px solid var(--line); margin-top: 16px; padding-top: 14px;">
      <b style="color: var(--gold); font-size: 14px;">Invite Someone on the Down Low</b>
      <p class="muted" style="font-size: 12px; margin: 4px 0 10px;">
        Displays only <b>"Private Invite"</b> on SMS/iMessage lock screens (no adult text or photos).
      </p>
      <button type="button" class="btn-ghost" style="width: 100%; font-size: 13px;" onclick="var u='<?=ps_e(rtrim((ps_config()['site_url'] ?? 'https://play-space.net'), '/') . '/invite.php')?>',b=this;navigator.clipboard.writeText(u).then(function(){b.textContent='Copied Discreet Link ✓';setTimeout(function(){b.textContent='Copy Discreet Invite Link';},2500);});">Copy Discreet Invite Link</button>
    </div>
  </aside>
</div>

<?php ps_footer(); ?>
