<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS'])]);
session_start();

function reply(array $data, int $code=200): void { http_response_code($code); echo json_encode($data); exit; }
function input(): array { $v=json_decode(file_get_contents('php://input'), true); return is_array($v)?$v:[]; }
function needUser(): array { if(empty($_SESSION['user'])) reply(['success'=>false,'message'=>'Please sign in again.'],401); return $_SESSION['user']; }
function needAdmin(): array { $u=needUser(); if(($u['role']??'')!=='admin') reply(['success'=>false,'message'=>'Admin access required.'],403); return $u; }
try {
  $pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $action=$_GET['action']??'';
  if($action==='health') reply(['success'=>true,'php'=>PHP_VERSION,'database'=>'connected']);
  if($action==='me') reply(['authenticated'=>!empty($_SESSION['user']),'user'=>$_SESSION['user']??null]);
  if($action==='login') {
    $d=input();
    if(($d['role']??'')==='admin') {
      if(strtolower(trim($d['email']??''))!==strtolower(ADMIN_EMAIL) || !hash_equals(ADMIN_PASSWORD,(string)($d['password']??''))) reply(['success'=>false,'message'=>'Invalid admin email or password.'],401);
      $_SESSION['user']=['role'=>'admin','name'=>'Campus Admin','roll'=>'','email'=>ADMIN_EMAIL];
    } else {
      $name=trim((string)($d['name']??'')); $roll=trim((string)($d['roll']??'')); $email=strtolower(trim((string)($d['email']??'')));
      if($name===''||$roll===''||!filter_var($email,FILTER_VALIDATE_EMAIL)) reply(['success'=>false,'message'=>'Enter your name, roll number and valid email.'],422);
      // Student login is identity-only for this prototype. Add college SSO/password verification before public deployment.
      $_SESSION['user']=['role'=>'student','name'=>$name,'roll'=>$roll,'email'=>$email];
    }
    session_regenerate_id(true); reply(['success'=>true,'user'=>$_SESSION['user']]);
  }
  if($action==='logout') { $_SESSION=[]; session_destroy(); reply(['success'=>true]); }
  $user=needUser();
  if($action==='bootstrap') {
    if($user['role']==='admin') {
      $reports=$pdo->query('SELECT report_id AS id, kind, item_name AS name, category, description, location, item_date AS date, student_name AS student, roll_number AS roll, email, status, notification, created_at FROM reports ORDER BY created_at DESC')->fetchAll();
      $sos=$pdo->query("SELECT type, location, details, student_name AS student, roll_number AS roll, email, DATE_FORMAT(created_at,'%d-%m-%Y %H:%i') AS date FROM sos_reports ORDER BY id DESC")->fetchAll();
      $notices=[];
    } else {
      $q=$pdo->prepare('SELECT report_id AS id, kind, item_name AS name, category, description, location, item_date AS date, student_name AS student, roll_number AS roll, email, status, notification, created_at FROM reports WHERE email=? ORDER BY created_at DESC'); $q->execute([$user['email']]); $reports=$q->fetchAll();
      $q=$pdo->prepare("SELECT email,title,body,DATE_FORMAT(created_at,'%d-%m-%Y %H:%i') AS date FROM notifications WHERE email=? ORDER BY id DESC"); $q->execute([$user['email']]); $notices=$q->fetchAll(); $sos=[];
    }
    reply(['success'=>true,'user'=>$user,'reports'=>$reports,'sos'=>$sos,'notices'=>$notices]);
  }
  if($action==='create_report') {
    if($user['role']!=='student') reply(['success'=>false,'message'=>'Student account required.'],403);
    $d=input(); $required=['kind','name','category','description','location','date']; foreach($required as $k) if(trim((string)($d[$k]??''))==='') reply(['success'=>false,'message'=>'Please complete all required report fields.'],422);
    $id='FL-'.strtoupper(bin2hex(random_bytes(3)));
    $q=$pdo->prepare('INSERT INTO reports (report_id,kind,item_name,category,description,location,item_date,student_name,roll_number,email,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $q->execute([$id,$d['kind'],$d['name'],$d['category'],$d['description'],$d['location'],$d['date'],$user['name'],$user['roll'],$user['email'],'Under review']);
    reply(['success'=>true,'report_id'=>$id]);
  }
  if($action==='create_sos') {
    if($user['role']!=='student') reply(['success'=>false,'message'=>'Student account required.'],403);
    $d=input(); if(empty($d['type'])||empty($d['location'])||empty($d['details'])) reply(['success'=>false,'message'=>'Complete the SOS form.'],422);
    $q=$pdo->prepare('INSERT INTO sos_reports (type,location,details,student_name,roll_number,email) VALUES (?,?,?,?,?,?)');
    $q->execute([$d['type'],$d['location'],$d['details'],$user['name'],$user['roll'],$user['email']]); reply(['success'=>true]);
  }
  if($action==='update_status') {
    needAdmin(); $d=input(); $allowed=['Under review','Matched','Owner contacted','Claimed','Resolved'];
    if(!in_array($d['status']??'', $allowed,true)) reply(['success'=>false,'message'=>'Invalid case status.'],422);
    $q=$pdo->prepare('SELECT report_id,email,student_name FROM reports WHERE report_id=?'); $q->execute([$d['id']??'']); $r=$q->fetch(); if(!$r) reply(['success'=>false,'message'=>'Report not found.'],404);
    $pdo->prepare('UPDATE reports SET status=? WHERE report_id=?')->execute([$d['status'],$r['report_id']]);
    if(in_array($d['status'],['Matched','Owner contacted','Resolved'],true)) { $msg='Campus staff updated case '.$r['report_id'].': '.$d['status'].'. Sign in to Foundly to see the latest details.'; $pdo->prepare('INSERT INTO notifications (email,title,body) VALUES (?,?,?)')->execute([$r['email'],'Foundly case update · '.$r['report_id'],$msg]); $pdo->prepare('UPDATE reports SET notification=? WHERE report_id=?')->execute([$msg,$r['report_id']]); }
    reply(['success'=>true]);
  }
  if($action==='confirm_match') {
    needAdmin(); $d=input(); $ids=$d['ids']??[]; if(!is_array($ids)||count($ids)!==2) reply(['success'=>false,'message'=>'Invalid match.'],422);
    foreach($ids as $id) { $q=$pdo->prepare('SELECT report_id,email FROM reports WHERE report_id=?'); $q->execute([$id]); $r=$q->fetch(); if($r){$msg='Campus staff identified a possible item match for '.$r['report_id'].'. Please contact Student Services to verify ownership.'; $pdo->prepare("UPDATE reports SET status='Matched', notification=? WHERE report_id=?")->execute([$msg,$r['report_id']]); $pdo->prepare('INSERT INTO notifications (email,title,body) VALUES (?,?,?)')->execute([$r['email'],'Possible item match · '.$r['report_id'],$msg]);} }
    reply(['success'=>true]);
  }
  reply(['success'=>false,'message'=>'Unknown action.'],404);
} catch(Throwable $e) {
  error_log('Foundly API error: '.$e->getMessage());
  $host=strtolower(explode(':',(string)($_SERVER['HTTP_HOST']??''))[0]);
  $local=in_array($host,['localhost','127.0.0.1'],true);
  $message='Server error. Check database setup and PHP error log.';
  if($local) {
    $detail=$e->getMessage();
    if($e instanceof PDOException && (strpos($detail,'1049')!==false || stripos($detail,'unknown database')!==false)) {
      $message='MySQL database foundly_db was not found. Import database.sql in phpMyAdmin.';
    } elseif($e instanceof PDOException && (strpos($detail,'1045')!==false || stripos($detail,'access denied')!==false)) {
      $message='MySQL access denied. Check DB_USER and DB_PASS in config/config.php.';
    } elseif($e instanceof PDOException && (strpos($detail,'2002')!==false || strpos($detail,'2003')!==false || stripos($detail,'connection refused')!==false)) {
      $message='MySQL is not reachable. Start MySQL in XAMPP and check DB_PORT in config/config.php.';
    } elseif($e instanceof PDOException && (stripos($detail,'table')!==false || stripos($detail,'unknown column')!==false)) {
      $message='Foundly database tables are missing or outdated. Re-import database.sql in phpMyAdmin.';
    } else {
      $message='Foundly local backend error: '.$detail;
    }
  }
  reply(['success'=>false,'message'=>$message],500);
}
