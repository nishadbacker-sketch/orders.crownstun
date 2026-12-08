<?php
if(!defined('CROWNSTUN_ADMIN_CONTROLLER')){http_response_code(403);exit;}
$publicProjects=[
 ['key'=>'nbake','name'=>'N BAKE','category'=>'Bakery & confectionery','url'=>'https://www.nbake.in/','logo'=>'assets/project-logos/nbake.png','headline'=>'Every layer. A little luxury.','description'=>'Product showcase & occasion collections','image'=>'assets/showcase/cake.webp'],
 ['key'=>'benus','name'=>'BENU’S NATURALS','category'=>'Natural products & wellness','url'=>'https://benusnaturals.com/','logo'=>'assets/showcase/benus-wordmark.png','headline'=>'Pure goodness naturally.','description'=>'Brand experience & product catalogue','image'=>''],
 ['key'=>'gharnic','name'=>'GHARNIC','category'=>'Food & snacks','url'=>'https://www.gharnic.com/','logo'=>'assets/project-logos/gharnic.png','headline'=>'Good food. Great moments.','description'=>'Product discovery & brand presence','image'=>'assets/showcase/chips.jpg'],
 ['key'=>'swastha','name'=>'Swastha Learning Clinic','category'=>'Child development & education','url'=>'https://swasthalearning.com/','logo'=>'assets/showcase/swastha.png','headline'=>'Every child grows differently.','description'=>'Information & service discovery','image'=>'']
];
function crown_preview(array $p,bool $small=false):void{?>
 <div class="mini-site mini-<?=h($p['key'])?><?= $small?' mini-mobile':'' ?>" aria-hidden="true">
  <div class="mini-nav"><img src="<?=h($p['logo'])?>" alt="" width="94" height="32" loading="lazy" decoding="async"><span>Discover &nbsp; • &nbsp; Explore</span></div>
  <div class="mini-content"><div class="mini-copy"><span><?=h($p['category'])?></span><strong><?=h($p['headline'])?></strong><i>Explore more ↗</i></div>
  <?php if($p['image']):?><img class="mini-art" src="<?=h($p['image'])?>" alt="" width="300" height="240" loading="lazy" decoding="async">
  <?php elseif($p['key']==='benus'):?><div class="mini-art mini-bottles"><b></b><b></b><b></b></div>
  <?php else:?><div class="mini-art mini-learning"><i class="fa-solid fa-shapes"></i><i class="fa-solid fa-book-open"></i><i class="fa-solid fa-seedling"></i></div><?php endif;?></div>
  <div class="mini-lines"><b></b><b></b><b></b></div>
 </div>
<?php }?>
