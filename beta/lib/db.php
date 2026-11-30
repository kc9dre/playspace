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
  $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
  try {
    $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], $opts);
  } catch (PDOException $e) {
    // Auto-retry over TCP (127.0.0.1) if 'localhost' Unix socket failed
    if ($c['db_host'] === 'localhost' && strpos($e->getMessage(), '2002') !== false) {
      try {
        $pdo = new PDO("mysql:host=127.0.0.1;dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], $opts);
        return $pdo;
      } catch (PDOException $e2) {
        $e = $e2;
      }
    }
    $m = $e->getMessage();
    if (stripos($m, 'driver') !== false) {
      $detail = 'The PHP <code>pdo_mysql</code> extension is not enabled. In cPanel &rarr; <b>Select PHP Version</b> &rarr; <b>Extensions</b>, check <b>pdo_mysql</b> (or <b>nd_pdo_mysql</b>).';
    } elseif (strpos($m, '1049') !== false) {
      $detail = 'MySQL error 1049 — Unknown database <code>' . ps_e($c['db_name']) . '</code>. Check the exact database name under cPanel &rarr; MySQL Databases (including the <code>playspac_</code> prefix).';
    } elseif (strpos($m, '1044') !== false) {
      $detail = 'MySQL error 1044 — User <code>' . ps_e($c['db_user']) . '</code> does not have access to database <code>' . ps_e($c['db_name']) . '</code>. Check the "Current Databases" table in cPanel &rarr; MySQL Databases to make sure that user is listed right next to that database.';
    } elseif (strpos($m, '1045') !== false) {
      $detail = 'MySQL error 1045 — Wrong username or password for <code>' . ps_e($c['db_user']) . '</code>. Make sure <code>db_user</code> includes <code>playspac_</code>, and keep <code>db_pass</code> inside single quotes <code>\'...\'</code> (escape any <code>\'</code> or <code>\\</code> in the password, or reset the MySQL user password in cPanel).';
    } else {
      $detail = 'MySQL error code: <code>' . ps_e($e->getCode()) . '</code>.';
    }
    http_response_code(503);
    die('<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Database Connection Error — Play Space</title><link rel="stylesheet" href="/assets/style.css"></head><body><main class="wrap"><h1>Database Connection Error</h1><div class="card"><p>' . $detail . '</p></div></main></body></html>');
  }
  return $pdo;
}

// Lightweight one-time schema migration for existing live databases (adds SOR, ban, consent & widens profile text columns).
function ps_ensure_sor_schema(){
  if(!empty($_SESSION['_sor_schema_v5'])) return;
  try {
    $db = ps_db();
    $chk = $db->query("SHOW COLUMNS FROM users LIKE 'sor_checked'")->fetch();
    if(!$chk){
      $db->exec("ALTER TABLE users ADD COLUMN sor_checked TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN sor_checked_at DATETIME NULL, ADD COLUMN is_banned TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN ban_reason VARCHAR(255) NULL");
    }
    $chkConsent = $db->query("SHOW COLUMNS FROM users LIKE 'privacy_consent_at'")->fetch();
    if(!$chkConsent){
      $db->exec("ALTER TABLE users ADD COLUMN privacy_consent_at DATETIME NULL");
    }
    $chk2 = $db->query("SHOW COLUMNS FROM verification_submissions LIKE 'sor_checked'")->fetch();
    if(!$chk2){
      $db->exec("ALTER TABLE verification_submissions ADD COLUMN sor_checked TINYINT(1) NOT NULL DEFAULT 0");
    }
    $chkAge = $db->query("SHOW COLUMNS FROM profiles LIKE 'age_display'")->fetch();
    if(!$chkAge){
      $db->exec("ALTER TABLE profiles ADD COLUMN age_display TINYINT NULL DEFAULT 0");
    }
    $chkSetup = $db->query("SHOW COLUMNS FROM profiles LIKE 'setup_completed'")->fetch();
    if(!$chkSetup){
      $db->exec("ALTER TABLE profiles ADD COLUMN setup_completed TINYINT(1) NOT NULL DEFAULT 0");
    }
    // Widen role (was VARCHAR(40), which caused MySQL 1406 HTTP 500 when typing >40 chars!) and display_name
    $db->exec("ALTER TABLE profiles MODIFY COLUMN display_name VARCHAR(120) NOT NULL, MODIFY COLUMN role VARCHAR(500) DEFAULT ''");

    // Shared community-grown Role / Seeking tags
    $db->exec("CREATE TABLE IF NOT EXISTS role_tags (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      tag VARCHAR(40) NOT NULL,
      tag_key VARCHAR(40) NOT NULL UNIQUE,
      created_by INT UNSIGNED NULL,
      use_count INT UNSIGNED NOT NULL DEFAULT 1,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $seed_tags = [
      'Solo', 'Partnered / Couple', 'Discreet', 'Exploring / Curious',
      'Open-Minded', 'Host-Friendly', 'Drinks First', 'FWB',
      'Play Partner', 'Switch', 'Top / Dom', 'Bottom / Sub',
      'Soft Swap', 'Full Swap'
    ];
    $ins = $db->prepare("INSERT IGNORE INTO role_tags (tag, tag_key, use_count) VALUES (?, ?, 5)");
    foreach($seed_tags as $st){
      $ins->execute([$st, strtolower($st)]);
    }

    $_SESSION['_sor_schema_v5'] = 1;
  } catch (Throwable $e) {
    // Never crash page load if ALTER privilege is restricted
  }
}

function ps_e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function ps_csrf(){ if(empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function ps_check_csrf(){ if(!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die('Bad request (CSRF).'); }
