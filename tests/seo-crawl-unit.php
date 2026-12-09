<?php
declare(strict_types=1);
// Regression checks for host-specific public SEO configuration.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=dirname(__DIR__);
function seo_assert(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function seo_endpoint(string $root,string $file,string $host):string{
 $command=escapeshellarg(PHP_BINARY).' -r '.escapeshellarg('$_SERVER["HTTP_HOST"]='.var_export($host,true).'; require '.var_export($root.'/'.$file,true).';');
 $out=shell_exec($command);
 return is_string($out)?$out:'';
}
$pages=[
 'orders'=>'orders-home.html','website'=>'index.php','marketing'=>'marketing-landing.html',
 'microgreens'=>'fusion-fresh-microgreens/index.html','candle'=>'candle-class.html','skillsincubator'=>'skills-incubator.html'
];
$rules=file_get_contents($root.'/.htaccess');
foreach($pages as $sub=>$file){
 $host=$sub.'.crownstun.com';
 $canonical='https://'.$host.'/';
 $page=file_get_contents($root.'/'.$file);
 seo_assert(str_contains($page,'rel="canonical" href="'.$canonical.'"'),'Canonical mismatch: '.$sub);
 seo_assert(str_contains($page,'property="og:url" content="'.$canonical.'"'),'OG mismatch: '.$sub);
 $xml=seo_endpoint($root,'public-sitemap.php',$host);
 $expected=[$canonical];
 if($sub==='website')foreach(['ecommerce','crm'] as $slug)$expected[]=$canonical.$slug;
 preg_match_all('~<loc>([^<]+)</loc>~',$xml,$matches);
 $actual=$matches[1];sort($expected);sort($actual);
 seo_assert($actual===$expected,'Sitemap mismatch: '.$sub);
 $robots=seo_endpoint($root,'public-robots.php',$host);
 seo_assert(str_contains($robots,'Sitemap: https://'.$host.'/sitemap.xml'),'Robots sitemap mismatch: '.$sub);
 foreach(['/admin.php','/workspace.php','/google-seo-callback.php','/seo-mcp.php','/fusion-fresh-microgreens/checkout.php'] as $private)seo_assert(str_contains($robots,'Disallow: '.$private."\n"),'Private route missing from robots: '.$sub.' '.$private);
 seo_assert(!str_contains($robots,"Disallow: /\n"),'Public crawler block: '.$sub);
 echo "PASS ".$host." canonical, sitemap and crawler rules\n";
}
seo_assert(seo_endpoint($root,'public-sitemap.php','unapproved.example')==='','Sitemap exposed to unknown host');
seo_assert(seo_endpoint($root,'public-robots.php','unapproved.example')==='','Robots exposed to unknown host');
foreach(['orders-home\\.html','index\\.php','marketing-landing\\.html','candle-class\\.html','skills-incubator\\.html'] as $alias){
 seo_assert(str_contains($rules,'RewriteRule ^'.$alias.'$ / [R=301,L]'),'Canonical redirect missing: '.$alias);
}
seo_assert(str_contains($rules,'RewriteRule ^$ fusion-fresh-microgreens/index.html [L]'),'Microgreens internal rewrite missing');
echo "PASS canonical route declarations; live HTTP redirect tests still required\n";
