<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('MARKETING_TEST_DB')!=='marketing_test'||!isset($d)||$d->query('SELECT DATABASE()')->fetchColumn()!=='marketing_test')exit(1);
define('CROWNSTUN_ADMIN_CONTROLLER',true);
require dirname(__DIR__).'/finance-values.php';
require dirname(__DIR__).'/finance-ledger.php';
$d->exec('CREATE TEMPORARY TABLE agency_bookings(id INT,reference VARCHAR(40))');
book_setup($d);
book_setup($d);
$d->beginTransaction();
try {
    $accounts=['marketing:1'=>'Synthetic client'];
    $divs=['marketing'=>'Marketing','website'=>'Web'];
    $day='2026-12-16';
    $create=fn($data)=>book_create($d,$data,$accounts,$divs,$day);
    $f=['kind'=>'invoice','account'=>'marketing:1','ref'=>'TEST/ABC/100','issued'=>'2026-12-01','division'=>'website','subject'=>'Example','items'=>[
        ['name'=>'Setup','value'=>'75','off'=>'56.25'],['name'=>'Support','value'=>'20','off'=>'20']
    ]];
    $doc=$create($f);
    $saved=book_query($d,'SELECT * FROM finance_documents WHERE id=?',[$doc])->fetch();
    ok((int)$saved['net_paise']===1875 && json_decode($saved['items'],true)[1][3]===0,'Stored item values and net');
    try{$create($f);throw new RuntimeException('Duplicate accepted');}
    catch(PDOException $e){ok($e->getCode()==='23000','Duplicate rejected');}
    $create(['division'=>'marketing','ref'=>'TEST/ABC/101']+$f);
    ok((int)$d->query("SELECT SUM(net_paise) FROM finance_documents WHERE party_key='marketing:1' AND kind='invoice'")->fetchColumn()===3750,'One account across divisions');
    $create(['kind'=>'bill','account'=>'','party'=>'Synthetic supplier']+$f);
    $pay=['document'=>$doc,'settled'=>$day,'amount'=>'10','evidence'=>'TEST-1'];
    book_allocate($d,$pay,$day);
    reject(fn()=>book_allocate($d,['evidence'=>'TEST-2']+$pay,$day));
    book_allocate($d,['amount'=>'8.75','evidence'=>'TEST-2']+$pay,$day);
    ok((int)book_query($d,'SELECT SUM(amount_paise) FROM finance_allocations WHERE document_id=?',[$doc])->fetchColumn()===1875,'Partial and final allocation');
}finally{$d->rollBack();}
