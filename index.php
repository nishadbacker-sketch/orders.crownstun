<?php require __DIR__."/bootstrap.php"; start_session(); define("CROWNSTUN_ADMIN_CONTROLLER",true); require __DIR__."/payu-auth.php"; require __DIR__."/payu-links.php"; require __DIR__."/mail-auth.php"; require __DIR__."/public-booking.php"; require_once __DIR__."/package-catalog.php"; $offer=crown_offer_snapshot(); $publicBooking=$offer["open"]&&$offer["known"]&&agency_public_enabled(); require __DIR__."/project-showcase.php"; ?>
<?php
// Image-only catalogue of publisher-provided free-template previews; no theme code is distributed.
$templateCatalogue = [
    ['id'=>'CST-01', 'name'=>'Foody', 'category'=>'E-commerce & Natural Products', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/organic-food-website-template/', 'path'=>'assets/template-previews/cst-01.jpg', 'description'=>'Organic food and natural-product catalogue', 'width'=>1348, 'height'=>842],
    ['id'=>'CST-02', 'name'=>'Fruitables', 'category'=>'E-commerce & Natural Products', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/vegetable-website-template/', 'path'=>'assets/template-previews/cst-02.jpg', 'description'=>'Fresh groceries and produce retail', 'width'=>1348, 'height'=>842],
    ['id'=>'CST-03', 'name'=>'Electro', 'category'=>'E-commerce & Natural Products', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/electronics-website-template/', 'path'=>'assets/template-previews/cst-03.jpg', 'description'=>'Electronics and retail catalogue', 'width'=>1348, 'height'=>842],
    ['id'=>'CST-04', 'name'=>'Baker', 'category'=>'Bakery & Restaurants', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/bakery-website-template/', 'path'=>'assets/template-previews/cst-04.jpg', 'description'=>'Artisan bakery and patisserie', 'width'=>1363, 'height'=>936],
    ['id'=>'CST-05', 'name'=>'Restoran', 'category'=>'Bakery & Restaurants', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/bootstrap-restaurant-template/', 'path'=>'assets/template-previews/cst-05.jpg', 'description'=>'Restaurant and hospitality', 'width'=>1348, 'height'=>842],
    ['id'=>'CST-06', 'name'=>'KOPPEE', 'category'=>'Bakery & Restaurants', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/coffee-shop-html-template/', 'path'=>'assets/template-previews/cst-06.jpg', 'description'=>'Café and coffee shop', 'width'=>1363, 'height'=>936],
    ['id'=>'CST-07', 'name'=>'Kider', 'category'=>'Education & Healthcare', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/preschool-website-template/', 'path'=>'assets/template-previews/cst-07.jpg', 'description'=>'Preschool and early learning', 'width'=>1348, 'height'=>842],
    ['id'=>'CST-08', 'name'=>'eLEARNING', 'category'=>'Education & Healthcare', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/elearning-html-template/', 'path'=>'assets/template-previews/cst-08.jpg', 'description'=>'Courses and training institute', 'width'=>1363, 'height'=>936],
    ['id'=>'CST-09', 'name'=>'Klinik', 'category'=>'Education & Healthcare', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/clinic-website-template/', 'path'=>'assets/template-previews/cst-09.jpg', 'description'=>'Clinic and healthcare practice', 'width'=>1348, 'height'=>842],
    ['id'=>'CST-10', 'name'=>'GrowMark', 'category'=>'Corporate & Consulting', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/digital-marketing-html-template/', 'path'=>'assets/template-previews/cst-10.jpg', 'description'=>'Marketing and business services', 'width'=>1363, 'height'=>936],
    ['id'=>'CST-11', 'name'=>'DGital', 'category'=>'Corporate & Consulting', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/digital-agency-html-template/', 'path'=>'assets/template-previews/cst-11.jpg', 'description'=>'Digital agency and technology', 'width'=>1363, 'height'=>936],
    ['id'=>'CST-12', 'name'=>'Finanza', 'category'=>'Corporate & Consulting', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/financial-services-website-template/', 'path'=>'assets/template-previews/cst-12.jpg', 'description'=>'Finance and professional consulting', 'width'=>1348, 'height'=>842],
    ['id'=>'CST-13', 'name'=>'ChariTeam', 'category'=>'NGO & Charity', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/free-nonprofit-website-template/', 'path'=>'assets/template-previews/cst-13.jpg', 'description'=>'Nonprofit programmes and outreach', 'width'=>1348, 'height'=>842],
    ['id'=>'CST-14', 'name'=>'Charitize', 'category'=>'NGO & Charity', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/charity-organization-website-template/', 'path'=>'assets/template-previews/cst-14.jpg', 'description'=>'Charity and community initiatives', 'width'=>1363, 'height'=>936],
    ['id'=>'CST-15', 'name'=>'Plumberz', 'category'=>'Home & Professional Services', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/free-plumbing-website-template/', 'path'=>'assets/template-previews/cst-15.jpg', 'description'=>'Plumbing and home maintenance', 'width'=>1348, 'height'=>842],
    ['id'=>'CST-16', 'name'=>'CarServ', 'category'=>'Home & Professional Services', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/car-repair-html-template/', 'path'=>'assets/template-previews/cst-16.jpg', 'description'=>'Vehicle workshop and automotive services', 'width'=>1363, 'height'=>936],
    ['id'=>'CST-17', 'name'=>'Makaan', 'category'=>'Real Estate & Architecture', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/real-estate-html-template-free/', 'path'=>'assets/template-previews/cst-17.jpg', 'description'=>'Property listings and brokerage', 'width'=>1363, 'height'=>936],
    ['id'=>'CST-18', 'name'=>'Arkitektur', 'category'=>'Real Estate & Architecture', 'publisher'=>'HTML Codex', 'source'=>'https://htmlcodex.com/architecture-html-template/', 'path'=>'assets/template-previews/cst-18.jpg', 'description'=>'Architecture and interior design', 'width'=>1348, 'height'=>926],
    ['id'=>'CST-19', 'name'=>'Story', 'category'=>'Interactive Storytelling', 'publisher'=>'HTML5 UP', 'source'=>'https://html5up.net/story', 'path'=>'assets/template-previews/cst-19.jpg', 'description'=>'Long-form immersive brand narrative', 'width'=>1348, 'height'=>926],
    ['id'=>'CST-20', 'name'=>'Dimension', 'category'=>'Interactive Storytelling', 'publisher'=>'HTML5 UP', 'source'=>'https://html5up.net/dimension', 'path'=>'assets/template-previews/cst-20.jpg', 'description'=>'Minimal interactive brand presentation', 'width'=>1363, 'height'=>936]
];
$templateCategories = array_values(array_unique(array_column($templateCatalogue,'category')));
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head><link rel="icon" type="image/png" sizes="120x120" href="/assets/crownstun-favicon.png?v=2">
    <meta name="google-site-verification" content="KimICl0sLMBJEzHSRETcxX0JAxMa9vsEBcZE07A4jEE">
<meta name="order-csrf" content="<?= htmlspecialchars(csrf(), ENT_QUOTES, 'UTF-8') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Affordable Website Design in Kerala for MSMEs | Crownstun</title>
    <link rel="canonical" href="https://website.crownstun.com/">
    <meta name="description" content="Affordable website development for small businesses, MSMEs and organisations in Kerala. Compare catalogue packages, domain options and real projects; request a quote.">

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 for Crisp Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        display: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        crown: {
                            ice: '#F4F7FC',
                            iceSoft: '#E8EFFB',
                            iceBorder: '#D6E2F5',
                            deep: '#0E2247',
                            navy: '#1A3A73',
                            lightNavy: '#234B91',
                            slate: '#334B73',
                            gold: '#D49B27',
                            goldLight: '#F0B938',
                            goldDark: '#B37E14',
                        }
                    },
                    boxShadow: {
                        'navy-card': '0 12px 32px -6px rgba(26, 58, 115, 0.10)',
                        'gold-glow': '0 10px 30px -5px rgba(212, 155, 39, 0.25)',
                        'gold-btn': '0 10px 22px -5px rgba(212, 155, 39, 0.42)',
                    }
                }
            }
        }
    </script>

    <style>
        /* Custom Metallic Gold Text & Gradients */
        .text-gold-gradient {
            background: linear-gradient(135deg, #B88014 0%, #D49B27 50%, #9E6B0C 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .text-gold-bright {
            background: linear-gradient(135deg, #FCE08B 0%, #E5AC32 50%, #F7C957 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .bg-gold-gradient {
            background: linear-gradient(135deg, #F0B938 0%, #D49B27 55%, #BC8418 100%);
        }
        .bg-gold-gradient:hover {
            background: linear-gradient(135deg, #F6C64E 0%, #DF9F24 55%, #C68D1B 100%);
        }
        .bg-light-navy-gradient {
            background: linear-gradient(135deg, #1A3A73 0%, #234B91 55%, #163263 100%);
        }
        .hero-light-radial {
            background: radial-gradient(circle at 50% 0%, rgba(35, 75, 145, 0.12) 0%, rgba(232, 239, 251, 0.65) 52%, #F4F7FC 90%);
        }
        /* Subtle pulse for WhatsApp CTA */
        @keyframes pulse-ring {
            0% { transform: scale(0.95); opacity: 0.7; }
            70% { transform: scale(1.25); opacity: 0; }
            100% { transform: scale(1.25); opacity: 0; }
        }
        .wa-pulse::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            background-color: #25D366;
            z-index: -1;
            animation: pulse-ring 2.2s infinite;
        }
    </style>
<meta name="crownstun-release" content="premium-motion-v1">
<style id="cw-website-header-style">
.cw-web-header{position:sticky;top:0;z-index:40;background:#fff;border-bottom:1px solid #d9e3f2}
.cw-web-header-inner{max-width:1240px;padding:0 24px;margin:auto;display:flex;align-items:center;justify-content:space-between;gap:22px;min-height:82px}
.cw-web-brand{display:flex;align-items:center;gap:12px;flex-shrink:0;min-width:0}
.cw-web-brand img{width:180px;height:auto;display:block;flex-shrink:0}
.cw-web-brand-name{font-size:12px;color:#1a3a73;border-left:1px solid #d9e3f2;padding-left:13px;line-height:1.4;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
.cw-web-nav,.cw-web-actions{display:flex;gap:18px;align-items:center;font-size:13px;font-weight:700;color:#182c48}
.cw-web-nav a{white-space:nowrap}
.cw-web-nav a:hover{color:#986714}
.cw-web-actions{gap:8px;flex-shrink:0}
.cw-web-button{display:inline-flex;align-items:center;justify-content:center;padding:9px 13px;background:#1a3a73;color:#fff;border:1px solid #1a3a73;border-radius:9px;font-size:12px;font-weight:750;line-height:1.3;white-space:nowrap;text-decoration:none;transition:background .15s,border .15s}
.cw-web-button:hover{background:#0e2247;border-color:#0e2247}
.cw-web-button.cw-web-outline{background:#fff;color:#1a3a73;border-color:#a9bddb}
.cw-web-button.cw-web-outline:hover{background:#edf3fd}
.cw-web-header a:focus-visible{outline:2px solid #b58527;outline-offset:3px}
html{scroll-padding-top:104px}
@media(max-width:1100px){.cw-web-header-inner{flex-wrap:wrap;gap:8px;padding-top:8px;padding-bottom:8px;min-height:0}.cw-web-nav{order:3;width:100%;overflow-x:auto;white-space:nowrap;padding:8px 0;border-top:1px solid #d9e3f2;gap:20px}html{scroll-padding-top:135px}}
@media(max-width:620px){.cw-web-header-inner{padding-inline:16px}.cw-web-brand img{width:120px}.cw-web-brand-name{font-size:10px;padding-left:8px}.cw-web-brand{gap:7px}.cw-web-actions{gap:5px}.cw-web-button{padding:8px 9px;font-size:11px}.cw-web-nav{font-size:12px}html{scroll-padding-top:150px}}
@media(max-width:450px){.cw-web-brand-name{display:none}.cw-web-header-inner{padding-inline:10px}.cw-web-actions{gap:5px}.cw-web-button{padding:7px 8px;font-size:11px}}
@media(max-width:360px){.cw-web-brand img{width:104px}.cw-web-button{padding:7px 6px;font-size:10px}}
@media(prefers-reduced-motion:reduce){.cw-web-button{transition:none}}
</style>
<style>
html{scroll-padding-top:96px}
.pricing-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;align-items:stretch}
.pricing-card{display:flex;flex-direction:column;min-width:0;padding:22px 18px;border:1px solid #D6E2F5;border-radius:20px;background:#fff;box-shadow:0 8px 24px rgba(14,34,71,.055)}
.pricing-featured{border:2px solid #B88A32;background:#F9F7F1;padding:21px 17px}
.pricing-kicker{font-size:10px;letter-spacing:.12em;text-transform:uppercase;font-weight:700;color:#856018;min-height:18px}
.pricing-name{font-family:'Plus Jakarta Sans',sans-serif;font-size:20px;font-weight:800;margin:8px 0}
.pricing-price-row{display:flex;align-items:baseline;flex-wrap:wrap;gap:4px 8px}
.pricing-original{font-size:14px;color:#52647D;text-decoration:line-through;white-space:nowrap}
.pricing-savings{color:#856018;font-size:12px;font-weight:700;margin-top:7px}
.pricing-validity{color:#334B73;font-size:11px;line-height:1.45;margin-top:4px;min-height:32px}
.pricing-amount{font-family:'Plus Jakarta Sans',sans-serif;font-weight:800;font-size:clamp(24px,2.5vw,38px);letter-spacing:-.05em;line-height:1.15;white-space:nowrap}
.pricing-desc{font-size:13px;line-height:1.6;color:#334B73;margin:12px 0;min-height:84px}
.pricing-features{list-style:none;margin:0 0 20px;padding:16px 0 0;border-top:1px solid #D6E2F5;font-size:12px;line-height:1.55;color:#334B73;flex:1}
.pricing-features li{display:flex;gap:7px;margin-bottom:9px}
.pricing-features li:before{content:'✓';color:#856018;font-weight:800;flex-shrink:0}
.pricing-payment{display:grid;gap:3px;padding:12px 0;border-top:1px solid #D6E2F5;font-size:12px;color:#334B73}
.pricing-payment strong{font-size:20px;color:#0E2247}
.pricing-button{display:flex;align-items:center;justify-content:space-between;gap:6px;background:#1A3A73;color:white;border-radius:10px;padding:12px 10px;font-size:12px;font-weight:700;text-decoration:none;margin-top:8px}
.pricing-featured .pricing-button{background:#D49B27;color:#0E2247}
.pricing-button:hover{filter:brightness(.95)}
a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible{outline:2px solid #B37E14;outline-offset:3px}
@media(max-width:767px){.pricing-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.pricing-desc{min-height:0}.pricing-card{padding:16px 12px}.pricing-featured{padding:15px 11px}.pricing-name{font-size:17px}.pricing-amount{font-size:28px}}
@media(max-width:380px){.pricing-grid{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto!important}*,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important}}
</style>
<link rel="stylesheet" href="assets/premium-motion.css?v=1">
<script defer src="assets/premium-motion.js?v=1"></script>
<style id="crownstun-network-style">.crownstun-network{box-sizing:border-box;background:#0e2247;color:#e5ecf7;border-top:1px solid #30466c;padding:18px clamp(16px,4vw,48px);font:500 13px/1.5 system-ui,sans-serif}.crownstun-network-inner{max-width:1200px;margin:auto;display:flex;gap:12px 28px;align-items:center;justify-content:space-between;flex-wrap:wrap}.crownstun-network-label{color:#f1d18c;font-weight:700;letter-spacing:.04em;font-size:11px;text-transform:uppercase}.crownstun-network-links{display:flex;align-items:center;flex-wrap:wrap;gap:6px 16px}.crownstun-network a{color:#e5ecf7;text-decoration:none;padding:6px 0;display:inline-block}.crownstun-network a:hover,.crownstun-network a:focus-visible{color:#f1d18c;text-decoration:underline}.crownstun-network a:focus-visible{outline:2px solid #f1d18c;outline-offset:4px}.crownstun-network a[aria-current=page]{color:#f1d18c;text-decoration:underline;text-underline-offset:5px}@media(max-width:600px){.crownstun-network-inner{display:block}.crownstun-network-links{margin-top:8px;gap:2px 16px}.crownstun-network a{padding:9px 0}}</style>
<meta property="og:title" content="Affordable Website Design in Kerala for MSMEs | Crownstun"><meta property="og:description" content="Affordable website development for small businesses, MSMEs and organisations in Kerala. Compare catalogue packages, domain options and real projects; request a quote."><meta property="og:type" content="website"><meta property="og:url" content="https://website.crownstun.com/"><meta property="og:image" content="https://orders.crownstun.com/assets/crownstun-official-horizontal.webp"><meta property="og:image:alt" content="Crownstun Strategy Group"><script type="application/ld+json">{"@context":"https://schema.org","@type":"WebSite","name":"Crownstun Website Solutions","url":"https://website.crownstun.com/","publisher":{"@type":"Organization","@id":"https://www.crownstun.com/#organization","name":"Crownstun Strategy Group","url":"https://www.crownstun.com/","logo":"https://orders.crownstun.com/assets/crownstun-official-horizontal.webp"}}</script><style id="cw-phase1-brand">.crownstun-network{box-sizing:border-box;background:#0e2247;color:#e5ecf7;border-top:1px solid #30466c;padding:14px clamp(14px,4vw,48px);font:500 13px/1.5 system-ui,sans-serif}.crownstun-network-inner{max-width:1200px;margin:auto;display:flex;gap:8px 22px;align-items:center;justify-content:space-between;flex-wrap:wrap}.crownstun-network-label{color:#f1d18c;font-weight:700;letter-spacing:.04em;font-size:11px;text-transform:uppercase}.crownstun-network-links{display:flex;align-items:center;flex-wrap:wrap;gap:3px 16px}.crownstun-network a{color:#e5ecf7;text-decoration:none;padding:6px 0;display:inline-block}.crownstun-network a:hover,.crownstun-network a:focus-visible,.crownstun-network a[aria-current=page]{color:#f1d18c;text-decoration:underline;text-underline-offset:4px}.crownstun-network a:focus-visible{outline:2px solid #f1d18c;outline-offset:3px}.cw-footer-brand-img{width:160px;max-width:100%;height:auto;display:block;margin-bottom:8px}.cw-group-contact{font-size:12px;line-height:1.6}.cw-group-contact a{text-decoration:underline;overflow-wrap:anywhere}@media(max-width:620px){.crownstun-network-inner{display:block}.crownstun-network-links{margin-top:6px;gap:2px 14px}.crownstun-network a{padding:8px 0}}</style><script type="application/ld+json">{"@context":"https://schema.org","@type":"WebPage","@id":"https://website.crownstun.com/#webpage","url":"https://website.crownstun.com/","name":"Affordable Website Design in Kerala for MSMEs | Crownstun","description":"Affordable website development for small businesses, MSMEs and organisations in Kerala. Compare catalogue packages, domain options and real projects; request a quote.","isPartOf":{"@type":"WebSite","url":"https://website.crownstun.com/"},"publisher":{"@id":"https://www.crownstun.com/#organization"},"about":{"@type":"Thing","name":"Business website design"}}</script>
<style id="cw-home-advanced-cards">.home-advanced-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.home-advanced-grid .pricing-desc{min-height:42px}.home-advanced-grid .pricing-amount{font-size:clamp(26px,3vw,40px)}@media(max-width:767px){.home-advanced-grid{grid-template-columns:1fr}}</style>
<style id="cw-template-catalogue-style">
#templates{background:#f5f8fd;border-top:1px solid #d9e3f2;padding:clamp(36px,5vw,67px) 0}
.cw-template-wrap{max-width:1240px;margin:auto;padding:0 24px}
.cw-template-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:22px}
.cw-template-heading h2{font-family:'Plus Jakarta Sans',sans-serif;color:#0e2247;font-size:clamp(27px,3.5vw,43px);font-weight:800;letter-spacing:-.045em;line-height:1.13;margin:0 0 8px}
.cw-template-heading p{color:#435977;font-size:14px;line-height:1.6;max-width:650px}
.cw-template-tools{display:flex;gap:12px;align-items:end;margin:0 0 14px;flex-wrap:wrap}
.cw-template-field{display:grid;gap:5px;flex:1;min-width:210px;max-width:370px}
.cw-template-field label{font-size:12px;font-weight:700;color:#1a3a73}
.cw-template-field input,.cw-template-field select{width:100%;font:inherit;font-size:13px;padding:10px 13px;background:#fff;border:1px solid #c8d7ec;border-radius:9px;color:#0e2247;min-height:43px}
.cw-template-count{font-size:13px;font-weight:600;color:#435977;margin-left:auto;padding:7px 0}
.cw-template-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px;align-items:stretch}
.cw-template-card{min-width:0;display:flex;flex-direction:column;border-radius:13px;overflow:hidden;background:#fff;border:1px solid #d5e1f1;box-shadow:0 4px 20px rgba(14,34,71,.045)}
.cw-template-card[hidden]{display:none!important}
.cw-template-preview{position:relative;display:block;background:#eaf0f8;aspect-ratio:16/10;overflow:hidden}
.cw-template-preview img{width:100%;height:100%;object-fit:cover;object-position:center top;display:block}
.cw-template-preview:hover .cw-template-zoom{background:#1a3a73}
.cw-template-zoom{position:absolute;right:8px;bottom:8px;background:rgba(14,34,71,.9);color:white;border-radius:7px;padding:6px 9px;font-size:11px;font-weight:700}
.cw-template-content{padding:14px;display:flex;flex-direction:column;flex:1;gap:7px}
.cw-template-meta{font-size:10px;font-weight:750;color:#856018;text-transform:uppercase;letter-spacing:.04em;line-height:1.35}
.cw-template-content h3{font-family:'Plus Jakarta Sans',sans-serif;font-size:19px;font-weight:800;color:#0e2247;line-height:1.2;margin:0}
.cw-template-desc{font-size:12px;line-height:1.5;color:#435977;margin-bottom:4px}
.cw-template-credit{font-size:10px;color:#52647d;margin-top:auto}
.cw-template-credit a{text-decoration:underline;text-underline-offset:2px}
.cw-template-choose{display:flex;align-items:center;justify-content:space-between;gap:8px;background:#1a3a73;color:#fff;border-radius:8px;padding:10px 12px;font-size:12px;font-weight:750;min-height:42px;text-decoration:none}
.cw-template-choose:hover{background:#0e2247}
.cw-template-empty,.cw-template-foot{font-size:12px;line-height:1.6;color:#435977;margin-top:14px}
.cw-template-more{display:flex;justify-content:center;margin-top:18px}
.cw-template-more button{border:1px solid #a9bddb;border-radius:10px;color:#1a3a73;background:#fff;padding:11px 22px;font-size:13px;font-weight:750}
.cw-template-more button:hover{background:#e9f0fc}
.cw-template-more button[hidden],.cw-template-empty[hidden]{display:none!important}
@media(max-width:1024px){.cw-template-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:720px){.cw-template-wrap{padding:0 16px}.cw-template-heading{display:block}.cw-template-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.cw-template-content{padding:12px}.cw-template-field{min-width:140px;max-width:none}.cw-template-count{margin-left:0;width:100%;padding:0}.cw-template-meta{font-size:9px}.cw-template-content h3{font-size:16px}.cw-template-zoom{font-size:10px;padding:5px 7px}}
@media(max-width:390px){.cw-template-grid{grid-template-columns:1fr}.cw-template-field{min-width:100%}}
@media(prefers-reduced-motion:reduce){.cw-template-preview img{transition:none}}
</style>
</head>
<body class="bg-crown-ice text-crown-deep antialiased selection:bg-crown-navy selection:text-white overflow-x-hidden">

    <!-- ===================================================================== -->
    <!-- 1. TOP NAVIGATION BAR (LIGHT NAVY & WHITE)                            -->
    <!-- ===================================================================== -->
    <header class="cw-web-header">
        <div class="cw-web-header-inner">
            <a href="#" class="cw-web-brand" aria-label="Crownstun Website Solutions home">
                <img src="/assets/crownstun-official-horizontal.webp" alt="Crownstun Strategy Group" width="180" height="36" fetchpriority="high">
                <span class="cw-web-brand-name">Website<br>Solutions</span>
            </a>
            <nav class="cw-web-nav" aria-label="Main navigation">
                <a href="#offer">Exclusive Offer</a>
                <a href="#templates">Templates</a>
                <a href="#package">Website Packages</a>
                <a href="#recent-projects">Recent Projects</a>
                <a href="https://cv.crownstun.com/">CV Mate</a>
            </nav>
            <div class="cw-web-actions" aria-label="Booking and secure login">
                <a class="cw-web-button cw-web-outline" href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>"><?= $publicBooking?"Book Online":"Start Booking" ?></a>
                <a class="cw-web-button" id="crownstun-header-login" href="/admin.php" aria-label="Administrator login and customer orders"><?= !empty($_SESSION['admin']) && time() - ($_SESSION['admin_at'] ?? 0) <= 3600 ? 'Dashboard' : 'Login' ?></a>
            </div>
        </div>
    </header>

    <!-- ===================================================================== -->
    <!-- 2. HERO SECTION (CRISP LIGHT NAVY & ICE-BLUE LUXURY)                  -->
    <!-- ===================================================================== -->
    <section id="offer" class="premium-hero">
 <div class="premium-hero-inner">
  <div class="premium-intro">
   <h1>Website design for MSMEs in Kerala.<br><em>Your digital future.</em></h1>
   <p class="premium-lead" style="font-weight:700; margin-bottom:0;">We build your website.</p>
   <p class="premium-lead">Make your first impression count. We design professional websites that showcase your products, services and brand.</p>
   <div class="premium-price">
    <div><span><?= $offer["open"]?"Year-end offer · from":"Contact us for current pricing" ?></span><?php if($offer["open"]):?><div><del>₹9,999</del> <strong>₹4,999</strong></div><small>Basic · single page · up to 10 products</small><?php endif;?></div>
    <?php if($offer["open"]):?><div class="premium-advance"><span>Start with</span><strong>₹2,500</strong><small>advance · balance before launch</small></div><?php endif;?>
   </div>
   <div class="premium-actions"><a class="premium-primary" href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>"><?= $publicBooking?"Book your website":($offer["open"]?"Start booking":"Contact Crownstun") ?> <span aria-hidden="true">→</span></a><a class="premium-secondary" href="#recent-projects">Explore our work <span aria-hidden="true">↗</span></a></div>
   <div class="premium-benefits"><span>✓ First-year hosting</span><span>✓ Eligible first-year domain</span><span>✓ Mobile-friendly design</span></div>
   <p class="premium-terms"><?php if($offer["open"]):?>Until 31 Dec 2026 or 50 confirmed MSME bookings across all packages, whichever comes first. <?php if($offer["known"]):?><strong><?=h($offer["remaining"])?> of 50 offer slots available.</strong><?php else:?>Contact us to confirm availability.<?php endif;?><?php else:?>The year-end offer is closed or unavailable. Request a current quotation.<?php endif;?> <a href="booking-terms.php">Terms apply.</a></p>
  </div>
  <div class="showcase-stage" id="heroShowcase" aria-label="Selected project design previews">
   <div class="stage-orbit" aria-hidden="true"></div>
   <p class="premium-eyebrow" style="position:relative;margin:0 0 10px;"><span aria-hidden="true" style="flex-shrink:0;"></span> WEBSITE DESIGN FOR MSMEs &amp; ORGANISATIONS</p>
   <div class="stage-label"><span></span> SELECTED PROJECTS</div>
   <div class="stage-stack">
    <?php foreach($publicProjects as $i=>$p):?><div class="showcase-slide<?= $i===0?' is-active':'' ?>" data-slide="<?=$i?>" <?= $i===0?'':'aria-hidden="true"' ?>>
     <div class="device-desktop"><div class="browser-chrome"><span>● ● ●</span><span><?=h(parse_url($p['url'],PHP_URL_HOST))?></span><span>↗</span></div><?php crown_preview($p);?></div>
     <div class="device-phone"><div class="phone-notch"></div><?php crown_preview($p,true);?></div>
    </div><?php endforeach;?>
   </div>
   <div class="stage-controls"><div><strong id="showcaseName"><?=h($publicProjects[0]['name'])?></strong><small id="showcaseCategory"><?=h($publicProjects[0]['category'])?></small></div><div class="stage-buttons"><button type="button" id="showcasePrev" aria-label="Previous project">‹</button><button type="button" id="showcasePause" aria-label="Pause project animation">Ⅱ</button><button type="button" id="showcaseNext" aria-label="Next project">›</button></div></div>
   <div class="stage-dots"><?php foreach($publicProjects as $i=>$p):?><button type="button" data-project-index="<?=$i?>" aria-label="<?=h('Show '.$p['name'])?>" aria-pressed="<?= $i===0?'true':'false' ?>" data-name="<?=h($p['name'])?>" data-category="<?=h($p['category'])?>"></button><?php endforeach;?></div>
   <p class="stage-caption">Project-inspired device previews · explore the live websites below.</p>
  </div>
 </div>
</section>
<section id="templates" aria-labelledby="cw-template-title">
 <div class="cw-template-wrap">
  <div class="cw-template-heading">
   <div><h2 id="cw-template-title">Find your website design.</h2>
   <p>Browse 20 professionally designed templates across eight industries. Choose a design, select your website package and book with the applicable advance.</p></div>
   <?php if($offer["open"]):?><a href="#package" class="cw-web-button cw-web-outline">Compare packages <span aria-hidden="true">→</span></a><?php endif;?>
  </div>
  <div class="cw-template-tools" aria-label="Filter website templates">
   <div class="cw-template-field"><label for="cwTemplateCategory">Industry</label><select id="cwTemplateCategory"><option value="">All industries</option><?php foreach($templateCategories as $cat):?><option value="<?=h($cat)?>"><?=h($cat)?></option><?php endforeach;?></select></div>
   <div class="cw-template-field"><label for="cwTemplateSearch">Search designs</label><input type="search" id="cwTemplateSearch" placeholder="Search by name or industry" autocomplete="off"></div>
   <p id="cwTemplateCount" class="cw-template-count" role="status" aria-live="polite">20 designs</p>
  </div>
  <div class="cw-template-grid" id="cwTemplateGrid">
   <?php foreach($templateCatalogue as $t):?>
   <article class="cw-template-card" data-template-id="<?=h($t['id'])?>" data-template-category="<?=h($t['category'])?>">
    <a class="cw-template-preview" href="/<?=h($t['path'])?>?v=hd1" target="_blank" rel="noopener noreferrer" aria-label="<?=h('View high-resolution '.$t['name'].' preview (opens in a new tab)')?>">
     <img src="/<?=h($t['path'])?>?v=hd1" alt="<?=h($t['name'].' desktop website template preview')?>" width="<?= (int)$t['width'] ?>" height="<?= (int)$t['height'] ?>" loading="lazy" decoding="async"><span class="cw-template-zoom" aria-hidden="true">View HD ↗</span>
    </a>
    <div class="cw-template-content">
     <div class="cw-template-meta"><?=h($t['category'])?></div>
     <h3><?=h($t['name'])?></h3>
     <p class="cw-template-desc"><?=h($t['description'])?></p>
     <p class="cw-template-credit"><?=h($t['id'])?> · <a href="<?=h($t['source'])?>" target="_blank" rel="noopener noreferrer"><?=h($t['publisher'])?></a></p>
     <a class="cw-template-choose" data-choose-template="<?=h($t['id'])?>" href="<?= $offer['open']?'#order-builder':'https://wa.me/919072075455?text='.rawurlencode('Hello Crownstun, I am interested in website design '.$t['id'].' — '.$t['name'].'. Please confirm the current package and advance.') ?>"><?= $offer['open']?'Choose design':'Enquire about design' ?> <span aria-hidden="true">→</span></a>
    </div>
   </article>
   <?php endforeach;?>
  </div>
  <p id="cwTemplateEmpty" class="cw-template-empty" hidden>No designs match your search. Try another industry or keyword.</p>
  <div class="cw-template-more"><button type="button" id="cwTemplateMore" hidden>Show all 20 designs</button></div>
  <p class="cw-template-foot">Desktop screenshots of publisher demos; the free edition may differ. Crownstun charges for website design, setup and customisation, not the free theme itself. E-commerce checkout, booking systems, donations, advanced animation and other custom features require a separate quotation. Themes and third-party assets remain subject to their applicable licences.</p>
 </div>
</section>
<div class="premium-trust"><span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Secure PayU payments</span><span><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> Verified payment receipts</span><span><i class="fa-solid fa-check-double" aria-hidden="true"></i> Preview approval before final payment</span></div>
<section id="recent-projects" class="premium-projects">
 <div class="premium-container">
  <div class="project-heading"><div><p class="premium-section-kicker">SELECTED WORK</p><h2>Real brands. <em>Distinct digital experiences.</em></h2><p>Explore Crownstun's work across food, wellness, retail and education.</p></div><div class="runway-buttons"><button id="projectPrev" type="button" aria-label="Scroll projects left">‹</button><button id="projectNext" type="button" aria-label="Scroll projects right">›</button></div></div>
  <div class="project-runway" id="projectRunway" tabindex="0" aria-label="Selected projects, scroll horizontally">
   <?php foreach($publicProjects as $p):?><a class="project-card" href="<?=h($p['url'])?>" target="_blank" rel="noopener noreferrer" aria-label="<?=h('Visit '.$p['name'].' website (opens in a new tab)')?>">
    <div class="project-thumb"><div class="thumb-browser"><span>● ● ●</span><span><?=h(parse_url($p['url'],PHP_URL_HOST))?></span></div><?php crown_preview($p);?></div>
    <div class="project-details"><div><small><?=h($p['category'])?></small><h3><?=h($p['name'])?></h3><p><?=h($p['description'])?></p></div><span class="project-arrow" aria-hidden="true">↗</span></div>
   </a><?php endforeach;?>
  </div>
  <p class="project-note">Illustrative previews use project branding and selected assets; visit each live site to see its actual design. Advanced animation, video, custom portals and bespoke features require separate assessment and quotation.</p>
  <a class="project-compare" href="#package">Compare our website packages <span aria-hidden="true">→</span></a>
 </div>
</section>


    <!-- ===================================================================== -->
    <!-- 3. PACKAGE INCLUDES GRID (ALL 10 FEATURES ON WHITE & ICE-BLUE CARDS)  -->
    <!-- ===================================================================== -->
    <section id="package" class="py-9 sm:py-12 bg-white relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Header -->
            <div class="text-center max-w-3xl mx-auto mb-6">
                <span class="text-xs font-bold tracking-[0.25em] text-crown-goldDark uppercase">Everything You Need To Launch</span>
                <h2 class="mt-2 font-display font-extrabold text-3xl sm:text-4xl md:text-5xl text-crown-deep">
                    Choose Your <span class="text-crown-lightNavy">Website Package</span>
                </h2>
                <p class="mt-4 text-crown-slate text-sm sm:text-base">
                    Choose according to your product catalogue size. Organisations without products can start with Basic and request additional features as needed.
                </p>
            </div>

            <nav aria-label="Digital solution categories" class="flex flex-wrap justify-center gap-3 mb-6"><a class="pricing-button" href="#business-packages">Business Websites</a><a class="pricing-button" href="/ecommerce">E-commerce Platforms</a><a class="pricing-button" href="/crm">CRM &amp; Web Applications</a></nav><div id="business-packages" class="pricing-grid mb-8" aria-label="Website package comparison">
                <?php foreach(crown_packages() as $key=>$plan):?>
                <article class="pricing-card <?= $key==='professional'?'pricing-featured':'' ?>">
                    <div class="pricing-kicker"><?= $key==='professional'?'Best value':'Website package' ?></div>
                    <h3 class="pricing-name"><?=h($plan['label'])?></h3>
                    <div class="pricing-price-row"><div class="pricing-amount">₹<?=h(number_format($offer["open"]?$plan["price"]:$plan["regular_price"]))?></div><?php if($offer["open"]):?><del class="pricing-original" aria-label="Regular price">₹<?=h(number_format($plan['regular_price']))?></del><?php endif;?></div>
                    <?php if($offer["open"]):?><p class="pricing-savings">Offer price · Save ₹<?=h(number_format($plan['regular_price']-$plan['price']))?></p>
                    <p class="pricing-validity">Until 31 Dec 2026 · First 50 MSMEs across all packages.</p><?php else:?><p class="pricing-validity">Regular price · Enquire for availability</p><?php endif;?>
                    <p class="pricing-desc"><?=h($plan['description'])?></p>
                    <ul class="pricing-features">
                        <li><?=h($plan['scope'])?></li>
                        <li>Up to <?=h($plan['limit'])?> products</li>
                        <li>Responsive website design</li>
                        <li>Eligible domain · first year</li>
                        <li><?=in_array($key,['professional','premium'],true)?'Advanced SEO setup':'Basic SEO setup'?></li>
                        <li><?= $key==='basic'?'WhatsApp integration':'Custom enquiry forms' ?></li>
                    </ul>
                    <?php if($offer["open"]):?><div class="pricing-payment"><span>Booking advance</span><strong>₹<?=h(number_format(crown_package_advance($plan['price'])))?></strong><small>Balance ₹<?=h(number_format($plan['price']-crown_package_advance($plan['price'])))?> after preview approval</small></div><?php endif;?>
                    <a href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>" data-package="<?=h($key)?>" class="package-select pricing-button"><?= $offer["open"]?"Book at ₹".h(number_format(crown_package_advance($plan["price"]))):"Contact us" ?> <span aria-hidden="true">→</span></a>
                </article>
                <?php endforeach;?>
            </div>
            <p class="text-center text-xs text-crown-slate mb-8">All package prices include standard first-year hosting, an eligible first-year domain and applicable GST, if any. Crownstun absorbs payment gateway charges. Annual renewals and custom extras are quoted separately and require approval.</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-8 text-center text-sm"><div class="rounded-xl bg-crown-ice p-4"><strong class="block text-crown-navy">50% advance</strong><span class="text-xs">Only the initial payment to start</span></div><div class="rounded-xl bg-crown-ice p-4"><strong class="block text-crown-navy">Preview before final payment</strong><span class="text-xs">Review your website before launch</span></div><div class="rounded-xl bg-crown-ice p-4"><a href="#recent-projects" class="font-bold text-crown-navy underline">Explore our real work</a><span class="block text-xs">Visit completed project websites</span></div></div>
        </div>
    </section>

    <section id="ecommerce" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-9"><h2 class="font-display font-extrabold text-3xl text-crown-deep mb-3">E-commerce Development in Kerala</h2><p class="text-sm text-crown-slate mb-6">Starting prices for scoped projects. Final features, taxes, hosting, storage, third-party fees and maintenance are confirmed in your written proposal. 50% advance after scope approval; balance after approved preview, before launch.</p><div class="pricing-grid home-advanced-grid"><article class="pricing-card "><div class="pricing-kicker">E-commerce solution</div><h3 class="pricing-name">Starter</h3><p class="text-xs text-crown-slate">Starting from</p><div class="pricing-amount">₹24,999</div><p class="pricing-desc">Launch your online store.</p><ul class="pricing-features"><li>Up to 50 products</li><li>Shopping cart and checkout</li><li>Online payment integration</li><li>Order management</li><li>Basic inventory management</li></ul><div class="pricing-payment"><span>50% advance after scope approval</span><small>Balance after preview approval, before launch</small></div><a class="pricing-button" href="https://wa.me/919072075455?text=Hello%20Crownstun%2C%20I%20would%20like%20a%20custom%20proposal%20for%20E-commerce%20Starter.">Request a Custom Proposal <span aria-hidden="true">→</span></a></article><article class="pricing-card pricing-featured"><div class="pricing-kicker">Growth package</div><h3 class="pricing-name">Professional</h3><p class="text-xs text-crown-slate">Starting from</p><div class="pricing-amount">₹49,999</div><p class="pricing-desc">Grow your online business.</p><ul class="pricing-features"><li>Up to 200 products</li><li>Starter features</li><li>Customer accounts and coupons</li><li>Advanced inventory</li><li>Shipping integration</li><li>Sales dashboard</li></ul><div class="pricing-payment"><span>50% advance after scope approval</span><small>Balance after preview approval, before launch</small></div><a class="pricing-button" href="https://wa.me/919072075455?text=Hello%20Crownstun%2C%20I%20would%20like%20a%20custom%20proposal%20for%20E-commerce%20Professional.">Request a Custom Proposal <span aria-hidden="true">→</span></a></article><article class="pricing-card "><div class="pricing-kicker">E-commerce solution</div><h3 class="pricing-name">Enterprise</h3><p class="text-xs text-crown-slate">Starting from</p><div class="pricing-amount">₹99,999</div><p class="pricing-desc">Build for complex operations.</p><ul class="pricing-features"><li>Custom product capacity</li><li>Advanced order management</li><li>Multi-user administration</li><li>Advanced analytics</li><li>Custom integrations</li><li>Scalable architecture</li></ul><div class="pricing-payment"><span>50% advance after scope approval</span><small>Balance after preview approval, before launch</small></div><a class="pricing-button" href="https://wa.me/919072075455?text=Hello%20Crownstun%2C%20I%20would%20like%20a%20custom%20proposal%20for%20E-commerce%20Enterprise.">Request a Custom Proposal <span aria-hidden="true">→</span></a></article></div></section>
<section id="crm" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-9"><h2 class="font-display font-extrabold text-3xl text-crown-deep mb-3">CRM &amp; Custom Web Application Development</h2><p class="text-sm text-crown-slate mb-6">Starting prices for scoped projects. Final features, taxes, hosting, storage, third-party fees and maintenance are confirmed in your written proposal. 50% advance after scope approval; balance after approved preview, before launch.</p><div class="pricing-grid home-advanced-grid"><article class="pricing-card "><div class="pricing-kicker">CRM solution</div><h3 class="pricing-name">Starter</h3><p class="text-xs text-crown-slate">Starting from</p><div class="pricing-amount">₹29,999</div><p class="pricing-desc">Organise your customer relationships.</p><ul class="pricing-features"><li>Customer database</li><li>Lead management</li><li>Enquiry tracking</li><li>Follow-up reminders</li><li>Admin dashboard</li></ul><div class="pricing-payment"><span>50% advance after scope approval</span><small>Balance after preview approval, before launch</small></div><a class="pricing-button" href="https://wa.me/919072075455?text=Hello%20Crownstun%2C%20I%20would%20like%20a%20custom%20proposal%20for%20CRM%20Starter.">Request a Custom Proposal <span aria-hidden="true">→</span></a></article><article class="pricing-card pricing-featured"><div class="pricing-kicker">Growth package</div><h3 class="pricing-name">Professional</h3><p class="text-xs text-crown-slate">Starting from</p><div class="pricing-amount">₹59,999</div><p class="pricing-desc">Connect your team and sales process.</p><ul class="pricing-features"><li>Starter features</li><li>Role-based staff access</li><li>Sales pipeline</li><li>Quotation and invoice management</li><li>Email integration</li><li>Performance reports</li></ul><div class="pricing-payment"><span>50% advance after scope approval</span><small>Balance after preview approval, before launch</small></div><a class="pricing-button" href="https://wa.me/919072075455?text=Hello%20Crownstun%2C%20I%20would%20like%20a%20custom%20proposal%20for%20CRM%20Professional.">Request a Custom Proposal <span aria-hidden="true">→</span></a></article><article class="pricing-card "><div class="pricing-kicker">CRM solution</div><h3 class="pricing-name">Enterprise</h3><p class="text-xs text-crown-slate">Starting from</p><div class="pricing-amount">₹1,49,999</div><p class="pricing-desc">Tailor the platform to your organisation.</p><ul class="pricing-features"><li>Custom business workflows</li><li>Multiple departments</li><li>Customer and staff portals</li><li>Advanced reporting</li><li>API integrations</li><li>Custom automation</li><li>Role-based security</li></ul><div class="pricing-payment"><span>50% advance after scope approval</span><small>Balance after preview approval, before launch</small></div><a class="pricing-button" href="https://wa.me/919072075455?text=Hello%20Crownstun%2C%20I%20would%20like%20a%20custom%20proposal%20for%20CRM%20Enterprise.">Request a Custom Proposal <span aria-hidden="true">→</span></a></article></div></section>
<!-- ===================================================================== -->
    <!-- 4. INTERACTIVE ORDER & DOMAIN CHECKER (WHATSAPP ORDER BUILDER)        -->
    <!-- ===================================================================== -->
    


<?php if(!$offer["open"]):?><div class="max-w-4xl mx-auto px-4 py-8 text-center"><h2 class="font-bold text-xl">Enquire for current pricing</h2><p class="mt-2 text-sm">The discounted booking offer is closed or unavailable. Contact Crownstun for a fresh quotation.</p><a class="inline-block mt-4 rounded-xl bg-crown-navy text-white px-6 py-3" href="https://wa.me/919072075455">Enquire on WhatsApp</a></div><?php endif;?>
<section class="premium-journey"><div class="premium-container"><p class="premium-section-kicker">SIMPLE, TRANSPARENT PROCESS</p><h2>From idea to <em>launch.</em></h2><div class="journey-grid"><?php foreach([['01','Choose','Select your package.'],['02','Book','Pay the agreed advance.'],['03','Develop','Share your brand and content.'],['04','Approve','Review your website preview.'],['05','Launch','Pay the balance before launch.']] as $step):?><article class="journey-step"><span><?=h($step[0])?></span><h3><?=h($step[1])?></h3><p><?=h($step[2])?></p></article><?php endforeach;?></div></div></section>
<section id="order-builder" <?= !$offer["open"]?"hidden style=\"display:none\"":"" ?> class="py-9 sm:py-12 bg-crown-ice relative border-t border-crown-iceBorder">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Heading -->
            <div class="text-center max-w-3xl mx-auto mb-6">
                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-crown-iceSoft border border-crown-iceBorder text-crown-navy text-xs font-bold uppercase tracking-widest">
                    <i class="fa-solid fa-calendar-check text-crown-navy"></i> Website Booking
                </span>
                <h2 class="mt-3 font-display font-extrabold text-3xl sm:text-4xl md:text-5xl text-crown-deep">
                    Complete Your <span class="text-crown-lightNavy">Website Booking</span>
                </h2>
                <p class="mt-3 text-crown-slate text-sm sm:text-base">
                    Select a package and provide four contact details. <?= $publicBooking?"Continue to secure PayU checkout.":"Start your booking today. Our team will arrange your secure advance-payment link." ?> Your website booking is confirmed only after payment verification.
                </p>
            </div>

            <!-- 2-Column Interactive Builder & Live Order Summary -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Left: Crisp White Order Customization Form (7 cols) -->
                <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 border border-crown-iceBorder shadow-navy-card">
                    <form id="whatsappOrderForm" class="space-y-5" novalidate>
                        <!-- Validation Alert Box (Inline, No browser alert()) -->
                        <div id="formAlert" class="hidden rounded-2xl p-4 bg-rose-50 border border-rose-300 text-rose-800 text-sm flex items-start gap-3">
                            <i class="fa-solid fa-circle-exclamation text-rose-600 mt-0.5"></i>
                            <span id="formAlertText">Please fill in the required fields.</span>
                        </div>

                        <div class="rounded-2xl border border-crown-iceBorder bg-crown-ice p-4 space-y-3">
                                                        <label for="templateChoice" class="block text-xs font-bold uppercase tracking-wider text-crown-navy">Preferred website design</label>
                            <select id="templateChoice" class="w-full p-3 rounded-xl bg-white border border-crown-iceBorder text-sm" aria-describedby="templateChoiceHelp"><option value="">Choose later / custom reference</option><?php foreach($templateCatalogue as $t):?><option value="<?=h($t['id'])?>"><?=h($t['id'].' · '.$t['name'].' · '.$t['publisher'])?></option><?php endforeach;?></select>
                            <p id="templateChoiceHelp" class="text-xs text-crown-slate">Your chosen design is recorded with the booking. The selected package determines the advance and included scope. <a class="underline" href="#templates">Browse designs</a>.</p>
                            <label for="packageChoice" class="block text-xs font-bold uppercase tracking-wider text-crown-navy">Website package</label>
                            <select id="packageChoice" class="w-full p-3 rounded-xl bg-white border border-crown-iceBorder text-sm">
                                <?php foreach(crown_packages() as $key=>$plan):?><option value="<?=h($key)?>"><?=h($plan['label'].' · ₹'.number_format($plan['price']).' · Up to '.$plan['limit'].' products')?></option><?php endforeach;?>
                            </select>
                            <input id="productCount" type="hidden" value="0">
                            <p id="packageLimit" class="text-xs text-crown-slate">Basic allows up to 10 catalogue products.</p><div class="grid grid-cols-3 gap-2 rounded-xl bg-white border border-crown-iceBorder p-3 text-center" aria-live="polite"><div><span class="block text-[10px] text-crown-slate">Package total</span><strong id="quickTotal" class="text-sm">₹4,999</strong></div><div><span class="block text-[10px] text-crown-slate">Advance</span><strong id="quickAdvance" class="text-sm text-crown-navy">₹2,500</strong></div><div><span class="block text-[10px] text-crown-slate">After preview</span><strong id="quickBalance" class="text-sm">₹2,499</strong></div></div>
                            <details class="rounded-xl border border-crown-iceBorder bg-white p-3"><summary class="cursor-pointer font-semibold text-sm text-crown-navy">Need custom extras? (optional)</summary><div class="mt-3 space-y-3"><label class="flex gap-2 text-sm"><input type="checkbox" id="requestVideo"> Video upgrade (custom quote)</label>
                            <label class="flex gap-2 text-sm"><input type="checkbox" id="requestAnimation"> Animation upgrade (custom quote)</label>
                            <label class="flex gap-2 text-sm"><input type="checkbox" id="requestCustom"> Other custom requirements / additional pages</label>
                            <div id="storageRequest" class="hidden">
                                <label for="storageMB" class="block text-xs font-bold text-crown-navy">Estimated additional media storage (MB, optional)</label>
                                <input id="storageMB" type="number" min="0.01" max="9999999" step=".01" class="w-full mt-2 p-3 rounded-xl border border-crown-iceBorder bg-white text-sm">
                                <p class="text-xs mt-2 text-crown-slate">Final custom storage charges are based on measured consumption and agreed rates.</p>
                            </div></div></details>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <!-- Full Name / Owner Name -->
                            <div>
                                <label for="ownerName" class="block text-xs font-bold uppercase tracking-wider text-crown-navy mb-2">
                                    Full Name / Owner Name <span class="text-crown-goldDark">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-crown-slate/70">
                                        <i class="fa-solid fa-user text-sm"></i>
                                    </span>
                                    <input
                                        type="text"
                                        id="ownerName" autocomplete="name" maxlength="120"
                                        required
                                        placeholder="e.g. Rahul Menon"
                                        class="w-full pl-10 pr-4 py-3 rounded-xl bg-crown-ice border border-crown-iceBorder focus:border-crown-lightNavy focus:ring-2 focus:ring-crown-lightNavy/20 text-crown-deep placeholder-slate-400 text-sm outline-none transition"
                                    >
                                </div>
                            </div>

                            <!-- Business / Brand Name -->
                            <div>
                                <label for="businessName" class="block text-xs font-bold uppercase tracking-wider text-crown-navy mb-2">
                                    Business / Brand Name <span class="text-crown-goldDark">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-crown-slate/70">
                                        <i class="fa-solid fa-building text-sm"></i>
                                    </span>
                                    <input
                                        type="text"
                                        id="businessName" autocomplete="organization" maxlength="160"
                                        required
                                        placeholder="e.g. Malabar Spice Co."
                                        class="w-full pl-10 pr-4 py-3 rounded-xl bg-crown-ice border border-crown-iceBorder focus:border-crown-lightNavy focus:ring-2 focus:ring-crown-lightNavy/20 text-crown-deep placeholder-slate-400 text-sm outline-none transition"
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
<label class="block text-xs font-bold uppercase text-crown-navy">WhatsApp / Mobile *<input id="customerPhone" type="tel" autocomplete="tel" required maxlength="24" placeholder="+91 98765 43210" class="mt-2 w-full p-3 rounded-xl bg-crown-ice border border-crown-iceBorder text-sm normal-case"></label>
<label class="block text-xs font-bold uppercase text-crown-navy">Email *<input id="customerEmail" type="email" autocomplete="email" required maxlength="254" placeholder="you@example.com" class="mt-2 w-full p-3 rounded-xl bg-crown-ice border border-crown-iceBorder text-sm normal-case"></label>
</div><details class="rounded-xl border border-crown-iceBorder p-4 space-y-4"><summary class="cursor-pointer font-semibold text-sm text-crown-navy">Optional project details — can be provided after booking</summary><label class="block text-sm font-medium text-crown-navy">Business location (optional)<input id="customerLocation" maxlength="160" placeholder="City / district" class="mt-2 w-full p-3 rounded-xl bg-crown-ice border border-crown-iceBorder"></label>
<!-- Business Category Dropdown -->
                        <div>
                            <label for="businessCategory" class="block text-xs font-bold uppercase tracking-wider text-crown-navy mb-2">
                                Business Category
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-crown-slate/70">
                                    <i class="fa-solid fa-layer-group text-sm"></i>
                                </span>
                                <select
                                    id="businessCategory"
                                    class="w-full pl-10 pr-10 py-3 rounded-xl bg-crown-ice border border-crown-iceBorder focus:border-crown-lightNavy focus:ring-2 focus:ring-crown-lightNavy/20 text-crown-deep text-sm font-medium outline-none transition appearance-none"
                                >
                                    <option value="Retail / Shop">Retail / Shop</option>
                                    <option value="Startup / Tech">Startup / Tech</option>
                                    <option value="Service / Consultant">Service / Consultant</option>
                                    <option value="Food / Cafe">Food / Cafe</option>
                                    <option value="Healthcare / Clinic">Healthcare / Clinic</option>
                                    <option value="Other" selected>Other / To be discussed</option>
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-0 pr-3.5 flex items-center text-crown-slate">
                                    <i class="fa-solid fa-chevron-down text-xs"></i>
                                </span>
                            </div>
                        </div>

                        <!-- Preferred Domain Name + Interactive Format Preview -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="preferredDomain" class="block text-xs font-bold uppercase tracking-wider text-crown-navy">
                                    Preferred Free Domain Name
                                </label>
                                <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                    <i class="fa-solid fa-tag mr-1"></i>Standard domain · 1st year FREE
                                </span>
                            </div>
                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <div class="relative flex-1">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-crown-lightNavy font-bold text-xs">
                                        www.
                                    </span>
                                    <input
                                        type="text"
                                        id="preferredDomain" maxlength="100" aria-describedby="domainOfferNotice"
                                        placeholder="yourbusiness.com or .in"
                                        class="w-full pl-14 pr-4 py-3 rounded-xl bg-crown-ice border border-crown-iceBorder focus:border-crown-lightNavy focus:ring-2 focus:ring-crown-lightNavy/20 text-crown-deep placeholder-slate-400 text-sm outline-none transition"
                                    >
                                </div>
                                <button
                                    type="button"
                                    id="checkDomainBtn"
                                    class="px-4 py-3 rounded-xl bg-crown-iceSoft hover:bg-crown-lightNavy text-crown-navy hover:text-white border border-crown-iceBorder font-bold text-xs sm:text-sm whitespace-nowrap transition flex items-center justify-center gap-2"
                                >
                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                    <span>Check Availability</span>
                                </button>
                            </div>

                            <!-- Live Domain Format Preview Box -->
                            <div id="domainPreviewBox" class="mt-2.5 rounded-xl px-3.5 py-2.5 bg-crown-ice border border-crown-iceBorder text-xs flex flex-wrap items-center justify-between gap-2">
                                <span class="text-crown-slate">
                                    Preview: <strong id="domainPreviewUrl" class="text-crown-deep font-mono">www.yourbusiness.com</strong>
                                </span>
                                <span id="domainStatusBadge" role="status" aria-live="polite" class="inline-flex items-center gap-1 text-crown-slate font-medium">
                                    <i class="fa-regular fa-circle-dot text-[10px] text-crown-lightNavy"></i> Optional availability check
                                </span>
                            </div>
                            <div id="domainSuggestions" class="mt-3 hidden" aria-live="polite"></div>
                            <p id="domainOfferNotice" class="mt-2.5 text-xs leading-relaxed text-crown-slate"><i class="fa-solid fa-circle-info text-crown-lightNavy mr-1" aria-hidden="true"></i>Domain registration is subject to availability. Premium domain charges may apply and will be confirmed before registration. Standard domains within the offer budget are eligible for selection. Checking availability is optional. You may submit your preferred domain without checking, or leave it blank for a suggestion.</p>
                        </div>

                        <!-- Optional Add-ons / Notes -->
                        <div>
                            <label for="orderNotes" class="block text-xs font-bold uppercase tracking-wider text-crown-navy mb-2">
                                Optional Add-ons / Brand Notes
                            </label>
                            <!-- Quick Clickable Add-on Chips -->
                            <div class="flex flex-wrap gap-2 mb-2.5">
                                <button type="button" data-addon="Logo Design Needed" class="addon-chip px-3 py-1.5 rounded-lg bg-crown-ice hover:bg-crown-iceSoft border border-crown-iceBorder text-xs font-semibold text-crown-navy transition">
                                    + Logo Design Needed
                                </button>
                                <button type="button" data-addon="Extra Pages Required" class="addon-chip px-3 py-1.5 rounded-lg bg-crown-ice hover:bg-crown-iceSoft border border-crown-iceBorder text-xs font-semibold text-crown-navy transition">
                                    + Extra Pages
                                </button>
                                <button type="button" data-addon="Specific Brand Colours" class="addon-chip px-3 py-1.5 rounded-lg bg-crown-ice hover:bg-crown-iceSoft border border-crown-iceBorder text-xs font-semibold text-crown-navy transition">
                                    + Custom Brand Colours
                                </button>
                            </div>
                            <textarea
                                id="orderNotes" maxlength="1900"
                                rows="3"
                                placeholder="Tell us about your brand colours, reference links, or any special requests..."
                                class="w-full px-4 py-3 rounded-xl bg-crown-ice border border-crown-iceBorder focus:border-crown-lightNavy focus:ring-2 focus:ring-crown-lightNavy/20 text-crown-deep placeholder-slate-400 text-sm outline-none transition"
                            ></textarea>
                        </div>
                    </details>
<?php if($publicBooking):?><div class="rounded-xl p-4 border border-crown-iceBorder text-sm"><strong id="onlineBookingAmounts">Book online: ₹2,500 advance · ₹2,499 balance</strong><p class="mt-2">First-year standard hosting and eligible domain included. Applicable GST included; no gateway surcharge. Annual renewals and custom extras are quoted separately. Custom media or other extras require an enquiry. Domain purchase is subject to availability and confirmation; premium charges require approval. Refund and cancellation terms: <a class="underline" href="booking-terms.php" target="_blank" rel="noopener">read booking terms</a>.</p><label class="flex items-start gap-3 text-xs text-crown-slate leading-relaxed mt-3"><input id="customerConsent" type="checkbox" required class="mt-1"><span>I agree to the <a href="privacy.php" target="_blank" rel="noopener" class="underline">Privacy Notice</a> and <a href="booking-terms.php" target="_blank" rel="noopener" class="underline">Booking Terms</a>, including refund and cancellation conditions. I consent to Crownstun storing my submitted details and contacting me by phone, email or WhatsApp. If I choose online booking, I authorise the one-time payment through PayU and understand that my booking is confirmed only after successful payment verification. Submitting an enquiry does not constitute a paid order.</span></label><button type="submit" id="payBookingBtn" class="mt-3 w-full py-3 rounded-xl bg-crown-navy text-white font-bold">Book Now · Pay ₹2,500 Advance</button><p id="customBookingNotice" class="hidden text-xs text-crown-slate mt-2">Submit an enquiry for custom scope and storage pricing before paying.</p></div><?php else:?><p class="rounded-xl border border-crown-iceBorder bg-crown-ice p-3 text-sm text-crown-slate">Book now to submit your selected package. Our team will arrange your secure advance-payment link. Direct online checkout is temporarily unavailable.</p><label class="flex items-start gap-3 text-xs text-crown-slate leading-relaxed mt-3"><input id="customerConsent" type="checkbox" required class="mt-1"><span>I agree to the <a href="privacy.php" target="_blank" rel="noopener" class="underline">Privacy Notice</a> and <a href="booking-terms.php" target="_blank" rel="noopener" class="underline">Booking Terms</a>, including refund and cancellation conditions. I consent to Crownstun storing my submitted details and contacting me by phone, email or WhatsApp. If I choose online booking, I authorise the one-time payment through PayU and understand that my booking is confirmed only after successful payment verification. Submitting an enquiry does not constitute a paid order.</span></label><?php endif;?>
<input type="text" id="companyFax" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px" />
                        <button type="submit" id="submitApplicationBtn" class="w-full py-4 px-6 rounded-2xl <?= $publicBooking?'border border-crown-iceBorder bg-white text-crown-navy':'bg-crown-navy text-white' ?> font-display font-semibold text-sm flex items-center justify-center gap-2 transition disabled:opacity-60"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i><span><?= $publicBooking?"Ask a question":"Book Now" ?></span></button>
                        <p class="text-xs text-center text-crown-slate">Your order and offer slot are confirmed only after advance payment is verified.</p>
                        <div id="applicationReceipt" role="status" aria-live="polite" class="hidden rounded-xl p-4 border border-emerald-300 bg-emerald-50 text-sm text-emerald-800"></div>
</form>
                </div>

                <!-- Right: Light Navy Live Order Summary Card & WhatsApp Checkout (5 cols) -->
                <div class="lg:col-span-5 lg:sticky lg:top-24">
                    <div class="rounded-3xl p-[2px] bg-gradient-to-b from-crown-gold via-crown-lightNavy to-crown-navy shadow-navy-card">
                        <div class="rounded-[22px] bg-light-navy-gradient p-6 sm:p-8 text-white">
                            <div class="flex items-center justify-between pb-4 border-b border-white/15">
                                <div>
                                    <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-crown-goldLight">Live Order Summary</span>
                                    <h3 id="summaryPlan" class="font-display font-bold text-xl text-white mt-0.5">Crownstun Basic</h3>
                                </div>
                                <div class="w-10 h-10 rounded-xl bg-white/10 border border-crown-gold/40 flex items-center justify-center text-crown-goldLight">
                                    <i class="fa-solid fa-crown"></i>
                                </div>
                            </div>

                            <!-- Dynamic Client Preview Details -->
                            <div class="py-4 space-y-2.5 text-xs sm:text-sm border-b border-white/15">
                                <div class="flex justify-between gap-4">
                                    <span class="text-blue-200">Client Name:</span>
                                    <span id="summaryOwner" class="text-blue-100 font-medium text-right truncate max-w-[190px]">Not entered yet</span>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <span class="text-blue-200">Business / Brand:</span>
                                    <span id="summaryBusiness" class="text-blue-100 font-medium text-right truncate max-w-[190px]">Not entered yet</span>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <span class="text-blue-200">Category:</span>
                                    <span id="summaryCategory" class="text-white font-semibold text-right">Retail / Shop</span>
                                </div>
                                <div class="flex justify-between gap-4">
                                    <span class="text-blue-200">Requested Domain:</span>
                                    <span id="summaryDomain" class="text-crown-goldLight font-mono text-xs text-right truncate max-w-[190px]">To be finalized</span>
                                </div>
                            </div>

                            <!-- Line Item Pricing -->
                            <div class="py-5 space-y-3 border-b border-white/15 text-sm">
                                <div class="flex items-center justify-between">
                                    <span id="summaryPackageLabel" class="text-blue-50">Basic website package</span>
                                    <span id="summaryPrice" class="font-bold text-white">₹4,999/-</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-blue-50 flex items-center gap-1.5">
                                        1-Year Domain Registration
                                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-emerald-400/20 text-emerald-300 font-bold">100% OFF</span>
                                    </span>
                                    <span class="font-bold text-emerald-300">FREE (₹0)</span>
                                </div>
                                <div class="flex items-center justify-between text-xs text-blue-200">
                                    <span>Catalogue capacity</span><span id="summaryProducts">Up to 10</span>
                                </div>
                            </div>

                            <div class="py-3 space-y-2 text-xs text-blue-100"><div class="flex justify-between"><span>Advance to start</span><strong id="summaryAdvance">₹2,500</strong></div><div class="flex justify-between"><span>Balance after preview</span><strong id="summaryBalance">₹2,499</strong></div><p id="summaryCustom" class="hidden text-crown-goldLight">Custom upgrades and storage charges: quotation required. Amounts below exclude these charges.</p></div>
                            <!-- Total Payable -->
                            <div class="py-5 flex items-baseline justify-between">
                                <div>
                                    <span class="text-sm font-semibold text-blue-100 block">Package total</span>
                                    <span class="text-[11px] text-blue-200">Not the amount due today · extras quoted separately</span>
                                </div>
                                <div class="text-right">
                                    <span id="summaryTotal" class="font-display font-extrabold text-3xl sm:text-4xl text-gold-bright">₹4,999/-</span>
                                </div>
                            </div>

                            <?php if($publicBooking):?><button type="button" id="summaryBook" class="w-full rounded-xl bg-gold-gradient text-crown-deep font-bold py-4 mb-3">Continue to secure booking</button><?php endif;?>
                            

                            <!-- Secondary Fallback: Copy Order Summary -->
                            <button
                                type="button"
                                id="copyOrderBtn"
                                class="mt-3 w-full py-3 px-4 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 transition"
                            >
                                <i id="copyIcon" class="fa-regular fa-copy"></i>
                                <span id="copyBtnText">Copy Order Summary</span>
                            </button>

                            
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


<section id="website-features" class="py-10 sm:py-14 bg-white border-t border-crown-iceBorder"><div class="max-w-7xl mx-auto px-4 sm:px-6"><details class="rounded-2xl border border-crown-iceBorder p-5"><summary class="cursor-pointer font-display font-bold text-lg text-crown-navy">Explore all website features and optional upgrades</summary><div class="mt-6"><div class="rounded-2xl border border-crown-iceBorder bg-white p-4 mb-6">
                <h3 class="font-display text-xl font-bold text-crown-deep">Custom media &amp; storage</h3>
                <p class="mt-2 text-sm text-crown-slate leading-relaxed">Videos and animations are not included in Basic. Organisations and MSMEs may request them as optional upgrades. Custom media is assessed according to the additional hosting storage consumed and the work required; charges are quoted and approved before implementation. No fixed storage rate has been published.</p>
                <p class="mt-2 text-xs text-crown-slate">Product limits refer to catalogue entries, not a promise of shopping cart or online checkout. Page limits are as shown in each package; scope is agreed before development. Requests beyond 50 products require a custom quotation.</p>
            </div>
            <h3 class="text-xl font-display font-bold text-crown-deep text-center mb-6">Core website features</h3>
            <!-- 10-Item Feature Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 sm:gap-5">
                <!-- 1 -->
                <div class="bg-crown-ice rounded-2xl p-6 border border-crown-iceBorder hover:border-crown-lightNavy/50 hover:shadow-navy-card transition-all group">
                    <div class="w-11 h-11 rounded-xl bg-crown-iceSoft border border-crown-iceBorder flex items-center justify-center text-crown-lightNavy mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-laptop-code text-lg"></i>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-crown-gold mt-1 text-sm shrink-0"></i>
                        <h3 class="font-display font-bold text-crown-deep text-base leading-snug">Professional Website Design</h3>
                    </div>
                    <p class="mt-2 text-xs text-crown-slate leading-relaxed">Responsive design tailored to enquiries. Basic includes one page; larger package scope is agreed before development.</p>
                </div>

                <!-- 2 -->
                <div class="bg-gradient-to-b from-crown-iceSoft to-white rounded-2xl p-6 border-2 border-crown-gold/70 shadow-sm hover:shadow-gold-glow transition-all group relative">
                    <span class="absolute top-3 right-3 text-[10px] font-extrabold uppercase px-2.5 py-0.5 rounded-full bg-gold-gradient text-crown-deep">Included Free</span>
                    <div class="w-11 h-11 rounded-xl bg-crown-navy text-crown-goldLight flex items-center justify-center mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-globe text-lg"></i>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-crown-gold mt-1 text-sm shrink-0"></i>
                        <h3 class="font-display font-bold text-crown-deep text-base leading-snug">Free Domain for One Year</h3>
                    </div>
                    <p class="mt-2 text-xs text-crown-slate leading-relaxed">One standard .com / .in / .org domain for 1 year, subject to availability. Premium domain charges may apply.</p>
                </div>

                <!-- 3 -->
                <div class="bg-crown-ice rounded-2xl p-6 border border-crown-iceBorder hover:border-crown-lightNavy/50 hover:shadow-navy-card transition-all group">
                    <div class="w-11 h-11 rounded-xl bg-crown-iceSoft border border-crown-iceBorder flex items-center justify-center text-crown-lightNavy mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-mobile-screen-button text-lg"></i>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-crown-gold mt-1 text-sm shrink-0"></i>
                        <h3 class="font-display font-bold text-crown-deep text-base leading-snug">Mobile-Friendly Responsive Design</h3>
                    </div>
                    <p class="mt-2 text-xs text-crown-slate leading-relaxed">Layouts designed for smartphones, tablets, laptops and desktops.</p>
                </div>

                <!-- 4 -->
                <div class="bg-crown-ice rounded-2xl p-6 border border-crown-iceBorder hover:border-crown-lightNavy/50 hover:shadow-navy-card transition-all group">
                    <div class="w-11 h-11 rounded-xl bg-crown-iceSoft border border-crown-iceBorder flex items-center justify-center text-crown-lightNavy mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-store text-lg"></i>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-crown-gold mt-1 text-sm shrink-0"></i>
                        <h3 class="font-display font-bold text-crown-deep text-base leading-snug">Business &amp; Product Showcase</h3>
                    </div>
                    <p class="mt-2 text-xs text-crown-slate leading-relaxed">Highlight your key services, catalog, pricing, and brand story clearly.</p>
                </div>

                <!-- 5 -->
                <div class="bg-crown-ice rounded-2xl p-6 border border-crown-iceBorder hover:border-crown-lightNavy/50 hover:shadow-navy-card transition-all group">
                    <div class="w-11 h-11 rounded-xl bg-emerald-100 border border-emerald-200 flex items-center justify-center text-emerald-700 mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-brands fa-whatsapp text-xl"></i>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-crown-gold mt-1 text-sm shrink-0"></i>
                        <h3 class="font-display font-bold text-crown-deep text-base leading-snug">WhatsApp Business Integration</h3>
                    </div>
                    <p class="mt-2 text-xs text-crown-slate leading-relaxed">One-tap direct WhatsApp chat &amp; order buttons for instant customer leads.</p>
                </div>

                <!-- 6 -->
                <div class="bg-crown-ice rounded-2xl p-6 border border-crown-iceBorder hover:border-crown-lightNavy/50 hover:shadow-navy-card transition-all group">
                    <div class="w-11 h-11 rounded-xl bg-crown-iceSoft border border-crown-iceBorder flex items-center justify-center text-crown-lightNavy mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-envelope-open-text text-lg"></i>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-crown-gold mt-1 text-sm shrink-0"></i>
                        <h3 class="font-display font-bold text-crown-deep text-base leading-snug">Customer Enquiry Form</h3>
                    </div>
                    <p class="mt-2 text-xs text-crown-slate leading-relaxed">Structured lead capture for Growth, Professional and Premium packages.</p>
                </div>

                <!-- 7 -->
                <div class="bg-crown-ice rounded-2xl p-6 border border-crown-iceBorder hover:border-crown-lightNavy/50 hover:shadow-navy-card transition-all group">
                    <div class="w-11 h-11 rounded-xl bg-crown-iceSoft border border-crown-iceBorder flex items-center justify-center text-crown-lightNavy mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-location-dot text-lg"></i>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-crown-gold mt-1 text-sm shrink-0"></i>
                        <h3 class="font-display font-bold text-crown-deep text-base leading-snug">Google Maps Integration</h3>
                    </div>
                    <p class="mt-2 text-xs text-crown-slate leading-relaxed">Interactive location pin so local customers find your office or store easily.</p>
                </div>

                <!-- 8 -->
                <div class="bg-crown-ice rounded-2xl p-6 border border-crown-iceBorder hover:border-crown-lightNavy/50 hover:shadow-navy-card transition-all group">
                    <div class="w-11 h-11 rounded-xl bg-crown-iceSoft border border-crown-iceBorder flex items-center justify-center text-crown-lightNavy mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-share-nodes text-lg"></i>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-crown-gold mt-1 text-sm shrink-0"></i>
                        <h3 class="font-display font-bold text-crown-deep text-base leading-snug">Social Media Integration</h3>
                    </div>
                    <p class="mt-2 text-xs text-crown-slate leading-relaxed">Seamless links to Instagram, Facebook, LinkedIn, and YouTube profiles.</p>
                </div>

                <!-- 9 -->
                <div class="bg-crown-ice rounded-2xl p-6 border border-crown-iceBorder hover:border-crown-lightNavy/50 hover:shadow-navy-card transition-all group">
                    <div class="w-11 h-11 rounded-xl bg-crown-iceSoft border border-crown-iceBorder flex items-center justify-center text-crown-lightNavy mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-magnifying-glass-chart text-lg"></i>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-crown-gold mt-1 text-sm shrink-0"></i>
                        <h3 class="font-display font-bold text-crown-deep text-base leading-snug">Basic SEO Setup</h3>
                    </div>
                    <p class="mt-2 text-xs text-crown-slate leading-relaxed">Meta tags, clean structure, and fast load speeds for Google search readiness.</p>
                </div>

                <!-- 10 -->
                <div class="bg-crown-ice rounded-2xl p-6 border border-crown-iceBorder hover:border-crown-lightNavy/50 hover:shadow-navy-card transition-all group">
                    <div class="w-11 h-11 rounded-xl bg-crown-iceSoft border border-crown-iceBorder flex items-center justify-center text-crown-lightNavy mb-4 group-hover:scale-110 transition-transform">
                        <i class="fa-solid fa-palette text-lg"></i>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-crown-gold mt-1 text-sm shrink-0"></i>
                        <h3 class="font-display font-bold text-crown-deep text-base leading-snug">Custom Brand Colours &amp; Design</h3>
                    </div>
                    <p class="mt-2 text-xs text-crown-slate leading-relaxed">Matched to your brand logo, typography, and visual identity.</p>
                </div>
            </div>
</div></details></div></section>


    <!-- ===================================================================== -->
    <!-- 5. LIGHT NAVY BRAND BANNER & CRISP WHITE FOOTER                       -->
    <!-- ===================================================================== -->
    <section class="py-16 bg-light-navy-gradient text-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="font-display font-extrabold text-2xl sm:text-4xl text-white tracking-tight">
                Go Digital. <span class="text-gold-bright">Grow Your Business.</span>
            </h2>
            <p class="mt-3 text-blue-100 text-sm sm:text-lg font-medium">
                Empowering Entrepreneurs. Digitising MSMEs.
            </p>
            <div class="mt-6">
                <a
                    href="https://www.crownstun.com"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-white text-crown-navy hover:bg-gold-gradient hover:text-crown-deep font-bold text-sm shadow-md transition-all"
                >
                    <i class="fa-solid fa-globe text-crown-goldDark"></i>
                    <span>www.crownstun.com</span>
                </a>
            </div>
        </div>
    </section>

    <section id="faq" class="py-14 bg-white border-t border-crown-iceBorder"><div class="max-w-3xl mx-auto px-4 sm:px-6"><h2 class="font-display font-extrabold text-3xl text-center mb-7">Frequently asked questions</h2><?php foreach([['Do I need to pay the full amount today?','No. The advance is 50% rounded up to the next rupee. The remaining balance is due after final preview approval, before launch.'],['Is the domain included?','One eligible standard domain and standard hosting for the first year are included. Domain availability is subject to confirmation. Annual renewals and premium domains are quoted separately before the relevant charge.'],['Do I need to prepare content before booking?','No. Your logo, preferred domain, content and product details can be discussed during project onboarding.'],['Are animation, video and e-commerce included?','These are not automatically included. Custom scope and additional storage are assessed and quoted separately.'],['When will my website be ready?','Your delivery timeline is confirmed during onboarding, based on scope and receipt of the required content.'],['How is my booking confirmed?','A paid booking is confirmed only after payment verification. See the booking terms for cancellation and refund details.']] as $faq):?><details class="border-b border-crown-iceBorder py-4"><summary class="cursor-pointer font-semibold text-crown-navy"><?=h($faq[0])?></summary><p class="mt-2 text-sm leading-relaxed text-crown-slate"><?=h($faq[1])?></p></details><?php endforeach;?><p class="text-sm mt-5"><a href="booking-terms.php" class="underline text-crown-navy">Booking and refund terms</a></p></div></section>
    <section aria-label="Affordable website development in Kerala" style="max-width:1100px;margin:24px auto;padding:22px 20px;line-height:1.65;color:#0e2247;background:#fff;border:1px solid #e0e7ef;border-radius:12px"><h2 style="font-size:clamp(19px,3vw,26px);font-weight:700;margin:0 0 12px">Affordable website development for small businesses in Kerala</h2><p>Whether you run a retail shop, bakery, service business, training centre or organisation in Thrissur or elsewhere in Kerala, Crownstun helps you present your business online with a mobile-friendly website and clear enquiry options.</p><h3 style="font-weight:700;margin:16px 0 6px">Choose a website package that fits your business</h3><p>Compare single-page and product catalogue options for up to 10, 20 or 50 products. Organisations without a product catalogue can choose a basic informational website. Optional video, animation and additional storage can be quoted separately.</p><h3 style="font-weight:700;margin:16px 0 6px">Domain, website launch and search visibility</h3><p>We help you plan your domain, website content and customer enquiry journey. Domain availability and package inclusions are confirmed before booking. Search engine visibility depends on indexing, content quality and competition; rankings are not guaranteed.</p><p style="margin-top:16px"><a href="#order-builder" style="color:#1a3a73;text-decoration:underline;font-weight:700">Compare packages and request your website</a> · <a href="#recent-projects" style="color:#1a3a73;text-decoration:underline;font-weight:700">View completed website references</a></p></section>
    <section aria-label="Website planning for MSMEs and organisations" class="cw-seo-guide" style="max-width:1100px;margin:24px auto;padding:22px 20px;line-height:1.65;color:#0e2247;background:#fff;border:1px solid #e0e7ef;border-radius:12px"><h2 style="font-size:clamp(19px,3vw,26px);font-weight:700;margin:0 0 8px">Website planning for MSMEs and organisations</h2><p style="margin:0 0 12px">Start with your business goals, the number of products or services to display, and the information customers need before enquiring. Review our project references and package details before requesting a quote. Domain availability and optional customisation are confirmed separately.</p><p style="display:flex;flex-wrap:wrap;gap:16px;margin:0"><a style="text-decoration:underline;color:#1a3a73;font-weight:600" href="#recent-projects">View project references</a><a style="text-decoration:underline;color:#1a3a73;font-weight:600" href="https://marketing.crownstun.com/">Explore SEO and marketing</a></p></section>
<footer class="bg-white border-t border-crown-iceBorder pt-12 pb-24 sm:pb-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row items-center justify-between gap-8">
                <!-- Approved Crownstun corporate logo artwork -->
                <div class="flex flex-col items-center md:items-start">
                    <div class="flex flex-col items-center">
                        <img src="/assets/crownstun-official-horizontal.webp" alt="Crownstun Strategy Group" width="464" height="92" class="block w-64 max-w-full h-auto object-contain" decoding="async">
                        <span class="mt-2 text-[9.5px] font-bold tracking-[0.12em] text-crown-slate uppercase text-center">STRATEGY <span class="text-crown-gold mx-1">&bull;</span> IMPLEMENTATION <span class="text-crown-gold mx-1">&bull;</span> GROWTH</span>
                    </div>
                    <p class="mt-3 text-xs text-crown-slate text-center md:text-left font-medium">
                        Empowering Entrepreneurs. Digitising MSMEs.
                    </p>
                </div>

                <!-- Contact & Links -->
                <div class="flex flex-col items-center md:items-end gap-2.5 text-sm text-crown-slate">
                    <a href="https://www.crownstun.com" target="_blank" rel="noopener noreferrer" class="text-crown-deep hover:text-crown-lightNavy font-bold transition">
                        🌐 www.crownstun.com
                    </a>
                    
                    <a href="mailto:support@crownstun.com">support@crownstun.com</a><a href="https://wa.me/919072075455" target="_blank" rel="noopener noreferrer">WhatsApp +91 90720 75455</a>
                    <button
                        type="button"
                        id="openTermsBtn"
                        class="mt-1 text-xs text-crown-slate hover:text-crown-lightNavy underline underline-offset-4 transition"
                    >
                        *Terms and conditions apply.
                    </button>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-crown-iceBorder text-center text-xs text-crown-slate">
                &copy; <span id="currentYear"></span> CROWNSTUN Strategy Group. All Rights Reserved.
            </div>
        </div>
    <div class="text-center pb-5 text-xs text-crown-slate"><a href="privacy.php" class="underline">Privacy notice</a> <span aria-hidden="true">·</span> <a href="https://digmyname.com/" target="_blank" rel="noopener noreferrer" class="underline">Domain data</a></div></footer>
<nav class="crownstun-network" aria-label="Crownstun group websites"><div class="crownstun-network-inner"><span class="crownstun-network-label">Crownstun group · Explore our divisions</span><div class="crownstun-network-links"><a href="https://www.crownstun.com/">Corporate</a><a href="https://orders.crownstun.com/">Services &amp; events</a><a href="https://website.crownstun.com/" aria-current="page">Website solutions</a><a href="https://marketing.crownstun.com/">Digital marketing</a><a href="https://microgreens.crownstun.com/">NutriGrow</a><a href="https://candle.crownstun.com/">Roselle</a><a href="https://skillsincubator.crownstun.com/">Skills Incubator</a></div></div></nav>

    <!-- ===================================================================== -->
    <!-- FLOATING WHATSAPP QUICK-ACTION BUTTON                                 -->
    <!-- ===================================================================== -->
    <a id="mobileBookingBar" class="mobile-booking-bar" href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>"><span><?= $offer["open"]?"Website from ₹4,999":"Request a quotation" ?><small><?= $offer["open"]?"Start at ₹2,500 advance":"Talk to Crownstun" ?></small></span><b><?= $publicBooking?"Book now":($offer["open"]?"Start booking":"Enquire") ?> →</b></a>
    <a id="floatingWhatsApp" href="https://wa.me/919072075455" target="_blank" rel="noopener noreferrer" aria-label="Chat with Crownstun on WhatsApp" title="Chat on WhatsApp" class="fixed bottom-5 right-5 z-50 inline-flex items-center justify-center w-14 h-14 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white shadow-xl"><i class="fa-brands fa-whatsapp text-3xl" aria-hidden="true"></i></a>

    <!-- ===================================================================== -->
    <!-- TERMS & CONDITIONS MODAL (LIGHT NAVY & WHITE)                         -->
    <!-- ===================================================================== -->
    <dialog id="applicationSuccessDialog" aria-labelledby="applicationSuccessTitle" aria-describedby="applicationDomainNotice" style="width:min(92vw,520px);max-width:520px;max-height:90vh;overflow:auto;padding:0;border:0;border-radius:22px;margin:auto;box-shadow:0 24px 80px rgba(14,34,71,.35);background:#fff;color:#0e2247">
        <div style="padding:28px;text-align:center">
            <div style="margin:0 auto 14px;width:56px;height:56px;display:grid;place-items:center;border-radius:50%;background:#e8f6ee;color:#17834d;font-size:28px" aria-hidden="true">&#10003;</div>
            <h2 id="applicationSuccessTitle" style="font-size:24px;font-weight:800;line-height:1.2;margin:0 0 10px">Request received</h2>
            <p id="applicationSuccessReference" style="font-size:14px;font-weight:600;margin:0 0 18px"></p>
            <div style="padding:16px;text-align:left;background:#f4f7fc;border:1px solid #d8e3f2;border-radius:12px;font-size:14px;line-height:1.65">
                <p style="font-weight:700;margin:0 0 6px">Important domain registration notice</p>
                <p id="applicationDomainNotice" style="margin:0">Domain registration is subject to availability. Premium domain charges may apply and will be confirmed before registration. Standard domains within the offer budget are eligible for selection.</p>
            </div>
            <p style="font-size:13px;line-height:1.5;margin:16px 0;color:#435777">Our team will contact you about the next steps. No payment has been recorded and no booking is confirmed.</p>
            <button id="applicationSuccessClose" type="button" autofocus style="display:block;width:100%;padding:14px 20px;border:0;border-radius:12px;background:#1a3a73;color:#fff;font-weight:700;cursor:pointer">OK</button>
        </div>
    </dialog>
    <style>#applicationSuccessDialog::backdrop{background:rgba(14,34,71,.65);backdrop-filter:blur(3px)}</style>
    <div id="termsModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-crown-deep/60 backdrop-blur-sm">
        <div class="bg-white border border-crown-iceBorder rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl relative">
            <div class="flex items-center justify-between pb-4 border-b border-crown-iceBorder">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-crown text-crown-gold"></i>
                    <h3 class="font-display font-bold text-lg text-crown-deep">Offer Terms &amp; Conditions</h3>
                </div>
                <button type="button" id="closeTermsBtn" class="w-8 h-8 rounded-full bg-crown-ice hover:bg-crown-iceSoft text-crown-navy flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <ul class="mt-5 space-y-3 text-xs sm:text-sm text-crown-slate list-disc pl-5 leading-relaxed">
                <li><strong class="text-crown-deep">Offer Validity:</strong> Available until 31 December 2026 (IST), or the first 50 confirmed MSME bookings across all four packages, whichever comes first. Checkout reserves capacity pending verification. Enquiries do not reserve an offer slot.</li>
                <li><strong class="text-crown-deep">Free Domain Registration:</strong> Includes 1 standard top-level domain (<code class="text-crown-lightNavy font-semibold">.com</code>, <code class="text-crown-lightNavy font-semibold">.in</code>, or <code class="text-crown-lightNavy font-semibold">.org</code>) free for the first 12 months, subject to availability and standard-domain eligibility. Premium domain charges may apply and will be confirmed before registration.</li>
                <li><strong class="text-crown-deep">Renewal Policy:</strong> Standard hosting and an eligible domain are included for the first year. Annual hosting and domain renewals are charged separately at agreed rates. Applicable GST is included in the advertised package prices; Crownstun absorbs gateway charges.</li>
                <li><strong class="text-crown-deep">Project Initiation &amp; Payment:</strong> 50% advance rounded up to the next whole rupee on the selected package; remaining balance upon final preview approval before launch. Custom media, additional storage and premium-domain charges require separate approval.</li>
                <li><strong class="text-crown-deep">Delivery Timeline:</strong> Delivery timeline is agreed during onboarding based on scope and receipt of brand content.</li>
                <li><strong class="text-crown-deep">Scope of Offer:</strong> Basic includes a responsive single-page website and up to 10 products; Growth supports up to 5 pages and 20 products, Professional up to 8 pages and 35 products, and Premium up to 12 pages and 50 products. Growth and above include custom enquiry forms; Professional and Premium include advanced SEO setup. Videos and animations are excluded from Basic and may be quoted separately. Additional media storage and work are assessed before agreement. E-commerce and additional pages are not automatically included.</li>
            </ul>

            <div class="mt-6 flex justify-end">
                <button type="button" id="acceptTermsBtn" class="px-5 py-2.5 rounded-xl bg-light-navy-gradient text-white font-display font-bold text-sm shadow">
                    Got It
                </button>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- INTERACTIVE APPLICATION LOGIC                                         -->
    <!-- ===================================================================== -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Set dynamic footer year
            document.getElementById('currentYear').textContent = new Date().getFullYear();

            // Form & Summary DOM Elements
            const ownerInput = document.getElementById('ownerName');
            const businessInput = document.getElementById('businessName');
            const categorySelect = document.getElementById('businessCategory');
            const domainInput = document.getElementById('preferredDomain');
            const notesInput = document.getElementById('orderNotes');
            const templateChoice = document.getElementById('templateChoice');
            const templateCards = Array.from(document.querySelectorAll('.cw-template-card'));
            const templateCategory = document.getElementById('cwTemplateCategory');
            const templateSearch = document.getElementById('cwTemplateSearch');
            const templateMore = document.getElementById('cwTemplateMore');
            let showAllTemplates = false;
            // Show a balanced selection of industries until the visitor expands the full catalogue.
            const featuredTemplates = new Set(['CST-01','CST-04','CST-07','CST-10','CST-13','CST-15','CST-17','CST-19']);
            function filterTemplates(){
                const category=templateCategory.value, query=templateSearch.value.trim().toLowerCase();
                const matches=templateCards.filter(card=>(!category||card.dataset.templateCategory===category)&&(!query||card.textContent.toLowerCase().includes(query)));
                const compact=!category&&!query&&!showAllTemplates;
                const visible=matches.filter(card=>!compact||featuredTemplates.has(card.dataset.templateId));
                templateCards.forEach(card=>{card.hidden=!visible.includes(card);});
                document.getElementById('cwTemplateCount').textContent=visible.length===matches.length?matches.length+' designs':visible.length+' of '+matches.length+' designs';
                document.getElementById('cwTemplateEmpty').hidden=matches.length!==0;
                templateMore.hidden=!compact||matches.length<=visible.length;
            }
            templateCategory.addEventListener('change',filterTemplates);templateSearch.addEventListener('input',filterTemplates);
            templateMore.addEventListener('click',()=>{showAllTemplates=true;filterTemplates();});
            filterTemplates();
            function selectTemplate(id){if(templateChoice && [...templateChoice.options].some(option=>option.value===id)){templateChoice.value=id;templateChoice.dispatchEvent(new Event('change',{bubbles:true}));}}
            document.querySelectorAll('[data-choose-template]').forEach(link=>link.addEventListener('click',()=>{if(link.getAttribute('href')==='#order-builder')selectTemplate(link.dataset.chooseTemplate);}));
            function bookingNotes(){
                const choice=templateChoice?.selectedOptions[0];
                const selected=choice&&choice.value?'Preferred website design: '+choice.textContent.trim():'';
                return [selected,notesInput.value.trim()].filter(Boolean).join('\n');
            }


            const summaryOwner = document.getElementById('summaryOwner');
            const summaryBusiness = document.getElementById('summaryBusiness');
            const summaryCategory = document.getElementById('summaryCategory');
            const summaryDomain = document.getElementById('summaryDomain');

            const domainPreviewUrl = document.getElementById('domainPreviewUrl');
            const domainStatusBadge = document.getElementById('domainStatusBadge');
            const checkDomainBtn = document.getElementById('checkDomainBtn');

            const formAlert = document.getElementById('formAlert');
            const formAlertText = document.getElementById('formAlertText');

            const copyOrderBtn = document.getElementById('copyOrderBtn');
            const copyBtnText = document.getElementById('copyBtnText');
            const copyIcon = document.getElementById('copyIcon');

            const WHATSAPP_NUMBER = '919072075455';

            // Sanitize & Normalize Domain Input
            function formatDomainValue(raw) {
                return raw.trim().toLowerCase()
                    .replace(/^https?:\/\//, '')
                    .replace(/^www\./, '')
                    .replace(/\s+/g, '');
            }

            // Live Sync Order Summary Card
            function updateLiveSummary() {
                const ownerVal = ownerInput.value.trim();
                const businessVal = businessInput.value.trim();
                const categoryVal = categorySelect.value;
                const domainVal = formatDomainValue(domainInput.value);

                summaryOwner.textContent = ownerVal || 'Not entered yet';
                summaryOwner.className = ownerVal
                    ? 'text-white font-bold text-right truncate max-w-[190px]'
                    : 'text-blue-200/80 font-medium text-right truncate max-w-[190px]';

                summaryBusiness.textContent = businessVal || 'Not entered yet';
                summaryBusiness.className = businessVal
                    ? 'text-white font-bold text-right truncate max-w-[190px]'
                    : 'text-blue-200/80 font-medium text-right truncate max-w-[190px]';

                summaryCategory.textContent = categoryVal;

                if (domainVal) {
                    const displayDomain = domainVal.includes('.') ? domainVal : `${domainVal}.com`;
                    summaryDomain.textContent = displayDomain;
                    domainPreviewUrl.textContent = `www.${displayDomain}`;
                } else {
                    summaryDomain.textContent = 'To be finalized';
                    domainPreviewUrl.textContent = 'www.yourbusiness.com';
                }
            }

            // Attach Real-time Listeners
            [ownerInput, businessInput, domainInput].forEach(el => {
                el.addEventListener('input', () => {
                    formAlert.classList.add('hidden');
                    updateLiveSummary();
                });
            });
            categorySelect.addEventListener('change', updateLiveSummary);

            // Live DigMyName domain availability and offer eligibility.
            let verifiedDomain = '', lookupVersion = 0;
            const suggestionsBox = document.getElementById('domainSuggestions');
            const supportedDomain = /^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.(com|in|org)$/;
            function domainStatus(message, tone) {
                domainStatusBadge.textContent = message;
                domainStatusBadge.className = 'text-xs font-bold '+(tone==='good'?'text-emerald-700':tone==='bad'?'text-rose-700':'text-amber-700');
            }
            function clearVerification() {
                lookupVersion++; verifiedDomain=''; checkDomainBtn.disabled=false;
                checkDomainBtn.querySelector('span').textContent='Check Availability';
                suggestionsBox.replaceChildren(); suggestionsBox.classList.add('hidden');
                domainStatus('Optional availability check','neutral');
            }
            domainInput.addEventListener('input',clearVerification);
            async function checkDomain() {
                let raw = formatDomainValue(domainInput.value);
                if (!raw) {
                    const slug = businessInput.value.trim().toLowerCase().replace(/[^a-z0-9]/g,'').slice(0,63);
                    if (!slug) {domainStatus('Enter a domain name or business name','bad');domainInput.focus();return;}
                    raw=slug+'.in';
                }
                if (!raw.includes('.')) raw+='.com';
                domainInput.value=raw;updateLiveSummary();clearVerification();
                if(!supportedDomain.test(raw)){domainStatus('Use a valid .com, .in or .org domain','bad');return;}
                const version=lookupVersion;
                checkDomainBtn.disabled=true;checkDomainBtn.querySelector('span').textContent='Checking…';
                domainStatus('Checking domain availability…','neutral');
                try{
                    const res=await fetch('check-domain.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="order-csrf"]').content},body:JSON.stringify({domain:raw})});
                    const result=await res.json();
                    if(version!==lookupVersion)return;
                    if(!res.ok)throw new Error(result.error||'Live verification unavailable');
                    if(result.domain!==raw)throw new Error('Domain response mismatch');
                    if(result.status==='available'){verifiedDomain=raw;domainStatus('Appears available · within estimated offer budget','good');}
                    else if(result.status==='unavailable'){domainStatus('Appears registered — you may request an alternative','bad');}
                    else if(result.status==='premium'||result.status==='over_budget'){domainStatus('Additional charges may apply — final confirmation required','bad');}
                    else {domainStatus('Availability or GoDaddy price not verified — manual confirmation needed','neutral');}
                    if(Array.isArray(result.suggestions)&&result.suggestions.length){
                        const heading=document.createElement('p');heading.className='text-xs font-bold text-crown-navy mb-2';heading.textContent='Available alternatives within estimated budget';
                        suggestionsBox.append(heading);
                        for(const suggestion of result.suggestions){
                            if(suggestion.status!=='available'||!supportedDomain.test(suggestion.domain))continue;
                            const button=document.createElement('button');button.type='button';button.className='m-1 px-3 py-2 border border-emerald-300 rounded-lg bg-emerald-50 text-emerald-800 text-xs font-bold';
                            button.textContent=suggestion.domain+' · Select';
                            button.addEventListener('click',()=>{domainInput.value=suggestion.domain;updateLiveSummary();checkDomain();});
                            suggestionsBox.append(button);
                        }
                        suggestionsBox.classList.remove('hidden');
                    }
                }catch(e){if(version===lookupVersion)domainStatus(e.message||'Live check failed. Try again.','neutral');}
                finally{if(version===lookupVersion){checkDomainBtn.disabled=false;checkDomainBtn.querySelector('span').textContent='Check Availability';}}
            }
            checkDomainBtn.addEventListener('click',checkDomain);


            const packageCatalog = <?=json_encode(array_map(static fn($p)=>$p+['payable_advance'=>crown_package_advance($p['price'])],crown_packages()),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?>;
            const packageChoice=document.getElementById('packageChoice'), productCount=document.getElementById('productCount'), requestVideo=document.getElementById('requestVideo'), requestAnimation=document.getElementById('requestAnimation'), requestCustom=document.getElementById('requestCustom'), storageMB=document.getElementById('storageMB');
            const money=n=>'₹'+Number(n).toLocaleString('en-IN');
            const selectedPackage=()=>packageCatalog[packageChoice.value]||packageCatalog.basic;
            function mediaSelection(){return requestVideo.checked||requestAnimation.checked||requestCustom.checked;}
            function updatePackageSummary(){
                const p=selectedPackage(), custom=mediaSelection(), count=Number(productCount.value), advance=p.payable_advance;
                productCount.max=String(p.limit);
                document.getElementById('packageLimit').textContent=p.label+' allows up to '+p.limit+' catalogue products.'+(count>p.limit?' Choose a larger package.':'');
                document.getElementById('summaryPlan').textContent='Crownstun '+p.label;
                document.getElementById('summaryPackageLabel').textContent=p.name;
                document.getElementById('summaryPrice').textContent=money(p.price);
                document.getElementById('summaryTotal').textContent=money(p.price);
                document.getElementById('summaryProducts').textContent='Up to '+p.limit;
                document.getElementById('summaryAdvance').textContent=money(advance);
                document.getElementById('summaryBalance').textContent=money(p.price-advance);
                document.getElementById('quickTotal').textContent=money(p.price);document.getElementById('quickAdvance').textContent=money(advance);document.getElementById('quickBalance').textContent=money(p.price-advance);
                document.getElementById('summaryCustom').classList.toggle('hidden',!custom);
                document.getElementById('storageRequest').classList.toggle('hidden',!custom);
                if(!custom)storageMB.value='';
                const pay=document.getElementById('payBookingBtn'), notice=document.getElementById('customBookingNotice'), amounts=document.getElementById('onlineBookingAmounts');
                if(!pay){const fallback=document.getElementById('submitApplicationBtn');if(fallback)fallback.querySelector('span').textContent=custom?'Request Custom Quote':'Book Now';}
                if(pay){const fallback=document.getElementById('submitApplicationBtn');fallback.querySelector('span').textContent=custom?'Request Custom Quote':'Ask a question';pay.textContent='Book Now · Pay '+money(advance)+' Advance';pay.classList.toggle('hidden',custom);notice.classList.toggle('hidden',!custom);amounts.textContent='Book online: '+money(advance)+' advance · '+money(p.price-advance)+' balance';}
            }
            [packageChoice,productCount,requestVideo,requestAnimation,requestCustom,storageMB].forEach(el=>{el.addEventListener('input',updatePackageSummary);el.addEventListener('change',updatePackageSummary);});
            document.querySelectorAll('.package-select').forEach(el=>el.addEventListener('click',()=>{packageChoice.value=el.dataset.package;updatePackageSummary();}));
            updatePackageSummary();

            // Quick Add-on Chips Handler
            document.querySelectorAll('.addon-chip').forEach(chip => {
                chip.addEventListener('click', () => {
                    const addonText = chip.getAttribute('data-addon'); if(addonText==='Logo Design Needed'||addonText==='Extra Pages Required'){requestCustom.checked=true;updatePackageSummary();}
                    const currentNotes = notesInput.value.trim();
                    if (!currentNotes.includes(addonText)) {
                        notesInput.value = currentNotes ? `${currentNotes}, ${addonText}` : addonText;
                        chip.classList.add('border-crown-lightNavy', 'text-white', 'bg-crown-lightNavy');
                    }
                });
            });

            // Build Structured WhatsApp Order Text
            function buildOrderMessage() {
                const owner = ownerInput.value.trim() || 'Not specified';
                const business = businessInput.value.trim() || 'Not specified';
                const category = categorySelect.value;
                const rawDomain = formatDomainValue(domainInput.value);
                const domain = rawDomain ? (rawDomain.includes('.') ? rawDomain : `${rawDomain}.com`) : 'Need domain suggestion';
                const p=selectedPackage(); const notes = bookingNotes() || 'Standard package scope';

                return [
                    `*NEW WEBSITE ORDER — CROWNSTUN* 👑`,
                    `----------------------------------`,
                    `*Package:* ${p.name}`,
                    `*Base Price:* ${money(p.price)}`,
                    `*Catalogue capacity:* Up to ${p.limit} products`,
                    `*Video:* ${requestVideo.checked?"Requested":"No"}`,
                    `*Animation:* ${requestAnimation.checked?"Requested":"No"}`,
                    `*Estimated additional storage (MB):* ${storageMB.value||"Not measured"}`,
                    `*Custom quotation:* ${mediaSelection()?"Required":"No"}`,
                    `----------------------------------`,
                    `*Client Name:* ${owner}`,
                    `*Phone:* ${document.getElementById("customerPhone").value.trim()}`,
                    `*Email:* ${document.getElementById("customerEmail").value.trim() || "Not provided"}`,
                    `*Location:* ${document.getElementById("customerLocation").value.trim() || "Not provided"}`,
                    `*Business / Brand:* ${business}`,
                    `*Category:* ${category}`,
                    `*Preferred Domain:* ${domain}`,
                    `*Notes / Add-ons:* ${notes}`,
                    `----------------------------------`,
                    `Domain registration is subject to availability. Premium domain charges may apply. Please confirm availability and any additional charges before registration.`
                ].join('\n');
            }

            // Store a submitted request before sending customers to WhatsApp.
            const orderForm = document.getElementById('whatsappOrderForm');
            const submitApplicationBtn = document.getElementById('submitApplicationBtn');
            const applicationReceipt = document.getElementById('applicationReceipt');
            let savingApplication = false, savedPayload = null, savedReference = null, savedWhatsAppUrl = null;
            const successDialog = document.getElementById('applicationSuccessDialog');
            const successReference = document.getElementById('applicationSuccessReference');
            const successClose = document.getElementById('applicationSuccessClose');
            let continueToWhatsApp = false;
            const directCheckoutAvailable=<?= $publicBooking?'true':'false' ?>;
            const normalSubmitLabel=directCheckoutAvailable?'Ask a question':'Book Now';
            function showApplicationSuccess(reference, openWhatsApp, assistance=false) {
                document.getElementById('applicationSuccessTitle').textContent=assistance?'Booking request received':'Request received';
                successReference.textContent='Request reference: '+reference;
                continueToWhatsApp=openWhatsApp;
                successClose.textContent=openWhatsApp?'Continue to WhatsApp':'OK';
                if(!successDialog.open) successDialog.showModal();
            }
            successClose.addEventListener('click',()=>{
                const navigate=continueToWhatsApp;
                continueToWhatsApp=false;
                successDialog.close();
                if(navigate && savedWhatsAppUrl) location.assign(savedWhatsAppUrl);
                else applicationReceipt.scrollIntoView({block:'center'});
            });
            successDialog.addEventListener('cancel',()=>{continueToWhatsApp=false;});
            document.getElementById('summaryBook')?.addEventListener('click',()=>{document.getElementById('customerConsent')?.scrollIntoView({block:'center'});document.getElementById('customerConsent')?.focus({preventScroll:true});});
            orderForm.addEventListener('submit', e => {e.preventDefault(); submitApplication(false,e.submitter?.id==='payBookingBtn');});
            let requestId = null, lastPayload = null;
            function showOrderError(msg) { formAlertText.textContent = msg; formAlert.classList.remove('hidden'); formAlert.scrollIntoView({block:'center'}); }
            async function submitApplication(openWhatsApp,book=false) {
                if(book && !document.getElementById('customerConsent')?.checked){showOrderError('Accept the booking terms before paying.');return;}
                if (savingApplication) return;
                const p=selectedPackage(), count=Number(productCount.value);
                if(productCount.value===''||!Number.isInteger(count)||count<0||count>p.limit){showOrderError('Choose a package that supports your product count. For more than 50 products, contact support for a custom quotation.');return;}
                if(book&&mediaSelection()){showOrderError('Submit an enquiry for custom media or additional scope before paying.');return;}
                if(storageMB.value&&!storageMB.validity.valid){showOrderError('Enter a valid estimated storage in MB.');return;}
                const phone = document.getElementById('customerPhone').value.trim();
                const email = document.getElementById('customerEmail').value.trim();
                let domain = formatDomainValue(domainInput.value);
                if (domain && !domain.includes('.')) domain += '.com';
                if (!ownerInput.value.trim() || !businessInput.value.trim() || !/^[+0-9 ()-]{7,24}$/.test(phone) || phone.replace(/\D/g,'').length < 7 || phone.replace(/\D/g,'').length > 15 || !email || !document.getElementById('customerEmail').validity.valid || !document.getElementById('customerConsent').checked) {showOrderError('Enter your name, business, valid mobile number, a valid email address, and accept the agreement.'); return;}
                if (domain && !supportedDomain.test(domain)) {showOrderError('Enter a valid .com, .in or .org domain, or leave it blank for a domain suggestion.'); return;}
                if(bookingNotes().length>2000){showOrderError('Please shorten your brand notes before booking.');return;}
                const assistance=!book&&!openWhatsApp&&!directCheckoutAvailable&&!mediaSelection();
                const data = {booking_assistance:assistance,displayed_payable_paise:book?p.payable_advance*100:null,package:packageChoice.value, product_count:count, video:requestVideo.checked, animation:requestAnimation.checked, custom_quote:requestCustom.checked, storage_mb:storageMB.value, owner:ownerInput.value.trim(), business:businessInput.value.trim(), category:categorySelect.value, phone,email, location:document.getElementById('customerLocation').value.trim(), domain, notes:bookingNotes(), consent:true, book, booking_terms:book, fax:document.getElementById('companyFax').value};
                const fingerprint = JSON.stringify(data);
                if (!requestId || lastPayload !== fingerprint) {requestId = crypto.randomUUID(); lastPayload = fingerprint;}
                data.request_id = requestId;
                if (!book && savedPayload===fingerprint && savedReference) {
                    showApplicationSuccess(savedReference,openWhatsApp,assistance);
                    return;
                }
                const messageSnapshot=buildOrderMessage();
                savingApplication=true;
                submitApplicationBtn.disabled = true; const payBtn=document.getElementById('payBookingBtn');if(payBtn)payBtn.disabled=true;
                submitApplicationBtn.querySelector('span').textContent='Processing…';
                formAlert.classList.add('hidden');
                applicationReceipt.classList.add('hidden');
                try {
                    const res = await fetch('save-order.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="order-csrf"]').content},body:JSON.stringify(data)});
                    const result = await res.json();
                    if (!res.ok || !result.reference) throw new Error(result.error || 'Unable to save your request. Please try again.');
                    if(book && result.booking_reference){location.assign(result.payment_url || result.status_url);return;}
                    if(book){showOrderError('Request saved. Online payment is unavailable; contact support with reference '+result.reference);return;}
                    const message = (assistance?'*PAYMENT LINK REQUEST*\n':'') + messageSnapshot + '\n*Order reference:* ' + result.reference;
                    const waUrl = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(message)}`;
                    savedPayload=fingerprint; savedReference=result.reference; savedWhatsAppUrl=waUrl;
                    applicationReceipt.replaceChildren();
                    const title=document.createElement('strong');title.className='block';title.textContent=assistance?'Booking request received':'Request received';
                    const detail=document.createElement('p');detail.className='mt-1';detail.textContent='Reference: '+result.reference+(assistance?'. Our team will confirm scope and availability and arrange payment instructions. No payment taken.':'. Our team will contact you to confirm the next steps.');
                    
                    applicationReceipt.append(title,detail);applicationReceipt.classList.remove('hidden');
                    showApplicationSuccess(result.reference,openWhatsApp,assistance);
                } catch(e) {showOrderError(e.message || 'Unable to save. Please retry.');}
                finally {if(payBtn)payBtn.disabled=false;savingApplication=false;submitApplicationBtn.disabled=false;submitApplicationBtn.querySelector('span').textContent=mediaSelection()?'Request Custom Quote':normalSubmitLabel;}
            }

            // Copy Order Summary Fallback
            copyOrderBtn.addEventListener('click', () => {
                const message = buildOrderMessage();
                const tempTextarea = document.createElement('textarea');
                tempTextarea.value = message;
                tempTextarea.style.position = 'fixed';
                tempTextarea.style.opacity = '0';
                document.body.appendChild(tempTextarea);
                tempTextarea.select();

                try {
                    document.execCommand('copy');
                    copyIcon.className = 'fa-solid fa-check text-emerald-300';
                    copyBtnText.textContent = 'Order Summary Copied!';
                    setTimeout(() => {
                        copyIcon.className = 'fa-regular fa-copy';
                        copyBtnText.textContent = 'Copy Order Summary';
                    }, 2500);
                } catch (err) {
                    copyBtnText.textContent = 'Unable to copy automatically';
                } finally {
                    document.body.removeChild(tempTextarea);
                }
            });

            // Terms & Conditions Modal Controls
            const termsModal = document.getElementById('termsModal');
            const openTermsBtn = document.getElementById('openTermsBtn');
            const closeTermsBtn = document.getElementById('closeTermsBtn');
            const acceptTermsBtn = document.getElementById('acceptTermsBtn');

            function toggleModal(show) {
                if (show) {
                    termsModal.classList.remove('hidden');
                    termsModal.classList.add('flex');
                } else {
                    termsModal.classList.add('hidden');
                    termsModal.classList.remove('flex');
                }
            }

            openTermsBtn.addEventListener('click', () => toggleModal(true));
            closeTermsBtn.addEventListener('click', () => toggleModal(false));
            acceptTermsBtn.addEventListener('click', () => toggleModal(false));
            termsModal.addEventListener('click', (e) => {
                if (e.target === termsModal) toggleModal(false);
            });
        });
    </script>
</body>
</html>