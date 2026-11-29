<?php
session_start();
require_once __DIR__.'/db.php';
function ps_user(){ if(empty($_SESSION['uid'])) return null;
  $s=ps_db()->prepare('SELECT u.*,p.display_name,p.bio FROM users u LEFT JOIN profiles p ON p.user_id=u.id WHERE u.id=?');
  $s->execute([$_SESSION['uid']]); return $s->fetch() ?: null; }
function ps_require_login(){ if(!ps_user()){ header('Location: /auth/login.php'); exit; } }
function ps_require_verified(){ $u=ps_user(); if(!$u||!$u['verified']){ header('Location: /verify.php'); exit; } }
function ps_require_admin(){ $u=ps_user(); if(!$u||!$u['is_admin']){ http_response_code(403); die('Admin only.'); } }
// Delete ID+selfie blobs on a final decision; keep only verified flag, DOB (on users), verified_at.
function ps_purge_verification_files($submission_id){
  $db=ps_db(); $s=$db->prepare('SELECT id_path,selfie_path FROM verification_submissions WHERE id=?'); $s->execute([$submission_id]); $r=$s->fetch();
  if($r){ foreach(['id_path','selfie_path'] as $k){ if(!empty($r[$k]) && file_exists($r[$k])) unlink($r[$k]); }
    $db->prepare('UPDATE verification_submissions SET id_path=NULL,selfie_path=NULL WHERE id=?')->execute([$submission_id]); } }
function ps_header($title,$user=null){ $c=ps_config(); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=ps_e($title)?> — Play Space</title><link rel="stylesheet" href="/assets/style.css"></head>
<body><header class="top"><a class="brand" href="/">Play Space</a>
<nav><?php if($user): ?><a href="/feed.php">Feed</a><a href="/cruise.php">Cruise</a><a href="/connect.php">Connect</a><a href="/events.php">Events</a><a href="/messages.php">Messages</a><a href="/profile.php">Profile</a><?php if($user['is_admin']): ?><a href="/admin/review.php">Review <span class="badge"><?=ps_e($GLOBALS['ps_pending']??'')?></span></a><?php endif; ?><a href="/auth/logout.php">Log out</a><?php else: ?><a href="/auth/login.php">Log in</a><a href="/auth/register.php">Sign up</a><?php endif; ?></nav></header>
<main class="wrap"><?php }
function ps_footer(){ echo '</main><footer class="foot">Play Space beta — 18+ only. No ads. No coins. No fake profiles.</footer></body></html>'; }
