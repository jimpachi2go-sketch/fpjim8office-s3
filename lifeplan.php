<?php
declare(strict_types=1);
require __DIR__.'/includes/bootstrap.php';
require_admin();

$defaults = [
 'customer_name'=>'','email'=>'','consultation_id'=>'','age'=>40,'retirement_age'=>65,
 'end_age'=>90,'savings'=>500,'annual_income'=>500,'annual_living'=>300,
 'pension'=>180,'mortgage'=>100,'mortgage_years'=>20,'education'=>80,
 'education_start'=>45,'education_end'=>50,'insurance'=>30,'insurance_end'=>65,
 'inflation'=>1.0
];
$fields = array_keys($defaults);
$error=''; $savedId=0; $editId=filter_input(INPUT_GET,'edit',FILTER_VALIDATE_INT) ?: 0;
$fromCase=filter_input(INPUT_GET,'consultation_id',FILTER_VALIDATE_INT) ?: 0; if($fromCase && !$editId){$cs=db()->prepare('SELECT id,name,email FROM consultations WHERE id=?');$cs->execute([$fromCase]);if($cr=$cs->fetch()){$defaults['customer_name']=$cr['name'];$defaults['email']=$cr['email'];$defaults['consultation_id']=(string)$cr['id'];}}
if($editId){$st=db()->prepare('SELECT * FROM life_plans WHERE id=?');$st->execute([$editId]);$er=$st->fetch();if($er){$defaults=array_merge($defaults,json_decode($er['input_json'],true)?:[]);}else{$editId=0;}}
function yenman(float $v): string { return number_format((int)round($v)).'万円'; }
function build_projection(array $v): array {
 $assets=(float)$v['savings']; $rows=[];
 for($age=(int)$v['age'];$age<=(int)$v['end_age'];$age++){
  $income=$age<(int)$v['retirement_age']?(float)$v['annual_income']:(float)$v['pension'];
  $factor=pow(1+(float)$v['inflation']/100,$age-(int)$v['age']);
  $living=(float)$v['annual_living']*$factor;
  $mortgage=($age<(int)$v['age']+(int)$v['mortgage_years'])?(float)$v['mortgage']:0;
  $education=($age>=(int)$v['education_start'] && $age<=(int)$v['education_end'])?(float)$v['education']:0;
  $insurance=$age<=(int)$v['insurance_end']?(float)$v['insurance']:0;
  $expense=$living+$mortgage+$education+$insurance;
  $net=$income-$expense; $assets+=$net;
  $rows[]=['age'=>$age,'income'=>$income,'expense'=>$expense,'net'=>$net,'assets'=>$assets];
 }
 return $rows;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $v=[];
 foreach($fields as $f){ if(in_array($f,['customer_name','email','consultation_id'],true)) continue; $v[$f]=filter_var($_POST[$f]??null,FILTER_VALIDATE_FLOAT); if($v[$f]===false){$error='数値項目を確認してください。';break;} }
 $v['customer_name']=trim((string)($_POST['customer_name']??'')); $v['email']=trim((string)($_POST['email']??'')); $v['consultation_id']=trim((string)($_POST['consultation_id']??''));
 if(!$error){
  $limits=['age'=>[18,90],'retirement_age'=>[40,85],'end_age'=>[60,100],'savings'=>[0,1000000],'annual_income'=>[0,100000],'annual_living'=>[0,100000],'pension'=>[0,100000],'mortgage'=>[0,100000],'mortgage_years'=>[0,60],'education'=>[0,100000],'education_start'=>[18,100],'education_end'=>[18,100],'insurance'=>[0,100000],'insurance_end'=>[18,100],'inflation'=>[0,10]];
  foreach($limits as $k=>$lim){if($v[$k]<$lim[0]||$v[$k]>$lim[1]){$error='入力範囲を確認してください：'.$k;break;}}
  if(!$error && ($v['age']>$v['retirement_age'] || $v['retirement_age']>$v['end_age'] || $v['education_start']>$v['education_end'])) $error='年齢の前後関係を確認してください。';
  if(!$error && ($v['customer_name']==='' || strlen($v['customer_name'])>200 || !filter_var($v['email'],FILTER_VALIDATE_EMAIL) && $v['email']!=='')) $error='顧客名またはメールアドレスを確認してください。';
 }
 if(!$error){
  $rows=build_projection($v); $result=['rows'=>$rows,'minimum_assets'=>min(array_column($rows,'assets')),'final_assets'=>end($rows)['assets'],'first_negative_age'=>null];
  foreach($rows as $r){if($r['assets']<0){$result['first_negative_age']=$r['age'];break;}}
  $cid=$v['consultation_id']!==''?(int)$v['consultation_id']:null;
  if($cid){$q=db()->prepare('SELECT id FROM consultations WHERE id=?');$q->execute([$cid]);if(!$q->fetchColumn()){$error='関連する相談番号が見つかりません。';}}
  if(!$error){
   $now=date('Y-m-d H:i:s');
   if(!empty($_POST['plan_id'])){$pid=(int)$_POST['plan_id'];$q=db()->prepare('UPDATE life_plans SET consultation_id=?,customer_name=?,email=?,input_json=?,result_json=?,updated_at=? WHERE id=?');$q->execute([$cid,$v['customer_name'],$v['email'],json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$now,$pid]);$newId=$pid;}else{$q=db()->prepare('INSERT INTO life_plans(consultation_id,customer_name,email,input_json,result_json,created_at,updated_at) VALUES(?,?,?,?,?,?,?)');$q->execute([$cid,$v['customer_name'],$v['email'],json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$now,$now]);$newId=(int)db()->lastInsertId();}
   header('Location: lifeplan.php?id='.$newId,true,303);exit;
  }
 }
 $defaults=array_merge($defaults,$v??[]);
}
$plans=db()->query('SELECT id,customer_name,email,created_at FROM life_plans ORDER BY id DESC LIMIT 100')->fetchAll();
$view=null;
$viewId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if($viewId){$q=db()->prepare('SELECT * FROM life_plans WHERE id=?');$q->execute([$viewId]);$record=$q->fetch();if($record){$view=['record'=>$record,'input'=>json_decode($record['input_json'],true),'result'=>json_decode($record['result_json'],true)];}}
function field(array $d,string $key,string $label,string $unit='万円'): void { echo '<label>'.h($label).' <span class="unit">'.h($unit).'</span><input type="number" step="any" name="'.h($key).'" value="'.h((string)$d[$key]).'" required></label>'; }
?><!doctype html><html lang="ja"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ライフプラン試算</title><link rel="stylesheet" href="assets/css/style.css"><style>
.lp-wrap{max-width:1160px}.lp-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}.lp-panel{background:#fff;border:1px solid var(--line);padding:22px;margin:18px 0}.lp-form{display:grid;grid-template-columns:1fr 1fr;gap:12px}.lp-form label{font-size:13px;font-weight:700}.lp-form input{display:block;width:100%;padding:10px;border:1px solid #cbd5e1;margin-top:5px}.unit{font-weight:400;color:var(--muted)}.lp-table{width:100%;border-collapse:collapse;font-size:12px}.lp-table th,.lp-table td{padding:8px;border-bottom:1px solid var(--line);text-align:right}.lp-table th:first-child,.lp-table td:first-child{text-align:left}.lp-table th{background:#edf2f7}.metric{background:#f2f5f8;padding:14px}.metric strong{display:block;font-size:22px;color:var(--navy)}.lp-list a{display:block;padding:9px;border-bottom:1px solid var(--line)}.chart{width:100%;height:auto}.chart text{font-size:10px;fill:#526174}.chart .axis{stroke:#9aa8b8;stroke-width:1}.chart .line{fill:none;stroke:#17436b;stroke-width:2.5}.warning{color:#9b3b27;font-weight:700}.print-only{display:none}@media(max-width:800px){.lp-grid,.lp-form{grid-template-columns:1fr}}@media print{.site-header,.no-print,.lp-list,.fine-print{display:none!important}.print-only{display:block}.lp-panel{break-inside:avoid;border:0}.section{padding:0}.container{max-width:none}}
</style></head><body><header class="site-header"><div class="container header-inner"><a class="brand" href="index.html"><span class="brand-mark">FP</span><span><strong>ファイナンシャルプランナー事務所</strong><small>FINANCIAL PLANNING</small></span></a><a class="nav-cta" href="admin.php">管理画面へ戻る</a></div></header><main class="section"><div class="container lp-wrap"><div class="admin-top"><div><p class="eyebrow">LIFE PLAN SIMULATION</p><h1>ライフプラン試算</h1><p class="muted">家計条件を入力し、年齢別の収支と金融資産残高を概算します。</p></div><button class="button button-outline no-print" onclick="window.print()">印刷・PDF保存</button></div>
<?php if($error):?><p class="form-message error"><?=h($error)?></p><?php endif;?>
<?php if($view): $v=$view['input'];$res=$view['result'];$rows=$res['rows'];$vals=array_column($rows,'assets');$n=count($vals);$minv=min($vals);$maxv=max($vals);if($maxv===$minv){$maxv=$minv+1;}$pts=[];foreach($vals as $i=>$val){$x=40+($n>1?900*$i/($n-1):0);$y=210-170*($val-$minv)/($maxv-$minv);$pts[]=round($x,1).','.round($y,1);}?>
<section class="lp-panel"><p class="eyebrow">SIMULATION RESULT #<?=(int)$view['record']['id']?></p><h2><?=h($v['customer_name'])?> 様の試算結果</h2><p class="muted">作成：<?=h($view['record']['created_at'])?> ／ 単位：万円</p><div class="lp-grid"><div class="metric">最終年齢（<?=$v['end_age']?>歳）の資産残高<strong><?=yenman((float)$res['final_assets'])?></strong></div><div class="metric">試算期間中の最低資産残高<strong><?=yenman((float)$res['minimum_assets'])?></strong></div></div>
<?php if($res['first_negative_age']!==null):?><p class="warning">この条件では <?=$res['first_negative_age']?> 歳で累積資産がマイナスになる試算です。</p><?php else:?><p>試算期間中、累積資産はマイナスになりませんでした。</p><?php endif;?>
<h3>資産残高の推移</h3><svg class="chart" viewBox="0 0 980 245" role="img" aria-label="年齢別資産残高グラフ"><line class="axis" x1="40" y1="210" x2="940" y2="210"/><line class="axis" x1="40" y1="20" x2="40" y2="210"/><polyline class="line" points="<?=h(implode(' ',$pts))?>"/><text x="40" y="235"><?=$v['age']?>歳</text><text x="900" y="235"><?=$v['end_age']?>歳</text><text x="45" y="14"><?=h(yenman($maxv))?></text><text x="45" y="205"><?=h(yenman($minv))?></text></svg>
<h3>年齢別収支（万円）</h3><div class="table-wrap"><table class="lp-table"><thead><tr><th>年齢</th><th>収入</th><th>支出</th><th>年間収支</th><th>年末資産</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?= (int)$r['age']?>歳</td><td><?=number_format($r['income'],1)?></td><td><?=number_format($r['expense'],1)?></td><td><?=number_format($r['net'],1)?></td><td><?=number_format($r['assets'],1)?></td></tr><?php endforeach;?></tbody></table></div>
<h3>試算条件</h3><p>退職年齢 <?=$v['retirement_age']?>歳／初期資産 <?=h((string)$v['savings'])?>万円／現役年収 <?=h((string)$v['annual_income'])?>万円／年金 <?=h((string)$v['pension'])?>万円／生活費 <?=h((string)$v['annual_living'])?>万円／物価上昇率 <?=$v['inflation']?>%</p><p class="muted">住宅ローン・教育費・保険料を入力条件に基づき単純加算しています。税金、社会保険料、運用損益、臨時収支、年金受給開始の個別差などは含みません。</p>
</section><p class="no-print"><a class="button button-outline" href="lifeplan.php?edit=<?=(int)$view['record']['id']?>">この試算を修正</a> <a class="button button-outline" href="lifeplan.php">新しい試算を作成</a></p>
<?php else:?>
<section class="lp-panel"><h2><?= $editId ? '保存済み試算の修正' : '家計条件の入力' ?></h2><form method="post"><?php csrf_field();?><input type="hidden" name="plan_id" value="<?= (int)$editId ?>"><div class="lp-form">
<label>顧客名<input name="customer_name" maxlength="200" value="<?=h((string)$defaults['customer_name'])?>" required></label><label>メールアドレス<input type="email" name="email" value="<?=h((string)$defaults['email'])?>"></label><label>関連する相談番号<input type="number" name="consultation_id" min="1" value="<?=h((string)$defaults['consultation_id'])?>" placeholder="任意"></label><div></div>
<?php field($defaults,'age','現在年齢','歳');field($defaults,'retirement_age','退職年齢','歳');field($defaults,'end_age','試算終了年齢','歳');field($defaults,'savings','現在の金融資産');field($defaults,'annual_income','退職前の年間収入');field($defaults,'annual_living','年間生活費');field($defaults,'pension','退職後の年間年金収入');field($defaults,'mortgage','年間住宅ローン返済');field($defaults,'mortgage_years','住宅ローン残年数','年');field($defaults,'education','教育費（年間）');field($defaults,'education_start','教育費開始年齢','歳');field($defaults,'education_end','教育費終了年齢','歳');field($defaults,'insurance','保険料（年間）');field($defaults,'insurance_end','保険料終了年齢','歳');field($defaults,'inflation','生活費の物価上昇率','%');?>
</div><p class="muted">金額は万円単位で入力。年収・年金は税引前の概算値です。物価上昇率の初期値は年1.0%です。</p><button class="button button-primary"><?= $editId ? '修正内容を保存する' : '試算を保存する' ?></button></form></section>
<?php endif;?>
<section class="lp-panel lp-list no-print"><h2>保存済み試算（最新100件）</h2><form method="get" action="lifeplan_compare.php"><p class="muted">比較する試算IDをカンマ区切りで入力（2件以上）</p><input name="ids" placeholder="例：12,15" required><button class="button button-outline">試算を比較</button></form><?php foreach($plans as $p):?><a href="lifeplan.php?id=<?=(int)$p['id']?>">#<?=(int)$p['id']?>　<?=h($p['customer_name'])?>　<small><?=h($p['created_at'])?></small></a> <a href="lifeplan.php?edit=<?=(int)$p['id']?>">修正</a><?php endforeach;?><?php if(!$plans):?><p class="muted">保存済みの試算はありません。</p><?php endif;?></section>
<p class="fine-print">重要：この試算は入力値に基づく簡易シミュレーションであり、将来の収支・資産額を保証するものではありません。税・社会保険・制度改正・運用変動等を反映した正式なライフプランではありません。実際の相談では前提条件を確認し、必要に応じて専門家による精査を行ってください。</p></div></main></body></html>
