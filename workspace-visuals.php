<?php
declare(strict_types=1);
// Read-only presentation helper. No queries, external requests, session changes or writes.
// The controller must already have scoped the records to the selected/authorized client.
function cw_snapshot_groups(array $rows):array{
    $groups=[];
    foreach($rows as $r){
        $id=(int)($r['account_id']??0);
        $day=(string)($r['period_date']??'');
        if($id<1||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day))continue;
        if(!isset($groups[$id]))$groups[$id]=[];
        // Input is ordered newest day first. Keep one stored snapshot per account/day.
        if(!isset($groups[$id][$day]))$groups[$id][$day]=$r;
    }
    foreach($groups as &$days){krsort($days);$days=array_slice($days,0,7,true);}
    unset($days);
    return $groups;
}
function cw_metric_value(mixed $value):?float{
    if($value===null||!is_numeric($value))return null;
    $n=(float)$value;return is_finite($n)&&$n>=0?$n:null;
}
function cw_percent(?float $n,float $max):float{
    return $n!==null&&is_finite($max)&&$max>0?max(0,min(100,round(100*$n/$max,2))):0.0;
}
function cw_format(mixed $value,bool $money=false,string $currency=''):string{
    $n=cw_metric_value($value);
    if($n===null)return 'N/A';
    return ($money?($currency!==''?$currency.' ':'Currency unknown '):'').number_format($n,$money?2:0);
}
function cw_snapshots(array $rows):void{
    $groups=cw_snapshot_groups($rows);
    ?>
    <section class="cw-chart-section" aria-label="Provider performance snapshots">
      <div class="cw-chart-heading"><h2>Advertising performance</h2><span class="cw-badge">Stored provider data</span></div>
      <p class="cw-chart-note">Latest observed day per account and up to seven available daily snapshots. Dates use the provider account timezone; today's snapshot may be partial. No aggregation across accounts or days.</p>
      <?php if(!$groups):?><p class="cw-empty">No verified provider snapshots available yet. No estimated values are displayed.</p><?php endif;?>
      <?php foreach($groups as $days):$latest=reset($days);$currency=(string)($latest['currency']??'');$chronological=array_reverse($days,true);?>
      <div class="cw-account">
        <div class="cw-chart-heading"><h3><?=h($latest['label']??'Advertising account')?></h3><span class="cw-badge"><?=h($latest['sync_state']??'Unknown')?></span></div>
        <p class="cw-chart-note">Snapshot date <?=h($latest['period_date'])?> · Last fetched <?=h($latest['fetched_at']??'Unknown')?> UTC · <?=h($latest['account_timezone']??'Timezone unknown')?></p>
        <div class="cw-stat-grid"><?php foreach(['spend'=>'Spend','impressions'=>'Impressions','reach'=>'Reach','clicks'=>'All clicks'] as $key=>$label):?><div class="cw-stat"><span><?=h($label)?></span><strong><?=h(cw_format($latest[$key]??null,$key==='spend',$currency))?></strong></div><?php endforeach;?></div>
        <div class="cw-chart-grid">
        <?php foreach(['spend'=>'Daily spend','impressions'=>'Daily impressions'] as $key=>$title):$max=0.0;foreach($chronological as $r){$n=cw_metric_value($r[$key]??null);if($n!==null)$max=max($max,$n);}?>
          <div class="cw-chart"><h3><?=h($title)?><?= $key==='spend'?' · '.h($currency!==''?$currency:'currency unknown'):'' ?></h3>
          <?php foreach($chronological as $day=>$r):$n=cw_metric_value($r[$key]??null);?><div class="cw-bar-row"><span><?=h($day)?></span><div class="cw-bar-track <?=$key==='impressions'?'teal':''?>" aria-hidden="true"><i style="width:<?=h(cw_percent($n,$max))?>%"></i></div><strong><?=h(cw_format($n,$key==='spend',$key==='spend'?'':$currency))?></strong></div><?php endforeach;?>
          </div>
        <?php endforeach;?>
        </div>
      </div>
      <?php endforeach;?>
    </section>
    <?php
}
