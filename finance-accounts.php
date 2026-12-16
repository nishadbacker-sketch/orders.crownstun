<?php
declare(strict_types=1);
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')||empty($_SESSION['admin'])){http_response_code(403);exit;}
require __DIR__.'/finance-ledger.php';
$base='/finance.php?tab=accounts';
$day=$today->format('Y-m-d');
$kinds=['invoice'=>'Customer invoice','bill'=>'Supplier bill'];
$ready=false;$parties=[];$entries=[];$legacy=[];$funds=[];$error='';$warnings=[];
try{
    $db=db();
    foreach($db->query('SELECT id,name FROM marketing_clients WHERE archived=0') as $a)$parties['marketing:'.$a['id']]=$a['name'];
    foreach($db->query("SELECT id,COALESCE(NULLIF(business,''),name) AS party FROM agency_customers") as $a)$parties['crm:'.$a['id']]=$a['party'];
    try{
        $db->query('SELECT id FROM finance_allocations LIMIT 1');
        foreach($db->query("SELECT DISTINCT party_key,party FROM finance_documents") as $a)$parties[$a['party_key']]??=$a['party'];
        $ready=true;
    }catch(PDOException $e){if($e->getCode()!=='42S02')throw $e;}
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(!is_string($_POST['csrf']??null)||!verify_csrf($_POST['csrf'])){http_response_code(403);exit('Invalid session.');}
        $action=$_POST['action']??'';
        try{
            if($action==='setup'){book_setup($db);$id=0;}
            elseif($ready&&in_array($action,['create','allocate'],true)){
                $db->beginTransaction();
                $id=$action==='create'?book_create($db,$_POST,$parties,$divisions,$day):book_allocate($db,$_POST,$day);
                $db->commit();
            }else throw new DomainException('Unknown action or storage unavailable.');
            header('Location: '.$base.($id?'&id='.$id:''),true,303);exit;
        }catch(Throwable $e){
            if($db->inTransaction())$db->rollBack();
            $error=$e instanceof DomainException?$e->getMessage():($e->getCode()==='23000'?'Duplicate reference. Check the existing record.':'Save could not be confirmed. Review the register before retrying.');
        }
    }
    if($ready){
        $entries=$db->query('SELECT d.*,COALESCE(p.paid,0) paid FROM finance_documents d LEFT JOIN (SELECT document_id,SUM(amount_paise) paid FROM finance_allocations GROUP BY document_id) p ON p.document_id=d.id ORDER BY issued DESC,id DESC')->fetchAll();
    }
    try{
        $tests=array_flip($db->query('SELECT booking_id FROM agency_test_bookings')->fetchAll(PDO::FETCH_COLUMN));
        foreach($db->query('SELECT b.id,b.reference,b.total_paise,b.customer_id,DATE(b.created_at) issued,COALESCE((SELECT SUM(p.amount_paise) FROM agency_payments p WHERE p.booking_id=b.id),0) paid FROM agency_bookings b') as $b){
            if(isset($tests[$b['id']])||agency_is_known_test($b))continue;
            $legacy[]=['crm:'.$b['customer_id'],'website',$b['reference'],$b['issued'],'Booking',$b['total_paise'],$b['total_paise']-$b['paid']];
        }
    }catch(Throwable $e){$warnings[]='Website bookings unavailable.';}
    try{
        foreach($db->query("SELECT client_id,module,status,title,event_date,amount FROM marketing_workspace_records WHERE module IN ('billing','budget') AND archived=0 ORDER BY event_date DESC") as $m){
            $source=['marketing:'.$m['client_id'],'marketing',$m['title'],$m['event_date'],$m['status'],fin_paise($m['amount']??'0'),null];
            if($m['module']==='budget')$funds[]=$source;else $legacy[]=$source;
        }
    }catch(Throwable $e){$warnings[]='Marketing billing and funding coverage incomplete.';}
}catch(Throwable $e){http_response_code(503);exit('Accounts unavailable. Check database access and source tables.');}

