<?php
require_once __DIR__.'/lib/auth.php';
ps_require_login();
ps_require_verified();
$user = ps_user();
$db = ps_db();

function ps_setup_clip($str, $max){
  $str = trim((string)$str);
  if(function_exists('mb_substr')) return mb_substr($str, 0, $max, 'UTF-8');
  return substr($str, 0, $max);
}

// Handle "Skip for now"
if(!empty($_GET['skip'])){
  $db->prepare('INSERT INTO profiles(user_id, display_name, setup_completed) VALUES(?, ?, 1) ON DUPLICATE KEY UPDATE setup_completed=1')
    ->execute([$user['id'], $user['display_name'] ?: $user['username']]);
  header('Location: /feed.php');
  exit;
}

$err = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  ps_check_csrf();
  $action = $_POST['action'] ?? 'finish_setup';

  if($action === 'skip_setup'){
    $db->prepare('INSERT INTO profiles(user_id, display_name, setup_completed) VALUES(?, ?, 1) ON DUPLICATE KEY UPDATE setup_completed=1')
      ->execute([$user['id'], $user['display_name'] ?: $user['username']]);
    header('Location: /feed.php');
    exit;
  }

  try {
    $disp = ps_setup_clip($_POST['display_name'] ?? '', 120);
    if($disp === '') $disp = ps_setup_clip($user['username'], 120);

    $age_disp = !empty($_POST['age_display']) ? 1 : 0;
    $c_cruise = !empty($_POST['cat_cruising']) ? 1 : 0;
    $c_fwb    = !empty($_POST['cat_fwb']) ? 1 : 0;
    $c_social = !empty($_POST['cat_social']) ? 1 : 0;
    $c_swing  = !empty($_POST['cat_swingers']) ? 1 : 0;
    $c_kink   = !empty($_POST['cat_kink']) ? 1 : 0;
    $exp_opt  = !empty($_POST['explicit_optin']) ? 1 : 0;

    // Build Role / Seeking from selected chips + optional custom note
    $role_parts = [];
    if(!empty($_POST['vibe_chips']) && is_array($_POST['vibe_chips'])){
      foreach($_POST['vibe_chips'] as $vc){
        $vc = trim((string)$vc);
        if($vc !== '') $role_parts[] = $vc;
      }
    }
    $role_note = trim((string)($_POST['role_note'] ?? ''));
    if($role_note !== '') $role_parts[] = $role_note;
    $role = ps_setup_clip(implode(' • ', $role_parts), 500);
    if($role === '' && !empty($user['role'])) $role = ps_setup_clip($user['role'], 500);

    // Build Bio from prompt cards or freeform text
    $bio_mode = $_POST['bio_mode'] ?? 'prompts';
    if($bio_mode === 'freeform'){
      $bio = trim((string)($_POST['bio_freeform'] ?? ''));
    } else {
      $lines = [];
      $p1 = trim((string)($_POST['prompt_into'] ?? ''));
      $p2 = trim((string)($_POST['prompt_boundaries'] ?? ''));
      $p3 = trim((string)($_POST['prompt_meet'] ?? ''));
      if($p1 !== '') $lines[] = "Into / Looking for: " . $p1;
      if($p2 !== '') $lines[] = "Boundaries / Good to know: " . $p2;
      if($p3 !== '') $lines[] = "Ideal vibe / First meet: " . $p3;
      $bio = !empty($lines) ? implode("\n\n", $lines) : trim((string)($user['bio'] ?? ''));
    }

    try {
      $db->prepare("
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
      ")->execute([
        $user['id'], $disp, $bio, $role, $age_disp,
        $c_cruise, $c_fwb, $c_social, $c_swing, $c_kink, $exp_opt
      ]);
    } catch (PDOException $pe) {
      $db->prepare('UPDATE profiles SET display_name=?, bio=?, role=?, cat_cruising=?, cat_fwb=?, cat_social=?, cat_swingers=?, cat_kink=?, explicit_optin=? WHERE user_id=?')
        ->execute([
          ps_setup_clip($disp, 80), $bio, ps_setup_clip($role, 40),
          $c_cruise, $c_fwb, $c_social, $c_swing, $c_kink, $exp_opt, $user['id']
        ]);
    }

    // Optional Step 5: send partner link request if a verified username was entered
    $p_user = trim((string)($_POST['partner_username'] ?? ''));
    if($p_user !== '' && strtolower($p_user) !== strtolower($user['username'])){
      $su = $db->prepare('SELECT id, verified FROM users WHERE username=? AND is_banned=0 LIMIT 1');
      $su->execute([$p_user]);
      $target = $su->fetch();
      if($target && !empty($target['verified'])){
        $chk = $db->prepare('SELECT id FROM partner_links WHERE (requester_id=? AND partner_id=?) OR (requester_id=? AND partner_id=?)');
        $chk->execute([$user['id'], $target['id'], $target['id'], $user['id']]);
        if(!$chk->fetch()){
          $db->prepare("INSERT INTO partner_links(requester_id, partner_id, status) VALUES(?, ?, 'pending')")
            ->execute([$user['id'], $target['id']]);
        }
      }
    }

    header('Location: /profile.php?saved=1');
    exit;
  } catch (Throwable $ex) {
    $err = 'Could not save setup right now. You can edit everything directly in Profile.';
  }
}

