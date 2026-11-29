<?php
function ps_config(){
  static $c = null;
  if($c !== null) return $c;
  $cfg_file = __DIR__.'/../config.php';
  if(!file_exists($cfg_file)){
    $c = [
      'db_host' => 'localhost',
      'db_name' => '',
      'db_user' => '',
      'db_pass' => '',
      'site_name' => 'Play Space',
      'site_url' => 'https://play-space.net',
      '_missing' => true,
    ];
    return $c;
  }
  $c = require $cfg_file;
  return $c;
}

function ps_db(){
  static $pdo = null;
  if($pdo) return $pdo;
  $c = ps_config();
  if(!empty($c['_missing']) || empty($c['db_pass']) || $c['db_pass'] === 'CHANGE_ME' || $c['db_pass'] === 'PUT_DB_PASSWORD_HERE'){
    http_response_code(503);
    die('<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup Required — Play Space</title><link rel="stylesheet" href="/assets/style.css"></head><body><main class="wrap"><h1>Play Space — Database Setup Needed</h1><div class="card"><p>The site files are live, and only database configuration remains:</p><ol><li>In cPanel &rarr; <b>File Manager</b> &rarr; open <code>public_html</code>.</li><li>Copy or rename <code>config.php.example</code> to <code>config.php</code>.</li><li>Edit <code>config.php</code> with your MySQL database name, username, and password.</li></ol></div></main></body></html>');
  }
  try {
    $pdo = new PDO(
      "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
      $c['db_user'],
      $c['db_pass'],
      [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
  } catch (PDOException $e) {
    http_response_code(503);
    die('<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Database Connection Error — Play Space</title><link rel="stylesheet" href="/assets/style.css"></head><body><main class="wrap"><h1>Database Connection Error</h1><div class="card"><p>Could not connect to MySQL. Double-check <code>db_name</code>, <code>db_user</code>, and <code>db_pass</code> in <code>public_html/config.php</code>, and ensure the user was added to the database with ALL PRIVILEGES in cPanel.</p></div></main></body></html>');
  }
  return $pdo;
}

function ps_e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function ps_csrf(){ if(empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function ps_check_csrf(){ if(!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die('Bad request (CSRF).'); }
