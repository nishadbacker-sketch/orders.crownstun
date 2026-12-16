<?php
declare(strict_types=1);
if (!defined('CROWNSTUN_ADMIN_CONTROLLER')) {http_response_code(403);exit;}

function book_query(PDO $db,string $sql,array $args=[]):PDOStatement {
    $q=$db->prepare($sql);
    $q->execute($args);
    return $q;
}

function book_setup(PDO $db):void {
    $db->exec("CREATE TABLE IF NOT EXISTS finance_documents (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        kind VARCHAR(8) NOT NULL, division VARCHAR(40) NOT NULL,
        party_key VARCHAR(80) NOT NULL, party VARCHAR(180) NOT NULL,
        ref VARCHAR(80) NOT NULL, ref_scope VARCHAR(80) NOT NULL,
        issued DATE NOT NULL, due DATE NULL, overdue TINYINT NOT NULL,
        subject VARCHAR(180) NOT NULL, items JSON NOT NULL, notes TEXT NOT NULL,
        standard_paise BIGINT NOT NULL, discount_paise BIGINT NOT NULL, net_paise BIGINT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_ref(ref_scope,ref), KEY party_date(party_key,issued)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS finance_allocations (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, document_id BIGINT UNSIGNED NOT NULL,
        evidence VARCHAR(100) NOT NULL, settled DATE NOT NULL, amount_paise BIGINT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY once_per_document(document_id,evidence),
        FOREIGN KEY(document_id) REFERENCES finance_documents(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function book_items(array $input):array {
    $rows=[];$gross=$discount=0;
    if(count($input)>20)throw new DomainException('Maximum 20 lines.');
    foreach($input as $line){
        if(!is_array($line))throw new DomainException('Invalid item.');
        $name=fin_text($line['name']??'',400,false);
        $price=fin_paise(($line['value']??'')===''?'0':$line['value']);
        $off=fin_paise(($line['off']??'')===''?'0':$line['off']);
        if(!$price&&!$off&&$name==='')continue;
        if($name===''||!$price||$off>$price)throw new DomainException('Each item needs a description and a value covering its discount.');
        $rows[]=[$name,$price,$off,$price-$off];
        $gross+=$price;$discount+=$off;
    }
    if($gross<=$discount)throw new DomainException('Enter a positive document total.');
    return [$rows,$gross,$discount];
}

function book_status(array $row,string $day):string {
    if($row['paid']>=$row['net_paise'])return 'Paid';
    if($row['overdue']||($row['due']&&$row['due']<$day))return 'Overdue';
    return $row['paid']?'Part paid':'Unpaid';
}

function book_create(PDO $db,array $f,array $parties,array $divisions,string $day):int {
    $kind=fin_text($f['kind']??'',8);
    $division=fin_text($f['division']??'',40);
    if(!in_array($kind,['invoice','bill'],true)||!isset($divisions[$division]))throw new DomainException('Select type and division.');
    $key=fin_text($f['account']??'',80,false);
    if($key===''){
        $party=fin_text($f['party']??'',180);
        foreach($parties as $name)if(mb_strtolower($name)===mb_strtolower($party))throw new DomainException('Choose the existing account.');
        $key='local:'.hash('sha256',mb_strtolower($party));
    }else{
        if(!isset($parties[$key])||trim($f['party']??'')!=='')throw new DomainException('Select one existing account or enter one new name.');
        $party=$parties[$key];
    }
    $ref=strtoupper(fin_text($f['ref']??'',80));
    if(!preg_match('~^[A-Z0-9][A-Z0-9./_-]*$~D',$ref))throw new DomainException('Check the reference.');
    $issued=fin_date($f['issued']??'');
    $due=empty($f['due'])?null:fin_date($f['due']);
    $flag=isset($f['flag'])?1:0;
    if($issued>$day||($due&&$due<$issued)||($flag&&($due||$issued>=$day)))throw new DomainException('Check dates. Manual overdue is for older documents without a due date.');
    $subject=fin_text($f['subject']??'',180);
    $notes=fin_text($f['notes']??'',1600,false);
    [$rows,$gross,$off]=book_items($f['items']??[]);
    if($kind==='invoice'){
        if(book_query($db,'SELECT id FROM agency_bookings WHERE reference=?',[$ref])->fetchColumn())throw new DomainException('Existing booking reference.');
        $q=$db->query("SELECT title,details_json FROM marketing_workspace_records WHERE module='billing' AND status='Fee invoiced'");
        foreach($q as $m){
            $meta=json_decode($m['details_json'],true,512,JSON_THROW_ON_ERROR);
            if(in_array($ref,[strtoupper(trim($m['title'])),strtoupper(trim((string)($meta['reference']??'')))],true))throw new DomainException('Existing marketing invoice reference.');
        }
    }
    book_query($db,'INSERT INTO finance_documents(kind,division,party_key,party,ref,ref_scope,issued,due,overdue,subject,items,notes,standard_paise,discount_paise,net_paise) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
        [$kind,$division,$key,$party,$ref,$kind==='invoice'?'sales':$key,$issued,$due,$flag,$subject,json_encode($rows,JSON_THROW_ON_ERROR),$notes,$gross,$off,$gross-$off]);
    return (int)$db->lastInsertId();
}

// Lock the parent first so concurrent allocations cannot overpay a document.
function book_allocate(PDO $db,array $f,string $day):int {
    $id=(int)($f['document']??0);
    $row=book_query($db,'SELECT net_paise,issued FROM finance_documents WHERE id=? FOR UPDATE',[$id])->fetch();
    $paid=(int)book_query($db,'SELECT SUM(amount_paise) FROM finance_allocations WHERE document_id=?',[$id])->fetchColumn();
    $amount=fin_paise($f['amount']??'');
    $date=fin_date($f['settled']??'');
    if(!$row||$amount<=0||$amount>$row['net_paise']-$paid||$date<$row['issued']||$date>$day)throw new DomainException('Invalid date or payment amount.');
    book_query($db,'INSERT INTO finance_allocations(document_id,evidence,settled,amount_paise) VALUES (?,?,?,?)',[$id,fin_text($f['evidence']??'',100),$date,$amount]);
    return $id;
}
