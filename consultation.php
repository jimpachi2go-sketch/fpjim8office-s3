<?php
declare(strict_types=1); require __DIR__.'/includes/bootstrap.php';
$errors=[]; $slots=db()->query("SELECT id,starts_at,duration_minutes FROM appointment_slots WHERE status='open' AND starts_at>=datetime('now','localtime') ORDER BY starts_at LIMIT 100")->fetchAll(); $v=['category'=>'','method'=>'オンライン面談','duration'=>'60分','preferred_date'=>'','slot_id'=>'','detail'=>'','name'=>'','email'=>'','phone'=>''];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); foreach($v as $k=>$_)$v[$k]=trim((string)($_POST[$k]??''));
 $cats=['家計相談','保険相談','住宅・ローン相談','教育資金相談','年金相談','老後資金相談','資産形成相談','相続相談','その他'];
 if(!in_array($v['category'],$cats,true))$errors[]='相談分野を選択してください。';
 if(!in_array($v['method'],['オンライン面談','メール相談','チャット相談'],true))$errors[]='相談方法を選択してください。';
 if(!in_array($v['duration'],['30分','60分','90分'],true))$errors[]='希望時間を選択してください。';
 $chosenSlot=null; if($v['slot_id']!==''){ $sq=db()->prepare("SELECT id,starts_at,duration_minutes FROM appointment_slots WHERE id=? AND status='open'");$sq->execute([(int)$v['slot_id']]);$chosenSlot=$sq->fetch()?:null;if(!$chosenSlot)$errors[]='選択した予約枠は利用できません。別の枠を選択してください。'; }
 if(mb_strlen($v['name'])<1||mb_strlen($v['name'])>80)$errors[]='お名前を入力してください（80文字以内）。';
 if(!filter_var($v['email'],FILTER_VALIDATE_EMAIL)||strlen($v['email'])>254)$errors[]='メールアドレスを確認してください。';
 if(mb_strlen($v['detail'])<10||mb_strlen($v['detail'])>5000)$errors[]='相談内容は10～5,000文字で入力してください。';
 if($v['phone']!==''&&!preg_match('/^[0-9０-９+()ー－\-\s]{7,25}$/u',$v['phone']))$errors[]='電話番号の形式を確認してください。';
 if(!isset($_POST['consent']))$errors[]='個人情報の取扱いへの同意が必要です。';
 if(!$errors){
  $pdo=db(); $pdo->beginTransaction();
  try { $slotId=null; $preferred=$v['preferred_date']?:null;
   if($chosenSlot){$lock=$pdo->prepare("UPDATE appointment_slots SET status='reserved' WHERE id=? AND status='open'");$lock->execute([(int)$chosenSlot['id']]);if($lock->rowCount()!==1)throw new RuntimeException('予約枠が埋まりました');$slotId=(int)$chosenSlot['id'];$preferred=$chosenSlot['starts_at'];}
   $q=$pdo->prepare('INSERT INTO consultations(category,method,duration,preferred_date,detail,name,email,phone,status,created_at,slot_id) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
   $q->execute([$v['category'],$v['method'],$v['duration'],$preferred,$v['detail'],$v['name'],$v['email'],$v['phone']?:null,'新規受付',date('Y-m-d H:i:s'),$slotId]);$newId=(int)$pdo->lastInsertId();$pdo->commit();
   require_once __DIR__.'/includes/notify.php'; $cfgFile=__DIR__.'/config.php'; if(is_file($cfgFile)){ $cfg=require $cfgFile; $when=$preferred?:'日時未指定';$body="相談申込を受け付けました。\n受付番号：#{$newId}\nお名前：{$v['name']}\n相談分野：{$v['category']}\n希望日時：{$when}\n\nこのメールは自動送信です。"; $office=(string)($cfg['office_email']??''); if($office!=='')send_notice($office,'新しい相談申込 #'.$newId,$body); send_notice($v['email'],'相談申込受付のお知らせ',$body); }
   header('Location: consultation.php?sent=1',true,303);exit;
  } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$errors[]='予約処理を完了できませんでした。予約枠を再確認してください。';}

 }
}
?><!doctype html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>オンライン相談申込</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<header class="site-header"><div class="container header-inner"><a class="brand" href="index.html"><span class="brand-mark">FP</span><span><strong>ファイナンシャルプランナー事務所</strong><small>FINANCIAL PLANNING OFFICE</small></span></a><a class="nav-cta" href="index.html">トップページ</a></div></header>
<main><section class="page-hero"><div class="container"><p class="eyebrow">ONLINE CONSULTATION</p><h1>オンライン相談申込</h1><p>申込内容は事務所の管理データベースに保存されます。</p></div></section><section class="section"><div class="container form-layout"><form method="post" class="form-card"><?php csrf_field(); ?>
<?php if(isset($_GET['sent'])): ?><p class="form-message success">お申込みを受け付けました。担当者からの連絡をお待ちください。</p><?php endif; ?>
<?php if($errors): ?><div class="form-message error"><strong>入力内容を確認してください</strong><ul><?php foreach($errors as $e):?><li><?=h($e)?></li><?php endforeach;?></ul></div><?php endif;?>
<div class="form-section"><h2>相談内容</h2>
<label>相談分野<select name="category" required><option value="">選択してください</option><?php foreach(['家計相談','保険相談','住宅・ローン相談','教育資金相談','年金相談','老後資金相談','資産形成相談','相続相談','その他'] as $x):?><option <?= $v['category']===$x?'selected':''?>><?=h($x)?></option><?php endforeach;?></select></label>
<label>相談方法<select name="method"><?php foreach(['オンライン面談','メール相談','チャット相談'] as $x):?><option <?= $v['method']===$x?'selected':''?>><?=h($x)?></option><?php endforeach;?></select></label>
<label>希望時間<select name="duration"><?php foreach(['30分','60分','90分'] as $x):?><option <?= $v['duration']===$x?'selected':''?>><?=h($x)?></option><?php endforeach;?></select></label>
<label>空き予約枠（任意）<select name="slot_id"><option value="">予約枠を選択しない</option><?php foreach($slots as $sl):?><option value="<?=(int)$sl['id']?>" <?= $v['slot_id']===(string)$sl['id']?'selected':''?>><?=h($sl['starts_at'])?>（<?=(int)$sl['duration_minutes']?>分）</option><?php endforeach;?></select></label><label>その他の希望日時（任意）<input type="datetime-local" name="preferred_date" value="<?=h($v['preferred_date'])?>"></label>
<label>相談内容<textarea name="detail" rows="5" minlength="10" maxlength="5000" required><?=h($v['detail'])?></textarea></label></div>
<div class="form-section"><h2>連絡先</h2><label>お名前<input name="name" maxlength="80" required value="<?=h($v['name'])?>"></label><label>メールアドレス<input type="email" name="email" maxlength="254" required value="<?=h($v['email'])?>"></label><label>電話番号（任意）<input type="tel" name="phone" value="<?=h($v['phone'])?>"></label></div>
<label class="check-label"><input type="checkbox" name="consent" required> 個人情報保護方針を確認し、入力情報の取扱いに同意します。</label><button class="button button-primary">相談を申し込む</button>
<p class="fine-print">開発用試作版です。実在の顧客情報は入力しないでください。本番公開前にHTTPS等の対策が必要です。</p></form>
<aside class="side-note"><h2>入力時の注意</h2><ul><li>相談内容は分かる範囲でご記入ください。</li><li>マイナンバー、口座番号、パスワード等は入力しないでください。</li><li>送信後は担当者からの連絡をお待ちください。</li></ul></aside></div></section></main><footer class="site-footer"><div class="container copyright">© <?=date('Y')?> ファイナンシャルプランナー事務所</div></footer></body></html>
