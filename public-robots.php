<?php
declare(strict_types=1);
$hosts=['orders','website','marketing','microgreens','candle','skillsincubator','cv'];
$host=strtolower((string)($_SERVER['HTTP_HOST']??''));
if(!preg_match('/^([a-z]+)\.crownstun\.com$/D',$host,$m)||!in_array($m[1],$hosts,true)){http_response_code(404);exit;}
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo "User-agent: *\nDisallow: /admin.php\nDisallow: /cv-admin.php\nDisallow: /cv-api.php\nDisallow: /cv-ai.php\nDisallow: /workspace.php\nDisallow: /finance.php\nDisallow: /marketing-suite.php\nDisallow: /marketing-seo.php\nDisallow: /marketing.php\nDisallow: /marketing-client.php\nDisallow: /booking-status.php\nDisallow: /save-order.php\nDisallow: /check-domain.php\nDisallow: /domain-service.php\nDisallow: /bootstrap.php\nDisallow: /config.php\nDisallow: /check-setup.php\nDisallow: /google-seo-callback.php\nDisallow: /seo-mcp.php\nDisallow: /seo-mcp-authorize\nDisallow: /seo-mcp-token\nDisallow: /seo-mcp-register\nDisallow: /marketing-seo-core.php\nDisallow: /marketing-seo-cli.php\nDisallow: /marketing-seo-oauth.php\nDisallow: /fusion-fresh-microgreens/admin.php\nDisallow: /fusion-fresh-microgreens/checkout.php\nDisallow: /fusion-fresh-microgreens/status.php\nSitemap: https://".$host."/sitemap.xml\n";
