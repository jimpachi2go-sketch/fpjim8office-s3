<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
 session_name('fp_office_session');
 session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Lax']);
 session_start();
}
function h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function db(): PDO {
 static $pdo=null; if ($pdo instanceof PDO) return $pdo;
 $dir=dirname(__DIR__).'/data'; if(!is_dir($dir)) mkdir($dir,0700,true);
 $pdo=new PDO('sqlite:'.$dir.'/fp_office.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
 $pdo->exec('PRAGMA foreign_keys=ON'); $pdo->exec('PRAGMA journal_mode=WAL');
 $pdo->exec("CREATE TABLE IF NOT EXISTS consultations(id INTEGER PRIMARY KEY AUTOINCREMENT,category TEXT NOT NULL,method TEXT NOT NULL,duration TEXT NOT NULL,preferred_date TEXT,detail TEXT NOT NULL,name TEXT NOT NULL,email TEXT NOT NULL,phone TEXT,status TEXT NOT NULL DEFAULT '新規受付',admin_note TEXT NOT NULL DEFAULT '',created_at TEXT NOT NULL,updated_at TEXT)");
 $pdo->exec("CREATE TABLE IF NOT EXISTS appointment_slots(id INTEGER PRIMARY KEY AUTOINCREMENT, starts_at TEXT NOT NULL UNIQUE, duration_minutes INTEGER NOT NULL DEFAULT 60, status TEXT NOT NULL DEFAULT 'open', created_at TEXT NOT NULL)");
 $cols=$pdo->query('PRAGMA table_info(consultations)')->fetchAll(PDO::FETCH_COLUMN,1); if(!in_array('slot_id',$cols,true)) $pdo->exec('ALTER TABLE consultations ADD COLUMN slot_id INTEGER');
 $pdo->exec("CREATE TABLE IF NOT EXISTS life_plans(id INTEGER PRIMARY KEY AUTOINCREMENT, consultation_id INTEGER, customer_name TEXT NOT NULL, email TEXT NOT NULL DEFAULT '', input_json TEXT NOT NULL, result_json TEXT NOT NULL, created_at TEXT NOT NULL, updated_at TEXT NOT NULL)");
 $pdo->exec("CREATE TABLE IF NOT EXISTS consultation_reports(consultation_id INTEGER PRIMARY KEY, summary TEXT NOT NULL DEFAULT '', advice TEXT NOT NULL DEFAULT '', next_step TEXT NOT NULL DEFAULT '', updated_at TEXT NOT NULL)");
 $pdo->exec("CREATE TABLE IF NOT EXISTS customer_accounts(id INTEGER PRIMARY KEY AUTOINCREMENT,email TEXT NOT NULL UNIQUE,name TEXT NOT NULL,password_hash TEXT NOT NULL,created_at TEXT NOT NULL,last_login TEXT)");
 $pdo->exec("CREATE TABLE IF NOT EXISTS customer_invites(id INTEGER PRIMARY KEY AUTOINCREMENT,email TEXT NOT NULL,name TEXT NOT NULL,token_hash TEXT NOT NULL UNIQUE,expires_at TEXT NOT NULL,used_at TEXT,created_at TEXT NOT NULL)");
 $pdo->exec("CREATE TABLE IF NOT EXISTS portal_messages(id INTEGER PRIMARY KEY AUTOINCREMENT,email TEXT NOT NULL,sender TEXT NOT NULL CHECK(sender IN ('customer','admin')),body TEXT NOT NULL,created_at TEXT NOT NULL,read_at TEXT)");
 $consultCols=$pdo->query('PRAGMA table_info(consultations)')->fetchAll(PDO::FETCH_COLUMN,1);
 if(!in_array('assigned_to',$consultCols,true)) $pdo->exec("ALTER TABLE consultations ADD COLUMN assigned_to TEXT NOT NULL DEFAULT ''");
 if(!in_array('due_date',$consultCols,true)) $pdo->exec("ALTER TABLE consultations ADD COLUMN due_date TEXT");
 $pdo->exec("CREATE TABLE IF NOT EXISTS staff_members(id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT NOT NULL UNIQUE,active INTEGER NOT NULL DEFAULT 1,created_at TEXT NOT NULL)");
 $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs(id INTEGER PRIMARY KEY AUTOINCREMENT,actor_type TEXT NOT NULL,actor_id TEXT NOT NULL,action TEXT NOT NULL,target_type TEXT NOT NULL,target_id TEXT NOT NULL,details TEXT NOT NULL DEFAULT '',ip_hash TEXT NOT NULL DEFAULT '',created_at TEXT NOT NULL)");
 $pdo->exec("CREATE INDEX IF NOT EXISTS idx_audit_created ON audit_logs(created_at)");
 $pdo->exec("CREATE INDEX IF NOT EXISTS idx_audit_target ON audit_logs(target_type,target_id)");
 $pdo->exec("CREATE TABLE IF NOT EXISTS admins(id INTEGER PRIMARY KEY AUTOINCREMENT,username TEXT NOT NULL UNIQUE,password_hash TEXT NOT NULL,created_at TEXT NOT NULL)");
 return $pdo;
}
function csrf_token(): string { if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): void { echo '<input type="hidden" name="csrf" value="'.h(csrf_token()).'">'; }
function verify_csrf(): void { $s=(string)($_POST['csrf']??''); if($s===''||!hash_equals((string)($_SESSION['csrf']??''),$s)){http_response_code(400);exit('不正なリクエストです。再読み込みしてください。');} }
function require_admin(): void { if(empty($_SESSION['admin_id'])){header('Location: login.php');exit;} }
function flash(string $m): void { $_SESSION['flash']=$m; }
function take_flash(): string { $m=(string)($_SESSION['flash']??'');unset($_SESSION['flash']);return $m; }

function require_customer(): void { if(empty($_SESSION['customer_id']) || empty($_SESSION['customer_email'])) { header('Location: customer_login.php'); exit; } }
function require_admin_or_redirect(): void { if(empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; } }

function audit_log(string $action,string $targetType,string $targetId,string $details=''): void {
 try {
  $actorType=!empty($_SESSION['admin_id'])?'admin':(!empty($_SESSION['customer_id'])?'customer':'system');
  $actorId=(string)($_SESSION['admin_id']??$_SESSION['customer_id']??'system');
  $ip=(string)($_SERVER['REMOTE_ADDR']??'');
  $ipHash=$ip!==''?hash('sha256',$ip.'|'.(string)($_SERVER['HTTP_USER_AGENT']??'')):'';
  $q=db()->prepare('INSERT INTO audit_logs(actor_type,actor_id,action,target_type,target_id,details,ip_hash,created_at) VALUES(?,?,?,?,?,?,?,?)');
  $q->execute([$actorType,$actorId,$action,$targetType,$targetId,mb_substr($details,0,500),$ipHash,date('Y-m-d H:i:s')]);
 } catch(Throwable $e) { error_log('Audit log write failed: '.$e->getMessage()); }
}
