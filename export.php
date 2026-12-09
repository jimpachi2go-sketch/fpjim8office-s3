<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';
require_admin();
$statuses=['新規受付','内容確認中','日程調整中','予約確定','相談実施','回答・資料提供','完了','継続対応'];
$statusFilter=trim((string)($_GET['status_filter']??''));
$keyword=trim((string)($_GET['q']??''));
$where=[];$params=[];
if($statusFilter!=='' && in_array($statusFilter,$statuses,true)){$where[]='status=?';$params[]=$statusFilter;}
if($keyword!==''){$where[]='(name LIKE ? OR email LIKE ? OR detail LIKE ? OR CAST(id AS TEXT)=?)';$like='%'.$keyword.'%';array_push($params,$like,$like,$like,$keyword);}
$sql='SELECT id,created_at,name,email,phone,category,method,duration,preferred_date,detail,status,admin_note,updated_at FROM consultations'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY id DESC';
$stmt=db()->prepare($sql);$stmt->execute($params);
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="fp_consultations_'.date('Ymd_His').'.csv"');
$out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");
$headers=['受付番号','受付日時','氏名','メール','電話','相談分野','相談方法','時間','希望日時','相談内容','進捗','内部メモ','更新日時'];fputcsv($out,$headers);
while($row=$stmt->fetch(PDO::FETCH_NUM)){foreach($row as &$v){$v=(string)($v??'');if(preg_match('/^[=+\-@\t\r]/u',$v))$v="'".$v;}unset($v);fputcsv($out,$row);}fclose($out);exit;
