<?php
declare(strict_types=1);
if(!defined('CROWNSTUN_MARKETING_INTERNAL')||!defined('CROWN_MARKETING_SUITE')){http_response_code(403);exit;}
function nr_e(mixed $v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function nr_short(mixed $v,int $n=110):string{return mb_strimwidth(preg_replace('/[\r\n\t]+/u',' ',(string)$v)??'',0,$n,'...','UTF-8');}
function nr_delta(?float $now,?float $prior,int $places=2):string{
 if($now===null||$prior===null)return 'N/A';
 $diff=$now-$prior;
 return sprintf('%+.*f',$places,$diff).($prior>0?' ('.sprintf('%+.1f',100*$diff/$prior).'%)':' (base zero)');
}
function nr_sections(array $client,array $snapshot,string $kind):array{
 $sections=[];
 foreach($snapshot['accounts'] as $a){
  $cc=$a['currency'];$m=$a['daily'];$prior=$a['previous'];$label=$a['label'];
  $add=static function(string $title,string $note,array $headers,array $rows,array $bars=[])use(&$sections,$label):void{
   $chunks=array_chunk($rows,12);if(!$chunks)$chunks=[[]];
   foreach($chunks as $i=>$chunk)$sections[]=['account'=>$label,'title'=>$title.(count($chunks)>1?' ('.($i+1).'/'.count($chunks).')':''),'note'=>$note,'headers'=>$headers,'rows'=>$chunk,'bars'=>$i===0?$bars:[]];
  };
  $rows=[];foreach(nr_cells($m,$cc) as $k=>$v)$rows[]=[$k,$v,nr_cells($prior,$cc)[$k]];
  $add('Executive summary and KPI snapshot','Account status: '.$a['state'].'. Last complete account day '.$a['yesterday'].' vs previous day. ACTIVE means intended active, not proof of delivery. Account currency: '.$cc.'.',['Metric','Last complete day','Previous day'],$rows);
  $rows=[];
  foreach($a['campaigns'] as $r)$rows[]=[nr_short($r['name']??''),nr_short(($r['status']??'N/A').' / '.($r['effective_status']??'N/A'),55),nr_short($r['daily_budget']??'N/A'),nr_short($r['lifetime_budget']??'N/A')];
  $add('Budget and pacing','Configured campaign budgets are provider minor units, not actual spend or wallet balance. Ad-set budgets may apply instead. No inferred wallet, tax or recharge totals. Last complete day spend: '.nr_fmt($m['spend'],2,$cc.' ').'.',['Campaign','Configured / effective','Daily raw','Lifetime raw'],$rows);
  $add('Recharge and wallet reconciliation','The Meta Insights API data used here does not establish funding transactions, tax, fees or wallet balance. Use independently verified billing records. Manual ledger is not automatically published to clients.',['Item','Verification'],[['Ad spend',nr_fmt($m['spend'],2,$cc.' ')],['Opening balance','Not verified'],['Recharge / adjustments','Not verified'],['Closing balance','Not verified']]);
  $rows=[];$bars=[];foreach($a['trend'] as $r){$v=nr_metrics($r);$date=$r['date_start']??'';$rows[]=[$date,nr_fmt($v['spend'],2,$cc.' '),nr_fmt($v['impressions']),nr_fmt($v['clicks'])];if($v['spend']!==null)$bars[]=['label'=>$date,'value'=>$v['spend'],'display'=>nr_fmt($v['spend'],2,$cc.' ')];}
  $add('Daily and rolling-period trends','Seven complete days. Reach is never added across days. Rolling totals are separate account-level provider queries.',['Day','Spend','Impressions','All clicks'],$rows,$bars);
  $rows=[];foreach(['week'=>'Last 7 complete days','prior_week'=>'Prior 7 complete days','month'=>'Last 30 complete days','today_partial'=>'Today (partial)'] as $k=>$caption){$v=$a[$k];$rows[]=[$caption,nr_fmt($v['spend'],2,$cc.' '),nr_fmt($v['impressions']),nr_fmt($v['reach']),nr_fmt($v['clicks'])];}
  $rows[]=['7d spend change',nr_delta($a['week']['spend'],$a['prior_week']['spend']),'','',''];
  $add('Management period comparison','Rolling periods end '.$a['yesterday'].'. Today is incomplete; rolling periods exclude today. Final reports include today separately, not an exact stop-time or lifetime total.',['Period','Spend','Impressions','Reach','Clicks'],$rows);
  foreach(['campaign'=>['Campaign performance','campaign_name'],'ad'=>['Creative / advertisement performance','ad_name'],'platform'=>['Platform performance','publisher_platform'],'placement'=>['Placement performance','platform_position'],'device'=>['Device distribution','impression_device'],'age'=>['Aggregate age distribution','age'],'gender'=>['Aggregate gender distribution','gender'],'region'=>['Reported geographic distribution','region']] as $key=>[$title,$field]){
   $rows=[];$bars=[];$suppressed=false;
   foreach($a['breakdowns'][$key]??[] as $r){
    $v=nr_metrics($r);
    // Suppress granular small cells rather than exposing potentially identifying breakdowns.
    if(in_array($key,['age','gender','region'],true)&&($v['impressions']===null||$v['impressions']<100||$v['reach']===null||$v['reach']<100)){$suppressed=true;continue;}
    $name=nr_short(($key==='placement'?($r['publisher_platform']??'').' / ':'').($r[$field]??'Unknown'));
    $rows[]=[$name,nr_fmt($v['spend'],2,$cc.' '),nr_fmt($v['impressions']),nr_fmt($v['reach']),nr_fmt($v['clicks'])];
    if($v['impressions']!==null)$bars[]=['label'=>$name,'value'=>$v['impressions'],'display'=>nr_fmt($v['impressions']).' impressions'];
   }
   $note='Last complete account day '.$a['yesterday'].'. Breakdowns may not sum to account totals; reach is non-additive.';
   if(in_array($key,$a['unavailable'],true))$note.=' Provider breakdown unavailable.';
   if($suppressed)$note.=' Small demographic or geography cells withheld for privacy.';
   if($key==='region')$note.=' Actual reported region only; no precise targeting map inferred.';
   if($key==='ad')$note.=' Creative thumbnails and ad format are not verified in this preview.';
   $add($title,$note,['Name','Spend','Impressions','Reach','Clicks'],$rows,array_slice($bars,0,8));
  }
  $rows=[];foreach($a['sets'] as $r)$rows[]=[nr_short($r['name']??''),nr_short(($r['status']??'N/A').' / '.($r['effective_status']??'N/A'),55),nr_short($r['daily_budget']??'N/A'),nr_short($r['end_time']??'Not supplied',35)];
  $add('Ad set status and configuration','Observed status and budget configuration, not measured delivery. Dates are provider timestamps.',['Ad set','Configured / effective','Daily raw','End time'],$rows);
  $add('Conversion and lead quality','Messaging conversations are reported only when the exact Meta messaging action is present. They are not verified WhatsApp-only enquiries, bookings, revenue or unique customers. No client health or personal lead information is retrieved.',['Metric','Value'],[['All clicks',nr_fmt($m['clicks'])],['Link clicks',nr_fmt($m['link_clicks'])],['Messaging conversations*',nr_fmt($m['conversations'])],['Bookings / revenue / ROAS','Not verified'],['Pixel / CAPI coverage','Not verified']]);
  $add('Competitor intelligence','No automatic competitor research or Ad Library verification is included in this engine version. Add separately reviewed public observations before client-facing cutover.',['Source','Status'],[['Public competitor activity','Not independently refreshed']]);
  $actions=[];
  if($a['state']==='unknown')$actions[]=['High','Check campaign status / access','Uncertain delivery state','Crownstun','Verify configured and effective status'];
  if($m['impressions']===null||$m['impressions']<1000)$actions[]=['Medium','Collect more evidence','Limited or missing impressions','Crownstun','Review after sufficient sample'];
  elseif($m['link_ctr']!==null&&$m['link_ctr']<1)$actions[]=['Medium','Review creative and CTA','Link CTR below 1%; diagnostic only','Crownstun','Compare approved creative test'];
  if($m['conversations']===null)$actions[]=['High','Verify messaging measurement','Messaging action not available','Crownstun / client','Validate attributed enquiries'];
  if(!$actions)$actions[]=['Routine','Monitor existing settings','No automatic budget change justified','Crownstun','Review next complete day'];
  $add('Suggestions and optimisation action plan','These are diagnostic proposals, not completed changes. No ad or budget mutation is made by the report generator.',['Priority','Proposed action','Evidence','Owner','Next check'],array_slice($actions,0,3));
  $add('Definitions and limitations','Source: authorized Meta Marketing API. Account timezone '.$a['timezone'].'. Generated '.$snapshot['asof'].'. Current status observed at retrieval, not exact stop time. Currency is account-specific. No cross-account aggregation, invented benchmarks, personal data or unverified sales.',['Field','Definition'],[['CTR','Link clicks divided by impressions'],['CPM','Spend per 1,000 impressions'],['Frequency','Impressions divided by reach'],['N/A','Missing or unavailable, not zero'],['* Messaging','Exact onsite messaging action if present']]);
 }
 return $sections;
}
function nr_html(array $client,array $snapshot,string $kind):string{
 $title=$kind==='final'?'Final campaign performance report':'Daily marketing dashboard';
 $h='<html><body style="margin:0;background:#f1f4f8;font-family:Arial,sans-serif;color:#23354b"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center"><table role="presentation" width="100%" style="max-width:760px;background:#fff" cellpadding="12" cellspacing="0"><tr><td style="background:#112642;color:#fff"><div style="color:#e7c583;font-weight:bold">CROWNSTUN STRATEGY GROUP</div><h1 style="font-size:22px;margin:8px 0">'.nr_e($client['name']).'</h1>'.nr_e($title).' | '.nr_e($snapshot['asof']).'</td></tr>';
 foreach($snapshot['accounts'] as $a){
  $h.='<tr><td><h2 style="font-size:18px">'.nr_e($a['label']).'</h2><p>Last complete day '.nr_e($a['yesterday']).' | '.nr_e($a['state']).' | '.nr_e($a['timezone']).'</p><table role="presentation" width="100%" cellpadding="5" cellspacing="0">';
  $cells=nr_cells($a['daily'],$a['currency']);$i=0;
  foreach($cells as $k=>$v){if($i%2===0)$h.='<tr>';$h.='<td width="50%" style="vertical-align:top"><div style="background:#f2f6fb;border-top:3px solid #b58a37;padding:10px"><small>'.nr_e($k).'</small><br><strong style="font-size:20px;color:#173d70">'.nr_e($v).'</strong><br><small>Prior: '.nr_e(nr_cells($a['previous'],$a['currency'])[$k]).'</small></div></td>';if($i%2===1)$h.='</tr>';$i++;}
  if($i%2)$h.='<td></td></tr>';$h.='</table></td></tr>';
  foreach(['trend'=>'Daily spend trend','platform'=>'Platform impressions','placement'=>'Placement impressions','device'=>'Device impressions'] as $k=>$label){
   $rows=$k==='trend'?$a['trend']:($a['breakdowns'][$k]??[]);$bars=[];
   foreach($rows as $r){$v=nr_metrics($r);$n=$k==='trend'?$v['spend']:$v['impressions'];if($n===null)continue;$name=$k==='trend'?($r['date_start']??''):(($r['publisher_platform']??'').' '.($r['platform_position']??'').' '.($r['impression_device']??''));$bars[]=[nr_short($name,55),$n];}
   $max=$bars?max(array_column($bars,1)):0;$h.='<tr><td><h3 style="font-size:15px">'.nr_e($label).'</h3>';
   if(!$bars)$h.='<p>Data unavailable.</p>';
   foreach(array_slice($bars,0,12) as [$name,$n]){$w=$max>0?round(100*$n/$max):0;$h.='<p style="margin:6px 0;font-size:12px">'.nr_e($name).' — '.nr_e(nr_fmt($n,$k==='trend'?2:0,$k==='trend'?$a['currency'].' ':'')).'</p><table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td width="'.$w.'%" style="height:8px;background:#305c91"></td><td style="height:8px;background:#e3e9f1"></td></tr></table>';}
   $h.='</td></tr>';
  }
  $h.='<tr><td><h3>Campaign comparison</h3><table width="100%" cellpadding="5" cellspacing="0" style="font-size:12px;border-collapse:collapse"><tr style="background:#e7edf6"><th align="left">Campaign</th><th>Spend</th><th>Impressions</th><th>Clicks</th></tr>';
  foreach(array_slice($a['breakdowns']['campaign']??[],0,12) as $r){$m=nr_metrics($r);$h.='<tr><td>'.nr_e(nr_short($r['campaign_name']??'')).'</td><td align="right">'.nr_e(nr_fmt($m['spend'],2,$a['currency'].' ')).'</td><td align="right">'.nr_e(nr_fmt($m['impressions'])).'</td><td align="right">'.nr_e(nr_fmt($m['clicks'])).'</td></tr>';}
  $h.='</table><p>See PDF for fuller breakdowns, period comparison and data availability.</p></td></tr>';
 }
 return $h.'<tr><td style="background:#f2f5f9"><strong>Reporting notes</strong><p>Missing values are not zero. Messaging actions are not verified WhatsApp-only enquiries or bookings. Wallet, competitor research and lead quality require separate verification. No automated ad changes. Suggestions and limitations are detailed in the PDF.</p><p>support@crownstun.com</p></td></tr></table></td></tr></table></body></html>';
}
function nr_pdf(array $client,array $snapshot,string $kind,array $sections):string{
 $root=dirname(__DIR__);$template=$root.'/Crownstun_Strategy_Group_Letterhead_Final_A4.pdf';$autoload=$root.'/crownstun-pdf/vendor/autoload.php';
 if(!is_readable($template)||!is_readable($autoload))throw new DomainException('approved_letterhead_or_pdf_dependencies_missing');
 require_once $autoload;
 $pdf=new class('P','mm','A4',true,'UTF-8',false) extends \setasign\Fpdi\Tcpdf\Fpdi {public function disableEngineLink():void{$this->tcpdflink=false;}};
 $pdf->disableEngineLink();$pdf->SetCreator('Crownstun Strategy Group');$pdf->SetAuthor('Crownstun Strategy Group');$pdf->SetTitle('Crownstun '.$kind.' marketing report');$pdf->setPrintHeader(false);$pdf->setPrintFooter(false);$pdf->SetAutoPageBreak(false);$pdf->SetMargins(18,40,18);$pdf->setCellPaddings(0,0,0,0);
 if($pdf->setSourceFile($template)!==1)throw new DomainException('letterhead_not_single_page');
 $tpl=$pdf->importPage(1);$size=$pdf->getTemplateSize($tpl);if(abs($size['width']-210)>3||abs($size['height']-297)>3)throw new DomainException('letterhead_not_a4');
 $navy=[17,38,66];$muted=[81,95,112];
 $text=static function(float $x,float $y,float $w,string $v,float $font=9,string $weight='',array $color=[39,52,66])use($pdf):float{
  $pdf->SetFont('dejavusans',$weight,$font);$pdf->SetTextColor(...$color);$pdf->SetXY($x,$y);$pdf->MultiCell($w,max(4.3,$font*.42),$v,0,'L',false,1);$end=$pdf->GetY();if($end>243)throw new DomainException('report_layout_overflow');return $end;
 };
 foreach($sections as $i=>$s){
  $pdf->AddPage();$pdf->useTemplate($tpl,0,0,210,297);
  $y=$text(18,41,174,nr_short($client['name'],90),11,'B',$navy)+2;
  $y=$text(18,$y,174,strtoupper($kind==='final'?'Final campaign performance report':'Daily marketing intelligence').'  |  '.substr($snapshot['asof'],0,10),8,'',$muted)+3;
  $y=$text(18,$y,174,nr_short($s['title'],100),16,'B',$navy)+2;
  $y=$text(18,$y,174,nr_short($s['account'],100),9,'B',$muted)+2;
  $y=$text(18,$y,174,$s['note'],8.5,'',$muted)+5;
  $columns=count($s['headers']);$widths=$columns===5?[57,30,29,29,29]:($columns===4?[66,36,36,36]:($columns===3?[72,51,51]:[77,97]));
  $x=18;$pdf->SetFillColor(...$navy);$pdf->Rect(18,$y,174,9,'F');
  foreach($s['headers'] as $j=>$head){$text($x+2,$y+2,$widths[$j]-4,nr_short($head,30),7.2,'B',[255,255,255]);$x+=$widths[$j];}$y+=11;
  foreach($s['rows'] as $r){$x=18;$bottom=$y;foreach($r as $j=>$value){$bottom=max($bottom,$text($x+2,$y,$widths[$j]-4,nr_short($value,$j===0?95:55),8));$x+=$widths[$j];}$y=$bottom+2;$pdf->SetDrawColor(221,229,238);$pdf->Line(18,$y,192,$y);$y+=2;}
  if(!$s['rows'])$y=$text(18,$y,174,'No verified rows available.',10,'',$muted)+5;
  if($s['bars']&&$y<180){
   $y+=4;$max=max(array_column($s['bars'],'value'));$y=$text(18,$y,174,'Observed values',9,'B',$navy)+3;
   foreach($s['bars'] as $b){if($y>225)break;$y=$text(18,$y,174,nr_short($b['label'],65).' | '.$b['display'],8)+1;$pdf->SetFillColor(229,236,245);$pdf->Rect(18,$y,174,3,'F');if($max>0&&$b['value']>0){$pdf->SetFillColor(48,92,145);$pdf->Rect(18,$y,174*$b['value']/$max,3,'F');}$y+=6;}
  }
  $text(18,237,174,'Page '.($i+1).' / '.count($sections).'  |  Crownstun confidential client report',7.5,'',$muted);
 }
 $bytes=$pdf->Output('crownstun-marketing.pdf','S');
 if(!is_string($bytes)||!str_starts_with($bytes,'%PDF-')||strlen($bytes)>6*1024*1024)throw new DomainException('pdf_invalid_or_too_large');
 return $bytes;
}
function nr_payload(array $client,array $snapshot,string $kind,string $date):array{
 $sections=nr_sections($client,$snapshot,$kind);
 $plain=$client['name'].' | '.$kind.' marketing report | '.$date."\n";
 foreach($snapshot['accounts'] as $a){$plain.=$a['label'].' | '.$a['yesterday'].' | '.$a['state']."\n";foreach(nr_cells($a['daily'],$a['currency']) as $k=>$v)$plain.=$k.': '.$v."\n";}
 $plain.="Missing values are not zero. See PDF for breakdowns, recommendations and limitations. No automated ad changes.\n";
 $metrics=[];
 if(count($snapshot['accounts'])===1&&$snapshot['accounts'][0]['currency']==='INR'){$m=$snapshot['accounts'][0]['daily'];$metrics=['spend_inr'=>$m['spend'],'impressions'=>$m['impressions'],'reach'=>$m['reach'],'clicks'=>$m['clicks'],'conversations'=>$m['conversations'],'cpm_inr'=>$m['cpm'],'frequency'=>$m['frequency']];}
 return ['report_date'=>$date,'report_kind'=>$kind,'html'=>nr_html($client,$snapshot,$kind),'plain'=>$plain,'pdf_base64'=>base64_encode(nr_pdf($client,$snapshot,$kind,$sections)),'metrics'=>$metrics];
}