function book_get(string $key):string{return is_string($_GET[$key]??null)?trim($_GET[$key]):'';}
function book_select(string $key,array $options,string $empty,string $selected='',bool $required=false):void{
    echo '<select name="'.h($key).'" '.($required?'required':'').'><option value="">'.h($empty).'</option>';
    foreach($options as $k=>$v)echo '<option value="'.h($k).'" '.($selected===$k?'selected':'').'>'.h($v).'</option>';
    echo '</select>';
}
function book_token():void{echo '<input type="hidden" name="csrf" value="'.h(csrf()).'">';}
$labels=[];
foreach($parties as $key=>$name)$labels[$key]=$name.' · '.(str_starts_with($key,'local:')?'Finance':$key);
natcasesort($labels);
$account=book_get('account');$division=book_get('division');$kind=book_get('kind');$state=book_get('state');$search=book_get('q');
$selected=null;$visible=[];$totals=['invoice'=>0,'bill'=>0];$late=['invoice'=>0,'bill'=>0];
foreach($entries as $entry){
    if((string)$entry['id']===book_get('id'))$selected=$entry;
    $status=book_status($entry,$day);
    if(($account&&$account!==$entry['party_key'])||($division&&$division!==$entry['division'])||($kind&&$kind!==$entry['kind']))continue;
    if($state==='Open'?$status==='Paid':($state&&$state!==$status))continue;
    if($search!==''&&mb_stripos($entry['party'].' '.$entry['ref'].' '.$entry['subject'],$search)===false)continue;
    $visible[]=$entry;
    $balance=$entry['net_paise']-$entry['paid'];
    $totals[$entry['kind']]+=$balance;
    if($status==='Overdue')$late[$entry['kind']]+=$balance;
}
if(book_get('id')!==''&&!$selected){http_response_code(404);exit('Document unavailable.');}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($selected['ref']??'Accounts')?> | Crownstun</title>
<style>
<?php readfile(__DIR__.'/assets/module-workspace.css'); ?>
body{margin:0;background:#f3f6fa;color:#132b47;font:14px/1.5 system-ui,sans-serif}
#cw-main{min-width:0;padding:clamp(12px,3vw,38px)}
.books section,.books details,.cards>div{background:white;border:1px solid #dae2ec;border-radius:14px;padding:18px;margin:14px 0}
.books h1,.books h2,.books p{margin:0 0 10px}.books h2{font-size:19px}
.books a{color:#154c83;font-weight:650}.books small,.books p{color:#53687f}
.books .row,.cards{display:flex;align-items:end;flex-wrap:wrap;gap:12px}
.cards>div{flex:1 1 160px;border-top:3px solid #b98631;margin:6px 0}
.cards strong{display:block;font-size:clamp(18px,2vw,26px)}
.books label{display:grid;gap:4px;flex:1 1 145px;min-width:0}
.books input,.books textarea,.books select,.books button{box-sizing:border-box;width:100%;min-width:0;border:1px solid #cad5e1;padding:10px;border-radius:7px;font:inherit;background:white;color:inherit}
.books button,.books summary{cursor:pointer;font-weight:700}.books button{background:#102948;color:white;width:auto}
.books .scroll{overflow:auto}.books table{width:100%;border-collapse:collapse;font-variant-numeric:tabular-nums}
.books th,.books td{text-align:left;padding:10px;border-bottom:1px solid #e1e8ef;vertical-align:top;overflow-wrap:anywhere}
.books th{background:#eef3f8}.books .money{text-align:right;white-space:nowrap}
.books .late{color:#a63822}.books .item{display:grid;grid-template-columns:2fr 1fr 1fr;gap:7px;margin:6px 0}
.books .brand{width:165px;display:block;margin-bottom:20px}
@media print{body{background:white}.cw-module-shell{display:block!important}.cw-module-shell>:not(main),.hide,.books details{display:none!important}
#cw-main{padding:0}.books section,.cards>div{border:0;padding:0}.books .scroll{overflow:visible}.books table{font-size:10pt}.books tr{break-inside:avoid}.books td,.books th{padding:5px}}
</style></head><body><div class="cw-module-shell"><?php crown_module_sidebar('finance');?><main id="cw-main" class="main books">
<nav class="hide"><a href="/finance.php">Finance</a> / <a href="<?=$base?>">All accounts</a> · <a href="/finance.php?tab=payments">Payments</a> · <a href="/finance.php?tab=expenses">Expenses</a> · Print or save PDF with Ctrl/⌘ + P</nav>
<?php if($error):?><section role="alert" class="late"><?=h($error)?></section><?php endif;?>
<?php if($selected): $r=$selected;$balance=$r['net_paise']-$r['paid'];?>
<section>
<img class="brand" src="/assets/crownstun-official-horizontal-transparent.png" alt="Crownstun Strategy Group">
<h1><?=h($kinds[$r['kind']])?> · <?=h($r['ref'])?></h1>
<h2><a href="<?=$base?>&amp;account=<?=urlencode($r['party_key'])?>"><?=h($r['party'])?></a></h2>
<p><?=h($divisions[$r['division']])?> · Issued <?=h($r['issued'])?> · Due <?=h($r['due']??'unspecified')?> · <?=h(book_status($r,$day))?></p>
<h2><?=h($r['subject'])?></h2><div class="scroll"><table><thead><tr><th>Service or item</th><th class="money">Standard</th><th class="money">Discount</th><th class="money">Net</th></tr></thead><tbody>
<?php foreach(json_decode($r['items'],true,512,JSON_THROW_ON_ERROR) as [$name,$v,$off,$net]):?>
<tr><td><?=h($name)?></td><?php foreach([$v,$off,$net] as $val):?><td class="money"><?=h(fin_money($val))?></td><?php endforeach;?></tr>
<?php endforeach;?>
<tr><th>Total</th><?php foreach(['standard_paise','discount_paise','net_paise'] as $field):?><th class="money"><?=h(fin_money((int)$r[$field]))?></th><?php endforeach;?></tr>
</tbody></table></div>
<h2>Paid <?=fin_money((int)$r['paid'])?> · Outstanding <?=fin_money($balance)?></h2>
<p><?=nl2br(h($r['notes']))?></p></section>
<section class="hide"><h2>Payment history</h2>
<?php foreach(book_query($db,'SELECT * FROM finance_allocations WHERE document_id=? ORDER BY settled,id',[$r['id']]) as $p):?>
<p><?=h($p['settled'])?> · <?=h($p['evidence'])?> · <?=fin_money((int)$p['amount_paise'])?></p><?php endforeach;?>
<?php if($balance>0):?><details><summary>Record an existing payment</summary>
<p>Only allocate a completed payment with evidence. This changes the document balance only. It does not transfer money or create a cash entry.</p>
<form method="post" class="row"><?php book_token();?><input type="hidden" name="document" value="<?=(int)$r['id']?>">
<label>Receipt or transaction reference<input name="evidence" required maxlength="100"></label>
<label>Paid on<input type="date" required name="settled" min="<?=h($r['issued'])?>" max="<?=$day?>"></label>
<label>Amount (₹)<input name="amount" required type="number" min="0.01" step="0.01" max="<?=number_format($balance/100,2,'.','')?>"></label>
<button name="action" value="allocate">Record payment</button></form></details><?php endif;?></section>
<?php else:?>
<h1><?=h($parties[$account]??'Invoices & payables')?></h1>
<p>Crownstun Strategy Group · <?=h($divisions[$division]??'All divisions')?> · <?=$day?> · INR</p>
<?php if(!$ready):?>
<section class="hide"><h2>Set up the central register</h2><p>Adds document and payment allocation tables. Existing customer, marketing and payment records stay in place.</p>
<form method="post"><?php book_token();?><button name="action" value="setup">Create register</button></form></section>
<?php else:?>
<details class="hide"><summary>+ New invoice or supplier bill</summary>
<p>Use a verified reference. Enter final agreed values and document any applicable tax in the line items. Saving is permanent and does not send anything.</p>
<form method="post" action="<?=$base?>"><?php book_token();?>
<div class="row">
<label>Type<?php book_select('kind',$kinds,'Select type',$kind,true);?></label>
<label>Business division<?php book_select('division',$divisions,'Select division',$division,true);?></label>
<label>Existing account<?php book_select('account',$labels,'New account',$account);?></label>
<label>New account name only<input name="party" maxlength="180"></label>
</div><div class="row">
<label>Reference<input required name="ref" maxlength="80"></label>
<label>Issue date<input type="date" required name="issued" value="<?=$day?>" max="<?=$day?>"></label>
<label>Due date (optional)<input type="date" name="due"></label>
<label>Already overdue without due date<input type="checkbox" name="flag"></label>
</div>
<label>Subject<input required name="subject" maxlength="180"></label>
<div class="item"><b>Description</b><b>Value ₹</b><b>Discount ₹</b></div>
<?php for($i=0;$i<20;$i++): if($i===3):?><details><summary>More items</summary><?php endif;?>
<div class="item"><input aria-label="Description <?=$i+1?>" maxlength="400" name="items[<?=$i?>][name]">
<input aria-label="Standard value <?=$i+1?>" type="number" min=".01" step=".01" name="items[<?=$i?>][value]">
<input aria-label="Discount <?=$i+1?>" type="number" min="0" step=".01" name="items[<?=$i?>][off]"></div>
<?php endfor;?></details>
<label>Terms and notes<textarea name="notes" maxlength="1600"></textarea></label>
<button name="action" value="create">Save document</button></form></details>
<form method="get" class="row hide"><input type="hidden" name="tab" value="accounts">
<label>Account<?php book_select('account',$labels,'All accounts',$account);?></label>
<label>Division<?php book_select('division',$divisions,'All divisions',$division);?></label>
<label>Type<?php book_select('kind',$kinds,'Both types',$kind);?></label>
<label>Balance<?php $states=['Open','Overdue','Unpaid','Part paid','Paid'];book_select('state',array_combine($states,$states),'All statuses',$state);?></label>
<label>Search<input name="q" value="<?=h($search)?>" placeholder="Name or reference"></label>
<button>Apply</button></form>
<div class="cards"><?php foreach(['invoice'=>'To collect','bill'=>'To pay'] as $type=>$label):?>
<div><?=$label?><strong><?=fin_money($totals[$type])?></strong><span class="late"><?=fin_money($late[$type])?> overdue</span></div>
<?php endforeach;?></div>
<section><h2>Statement · <?=count($visible)?> documents</h2>
<p>Central register only · <?=h($kinds[$kind]??'All types')?> · <?=h($state?:'All statuses')?> <?=h($search)?></p>
<div class="scroll"><table><thead><tr><th>Reference / type</th><th>Account / division</th><th>Issued / due</th><th>Status</th><th class="money">Net</th><th class="money">Paid</th><th class="money">Balance</th></tr></thead><tbody>
<?php foreach($visible as $r):$status=book_status($r,$day);?>
<tr><td><a href="<?=$base?>&amp;id=<?=(int)$r['id']?>"><?=h($r['ref'])?></a><br><?=h($kinds[$r['kind']])?></td>
<td><a href="<?=$base?>&amp;account=<?=urlencode($r['party_key'])?>"><?=h($r['party'])?></a><br><?=h($divisions[$r['division']])?></td>
<td><?=h($r['issued'])?><br><?=h($r['due']??'—')?></td><td class="<?=$status==='Overdue'?'late':''?>"><?=$status?></td>
<?php foreach([$r['net_paise'],$r['paid'],$r['net_paise']-$r['paid']] as $value):?><td class="money"><?=fin_money((int)$value)?></td><?php endforeach;?></tr>
<?php endforeach;?></tbody></table></div>
<?php if(!$visible):?><p>No matching documents.</p><?php endif;?></section>
<?php endif;?>
<div class="hide"><p>Source records below follow account and division filters only. They are excluded from the totals above to prevent double counting. Other division receipts and expenses remain in Finance.</p>
<?php foreach($warnings as $message):?><p class="late"><?=h($message)?></p><?php endforeach;?>
<?php foreach(['Website bookings & marketing billing'=>$legacy,'Advertising budgets & funding'=>$funds] as $title=>$records):?>
<details><summary><?=h($title)?></summary><div class="scroll"><table><tr><th>Date</th><th>Account</th><th>Reference</th><th>Type</th><th>Amount</th><th>Booking balance</th></tr>
<?php foreach($records as [$key,$div,$ref,$date,$type,$value,$balance]):
if(($account&&$key!==$account)||($division&&$division!==$div))continue;?>
<tr><td><?=h($date)?></td><td><?=h($parties[$key]??$key)?></td><td><?=h($ref)?></td><td><?=h($type)?></td><td><?=fin_money((int)$value)?></td><td><?=$balance===null?'—':fin_money((int)$balance)?></td></tr>
<?php endforeach;?></table></div></details>
<?php endforeach;?></div>
<?php endif;?></main></div></body></html>