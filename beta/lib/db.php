<?php
function ps_config(){ static $c=null; if($c===null){ $c=require __DIR__.'/../config.php'; } return $c; }
function ps_db(){ static $pdo=null; if($pdo) return $pdo; $c=ps_config();
  $pdo=new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",$c['db_user'],$c['db_pass'],
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  return $pdo; }
function ps_e($s){ return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
function ps_csrf(){ if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function ps_check_csrf(){ if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')) die('Bad request (CSRF).'); }
