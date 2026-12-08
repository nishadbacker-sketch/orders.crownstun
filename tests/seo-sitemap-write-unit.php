<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('CROWN_SEO_ADMIN',true);
require dirname(__DIR__).'/marketing-seo-core.php';
require dirname(__DIR__).'/marketing-seo-sitemaps.php';
function assert_seo_write(bool $ok):void{if(!$ok)throw new RuntimeException('Sitemap write guard test failed');}
assert_seo_write(CSEO_WRITE_TOKEN!==CSEO_OAUTH_TOKEN);
assert_seo_write(cseo_write_scope_ok(CSEO_WRITE_SCOPE));
assert_seo_write(cseo_write_scope_ok(CSEO_SCOPE.' '.CSEO_WRITE_SCOPE));
assert_seo_write(!cseo_write_scope_ok(CSEO_SCOPE));
assert_seo_write(!cseo_write_scope_ok(CSEO_WRITE_SCOPE.' https://mail.google.com/'));
assert_seo_write(count(cseo_sitemap_targets())===7);
foreach(cseo_sitemap_targets() as $url){
 assert_seo_write(str_ends_with(cseo_sitemap_endpoint($url),rawurlencode($url)));
 if(function_exists('simplexml_load_string')){
  $h=parse_url($url,PHP_URL_HOST);$xml='<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://'.$h.'/</loc></url></urlset>';
  assert_seo_write(cseo_sitemap_xml_ok($xml,$url));
  assert_seo_write(!cseo_sitemap_xml_ok(str_replace($h,'example.com',$xml),$url));
  assert_seo_write(!cseo_sitemap_xml_ok('<html>error</html>',$url));
 }
}
try{cseo_sitemap_endpoint('https://example.com/sitemap.xml');throw new RuntimeException('Unexpected allow');}catch(DomainException $e){}
echo "Sitemap allowlist and OAuth isolation passed\n";
