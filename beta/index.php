<?php require_once __DIR__.'/lib/auth.php'; $user=ps_user();
if($user && !$user['verified']){ header('Location: /verify.php'); exit; }
if($user){ header('Location: /feed.php'); exit; }
ps_header('Play Space',$user); ?>
<h1>Play Space</h1><p>Spicy social, built for real people. Feed, Cruise, Connect, Events, and group chats. 18+ only, photo-ID verified, no fake profiles, no ads, no coins.</p>
<p><a class="btn" href="/auth/register.php">Join the beta</a> <a class="btn btn-ghost" href="/auth/login.php">Log in</a></p>
<p class="muted">Public profiles: no nudity. Explicit photos only in private messages between verified, opted-in adults. No OnlyFans-style paid content. Toy interaction is beta-only, opt-in.</p>
<?php ps_footer(); ?>