ps_header('Guided Profile Setup', $user);
?>
<div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
  <h1 style="margin-bottom: 4px;">Quick Profile Setup</h1>
  <a class="muted" style="font-size: 13px; white-space: nowrap;" href="/setup.php?skip=1">Skip for now &rarr;</a>
</div>
<p class="muted" style="margin-top: 0;">5 quick taps (~45 seconds). You can change any of this anytime in your Profile.</p>

<?php if($err): ?><div class="card" style="border-color:#ff6b6b; color:#ff6b6b; font-weight:bold;"><?=ps_e($err)?></div><?php endif; ?>

<div class="setup-progress" aria-hidden="true">
  <div id="setupBar" class="setup-progress-fill" style="width: 20%;"></div>
</div>
<div id="setupStepLabel" class="muted" style="font-size: 12px; margin-bottom: 10px; font-weight: 600;">Step 1 of 5 &mdash; Name &amp; Age Privacy</div>

<form id="setupForm" method="post">
  <input type="hidden" name="csrf" value="<?=ps_csrf()?>">
  <input type="hidden" name="action" value="finish_setup">
  <input type="hidden" id="bioModeInput" name="bio_mode" value="prompts">

  <!-- STEP 1: Name & Age -->
  <section class="card setup-step" data-step="1" data-title="Step 1 of 5 — Name & Age Privacy">
    <h2 style="margin-top: 0;">What should members call you?</h2>
    <p class="muted" style="font-size: 14px;">Pick a nickname or display name. Your real legal name from verification is never stored.</p>
    <label>Display Name
      <input name="display_name" maxlength="120" value="<?=ps_e($user['display_name'] ?: $user['username'])?>" placeholder="Your display name">
    </label>

    <label class="setup-opt">
      <input type="checkbox" name="age_display" value="1" <?=!empty($user['age_display']) ? 'checked' : ''?>>
      <span>
        <b>Show my age (in years) on my profile</b><br>
        <span class="muted" style="font-size: 13px; font-weight: normal;">Off by default. Your exact birth date is never shown to anyone.</span>
      </span>
    </label>
  </section>

  <!-- STEP 2: Spaces / Categories -->
  <section class="card setup-step" data-step="2" data-title="Step 2 of 5 — Your Spaces" style="display: none;">
    <h2 style="margin-top: 0;">What brings you to Play Space?</h2>
    <p class="muted" style="font-size: 14px;">Tap every space you want to see. Sensitive spaces stay hidden unless you turn them on.</p>

    <label class="setup-opt">
      <input type="checkbox" name="cat_social" value="1" <?=!empty($user['cat_social']) ? 'checked' : ''?>>
      <span><b>Social</b><br><span class="muted" style="font-size: 13px; font-weight: normal;">Community chat, munches, events, making adult friends</span></span>
    </label>

    <label class="setup-opt">
      <input type="checkbox" name="cat_fwb" value="1" <?=!empty($user['cat_fwb']) ? 'checked' : ''?>>
      <span><b>FWB</b><br><span class="muted" style="font-size: 13px; font-weight: normal;">Friends with benefits &amp; ongoing casual chemistry</span></span>
    </label>

    <label class="setup-opt">
      <input type="checkbox" name="cat_cruising" value="1" <?=!empty($user['cat_cruising']) ? 'checked' : ''?>>
      <span><b>Cruising</b><br><span class="muted" style="font-size: 13px; font-weight: normal;">Spontaneous local spots &amp; real-time meetups</span></span>
    </label>

    <label class="setup-opt">
      <input type="checkbox" id="chkSwingers" name="cat_swingers" value="1" <?=!empty($user['cat_swingers']) ? 'checked' : ''?>>
      <span><b>Swingers</b> <span class="pill" style="font-size: 11px;">Opt-in</span><br><span class="muted" style="font-size: 13px; font-weight: normal;">Couples, swaps &amp; lifestyle connections</span></span>
    </label>

    <label class="setup-opt">
      <input type="checkbox" id="chkKink" name="cat_kink" value="1" <?=!empty($user['cat_kink']) ? 'checked' : ''?>>
      <span><b>Kink</b> <span class="pill" style="font-size: 11px;">Opt-in</span><br><span class="muted" style="font-size: 13px; font-weight: normal;">Fetish, BDSM, leather, rope &amp; kink-friendly play</span></span>
    </label>
  </section>

  <!-- STEP 3: Vibe & Seeking -->
  <section class="card setup-step" data-step="3" data-title="Step 3 of 5 — Vibe & Seeking" style="display: none;">
    <h2 style="margin-top: 0;">How would you describe your vibe?</h2>
    <p class="muted" style="font-size: 14px;">Tap any that fit (or add your own note below). This fills in your Role / Seeking line.</p>

    <div class="setup-chips">
      <?php
      $core_chips = ['Solo', 'Partnered / Couple', 'Discreet', 'Exploring / Curious', 'Open-Minded', 'Host-Friendly'];
      foreach($core_chips as $ch):
      ?>
        <label class="setup-chip">
          <input type="checkbox" name="vibe_chips[]" value="<?=ps_e($ch)?>">
          <span><?=ps_e($ch)?></span>
        </label>
      <?php endforeach; ?>
    </div>

    <div id="branchLifestyle" style="margin-top: 12px; display: none;">
      <div class="muted" style="font-size: 12px; margin-bottom: 6px; font-weight: 600;">Opt-in space tags:</div>
      <div class="setup-chips">
        <?php
        $opt_chips = ['Switch', 'Top / Dom', 'Bottom / Sub', 'Play Partner', 'Soft Swap', 'Full Swap'];
        foreach($opt_chips as $ch):
        ?>
          <label class="setup-chip">
            <input type="checkbox" name="vibe_chips[]" value="<?=ps_e($ch)?>">
            <span><?=ps_e($ch)?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <label style="display: block; margin-top: 14px;">Anything specific you're seeking? (Optional)
      <input name="role_note" maxlength="250" placeholder="e.g. Looking for chill drinks first, or a weekend play buddy">
    </label>
  </section>

  <!-- STEP 4: Quick Bio Prompts -->
  <section class="card setup-step" data-step="4" data-title="Step 4 of 5 — About You" style="display: none;">
    <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 8px; flex-wrap: wrap;">
      <h2 style="margin-top: 0;">Quick Profile Prompts</h2>
      <button type="button" id="toggleBioMode" class="btn-ghost" style="padding: 5px 10px; min-height: 30px; font-size: 12px;">Write freeform instead</button>
    </div>
    <p class="muted" style="font-size: 14px; margin-top: 0;">Answer whichever ones you feel like (all optional) — we'll format them into a clean bio.</p>

    <div id="bioPromptsWrap">
      <label>What I'm into / looking for
        <input name="prompt_into" placeholder="e.g. Good conversation, genuine chemistry, no drama">
      </label>
      <label>Boundaries or good to know
        <input name="prompt_boundaries" placeholder="e.g. Discreet only, always respectful, clean &amp; verified">
      </label>
      <label>Ideal first meet or vibe
        <input name="prompt_meet" placeholder="e.g. Coffee or a quiet cocktail bar to see if we click">
      </label>
    </div>

    <div id="bioFreeformWrap" style="display: none;">
      <label>Your Bio <span class="muted" style="font-weight: normal; font-size: 12px;">(Do not post medical records or third-party info)</span>
        <textarea name="bio_freeform" rows="5" placeholder="Write your bio in your own words…"><?=ps_e($user['bio'] ?? '')?></textarea>
      </label>
    </div>
  </section>

  <!-- STEP 5: Messaging & Partner Link -->
  <section class="card setup-step" data-step="5" data-title="Step 5 of 5 — DMs & Partner Link" style="display: none;">
    <h2 style="margin-top: 0;">Final Step: DMs &amp; Partners</h2>

    <label class="setup-opt">
      <input type="checkbox" name="explicit_optin" value="1" <?=!empty($user['explicit_optin']) ? 'checked' : ''?>>
      <span>
        <b>Opt in to explicit private messages</b><br>
        <span class="muted" style="font-size: 13px; font-weight: normal;">Only unlocked in private 1-to-1 DMs when <b>both</b> verified adults opt in.</span>
      </span>
    </label>

    <div style="border-top: 1px solid var(--line); margin-top: 14px; padding-top: 14px;">
      <label>Linking with a partner on Play Space? (Optional)
        <input name="partner_username" placeholder="Partner's exact username (leave blank if solo)">
      </label>
      <p class="muted" style="font-size: 12px; margin-top: -6px;">
        Profiles never merge, and either partner can unlink anytime.
      </p>
    </div>
  </section>

  <!-- Wizard Navigation Controls -->
  <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-top: 14px;">
    <button type="button" id="btnPrev" class="btn-ghost" style="display: none;">&larr; Back</button>
    <div style="flex: 1;"></div>
    <button type="button" id="btnNext">Next &rarr;</button>
    <button type="submit" id="btnFinish" style="display: none;">Save &amp; Finish</button>
  </div>
