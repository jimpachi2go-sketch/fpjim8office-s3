<?php
declare(strict_types=1);require __DIR__.'/includes/bootstrap.php';require_admin();
// Logical JSON backup. Download is generated on demand; it is not stored in the public web root.
$tables=['consultations','appointment_slots','life_plans','consultation_reports','customer_accounts','customer_invites','portal_messages','admins','staff_members'];$payload=['format'=>'fp-office-json-backup-v1','created_at'=>date(DATE_ATOM),'warning'=>'個人情報を含みます。暗号化された安全な場所に保管し、不要になったら安全に削除してください。','tables'=>[]];
foreach($tables as $table){$exists=db()->query("SELECT name FROM sqlite_master WHERE type='table' AND name=".db()->quote($table))->fetchColumn();if($exists){$payload['tables'][$table]=db()->query('SELECT * FROM "'.$table.'"')->fetchAll();}}
header('Content-Type: application/json; charset=utf-8');header('Content-Disposition: attachment; filename="fp-office-backup-'.date('Ymd-His').'.json"');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');echo json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_INVALID_UTF8_SUBSTITUTE);exit;
