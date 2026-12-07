<?php
declare(strict_types=1);
require __DIR__.'/../workspace-visuals.php';
function h($s):string{return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function cw_check(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
$rows=[];
for($i=10;$i>=1;$i--){$rows[]=['account_id'=>1,'period_date'=>sprintf('2026-12-%02d',$i),'spend'=>$i===10?null:20,'impressions'=>$i===10?0:100,'reach'=>null,'clicks'=>0,'label'=>'Test <account>','currency'=>'INR','fetched_at'=>'2026-12-10 10:00:00','account_timezone'=>'Asia/Kolkata','sync_state'=>'synced'];}
$rows[]=['account_id'=>1,'period_date'=>'2026-12-10','spend'=>99999];
$rows[]=['account_id'=>2,'period_date'=>'2026-12-10','spend'=>12,'currency'=>'USD','impressions'=>7,'reach'=>5,'clicks'=>1,'label'=>'Second account'];
$rows[]=['account_id'=>0,'period_date'=>'2026-12-10'];
$rows[]=['account_id'=>1,'period_date'=>'invalid'];
$groups=cw_snapshot_groups($rows);
cw_check(count($groups)===2,'Do not mix accounts or include invalid IDs.');
cw_check(count($groups[1])===7,'Limit chart to seven available daily snapshots.');
cw_check(array_key_first($groups[1])==='2026-12-10','Latest date first.');
cw_check($groups[1]['2026-12-10']['spend']===null,'Do not overwrite latest missing data with duplicate row.');
cw_check(cw_format(null)==='N/A'&&cw_format(0)==='0','Missing and zero must remain distinct.');
cw_check(cw_format(12,true,'USD')==='USD 12.00','Preserve currency.');
cw_check(cw_metric_value(-1)===null&&cw_metric_value('abc')===null,'Invalid metrics are unavailable.');
cw_check(cw_percent(5,10)===50.0&&cw_percent(null,10)===0.0&&cw_percent(5,0)===0.0,'Safe ratio with null or zero denominator.');
ob_start();cw_snapshots($rows);$html=ob_get_clean();
cw_check(str_contains($html,'Test &lt;account&gt;')&&!str_contains($html,'Test <account>'),'Escape account data.');
cw_check(str_contains($html,'N/A')&&str_contains($html,'USD 12.00')&&str_contains($html,'Stored provider data'),'Missing metrics and currency labels are visible.');
cw_check(!str_contains($html,'99999'),'Duplicate snapshot excluded.');
ob_start();cw_snapshots([]);$empty=ob_get_clean();
cw_check(str_contains($empty,'No verified provider snapshots available'),'Empty state is explicit.');
echo "Workspace visualization checks passed.\n";
