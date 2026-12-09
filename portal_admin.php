<?php
declare(strict_types=1);require __DIR__.'/includes/bootstrap.php';require __DIR__.'/includes/notify.php';require_admin();
$notice='';$inviteUrl='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=(string)($_POST['action']??'');
 if($action==='invite'){
  $email=trim((string)($_POST['email']??''));$name=trim((string)($_POST['name']??''));
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||$name===''||strlen($name)>200){$notice='顧客名またはメールアドレスを確認してください。';}
  else{
   $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);$exp=date('Y-m-d H:i:s',time()+172800);
   $q=db()->prepare('INSERT INTO customer_invites(email,name,token_hash,expires_at,created_at) VALUES(?,?,?,?,?)');$q->execute([$email,$name,$hash,$exp,date('Y-m-d H:i:s')]);audit_log('customer_invite','customer',hash('sha256',$email),'invite created');
   $inviteUrl='customer_invite.php?token='.$token;$notice='招待リンクを発行しました。有効期限は48時間です。顧客本人に安全な方法で共有してください。';
  }
 } elseif($action==='reply'){
  $email=trim((string)($_POST['email']??''));$body=trim((string)($_POST['body']??''));
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||$body===''||strlen($body)>10000){$notice='返信内容を確認してください。';}
  else{$q=db()->prepare("INSERT INTO portal_messages(email,sender,body,created_at) VALUES(?,'admin',?,?)");$q->execute([$email,$body,date('Y-m-d H:i:s')]);audit_log('admin_message','customer',hash('sha256',$email),'message sent');send_notice($email,'【FP事務所】マイページに新しいメッセージがあります','事務所から新しいメッセージが届きました。マイページにログインしてご確認ください。');$notice='返信を保存しました。メール通知は送信環境の設定に依存します。';}
 }
}
$messages=db()->query('SELECT email,MAX(created_at) last_at,COUNT(*) count FROM portal_messages GROUP BY email ORDER BY last_at DESC')->fetchAll();
$selected=filter_input(INPUT_GET,'email',FILTER_VALIDATE_EMAIL);$thread=[];
if($selected){$q=db()->prepare('SELECT * FROM portal_messages WHERE email=? ORDER BY id ASC LIMIT 300');$q->execute([$selected]);$thread=$q->fetchAll();db()->prepare("UPDATE portal_messages SET read_at=? WHERE email=? AND sender='customer' AND read_at IS NULL")->execute([date('Y-m-d H:i:s'),$selected]);}
?><!doctype html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>顧客マイページ管理</title><link rel="stylesheet" href="assets/css/style.css"><style>.panel{max-width:900px;margin:18px auto;background:white;padding:22px;border:1px solid #dbe2ea}.panel label{display:block;margin:10px 0}.panel input,.panel textarea{display:block;width:100%;padding:10px;border:1px solid #cbd5e1}.msg{padding:12px;margin:8px 0;background:#f0f4f8;border-radius:8px}.customer{margin-left:12%;background:#e8f1fb}.invite{overflow-wrap:anywhere;background:#f2f5f8;padding:12px}</style></head><body><main class="section"><div class="container"><div class="panel"><h1>顧客マイページ管理</h1><p><a href="admin.php">管理画面へ戻る</a></p><h2>顧客アカウント招待</h2><p class="muted">招待リンクを発行し、本人確認後に顧客自身がパスワードを設定します。リンクは48時間で失効します。</p><?php if($notice):?><p class="form-message"><?=h($notice)?></p><?php endif;?><?php if($inviteUrl):?><div class="invite"><strong>招待リンク（本人に安全な方法で共有）</strong><br><?=h($inviteUrl)?><button type="button" onclick="navigator.clipboard.writeText(<?=json_encode($inviteUrl)?>)">リンクをコピー</button></div><?php endif;?><form method="post"><?php csrf_field();?><input type="hidden" name="action" value="invite"><label>顧客名<input name="name" required maxlength="200"></label><label>メールアドレス<input name="email" type="email" required></label><button class="button button-primary">招待リンクを発行</button></form></div>
<div class="panel"><h2>顧客メッセージ</h2><?php foreach($messages as $m):?><p><a href="portal_admin.php?email=<?=rawurlencode($m['email'])?>"><?=h($m['email'])?></a>　<?=h($m['last_at'])?>　（<?=$m['count']?>件）</p><?php endforeach;?><?php if(!$messages):?><p class="muted">メッセージはありません。</p><?php endif;?></div>
<?php if($selected):?><div class="panel"><h2><?=h($selected)?> とのメッセージ</h2><?php foreach($thread as $m):?><div class="msg <?= $m['sender']==='customer'?'customer':''?>"><strong><?=$m['sender']==='customer'?'顧客':'事務所'?></strong>　<small><?=h($m['created_at'])?></small><p><?=nl2br(h($m['body']))?></p></div><?php endforeach;?><form method="post"><?php csrf_field();?><input type="hidden" name="action" value="reply"><input type="hidden" name="email" value="<?=h($selected)?>"><label>返信<textarea name="body" rows="4" maxlength="10000" required></textarea></label><button class="button button-primary">返信を保存</button></form></div><?php endif;?></div></main></body></html>