</form>

<script>
(function(){
  var steps = Array.prototype.slice.call(document.querySelectorAll('.setup-step'));
  var cur = 0;
  var bar = document.getElementById('setupBar');
  var lbl = document.getElementById('setupStepLabel');
  var prevBtn = document.getElementById('btnPrev');
  var nextBtn = document.getElementById('btnNext');
  var finBtn  = document.getElementById('btnFinish');
  var chkKink = document.getElementById('chkKink');
  var chkSwing = document.getElementById('chkSwingers');
  var branch = document.getElementById('branchLifestyle');
  var toggleBio = document.getElementById('toggleBioMode');
  var promptsWrap = document.getElementById('bioPromptsWrap');
  var freeWrap = document.getElementById('bioFreeformWrap');
  var bioModeInput = document.getElementById('bioModeInput');

  function syncBranch(){
    if(!branch) return;
    var show = (chkKink && chkKink.checked) || (chkSwing && chkSwing.checked);
    branch.style.display = show ? 'block' : 'none';
  }
  if(chkKink) chkKink.addEventListener('change', syncBranch);
  if(chkSwing) chkSwing.addEventListener('change', syncBranch);
  syncBranch();

  if(toggleBio){
    toggleBio.addEventListener('click', function(){
      var isPrompts = (bioModeInput.value === 'prompts');
      if(isPrompts){
        bioModeInput.value = 'freeform';
        promptsWrap.style.display = 'none';
        freeWrap.style.display = 'block';
        toggleBio.textContent = 'Use guided prompts instead';
      } else {
        bioModeInput.value = 'prompts';
        promptsWrap.style.display = 'block';
        freeWrap.style.display = 'none';
        toggleBio.textContent = 'Write freeform instead';
      }
    });
  }

  function showStep(idx){
    cur = Math.max(0, Math.min(steps.length - 1, idx));
    steps.forEach(function(el, i){
      el.style.display = (i === cur) ? 'block' : 'none';
    });
    var pct = Math.round(((cur + 1) / steps.length) * 100);
    if(bar) bar.style.width = pct + '%';
    if(lbl) lbl.textContent = steps[cur].getAttribute('data-title') || '';
    prevBtn.style.display = (cur > 0) ? 'inline-flex' : 'none';
    nextBtn.style.display = (cur < steps.length - 1) ? 'inline-flex' : 'none';
    finBtn.style.display  = (cur === steps.length - 1) ? 'inline-flex' : 'none';
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  prevBtn.addEventListener('click', function(){ showStep(cur - 1); });
  nextBtn.addEventListener('click', function(){ showStep(cur + 1); });
  showStep(0);
})();
</script>

<?php ps_footer(); ?>
