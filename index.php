<?php require __DIR__."/bootstrap.php"; start_session(); define("CROWNSTUN_ADMIN_CONTROLLER",true); require __DIR__."/payu-auth.php"; require __DIR__."/payu-links.php"; require __DIR__."/mail-auth.php"; require __DIR__."/public-booking.php"; require_once __DIR__."/package-catalog.php"; $offer=crown_offer_snapshot(); $publicBooking=$offer["open"]&&$offer["known"]&&agency_public_enabled(); ?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta name="google-site-verification" content="KimICl0sLMBJEzHSRETcxX0JAxMa9vsEBcZE07A4jEE">
<meta name="order-csrf" content="<?= htmlspecialchars(csrf(), ENT_QUOTES, 'UTF-8') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CROWNSTUN Strategy Group | Website Packages | MSMEs &amp; Organisations</title>
    <link rel="canonical" href="https://orders.crownstun.com/">
    <meta name="description" content="Website packages for MSMEs and organisations. Choose up to 10, 20, 35 or 50 products. Optional media customisation quoted separately.">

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
<meta name="crownstun-release" content="optional-domain-v7">
<style>@media(max-width:380px){header .group{min-width:0;gap:5px}header .group svg{width:30px}header .group .font-display{font-size:13px;letter-spacing:0}header .group span.uppercase{font-size:8px;letter-spacing:.08em}#crownstun-header-login{padding:8px!important;font-size:13px!important}}</style>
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
</head>
<body class="bg-crown-ice text-crown-deep antialiased selection:bg-crown-navy selection:text-white overflow-x-hidden">

    <!-- ===================================================================== -->
    <!-- 1. TOP NAVIGATION BAR (LIGHT NAVY & WHITE)                            -->
    <!-- ===================================================================== -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-crown-iceBorder shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-2 h-20">
                <!-- Crisp Vector CROWNSTUN Strategy Group Logo Lockup -->
                <a href="#" class="flex items-center gap-2 sm:gap-3 group focus:outline-none" aria-label="CROWNSTUN Strategy Group Home">
                    <svg class="w-10 h-9 sm:w-11 sm:h-10 shrink-0 transition-transform duration-200 group-hover:scale-105" viewBox="0 0 84 68" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <!-- 3-Point Geometric Crown -->
                        <path d="M13 45L6 17L26 30L42 8L58 30L78 17L71 45H13Z" stroke="#D49B27" stroke-width="6.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <!-- Two Horizontal Crown Base Bars -->
                        <line x1="14" y1="53" x2="70" y2="53" stroke="#D49B27" stroke-width="5.5" stroke-linecap="round"/>
                        <line x1="21" y1="61" x2="63" y2="61" stroke="#D49B27" stroke-width="5" stroke-linecap="round"/>
                    </svg>
                    <div class="flex flex-col">
                        <span class="font-display font-extrabold text-lg sm:text-xl tracking-[0.06em] text-crown-deep leading-none">
                            CROWNSTUN
                        </span>
                        <span class="text-[9px] sm:text-[10px] font-semibold tracking-[0.26em] text-crown-navy uppercase mt-1 leading-none">
                            STRATEGY GROUP
                        </span>
                        <div class="h-[1.5px] w-full bg-gradient-to-r from-transparent via-crown-gold to-transparent my-1"></div>
                        <span class="hidden sm:block text-[7.5px] font-semibold tracking-[0.14em] text-crown-slate uppercase leading-none">
                            STRATEGY <span class="text-crown-gold mx-0.5">&bull;</span> IMPLEMENTATION <span class="text-crown-gold mx-0.5">&bull;</span> GROWTH
                        </span>
                    </div>
                </a>

                <!-- Desktop Navigation Links -->
                <nav class="hidden xl:flex items-center space-x-5 text-sm font-semibold text-crown-slate">
                    <a href="#offer" class="hover:text-crown-lightNavy transition-colors">Exclusive Offer</a>
                    <a href="#package" class="hover:text-crown-lightNavy transition-colors">Website Packages</a>
                    <a href="#recent-projects" class="hover:text-crown-lightNavy transition-colors">Recent Projects</a>
                    <a href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>" class="hover:text-crown-lightNavy transition-colors"><?= $publicBooking?"Book Online":"Start Booking" ?></a>
                </nav>

                <!-- Header actions including private administrator login -->
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <a
                        href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>"
                        class="hidden lg:inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-light-navy-gradient hover:opacity-95 text-white font-display font-bold text-sm shadow-md transition-transform active:scale-95"
                    >
                        <span><?= $publicBooking?"Book Order":"Start Booking" ?></span>
                        <i class="fa-solid fa-arrow-right text-xs text-crown-goldLight"></i>
                    </a>
                    <a id="crownstun-header-login" href="/admin.php" aria-label="Administrator login and customer orders" style="display:inline-flex!important;align-items:center;justify-content:center;flex-shrink:0;gap:6px;padding:10px 12px;border:1px solid #D49B27;border-radius:12px;background:#1A3A73;color:#fff;font-weight:700;font-size:14px;line-height:20px;text-decoration:none;white-space:nowrap"><i class="fa-solid fa-lock" aria-hidden="true"></i><span><?= !empty($_SESSION['admin']) && time() - ($_SESSION['admin_at'] ?? 0) <= 3600 ? 'Dashboard' : 'Login' ?></span></a>
                </div>
            </div>
        </div>
    </header>

    <!-- ===================================================================== -->
    <!-- 2. HERO SECTION (CRISP LIGHT NAVY & ICE-BLUE LUXURY)                  -->
    <!-- ===================================================================== -->
    <section id="offer" class="relative hero-light-radial pt-12 pb-20 sm:pt-16 sm:pb-24 border-b border-crown-iceBorder overflow-hidden">
        <!-- Subtle Decorative Crown Watermark -->
        <div class="pointer-events-none absolute top-12 left-1/2 -translate-x-1/2 opacity-[0.045]">
            <svg class="w-[540px] h-[400px] text-crown-navy" viewBox="0 0 84 68" fill="none">
                <path d="M13 45L6 17L26 30L42 8L58 30L78 17L71 45H13Z" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                <line x1="14" y1="53" x2="70" y2="53" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="21" y1="61" x2="63" y2="61" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
        </div>

        <div class="relative max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <!-- Top Badge -->
            <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-white border border-crown-iceBorder shadow-sm mb-7">
                <span class="w-2.5 h-2.5 rounded-full bg-crown-gold animate-pulse"></span>
                <span class="text-xs sm:text-sm font-bold tracking-wide text-crown-navy uppercase">
                    Website Packages for MSMEs, Entrepreneurs &amp; Organisations
                </span>
            </div>

            <!-- Main Headline -->
            <h1 class="font-display font-extrabold text-4xl sm:text-5xl md:text-6xl lg:text-7xl tracking-tight text-crown-deep max-w-4xl mx-auto leading-[1.12]">
                Your business deserves<br class="hidden sm:inline">
                <span class="text-crown-lightNavy">a professional website.</span>
            </h1>

            <!-- Subtext -->
            <p class="mt-5 text-base sm:text-xl text-crown-slate max-w-2xl mx-auto font-medium leading-relaxed">
                Professionally designed. Built for your business. Ready to grow.
            </p>

            <!-- Light Navy Price Spotlight Card -->
            <div class="mt-10 max-w-xl mx-auto">
                <div class="rounded-3xl p-[2px] bg-gradient-to-b from-crown-gold via-crown-lightNavy to-crown-navy shadow-navy-card">
                    <div class="rounded-[22px] bg-light-navy-gradient px-6 py-8 sm:px-10 sm:py-9 relative overflow-hidden text-white">
                        <!-- Ribbon / Free Domain Pill -->
                        <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-gold-gradient text-crown-deep font-display font-extrabold text-xs sm:text-sm tracking-wider uppercase shadow-md mb-4">
                            <i class="fa-solid fa-crown text-xs"></i>
                            <span>FREE DOMAIN FOR ONE YEAR</span>
                        </div>

                        <div class="flex flex-col items-center justify-center">
                            <span class="text-xs sm:text-sm uppercase tracking-[0.25em] text-blue-100 font-semibold"><?= $offer["open"]?"Year-End Offer Price Starting From":"Website Packages · Contact for Current Pricing" ?></span>
                            <div class="mt-1 flex items-baseline justify-center gap-2">
                                <?php if($offer["open"]):?><del class="text-lg sm:text-2xl font-display font-semibold text-blue-100">₹9,999</del><?php endif;?>
                                <span class="font-display font-extrabold text-5xl sm:text-6xl md:text-7xl text-white tracking-tight"><?= $offer["open"]?"₹4,999":"₹9,999" ?><span class="text-2xl sm:text-3xl text-crown-goldLight">/-</span></span>
                            </div>
                            <p class="mt-2 text-xs sm:text-sm text-blue-100/90">
                                Basic single-page website &bull; Up to 10 products &bull; Terms apply
                            </p>
                            <div class="mt-4 pt-3 border-t border-white/20 w-full text-center">
                                <p class="text-crown-goldLight font-display font-bold text-sm sm:text-base"><?= $offer["open"]?"Exclusive year-end offer · First 50 MSMEs only":"Year-end offer closed" ?></p>
                                <p class="mt-1 text-xs sm:text-sm text-blue-100"><?php if($offer["open"]):?>Valid until 31 December 2026 or the first 50 confirmed MSME bookings across all packages, whichever comes first.<?php else:?>Contact us for current pricing and booking assistance.<?php endif;?></p>
                                <?php if($offer["open"]&&$offer["known"]):?><p class="mt-3 text-white font-bold" aria-live="polite"><?=h($offer["remaining"])?> of 50 slots available</p><p class="text-xs text-blue-100"><?=h($offer["confirmed"])?> confirmed · <?=h(max(0,$offer["held"]-$offer["confirmed"]))?> reserved pending verification</p><?php elseif($offer["open"]):?><p class="mt-3 text-xs text-blue-100">Contact us to confirm remaining offer availability.</p><?php endif;?>
                            </div>
                        </div>

                        <div class="mt-5 border-t border-white/20 pt-4"><p class="font-display text-xl sm:text-2xl font-extrabold text-white"><?= $offer["open"]?"Start your website with ₹2,500 advance":"Contact us for current pricing" ?></p><p class="text-sm text-blue-100 mt-1">Remaining balance after final preview approval, before launch.</p><p class="text-xs text-blue-100 mt-3">Responsive design · Eligible domain for one year · Clear package pricing</p></div>
                        <!-- Primary & Secondary CTAs -->
                        <div class="mt-7 flex flex-col sm:flex-row items-center justify-center gap-3.5">
                            <a
                                href="#package"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-7 py-4 rounded-2xl bg-gold-gradient text-crown-deep font-display font-extrabold text-sm sm:text-base shadow-gold-btn hover:scale-[1.02] active:scale-95 transition-all"
                            >
                                <span>Compare Packages</span>
                                <i class="fa-solid fa-arrow-down"></i>
                            </a>
                            <a
                                href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-6 py-4 rounded-2xl border border-white/40 bg-white/10 hover:bg-white/20 text-white font-display font-bold text-sm sm:text-base transition-all"
                            >
                                <i class="fa-solid fa-arrow-right text-sm"></i>
                                <span><?= $offer["open"]?"Start My Website Booking":"Contact Crownstun" ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Strategy • Implementation • Growth Pill Strip -->
            <div class="mt-11 flex flex-wrap items-center justify-center gap-4 sm:gap-8 text-xs sm:text-sm font-bold tracking-[0.2em] text-crown-navy uppercase">
                <span>Strategy</span>
                <span class="w-2 h-2 rounded-full bg-crown-gold"></span>
                <span>Implementation</span>
                <span class="w-2 h-2 rounded-full bg-crown-gold"></span>
                <span>Growth</span>
            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- 3. PACKAGE INCLUDES GRID (ALL 10 FEATURES ON WHITE & ICE-BLUE CARDS)  -->
    <!-- ===================================================================== -->
    <section id="package" class="py-20 sm:py-24 bg-white relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Header -->
            <div class="text-center max-w-3xl mx-auto mb-14">
                <span class="text-xs font-bold tracking-[0.25em] text-crown-goldDark uppercase">Everything You Need To Launch</span>
                <h2 class="mt-2 font-display font-extrabold text-3xl sm:text-4xl md:text-5xl text-crown-deep">
                    Choose Your <span class="text-crown-lightNavy">Website Package</span>
                </h2>
                <p class="mt-4 text-crown-slate text-sm sm:text-base">
                    Choose according to your product catalogue size. Organisations without products can start with Basic and request additional features as needed.
                </p>
            </div>

            <div class="pricing-grid mb-8" aria-label="Website package comparison">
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
                    <a href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>" data-package="<?=h($key)?>" class="package-select pricing-button"><?= $offer["open"]?($publicBooking?"Book at ₹":"Start at ₹").h(number_format(crown_package_advance($plan["price"]))):"Contact us" ?> <span aria-hidden="true">→</span></a>
                </article>
                <?php endforeach;?>
            </div>
            <p class="text-center text-xs text-crown-slate mb-8">Base website development prices. Hosting, renewal, applicable taxes and optional extras must be disclosed before payment. No custom extras are charged without agreement.</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-8 text-center text-sm"><div class="rounded-xl bg-crown-ice p-4"><strong class="block text-crown-navy">50% advance</strong><span class="text-xs">Only the initial payment to start</span></div><div class="rounded-xl bg-crown-ice p-4"><strong class="block text-crown-navy">Preview before final payment</strong><span class="text-xs">Review your website before launch</span></div><div class="rounded-xl bg-crown-ice p-4"><a href="#recent-projects" class="font-bold text-crown-navy underline">Explore our real work</a><span class="block text-xs">Visit completed project websites</span></div></div><div class="rounded-2xl border border-crown-iceBorder bg-white p-6 mb-14">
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
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- 4. INTERACTIVE ORDER & DOMAIN CHECKER (WHATSAPP ORDER BUILDER)        -->
    <!-- ===================================================================== -->
    <section id="recent-projects" class="py-16 sm:py-24 bg-white border-t border-crown-iceBorder scroll-mt-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-5 mb-10">
            <div class="max-w-3xl">
                <p class="text-xs font-bold tracking-[0.25em] uppercase text-crown-goldDark">Selected work</p>
                <h2 class="mt-3 font-display font-extrabold text-3xl sm:text-5xl text-crown-deep leading-tight">Recent <span class="text-crown-lightNavy">Projects</span></h2>
                <p class="mt-4 text-sm sm:text-base text-crown-slate leading-relaxed">Explore examples of Crownstun's website design and development work across food, wellness, retail and education. Visit the project websites to review their design, content and customer experience.</p>
            </div>
            <a href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>" class="inline-flex items-center gap-2 font-semibold text-sm text-crown-navy">Start your own project <i class="fa-solid fa-arrow-right text-crown-goldDark" aria-hidden="true"></i></a>
        </div>
        <?php $publicProjects=[
            ['name'=>'N BAKE','category'=>'Bakery & confectionery','url'=>'https://www.nbake.in/','logo'=>'assets/project-logos/nbake.png','crop'=>false],
            ['name'=>'BENU’S NATURALS','category'=>'Natural products & wellness','url'=>'https://benusnaturals.com/','logo'=>'assets/project-logos/benus.png','crop'=>true],
            ['name'=>'GHARNIC','category'=>'Food & snacks','url'=>'https://www.gharnic.com/','logo'=>'assets/project-logos/gharnic.png','crop'=>false],
            ['name'=>'Swastha Learning Clinic','category'=>'Child development & education','url'=>'https://swasthalearning.com/','logo'=>'https://storage.googleapis.com/hostinger-agents-public-assets-prod/assets/efce85da-d7d2-48c0-a09c-e8c162251cba.png','crop'=>false]
        ];?>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
            <?php foreach($publicProjects as $project):?>
            <a href="<?=h($project['url'])?>" target="_blank" rel="noopener noreferrer" aria-label="<?=h('Visit '.$project['name'].' website (opens in a new tab)')?>" class="group flex flex-col items-center justify-center text-center bg-white border border-crown-iceBorder rounded-2xl px-3 py-5 sm:px-5 sm:py-6 min-w-0 hover:border-crown-gold hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-crown-navy transition-all">
                <span class="flex items-center justify-center w-full h-[80px] sm:h-[92px] mb-3">
                    <?php if($project['crop']):?>
                    <span role="img" aria-label="BENU’S NATURALS — Pure Goodness Naturally" style="display:block;position:relative;overflow:hidden;width:145px;height:68px;max-width:100%;flex-shrink:0;transform:scale(.84);transform-origin:center;">
                        <img src="<?=h($project['logo'])?>" alt="" aria-hidden="true" loading="lazy" decoding="async" style="position:absolute;display:block;width:215px;max-width:none;height:auto;left:-35px;top:-124px;" referrerpolicy="no-referrer" onerror="this.style.visibility='hidden'">
                    </span>
                    <?php else:?>
                    <img src="<?=h($project['logo'])?>" alt="<?=h($project['name'].' logo')?>" loading="lazy" decoding="async" class="max-w-full w-auto max-h-[65px] sm:max-h-[74px] object-contain" <?php if($project['name']==='GHARNIC'):?>style="filter:brightness(0) invert(20%);"<?php endif;?> referrerpolicy="no-referrer" onerror="this.style.visibility='hidden'">
                    <?php endif;?>
                </span>
                <span class="font-display font-bold text-sm sm:text-base text-crown-deep leading-snug"><?=h($project['name'])?></span>
                <span class="text-[11px] sm:text-xs mt-1 text-crown-slate leading-snug"><?=h($project['category'])?></span>
                <span class="text-[10px] sm:text-xs mt-3 font-semibold text-crown-navy">Visit website <i class="fa-solid fa-arrow-up-right-from-square text-crown-goldDark ml-1" aria-hidden="true"></i></span>
            </a>
            <?php endforeach;?>
        </div>
        <p class="mt-7 text-xs sm:text-sm text-crown-slate leading-relaxed">These projects illustrate different scopes of work. Advanced animation, video, custom portals and other bespoke features are not automatically included in standard website packages and require separate assessment and quotation.</p>
        <div class="mt-8 flex flex-wrap gap-3"><a href="#package" class="rounded-xl border border-crown-iceBorder bg-crown-ice px-5 py-3 text-sm font-bold text-crown-navy">Compare packages</a><a href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>" class="rounded-xl bg-crown-navy text-white px-5 py-3 text-sm font-bold">Book your website</a></div>
    </div>
</section>

<section class="py-12 sm:py-16 bg-crown-ice border-t border-crown-iceBorder"><div class="max-w-6xl mx-auto px-4 sm:px-6"><h2 class="text-center font-display font-extrabold text-3xl text-crown-deep mb-7">How booking works</h2><div class="grid grid-cols-1 md:grid-cols-3 gap-4"><?php foreach([['01','Choose your package','Select the website plan that fits your business.'],['02','Book with an advance','Enter four contact details. Pay the advance online when available, or request a secure payment link from our team.'],['03','We develop your website','Share your logo, content and domain preferences during onboarding. Approve the final preview before paying the balance.']] as $step):?><article class="bg-white border border-crown-iceBorder rounded-2xl p-6"><span class="font-bold text-crown-goldDark text-sm"><?=h($step[0])?></span><h3 class="font-display font-bold text-lg mt-2"><?=h($step[1])?></h3><p class="text-sm text-crown-slate mt-2"><?=h($step[2])?></p></article><?php endforeach;?></div></div></section>
<?php if(!$offer["open"]):?><div class="max-w-4xl mx-auto px-4 py-8 text-center"><h2 class="font-bold text-xl">Enquire for current pricing</h2><p class="mt-2 text-sm">The discounted booking offer is closed or unavailable. Contact Crownstun for a fresh quotation.</p><a class="inline-block mt-4 rounded-xl bg-crown-navy text-white px-6 py-3" href="https://wa.me/919072075455">Enquire on WhatsApp</a></div><?php endif;?>
<section id="order-builder" <?= !$offer["open"]?"hidden style=\"display:none\"":"" ?> class="py-20 sm:py-28 bg-crown-ice relative border-t border-crown-iceBorder">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Section Heading -->
            <div class="text-center max-w-3xl mx-auto mb-12">
                <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-crown-iceSoft border border-crown-iceBorder text-crown-navy text-xs font-bold uppercase tracking-widest">
                    <i class="fa-brands fa-whatsapp text-emerald-600"></i> Advance Payment &amp; Enquiries
                </span>
                <h2 class="mt-3 font-display font-extrabold text-3xl sm:text-4xl md:text-5xl text-crown-deep">
                    Book Your Website <span class="text-crown-lightNavy">in a Few Steps</span>
                </h2>
                <p class="mt-3 text-crown-slate text-sm sm:text-base">
                    Select a package and provide four contact details. <?= $publicBooking?"Continue to secure PayU checkout.":"Request a secure advance-payment link from our team; direct online checkout is temporarily unavailable." ?> Your website booking is confirmed only after payment verification.
                </p>
                <a href="https://wa.me/919072075455" target="_blank" rel="noopener noreferrer" class="mt-4 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm px-5 py-3 transition"><i class="fa-brands fa-whatsapp text-lg" aria-hidden="true"></i> Chat on WhatsApp</a>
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
                            <label for="packageChoice" class="block text-xs font-bold uppercase tracking-wider text-crown-navy">Website package</label>
                            <select id="packageChoice" class="w-full p-3 rounded-xl bg-white border border-crown-iceBorder text-sm">
                                <?php foreach(crown_packages() as $key=>$plan):?><option value="<?=h($key)?>"><?=h($plan['label'].' · ₹'.number_format($plan['price']).' · Up to '.$plan['limit'].' products')?></option><?php endforeach;?>
                            </select>
                            <input id="productCount" type="hidden" value="0">
                            <p id="packageLimit" class="text-xs text-crown-slate">Basic allows up to 10 catalogue products.</p>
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
                                        id="ownerName" maxlength="120"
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
                                        id="businessName" maxlength="160"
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
                                id="orderNotes" maxlength="2000"
                                rows="3"
                                placeholder="Tell us about your brand colours, reference links, or any special requests..."
                                class="w-full px-4 py-3 rounded-xl bg-crown-ice border border-crown-iceBorder focus:border-crown-lightNavy focus:ring-2 focus:ring-crown-lightNavy/20 text-crown-deep placeholder-slate-400 text-sm outline-none transition"
                            ></textarea>
                        </div>
                    </details><label class="flex items-start gap-3 text-xs text-crown-slate leading-relaxed"><input id="customerConsent" type="checkbox" required class="mt-1"><span>I agree that Crownstun may store the details I submit and contact me about this website request by phone, email or WhatsApp. <a href="privacy.php" target="_blank" rel="noopener" class="underline">Privacy notice</a>. Submitting an enquiry does not confirm a paid order. Online booking, if selected, is confirmed only after payment verification.</span></label>
<?php if($publicBooking):?><div class="rounded-xl p-4 border border-crown-iceBorder text-sm"><strong id="onlineBookingAmounts">Book online: ₹2,500 advance · ₹2,499 balance</strong><p class="mt-2">Base package only; custom media or other extras require an enquiry. Domain purchase is subject to availability and confirmation; premium charges require approval. Refund and cancellation terms: <a class="underline" href="booking-terms.php" target="_blank" rel="noopener">read booking terms</a>.</p><label class="flex gap-2 mt-3"><input type="checkbox" id="bookingTerms"> I agree to the booking terms and authorize this one-time payment through PayU.</label><button type="submit" id="payBookingBtn" class="mt-3 w-full py-3 rounded-xl bg-crown-navy text-white font-bold">Book Order · Pay ₹2,500 Advance</button><p id="customBookingNotice" class="hidden text-xs text-crown-slate mt-2">Submit an enquiry for custom scope and storage pricing before paying.</p></div><?php else:?><p class="rounded-xl border border-crown-iceBorder bg-crown-ice p-3 text-sm text-crown-slate">Direct online checkout is temporarily unavailable. Request your advance-payment link below. This saves your selected package and contact details; no payment is taken and no slot is reserved yet.</p><?php endif;?>
<input type="text" id="companyFax" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px" />
                        <button type="submit" id="submitApplicationBtn" class="w-full py-4 px-6 rounded-2xl <?= $publicBooking?'border border-crown-iceBorder bg-white text-crown-navy':'bg-crown-navy text-white' ?> font-display font-semibold text-sm flex items-center justify-center gap-2 transition disabled:opacity-60"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i><span><?= $publicBooking?"Ask a question":"Request Payment Link" ?></span></button>
                        <p class="text-xs text-center text-crown-slate">A payment-link request does not reserve a slot or confirm a paid order.</p>
                        <div id="applicationReceipt" role="status" aria-live="polite" class="hidden rounded-xl p-4 border border-emerald-300 bg-emerald-50 text-sm text-emerald-800"></div>
</form>
                </div>

                <!-- Right: Light Navy Live Order Summary Card & WhatsApp Checkout (5 cols) -->
                <div class="lg:col-span-5 sticky top-24">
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

                            <div class="py-3 space-y-2 text-xs text-blue-100"><div class="flex justify-between"><span>Booking advance</span><strong id="summaryAdvance">₹2,500</strong></div><div class="flex justify-between"><span>Remaining balance</span><strong id="summaryBalance">₹2,499</strong></div><p id="summaryCustom" class="hidden text-crown-goldLight">Custom upgrades and storage charges: quotation required. Amounts below exclude these charges.</p></div>
                            <!-- Total Payable -->
                            <div class="py-5 flex items-baseline justify-between">
                                <div>
                                    <span class="text-sm font-semibold text-blue-100 block">Total Payable</span>
                                    <span class="text-[11px] text-blue-200">Base package · additional scope quoted separately</span>
                                </div>
                                <div class="text-right">
                                    <span id="summaryTotal" class="font-display font-extrabold text-3xl sm:text-4xl text-gold-bright">₹4,999/-</span>
                                </div>
                            </div>

                            <?php if($publicBooking):?><button type="button" id="summaryBook" class="w-full rounded-xl bg-gold-gradient text-crown-deep font-bold py-4 mb-3">Continue to secure booking</button><?php endif;?>
                            <!-- Secondary CTA: Enquire on WhatsApp -->
                            <button
                                type="button"
                                id="placeWhatsappOrderBtn"
                                class="w-full py-4 px-6 rounded-2xl bg-white/10 hover:bg-white/20 border border-white/20 text-white font-display font-semibold text-sm flex items-center justify-center gap-2.5 transition-all active:scale-[0.98]"
                            >
                                <i class="fa-brands fa-whatsapp text-2xl"></i>
                                <span>Ask on WhatsApp</span>
                            </button>

                            <!-- Secondary Fallback: Copy Order Summary -->
                            <button
                                type="button"
                                id="copyOrderBtn"
                                class="mt-3 w-full py-3 px-4 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 transition"
                            >
                                <i id="copyIcon" class="fa-regular fa-copy"></i>
                                <span id="copyBtnText">Copy Order Summary</span>
                            </button>

                            <p class="mt-4 text-center text-[11px] text-blue-200">
                                <a href="https://wa.me/919072075455" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-semibold px-4 py-2"><i class="fa-brands fa-whatsapp text-lg" aria-hidden="true"></i> Chat on WhatsApp</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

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

    <section id="faq" class="py-14 bg-white border-t border-crown-iceBorder"><div class="max-w-3xl mx-auto px-4 sm:px-6"><h2 class="font-display font-extrabold text-3xl text-center mb-7">Frequently asked questions</h2><?php foreach([['Do I need to pay the full amount today?','No. The advance is 50% rounded up to the next rupee. The remaining balance is due after final preview approval, before launch.'],['Is the domain included?','One eligible standard domain for the first year is included, subject to availability. Premium domains, renewals and hosting charges are confirmed separately before payment.'],['Do I need to prepare content before booking?','No. Your logo, preferred domain, content and product details can be discussed during project onboarding.'],['Are animation, video and e-commerce included?','These are not automatically included. Custom scope and additional storage are assessed and quoted separately.'],['When will my website be ready?','Standard projects typically take 3–5 working days after receipt of the required content and details. Custom projects may take longer.'],['How is my booking confirmed?','A paid booking is confirmed only after payment verification. See the booking terms for cancellation and refund details.']] as $faq):?><details class="border-b border-crown-iceBorder py-4"><summary class="cursor-pointer font-semibold text-crown-navy"><?=h($faq[0])?></summary><p class="mt-2 text-sm leading-relaxed text-crown-slate"><?=h($faq[1])?></p></details><?php endforeach;?><p class="text-sm mt-5"><a href="booking-terms.php" class="underline text-crown-navy">Booking and refund terms</a></p></div></section>
    <footer class="bg-white border-t border-crown-iceBorder pt-12 pb-24 sm:pb-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row items-center justify-between gap-8">
                <!-- Full Crisp Vector CROWNSTUN Strategy Group Logo Lockup -->
                <div class="flex flex-col items-center md:items-start">
                    <div class="flex flex-col items-center">
                        <!-- Gold 3-Point Crown -->
                        <svg class="w-16 h-13 mb-1.5" viewBox="0 0 84 68" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M13 45L6 17L26 30L42 8L58 30L78 17L71 45H13Z" stroke="#D49B27" stroke-width="6.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <line x1="14" y1="53" x2="70" y2="53" stroke="#D49B27" stroke-width="5.5" stroke-linecap="round"/>
                            <line x1="21" y1="61" x2="63" y2="61" stroke="#D49B27" stroke-width="5" stroke-linecap="round"/>
                        </svg>
                        <span class="font-display font-extrabold text-2xl tracking-[0.08em] text-crown-deep leading-none">
                            CROWNSTUN
                        </span>
                        <span class="text-xs font-semibold tracking-[0.3em] text-crown-navy uppercase mt-1.5">
                            STRATEGY GROUP
                        </span>
                        <div class="h-[1.5px] w-64 bg-gradient-to-r from-transparent via-crown-gold to-transparent my-2"></div>
                        <span class="text-[9.5px] font-bold tracking-[0.18em] text-crown-slate uppercase">
                            STRATEGY <span class="text-crown-gold mx-1">&bull;</span> IMPLEMENTATION <span class="text-crown-gold mx-1">&bull;</span> GROWTH
                        </span>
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
                    <a href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>" class="font-semibold text-crown-navy hover:text-emerald-700 transition">
                        <i class="fa-brands fa-whatsapp text-emerald-600 mr-1.5"></i>Order Helpline: +91 90720 75455
                    </a>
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

    <!-- ===================================================================== -->
    <!-- FLOATING WHATSAPP QUICK-ACTION BUTTON                                 -->
    <!-- ===================================================================== -->
    <a
        href="<?= $offer["open"]?"#order-builder":"https://wa.me/919072075455" ?>"
        aria-label="Book your website"
        class="fixed bottom-5 right-5 z-50 flex items-center gap-2.5 bg-gold-gradient text-crown-deep font-display font-extrabold px-4 py-3.5 rounded-full shadow-2xl transition-transform hover:scale-105 active:scale-95"
    >
        <i class="fa-solid fa-calendar-check text-lg"></i>
        <span class="text-sm"><?= $offer["open"]?"Book Now":"Contact Us" ?></span>
    </a>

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
                <li><strong class="text-crown-deep">Renewal Policy:</strong> Domain renewal after the first year and hosting charges are confirmed separately before payment.</li>
                <li><strong class="text-crown-deep">Project Initiation &amp; Payment:</strong> 50% advance rounded up to the nearest whole rupee on the selected package; remaining balance upon final preview approval before launch. Custom media, additional storage and premium-domain charges require separate approval.</li>
                <li><strong class="text-crown-deep">Delivery Timeline:</strong> Standard turnaround time is 3–5 working days after receiving brand content, logo, and business details.</li>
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

            const summaryOwner = document.getElementById('summaryOwner');
            const summaryBusiness = document.getElementById('summaryBusiness');
            const summaryCategory = document.getElementById('summaryCategory');
            const summaryDomain = document.getElementById('summaryDomain');

            const domainPreviewUrl = document.getElementById('domainPreviewUrl');
            const domainStatusBadge = document.getElementById('domainStatusBadge');
            const checkDomainBtn = document.getElementById('checkDomainBtn');

            const formAlert = document.getElementById('formAlert');
            const formAlertText = document.getElementById('formAlertText');

            const placeWhatsappOrderBtn = document.getElementById('placeWhatsappOrderBtn');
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


            const packageCatalog = <?=json_encode(crown_packages(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?>;
            const packageChoice=document.getElementById('packageChoice'), productCount=document.getElementById('productCount'), requestVideo=document.getElementById('requestVideo'), requestAnimation=document.getElementById('requestAnimation'), requestCustom=document.getElementById('requestCustom'), storageMB=document.getElementById('storageMB');
            const money=n=>'₹'+Number(n).toLocaleString('en-IN');
            const selectedPackage=()=>packageCatalog[packageChoice.value]||packageCatalog.basic;
            function mediaSelection(){return requestVideo.checked||requestAnimation.checked||requestCustom.checked;}
            function updatePackageSummary(){
                const p=selectedPackage(), custom=mediaSelection(), count=Number(productCount.value), advance=Math.ceil(p.price/2);
                productCount.max=String(p.limit);
                document.getElementById('packageLimit').textContent=p.label+' allows up to '+p.limit+' catalogue products.'+(count>p.limit?' Choose a larger package.':'');
                document.getElementById('summaryPlan').textContent='Crownstun '+p.label;
                document.getElementById('summaryPackageLabel').textContent=p.name;
                document.getElementById('summaryPrice').textContent=money(p.price);
                document.getElementById('summaryTotal').textContent=money(p.price);
                document.getElementById('summaryProducts').textContent='Up to '+p.limit;
                document.getElementById('summaryAdvance').textContent=money(advance);
                document.getElementById('summaryBalance').textContent=money(p.price-advance);
                document.getElementById('summaryCustom').classList.toggle('hidden',!custom);
                document.getElementById('storageRequest').classList.toggle('hidden',!custom);
                if(!custom)storageMB.value='';
                const pay=document.getElementById('payBookingBtn'), notice=document.getElementById('customBookingNotice'), amounts=document.getElementById('onlineBookingAmounts');
                if(!pay){const fallback=document.getElementById('submitApplicationBtn');if(fallback)fallback.querySelector('span').textContent=custom?'Request Custom Quote':'Request Payment Link';}
                if(pay){pay.textContent='Book Order · Pay '+money(advance)+' Advance';pay.classList.toggle('hidden',custom);notice.classList.toggle('hidden',!custom);amounts.textContent='Book online: '+money(advance)+' advance · '+money(p.price-advance)+' balance';}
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
                const p=selectedPackage(); const notes = notesInput.value.trim() || 'Standard package scope';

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
            const normalSubmitLabel=directCheckoutAvailable?'Ask a question':'Request Payment Link';
            function showApplicationSuccess(reference, openWhatsApp, assistance=false) {
                document.getElementById('applicationSuccessTitle').textContent=assistance?'Payment link requested':'Request received';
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
            document.getElementById('summaryBook')?.addEventListener('click',()=>{document.getElementById('bookingTerms')?.scrollIntoView({block:'center'});document.getElementById('bookingTerms')?.focus({preventScroll:true});});
            orderForm.addEventListener('submit', e => {e.preventDefault(); submitApplication(false,e.submitter?.id==='payBookingBtn');});
            let requestId = null, lastPayload = null;
            function showOrderError(msg) { formAlertText.textContent = msg; formAlert.classList.remove('hidden'); formAlert.scrollIntoView({block:'center'}); }
            placeWhatsappOrderBtn.addEventListener('click', () => submitApplication(true));
            async function submitApplication(openWhatsApp,book=false) {
                if(book && !document.getElementById('bookingTerms')?.checked){showOrderError('Accept the booking terms before paying.');return;}
                if (savingApplication) return;
                const p=selectedPackage(), count=Number(productCount.value);
                if(productCount.value===''||!Number.isInteger(count)||count<0||count>p.limit){showOrderError('Choose a package that supports your product count. For more than 50 products, contact support for a custom quotation.');return;}
                if(book&&mediaSelection()){showOrderError('Submit an enquiry for custom media or additional scope before paying.');return;}
                if(storageMB.value&&!storageMB.validity.valid){showOrderError('Enter a valid estimated storage in MB.');return;}
                const phone = document.getElementById('customerPhone').value.trim();
                const email = document.getElementById('customerEmail').value.trim();
                let domain = formatDomainValue(domainInput.value);
                if (domain && !domain.includes('.')) domain += '.com';
                if (!ownerInput.value.trim() || !businessInput.value.trim() || !/^[+0-9 ()-]{7,24}$/.test(phone) || phone.replace(/\D/g,'').length < 7 || phone.replace(/\D/g,'').length > 15 || !email || !document.getElementById('customerEmail').validity.valid || !document.getElementById('customerConsent').checked) {showOrderError('Enter your name, business, valid mobile number, a valid email address, and agree to the privacy notice.'); return;}
                if (domain && !supportedDomain.test(domain)) {showOrderError('Enter a valid .com, .in or .org domain, or leave it blank for a domain suggestion.'); return;}
                const assistance=!book&&!openWhatsApp&&!directCheckoutAvailable&&!mediaSelection();
                const data = {booking_assistance:assistance,package:packageChoice.value, product_count:count, video:requestVideo.checked, animation:requestAnimation.checked, custom_quote:requestCustom.checked, storage_mb:storageMB.value, owner:ownerInput.value.trim(), business:businessInput.value.trim(), category:categorySelect.value, phone,email, location:document.getElementById('customerLocation').value.trim(), domain, notes:notesInput.value.trim(), consent:true, book, booking_terms:book, fax:document.getElementById('companyFax').value};
                const fingerprint = JSON.stringify(data);
                if (!requestId || lastPayload !== fingerprint) {requestId = crypto.randomUUID(); lastPayload = fingerprint;}
                data.request_id = requestId;
                if (!book && savedPayload===fingerprint && savedReference) {
                    showApplicationSuccess(savedReference,openWhatsApp,assistance);
                    return;
                }
                const messageSnapshot=buildOrderMessage();
                savingApplication=true;
                placeWhatsappOrderBtn.disabled = true;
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
                    const title=document.createElement('strong');title.className='block';title.textContent=assistance?'Payment link requested':'Request received';
                    const detail=document.createElement('p');detail.className='mt-1';detail.textContent='Reference: '+result.reference+(assistance?'. Our team will confirm scope and availability and arrange payment instructions. No payment taken.':'. Our team will contact you to confirm the next steps.');
                    const link=document.createElement('a');link.href=waUrl;link.textContent='Continue to WhatsApp (optional)';link.className='inline-block mt-2 underline font-bold';
                    applicationReceipt.append(title,detail,link);applicationReceipt.classList.remove('hidden');
                    showApplicationSuccess(result.reference,openWhatsApp,assistance);
                } catch(e) {showOrderError(e.message || 'Unable to save. Please retry.');}
                finally {if(payBtn)payBtn.disabled=false;savingApplication=false;placeWhatsappOrderBtn.disabled=false;submitApplicationBtn.disabled=false;submitApplicationBtn.querySelector('span').textContent=directCheckoutAvailable?normalSubmitLabel:(mediaSelection()?'Request Custom Quote':normalSubmitLabel);}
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