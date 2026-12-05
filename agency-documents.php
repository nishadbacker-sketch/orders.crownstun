<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
function crown_document_pdf(array $data,string $type='receipt'):string{
 if(!in_array($type,['receipt','quotation','statement'],true))throw new DomainException('Unknown document type.');
 $root=dirname(__DIR__);$template=$root.'/Crownstun_Strategy_Group_Letterhead_Final_A4.pdf';$autoload=$root.'/crownstun-pdf/vendor/autoload.php';
 if(!is_readable($template)||!is_readable($autoload))throw new DomainException('Approved letterhead PDF or private PDF dependencies unavailable.');
 require_once $autoload;
 $pdf=new class('P','mm','A4',true,'UTF-8',false) extends \setasign\Fpdi\Tcpdf\Fpdi {
  public function disableEngineLink():void{ $this->tcpdflink=false; }
 };
 $pdf->disableEngineLink();
 $pdf->SetCreator('Crownstun Strategy Group');$pdf->SetAuthor('Crownstun Strategy Group');
 $titles=['quotation'=>'Quotation','receipt'=>'Payment receipt','statement'=>'Final payment statement'];
 $pdf->SetTitle($titles[$type]);$pdf->SetSubject('Crownstun website services');
 $pdf->setPrintHeader(false);$pdf->setPrintFooter(false);$pdf->SetAutoPageBreak(false);$pdf->SetMargins(18,40,18);$pdf->setCellPaddings(0,0,0,0);
 if($pdf->setSourceFile($template)!==1)throw new DomainException('Letterhead must be the approved single-page PDF.');
 $tpl=$pdf->importPage(1);$size=$pdf->getTemplateSize($tpl);
 if(abs($size['width']-210)>3||abs($size['height']-297)>3)throw new DomainException('Approved letterhead must be A4 portrait.');
 $pdf->AddPage();$pdf->useTemplate($tpl,0,0,210,297);
 $navy=[17,38,66];$gold=[177,132,40];$ink=[39,52,66];$muted=[81,95,112];$line=[211,220,230];$pale=[239,244,249];
 $amount=static fn(int $p):string=>'INR '.number_format($p/100,2,'.',',');
 $safe=static function($v):string{if(!is_scalar($v)&&$v!==null)throw new DomainException('Invalid document field.');$s=trim(preg_replace('/[\r\n\t]+/u',' ',(string)$v)??'');if(mb_strlen($s,'UTF-8')>180)throw new DomainException('Document field exceeds safe layout. Review manually.');return $s!==''?$s:'Not provided';};
 $date=static function($v):string{$s=substr((string)$v,0,10);$d=DateTimeImmutable::createFromFormat('!Y-m-d',$s);return $d&&$d->format('Y-m-d')===$s?$d->format('d M Y'):'Not recorded';};
 $text=static function(float $x,float $y,float $w,string $value,float $size=9,string $style='',array $color=[39,52,66],string $align='L')use($pdf):float{
  $pdf->SetFont('dejavusans',$style,$size);$pdf->SetTextColor(...$color);$pdf->SetXY($x,$y);$pdf->MultiCell($w,max(4.3,$size*0.42),$value,0,$align,false,1);$end=$pdf->GetY();if($end>243)throw new DomainException('Document exceeds safe letterhead body. Review manually.');return $end;
 };
 $rule=static function(float $y,array $color)use($pdf):void{$pdf->SetDrawColor(...$color);$pdf->SetLineWidth(.22);$pdf->Line(18,$y,192,$y);};
 $label=static fn(float $x,float $y,float $w,string $v):float=>$text($x,$y,$w,strtoupper($v),7.5,'B',$muted);
 $total=(int)($data['total_paise']??0);$paid=(int)($data['paid']??0);$advance=(int)($data['advance_paise']??0);$received=(int)($data['amount_paise']??0);
 if($total<=0||$paid<0||$paid>$total||($type==='receipt'&&($received<=0||$received>$paid))||($type==='quotation'&&($advance<=0||$advance>$total))||($type==='statement'&&$paid!==$total))throw new DomainException('Document amounts do not reconcile.');
 $outstanding=$total-$paid;
 $reference=$safe($data['reference']??null);$document=$safe($data['receipt']??$reference);
 // Original artwork remains untouched. The content starts below its header line.
 $text(18,43,174,strtoupper($titles[$type]),19,'B',$navy);
 $sub=['quotation'=>'Website services | Commercial proposal','receipt'=>'Website services | Payment acknowledgement','statement'=>'Website services | Account settlement'];
 $text(18,53,174,$sub[$type],9,'',$muted);
 $pdf->SetDrawColor(...$gold);$pdf->SetLineWidth(.65);$pdf->Line(18,61,43,61);
 $label(18,66,82,$type==='quotation'?'Prepared for':'Customer');
 $y=$text(18,71,82,$safe($data['name']??null),11,'B',$navy);
 $y=$text(18,$y+1,82,$safe($data['business']??null),9,'',$ink);
 $label(110,66,82,$type==='receipt'?'Receipt number':($type==='quotation'?'Quotation reference':'Statement reference'));
 $r=$text(110,71,82,$document,9,'B',$navy);
 if($type==='receipt'){$label(110,$r+2,82,'Booking reference');$r=$text(110,$r+7,82,$reference,8.5,'',$ink);$label(110,$r+2,82,'Payment date');$r=$text(110,$r+7,82,$date($data['paid_on']??''),9,'',$ink);}
 elseif(!empty($data['created_at'])){$label(110,$r+2,82,'Booking date');$r=$text(110,$r+7,82,$date($data['created_at']),9,'',$ink);}
 $y=max($y,$r)+7;$rule($y,$line);$y+=5;
 $label(18,$y,174,$type==='receipt'?'Payment details':'Service details');$y+=6;
 $pdf->SetFillColor(...$navy);$pdf->Rect(18,$y,174,9,'F');
 $text(21,$y+2,100,'DESCRIPTION',8,'B',[255,255,255]);$text(123,$y+2,66,$type==='receipt'?'AMOUNT RECEIVED':'AGREED AMOUNT',8,'B',[255,255,255],'R');
 $y+=12;$end=$text(21,$y,99,$safe($data['service']??null),10,'B',$navy);
 $end2=$text(123,$y,66,$amount($type==='receipt'?$received:$total),10,'B',$navy,'R');$y=max($end,$end2)+3;
 if($type==='receipt'){
  $end=$text(21,$y,99,'Payment method: '.$safe($data['method']??null),8.5,'',$muted);
  $y=$text(21,$end+1,165,'Transaction reference: '.$safe($data['payment_ref']??null),8.5,'',$muted)+4;
 }
 $rule($y,$line);$y+=8;
 // Summary values are taken exclusively from agreed booking amounts or the immutable receipt snapshot.
 $label(18,$y,75,$type==='quotation'?'Payment schedule':'Payment summary');
 $summary=$type==='quotation'?[['Agreed package total',$total],['Booking advance',$advance],['Balance before launch',$total-$advance]]:[['Agreed package total',$total],['Total verified payments',$paid],['Outstanding balance',$outstanding]];
 $y+=7;
 foreach(array_slice($summary,0,2) as [$k,$v]){
  $text(79,$y,63,$k,9,'',$ink);$end=$text(145,$y,44,$amount($v),9,'B',$navy,'R');$y=max($y+7,$end+2);
 }
 [$k,$v]=$summary[2];$pdf->SetFillColor(...$navy);$pdf->Rect(76,$y,116,14,'F');
 $text(80,$y+4,62,$k,9,'B',[255,255,255]);$text(145,$y+3,43,$amount($v),11,'B',[255,255,255],'R');$y+=20;
 if($type==='receipt'||$type==='statement'){
  $status=$outstanding===0?'PAID IN FULL':'PART PAYMENT RECEIVED';
  $text(18,$y,174,$status,9,'B',$outstanding===0?[30,102,75]:$navy);$y+=7;
 }
 $rule($y,$line);$y+=5;
 $label(18,$y,174,$type==='quotation'?'Commercial terms':'Important information');$y+=6;
 $note=$type==='quotation'?'Advance is credited towards the agreed total. The remaining balance is payable before launch. Domain availability, premium domains and additional services are subject to separate approval. This quotation is not a tax invoice.':($type==='receipt'?'This document acknowledges the payment recorded above. The outstanding balance is calculated at the time of receipt. It is not a GST tax invoice.':'This statement confirms that the agreed booking amount has been fully paid. It is not a GST tax invoice.');
 $y=$text(18,$y,174,$note,8.5,'',$muted)+4;
 $text(18,$y,174,'For assistance: support@crownstun.com',8.5,'B',$navy);
 return $pdf->Output('crownstun.pdf','S');
}
function crown_admin_pdf():void{
 if(empty($_SESSION['admin']))throw new DomainException('Sign in required.');
 $type=agency_text('document_type',15);$id=agency_id('booking_id');if(!in_array($type,['receipt','quotation','statement'],true))throw new DomainException('Unknown document.');
 $d=db();$q=$d->prepare('SELECT b.*,c.name,c.business,COALESCE((SELECT SUM(amount_paise) FROM agency_payments WHERE booking_id=b.id),0) paid FROM agency_bookings b JOIN agency_customers c ON c.id=b.customer_id WHERE b.id=?');$q->execute([$id]);$b=$q->fetch();if(!$b)throw new DomainException('Booking unavailable.');
 if($type==='receipt'){
 $receipt=agency_text('receipt',40);$q=$d->prepare('SELECT payload FROM agency_mail_outbox WHERE booking_id=? AND event_key=? AND kind=?');$q->execute([$id,'receipt:'.$receipt,'receipt']);$raw=$q->fetchColumn();if(!$raw)throw new DomainException('Immutable receipt snapshot unavailable; do not regenerate a historical receipt from edited booking data.');$b=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 }else{if($type==='statement'&&((int)$b['paid']!==(int)$b['total_paise']||$b['stage']==='Cancelled'))throw new DomainException('Final statement requires full verified payment.');$b['receipt']=$b['reference'];}
 $pdf=crown_document_pdf($b,$type);header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="crownstun-'.$type.'-'.$id.'.pdf"');header('Content-Length: '.strlen($pdf));echo $pdf;exit;
}
