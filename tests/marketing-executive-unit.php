<?php
declare(strict_types=1);
define('CROWN_MARKETING_SUITE',true);
require __DIR__.'/../workspace-visuals.php';
require __DIR__.'/../marketing-executive-view.php';
function h($s):string{return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function ms_url(string $tab,int $id):string{return 'marketing-suite.php?tab='.rawurlencode($tab).'&client='.$id;}
function exd_check(bool $condition,string $message):void{if(!$condition)throw new RuntimeException($message);}
$rows=[
 ['account_id'=>7,'period_date'=>'2026-12-07','spend'=>900,'reach'=>500],
 ['account_id'=>7,'period_date'=>'2026-12-06','spend'=>20,'reach'=>80,'impressions'=>100,'clicks'=>2,'fetched_at'=>'2026-12-07 00:15:00'],
 ['account_id'=>9,'period_date'=>'2026-12-06','spend'=>99999,'reach'=>99999],
 ['account_id'=>7,'period_date'=>'2026-12-04','spend'=>0,'reach'=>0,'impressions'=>0,'clicks'=>0],
 ['account_id'=>7,'period_date'=>'2026-02-31','spend'=>99],
];
$days=exd_daily($rows,7,'2026-12-07');
exd_check(array_keys($days)===['2026-12-06','2026-12-04'],'Only selected account, valid completed dates.');
$v=exd_values($days['2026-12-06']);
exd_check($v['ctr']===2.0&&$v['cpm']===200.0&&$v['frequency']===1.25&&$v['cpc']===10.0,'Correct calculated metrics.');
exd_check($v['conversations']===null&&$v['cpr']===null,'Never infer conversions.');
$z=exd_values($days['2026-12-04']);
exd_check($z['spend']===0.0&&$z['ctr']===null&&$z['cpm']===null&&$z['cpc']===null,'Zero denominators.');
exd_check(exd_delta(2.0,1.0,'ctr')==='+1.00 pp vs prior day','CTR percentage-point comparison.');
exd_check(exd_delta(20.0,null,'spend')==='Prior day unavailable','No fictitious prior day.');
ob_start();exd_chart($days,'2026-12-06','INR');$chart=ob_get_clean();
exd_check(str_contains($chart,'2026-12-05')&&str_contains($chart,'N/A'),'Missing dates retained.');
exd_check(substr_count($chart,'stroke="#17766c"')===0,'No reach line across missing day.');
exd_check(!str_contains($chart,'99999'),'Other account data excluded.');
ob_start();
exd_render(['name'=>'Client <test>'],[['id'=>7,'label'=>'Meta & clinic','currency'=>'INR','account_timezone'=>'Asia/Kolkata','sync_state'=>'connected']],$rows,[],[],[],[],[],['leads'=>['statuses'=>['New','Converted'],'name'=>'Leads']],null,[],1,7);
$html=ob_get_clean();
exd_check(str_contains($html,'Client &lt;test&gt;')&&!str_contains($html,'Client <test>'),'Escapes client data.');
foreach(['At a Glance','Spend &amp; Reach Timeline','Campaign Performance','Audience Insights','Optimisation Recommendations','No recommendations recorded'] as $expected)exd_check(str_contains($html,$expected),'Missing executive panel '.$expected);
ob_start();exd_render(['name'=>'Empty'],[],[],[],[],[],[],[],['leads'=>['statuses'=>['New'],'name'=>'Leads']],null,[],1,0);$empty=ob_get_clean();
exd_check(str_contains($empty,'No verified completed day')&&str_contains($empty,'N/A'),'Empty state explicit.');
$clock=new DateTimeImmutable('2026-12-07 10:00:00',new DateTimeZone('Asia/Kolkata'));
$today=exd_period($rows,7,$clock,'today');
exd_check($today['day']==='2026-12-07'&&$today['row']['spend']===900,'Today uses current day only.');
$yesterday=exd_period($rows,7,$clock,'yesterday');
exd_check($yesterday['day']==='2026-12-06'&&$yesterday['row']['spend']===20,'Yesterday is exact completed day.');
$missing=exd_period($rows,7,$clock->modify('+1 day'),'today');
exd_check($missing['row']===[],'Missing today must not fall back to older data.');
exd_check(exd_age('2026-12-07 04:15:00',$clock->getTimestamp())===15,'Freshness in UTC.');
exd_check(exd_age('2026-12-07 05:00:00',$clock->getTimestamp())===null,'Reject future timestamp.');
echo "Executive dashboard checks passed.\n";
