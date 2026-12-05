<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
function crown_document_pdf(array $data,string $type='receipt'):string{
 $root=dirname(__DIR__);$template=$root.'/Crownstun_Strategy_Group_Letterhead_Final_A4.pdf';$autoload=$root.'/crownstun-pdf/vendor/autoload.php';
 if(!is_readable($template)||!is_readable($autoload))throw new DomainException('Approved letterhead PDF or private PDF dependencies unavailable.');
 require_once $autoload;
 $pdf=new \setasign\Fpdi\Tcpdf\Fpdi('P','mm','A4',true,'UTF-8',false);
 $pdf->setPrintHeader(false);$pdf->setPrintFooter(false);$pdf->SetAutoPageBreak(false);$pdf->SetMargins(18,40,18);
 if($pdf->setSourceFile($template)!==1)throw new DomainException('Letterhead must be the approved single-page PDF.');
 $tpl=$pdf->importPage(1);$size=$pdf->getTemplateSize($tpl);
 if(abs($size['width']-210)>3||abs($size['height']-297)>3)throw new DomainException('Approved letterhead must be A4 portrait.');
 $pdf->AddPage();$pdf->useTemplate($tpl,0,0,210,297);
 $pdf->SetFont('dejavusans','B',16);$pdf->SetTextColor(20,43,69);$pdf->SetXY(18,43);
 $title=$type==='statement'?'FINAL PAYMENT STATEMENT':($type==='quotation'?'QUOTATION':'PAYMENT RECEIPT');$pdf->Cell(174,10,$title,0,1);
 $pdf->SetFont('dejavusans','',10);$pdf->SetTextColor(25,39,52);
 $lines=['Booking reference'=>$data['reference']??'','Document reference'=>$data['receipt']??'','Customer'=>$data['name']??'','Business'=>$data['business']??'','Service'=>$data['service']??'','Payment date'=>$data['paid_on']??'','Method'=>$data['method']??'','Transaction reference'=>$data['payment_ref']??'','Agreed package total'=>'INR '.number_format((int)($data['total_paise']??0)/100,2),'Amount received in this payment'=>'INR '.number_format((int)($data['amount_paise']??0)/100,2),'Total verified payments'=>'INR '.number_format((int)($data['paid']??0)/100,2),'Outstanding balance'=>'INR '.number_format(((int)($data['total_paise']??0)-(int)($data['paid']??0))/100,2)];
 if($type==='quotation'){unset($lines['Payment date'],$lines['Method'],$lines['Transaction reference'],$lines['Amount received in this payment'],$lines['Total verified payments'],$lines['Outstanding balance']);$lines['Booking advance']='INR '.number_format((int)$data['advance_paise']/100,2);$lines['Balance before launch']='INR '.number_format(((int)$data['total_paise']-(int)$data['advance_paise'])/100,2);}
 if($type==='statement'){unset($lines['Payment date'],$lines['Method'],$lines['Transaction reference'],$lines['Amount received in this payment']);}
 $pdf->SetY(57);foreach($lines as $label=>$value){$val=(string)$value;if(mb_strlen($val)>180)throw new DomainException('Document field exceeds safe layout. Review manually.');$pdf->SetX(18);$pdf->MultiCell(174,5,$label.': '.$val,0,'L',false,1);if($pdf->GetY()>236)throw new DomainException('Document exceeds available letterhead body. Review manually.');$pdf->Ln(1);}
 $pdf->Ln(5);$pdf->SetX(18);$pdf->MultiCell(174,5,$type==='quotation'?'Subject to agreed scope, domain availability and approved additional charges. Not a tax invoice.':'Payment acknowledgement only. Not a GST tax invoice. Please contact support@crownstun.com for assistance.',0,'L',false,1);
 if($pdf->GetY()>247)throw new DomainException('Document exceeds safe body area.');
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
