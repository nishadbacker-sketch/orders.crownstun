<?php
declare(strict_types=1);
$hosts=['orders','website','marketing','microgreens','candle','skillsincubator'];
$host=strtolower((string)($_SERVER['HTTP_HOST']??''));
if(!preg_match('/^([a-z]+)\.crownstun\.com$/D',$host,$m)||!in_array($m[1],$hosts,true)){http_response_code(404);exit;}
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$url='https://'.$host.($m[1]==='microgreens'?'/fusion-fresh-microgreens/index.html':'/');
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>'.htmlspecialchars($url,ENT_XML1|ENT_QUOTES,'UTF-8').'</loc></url></urlset>';
