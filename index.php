<?php
/**
 * OrderPrintex - Homepage
 * Premium International Printing Studio Redesign
 * Focused on Customer Conversions, Clean URLs, Dynamic Products & Blog Showcase
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Printex | DTF & UV DTF Printing, Custom Apparel & Gifts";
$pageDesc  = "Delhi-based DTF and UV DTF printing for apparel brands and businesses. Explore custom T-shirts, branded gifts and artwork checks, then request a quote.";
$canonical = url('');
$pageSchemaKey = 'home';
$bodyClass = 'home-page';

require_once __DIR__ . '/includes/header.php';

// Fetch dynamic products from database (four featured products for Commercial Showcase)
$featuredProducts = db_fetch_all("
    SELECT p.id, p.sku, p.title, p.slug, p.short_desc, p.image_url, p.badge,
           p.starting_price, p.price_unit, p.min_order, c.name as category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.is_active = 1
    ORDER BY p.is_featured DESC, p.display_order ASC
    LIMIT 4
");

// Fetch 3 latest published blog posts
$latestBlogPosts = db_fetch_all("
    SELECT p.id, p.title, p.slug, p.excerpt, p.featured_image, p.read_time, p.created_at,
           c.name as category_name
    FROM blog_posts p
    LEFT JOIN blog_categories c ON p.category_id = c.id
    WHERE p.status = 'published'
    ORDER BY p.created_at DESC
    LIMIT 3
");

$heroHeading = get_setting('hero_heading', 'Premium DTF & UV DTF Transfers, Made in Delhi for All of India');
$heroDesc = get_setting('hero_description', 'Printex prints press-ready DTF and UV DTF transfers in bulk, with vivid colors, a soft-hand finish and strong wash durability. Trusted by apparel brands, print shops and promotional studios across India.');
?>

<!-- New informational introduction; original homepage follows unchanged. -->
<link rel="stylesheet" href="<?= url('assets/css/home-information.css?v=' . filemtime(__DIR__ . '/assets/css/home-information.css')) ?>">
<div class="homepage-information" id="homepage-information">
<!-- Meet Printex: Full-Width Photographic Banner Intro & Studio Philosophy -->
<section class="studio-intro-section" id="meet-printex-section" aria-labelledby="meet-printex-title">
  <!-- Cinematic Full-Width Photographic Banner (75–85vh Desktop) -->
  <div class="studio-photo-banner">
    <!-- Background Production Visual with Carefully Balanced Gradient Overlay -->
    <div class="studio-banner-bg" aria-hidden="true">
      <picture>
        <source srcset="<?= url('assets/images/dtf_fabric_print.webp') ?>" type="image/webp">
        <img src="<?= url('assets/images/dtf_fabric_print.jpg') ?>" alt="DTF printing process and garment transfer in Delhi studio" width="1200" height="896" fetchpriority="high">
      </picture>
      <div class="studio-banner-overlay"></div>
    </div>

    <!-- Banner Content Stage (Centered, Clean Semantic Typography) -->
    <div class="print-showcase-inner studio-banner-inner">
      <div class="studio-banner-content">
        <!-- 1. Overline -->
        <div class="print-eyebrow studio-banner-overline" data-print-motion>ABOUT PRINTEX &bull; DELHI PRINTING STUDIO</div>

        <!-- 2. Main Huge Semantic Heading -->
        <div class="studio-banner-heading-wrap" data-print-motion>
          <h2 id="meet-printex-title" class="studio-banner-heading">MEET PRINTEX.</h2>
        </div>

        <!-- 3. Subheading with Gold Italic Accent & Underline -->
        <div class="studio-banner-subheading-wrap" data-print-motion>
          <p class="studio-banner-subheading">Printing for <span class="studio-accent-brand"><em>your brand.</em></span></p>
        </div>
      </div>
    </div>
  </div>

  <!-- Studio Philosophy Section (Refined Layout Underneath the Banner) -->
  <div class="studio-philosophy-section">
    <div class="print-showcase-inner">
      <div class="studio-bottom-editorial" data-print-motion>
        <!-- Left: Studio Philosophy & Button -->
        <div class="studio-bottom-left">
          <div class="studio-kicker-label">&mdash; STUDIO PHILOSOPHY</div>
          <p class="studio-philosophy-p">Printex is a Delhi-based printing studio specializing in DTF garment transfers and UV DTF decals.</p>
          <p class="studio-philosophy-p">We help apparel brands, print shops, creators and businesses turn artwork into custom clothing, branded products and corporate gifts.</p>
          <p class="studio-philosophy-p">From artwork checks to colour and finish checks, we take care of the details that make a print ready for your customers.</p>
          <a class="print-explore studio-more-btn" href="<?= url('about') ?>"><span>More about Printex</span><span aria-hidden="true">&nearr;</span></a>
        </div>

        <!-- Right: Made for Bulk Orders Feature Box -->
        <div class="studio-bottom-right">
          <div class="studio-bulk-card">
            <h3 class="bulk-card-title">MADE FOR BULK ORDERS</h3>
            <p class="bulk-card-text">Soft-hand finish &bull; Strong adhesion &bull; Wash-durable &bull; Consistent batches</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="print-showcase" aria-labelledby="print-showcase-title">
  <div class="print-showcase-inner">
    <header class="print-showcase-heading" data-print-motion>
      <div class="print-eyebrow">OUR SPECIALTIES &bull; WHAT WE DO</div>
      <h2 id="print-showcase-title">Our DTF, UV DTF and<br>Custom Printing Services</h2>
      <p>From DTF transfers for apparel to UV DTF decals for hard surfaces, we handle printing, curing and quality checks under one roof in Delhi.</p>
    </header>

    <div class="services-sticky-showcase">
      <!-- Left Column: Sticky Featured Image Stage -->
      <div class="services-sticky-visual-column">
        <div class="services-sticky-frame">
          <div class="services-image-deck">
            <figure class="services-deck-slide active" data-service-index="0">
              <picture>
                <source srcset="<?= url('assets/images/dtf_fabric_print.webp') ?>" type="image/webp">
                <img src="<?= url('assets/images/dtf_fabric_print.jpg') ?>" alt="Custom DTF transfer printed on a dark T-shirt" width="1200" height="896" loading="lazy" decoding="async">
              </picture>
              <figcaption><span>PRINTEX &bull; GARMENT TRANSFERS</span><span aria-hidden="true">01</span></figcaption>
            </figure>
            <figure class="services-deck-slide" data-service-index="1">
              <picture>
                <source srcset="<?= url('assets/images/uv_dtf_drinkware.webp') ?>" type="image/webp">
                <img src="<?= url('assets/images/uv_dtf_drinkware.jpg') ?>" alt="UV DTF decal applied on a bottle" width="1200" height="896" loading="lazy" decoding="async">
              </picture>
              <figcaption><span>PRINTEX &bull; HARD-SURFACE DECALS</span><span aria-hidden="true">02</span></figcaption>
            </figure>
            <figure class="services-deck-slide" data-service-index="2">
              <picture>
                <source srcset="<?= url('assets/images/streetwear_tee.webp') ?>" type="image/webp">
                <img src="<?= url('assets/images/streetwear_tee.jpg') ?>" alt="Black custom printed graphic T-shirt" width="1200" height="896" loading="lazy" decoding="async">
              </picture>
              <figcaption><span>PRINTEX &bull; CUSTOM APPAREL</span><span aria-hidden="true">03</span></figcaption>
            </figure>
            <figure class="services-deck-slide" data-service-index="3">
              <picture>
                <source srcset="<?= url('assets/images/corporate_swag_kit.webp') ?>" type="image/webp">
                <img src="<?= url('assets/images/corporate_swag_kit.jpg') ?>" alt="Corporate welcome kit with printed mug and diary" width="1200" height="896" loading="lazy" decoding="async">
              </picture>
              <figcaption><span>PRINTEX &bull; BUSINESS &amp; GIFTING</span><span aria-hidden="true">04</span></figcaption>
            </figure>
          </div>
        </div>
      </div>

      <!-- Right Column: Scrolling Service Descriptions -->
      <div class="services-scroll-column">
        <!-- Service 01: DTF Printing -->
        <article class="print-story print-story-step active active-service" data-service-step="0" aria-labelledby="print-service-1">
          <div class="print-mobile-visual">
            <picture>
              <source srcset="<?= url('assets/images/dtf_fabric_print.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/dtf_fabric_print.jpg') ?>" alt="Custom DTF transfer printed on a dark T-shirt" width="1200" height="896" loading="lazy" decoding="async">
            </picture>
          </div>
          <div class="print-story-copy">
            <div class="print-story-kicker"><span class="print-story-number" aria-hidden="true">01</span><span class="print-eyebrow">GARMENT TRANSFERS</span></div>
            <h3 id="print-service-1">DTF Printing</h3>
            <p class="print-story-description">Direct-to-film (DTF) printing puts artwork onto transfer film, ready to heat-press onto garments. Fine detail and vivid colour make it a practical choice for apparel brands and print shops.</p>
            <div class="print-applications"><span class="print-applications-label">MADE FOR</span><ul><li>T-shirts &amp; hoodies</li><li>Cotton &amp; blends</li></ul></div>
            <a class="print-explore" href="<?= service_url('dtf-printing') ?>"><span>Explore DTF Printing</span><span aria-hidden="true">&nearr;</span></a>
          </div>
        </article>

        <!-- Service 02: UV DTF Printing -->
        <article class="print-story print-story-step" data-service-step="1" aria-labelledby="print-service-2">
          <div class="print-mobile-visual">
            <picture>
              <source srcset="<?= url('assets/images/uv_dtf_drinkware.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/uv_dtf_drinkware.jpg') ?>" alt="UV DTF decal applied on a bottle" width="1200" height="896" loading="lazy" decoding="async">
            </picture>
          </div>
          <div class="print-story-copy">
            <div class="print-story-kicker"><span class="print-story-number" aria-hidden="true">02</span><span class="print-eyebrow">HARD-SURFACE DECALS</span></div>
            <h3 id="print-service-2">UV DTF Printing</h3>
            <p class="print-story-description">UV DTF printing creates ready-to-apply decals with a glossy, raised finish. Transfer designs onto bottles, glass, packaging and other suitable hard surfaces without a heat press.</p>
            <div class="print-applications"><span class="print-applications-label">MADE FOR</span><ul><li>Bottles &amp; glass</li><li>Packaging &amp; promotional products</li></ul></div>
            <a class="print-explore" href="<?= service_url('uv-dtf-printing') ?>"><span>Explore UV DTF Printing</span><span aria-hidden="true">&nearr;</span></a>
          </div>
        </article>

        <!-- Service 03: T-Shirt Printing -->
        <article class="print-story print-story-step" data-service-step="2" aria-labelledby="print-service-3">
          <div class="print-mobile-visual">
            <picture>
              <source srcset="<?= url('assets/images/streetwear_tee.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/streetwear_tee.jpg') ?>" alt="Black custom printed graphic T-shirt" width="1200" height="896" loading="lazy" decoding="async">
            </picture>
          </div>
          <div class="print-story-copy">
            <div class="print-story-kicker"><span class="print-story-number" aria-hidden="true">03</span><span class="print-eyebrow">CUSTOM APPAREL</span></div>
            <h3 id="print-service-3">T-Shirt Printing</h3>
            <p class="print-story-description">Custom garment printing for brand merchandise, team clothing and personalized gifts. Bring your logo or illustration to cotton tees, oversized styles and company polos.</p>
            <div class="print-applications"><span class="print-applications-label">MADE FOR</span><ul><li>Brand merchandise</li><li>Personal gifts</li><li>Team apparel</li></ul></div>
            <a class="print-explore" href="<?= service_url('t-shirt-printing') ?>"><span>Explore T-Shirt Printing</span><span aria-hidden="true">&nearr;</span></a>
          </div>
        </article>

        <!-- Service 04: Corporate Printing -->
        <article class="print-story print-story-step" data-service-step="3" aria-labelledby="print-service-4">
          <div class="print-mobile-visual">
            <picture>
              <source srcset="<?= url('assets/images/corporate_swag_kit.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/corporate_swag_kit.jpg') ?>" alt="Corporate welcome kit with printed mug and diary" width="1200" height="896" loading="lazy" decoding="async">
            </picture>
          </div>
          <div class="print-story-copy">
            <div class="print-story-kicker"><span class="print-story-number" aria-hidden="true">04</span><span class="print-eyebrow">BUSINESS &amp; GIFTING</span></div>
            <h3 id="print-service-4">Corporate Printing</h3>
            <p class="print-story-description">Branded welcome kits, mugs, bottles, notebooks and gifts for teams, events and clients, with careful brand-color matching.</p>
            <div class="print-applications"><span class="print-applications-label">MADE FOR</span><ul><li>Business branding</li><li>Events</li><li>Corporate gifting</li></ul></div>
            <a class="print-explore" href="<?= service_url('corporate-printing') ?>"><span>Explore Corporate Printing</span><span aria-hidden="true">&nearr;</span></a>
          </div>
        </article>
      </div>
    </div>
  </div>
</section>

<section class="printing-process" aria-labelledby="printing-process-title">
  <div class="print-showcase-inner">
    <header class="printing-process-heading" data-print-motion>
      <div><div class="print-eyebrow">CARE AT EVERY STAGE</div><h2 id="printing-process-title">Our Printing Process</h2></div>
      <p>From the first file check to the final package, attention to detail runs through every stage of your print.</p>
    </header>
    <div class="printing-timeline-wrapper">
      <div class="timeline-scroll-track" aria-hidden="true">
        <div class="timeline-scroll-bar" id="timelineScrollBar"></div>
      </div>
      <ol class="printing-timeline">
        <li class="printing-stage" data-print-motion>
          <div class="printing-stage-marker">
            <div class="stage-marker-circle">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16h16V8z"/><path d="M14 2v6h6M8 12h5m-5 4h3"/><path d="m14 15 2 2 4-4"/></svg>
            </div>
            <span>01</span>
          </div>
          <div class="printing-stage-content">
            <h3>File Check &amp; Prepress</h3>
            <p>We review your artwork for resolution, transparency and sheet layout before printing, so problems get fixed before they cost you a reprint.</p>
          </div>
        </li>
        <li class="printing-stage" data-print-motion>
          <div class="printing-stage-marker">
            <div class="stage-marker-circle">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3C7 3 3 6.5 3 11a8 8 0 0 0 8 8h2a2 2 0 0 0 1-3.7 1.5 1.5 0 0 1 1-2.8h3c4 0 4-9.5-6-9.5Z"/><path d="M7 9h.01M10 6h.01M15 6h.01M18 9h.01"/></svg>
            </div>
            <span>02</span>
          </div>
          <div class="printing-stage-content">
            <h3>Color &amp; Material Selection</h3>
            <p>Calibrated color profiles and premium inks give you sharp detail, smooth gradients and vivid color that stays consistent from batch to batch.</p>
          </div>
        </li>
        <li class="printing-stage" data-print-motion>
          <div class="printing-stage-marker">
            <div class="stage-marker-circle">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 8 3v6c0 4-8 9-8 9s-8-5-8-9V6z"/><path d="m8 11 3 3 5-5"/></svg>
            </div>
            <span>03</span>
          </div>
          <div class="printing-stage-content">
            <h3>Production &amp; Quality Control</h3>
            <p>During production and before packing, we check adhesion, colour accuracy and finish to support consistent results across your order.</p>
          </div>
        </li>
        <li class="printing-stage" data-print-motion>
          <div class="printing-stage-marker">
            <div class="stage-marker-circle">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10M8 5l9 4"/></svg>
            </div>
            <span>04</span>
          </div>
          <div class="printing-stage-content">
            <h3>Pack &amp; Ship</h3>
            <p>Secure packaging, clear labeling and tracking help your prints arrive ready to use. Courier delivery is available across India.</p>
          </div>
        </li>
      </ol>
    </div>
    <div class="printing-process-note" data-print-motion>
      <span class="print-eyebrow">PRINTING FOR YOUR BUSINESS</span>
      <p>Gang sheets, branded apparel and corporate merchandise support your product range, team needs and promotional projects. A dependable print partner for apparel brands, designers, print shops and corporate teams who need consistent quality at scale.</p>
      <span>Free prepress file check</span>
    </div>
  </div>
</section>

<section class="print-solutions" id="print-solutions-section" data-print-motion aria-labelledby="print-solutions-title">
  <div class="print-showcase-inner">
    <header class="solutions-heading">
      <span class="print-eyebrow">PRINTING SOLUTIONS &amp; APPLICATIONS</span>
      <h2 id="print-solutions-title">Custom Printing for Brands,<br>Businesses &amp; <em>Every Occasion</em></h2>
      <p>From a personal gift to your next collection, put your design where it belongs.</p>
    </header>

    <div class="expanding-gallery-container" role="region" aria-label="Printing Applications Gallery">
      <!-- ROW 1 -->
      <div class="expanding-gallery-row" data-gallery-row="1">
        <!-- 1. Personal Gifts (Default Expanded Panel) -->
        <article class="gallery-panel active" data-panel-index="0" tabindex="0" role="button" aria-expanded="true" aria-label="Personal Gifts: Print a personal design for someone special.">
          <div class="gallery-panel-bg">
            <picture>
              <source srcset="<?= url('assets/images/custom_stickers.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/custom_stickers.jpg') ?>" alt="Personal Gifts - Personalized gift stickers and customized products" width="1200" height="896" loading="lazy">
            </picture>
            <div class="gallery-panel-overlay"></div>
          </div>
          <div class="gallery-vertical-label" aria-hidden="true">
            <span class="gallery-panel-vtitle">Personal Gifts</span>
          </div>
          <div class="gallery-panel-content">
            <div class="gallery-panel-header">
              <span class="gallery-panel-tag">PERSONAL GIFTS</span>
            </div>
            <h3 class="gallery-panel-title">Personal Gifts</h3>
            <p class="gallery-panel-desc">Print a personal design for someone special.</p>
            <div class="gallery-panel-footer">
              <a class="gallery-panel-link" href="<?= url('contact') ?>" data-app-name="Personal Gifts"><span>Inquire About Personal Gifts</span><span aria-hidden="true">&nearr;</span></a>
            </div>
          </div>
        </article>

        <!-- 2. Couple T-Shirts -->
        <article class="gallery-panel" data-panel-index="1" tabindex="0" role="button" aria-expanded="false" aria-label="Couple T-Shirts: Matching designs for two.">
          <div class="gallery-panel-bg">
            <picture>
              <source srcset="<?= url('assets/images/custom_tshirt_apparel.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/custom_tshirt_apparel.jpg') ?>" alt="Couple T-Shirts - Matching studio apparel and designs for two" width="1200" height="896" loading="lazy">
            </picture>
            <div class="gallery-panel-overlay"></div>
          </div>
          <div class="gallery-vertical-label" aria-hidden="true">
            <span class="gallery-panel-vtitle">Couple T-Shirts</span>
          </div>
          <div class="gallery-panel-content">
            <div class="gallery-panel-header">
              <span class="gallery-panel-tag">COUPLE APPAREL</span>
            </div>
            <h3 class="gallery-panel-title">Couple T-Shirts</h3>
            <p class="gallery-panel-desc">Matching designs for two.</p>
            <div class="gallery-panel-footer">
              <a class="gallery-panel-link" href="<?= service_url('t-shirt-printing') ?>" data-app-name="Couple T-Shirts"><span>Explore Couple T-Shirts</span><span aria-hidden="true">&nearr;</span></a>
            </div>
          </div>
        </article>

        <!-- 3. Occasion Gifts -->
        <article class="gallery-panel" data-panel-index="2" tabindex="0" role="button" aria-expanded="false" aria-label="Occasion Gifts: Personalized prints for celebrations.">
          <div class="gallery-panel-bg">
            <picture>
              <source srcset="<?= url('assets/images/dtf_fabric_print.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/dtf_fabric_print.jpg') ?>" alt="Occasion Gifts - Birthday and celebration custom prints" width="1200" height="896" loading="lazy">
            </picture>
            <div class="gallery-panel-overlay"></div>
          </div>
          <div class="gallery-vertical-label" aria-hidden="true">
            <span class="gallery-panel-vtitle">Occasion Gifts</span>
          </div>
          <div class="gallery-panel-content">
            <div class="gallery-panel-header">
              <span class="gallery-panel-tag">OCCASION GIFTS</span>
            </div>
            <h3 class="gallery-panel-title">Occasion Gifts</h3>
            <p class="gallery-panel-desc">Personalized prints for celebrations.</p>
            <div class="gallery-panel-footer">
              <a class="gallery-panel-link" href="<?= url('contact') ?>" data-app-name="Occasion Gifts"><span>Inquire About Occasion Gifts</span><span aria-hidden="true">&nearr;</span></a>
            </div>
          </div>
        </article>

        <!-- 4. Wedding Packages -->
        <article class="gallery-panel" data-panel-index="3" tabindex="0" role="button" aria-expanded="false" aria-label="Wedding Packages: Coordinated printing for your wedding occasion.">
          <div class="gallery-panel-bg">
            <picture>
              <source srcset="<?= url('assets/images/packaging_box.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/packaging_box.jpg') ?>" alt="Wedding Packages - Customized wedding gift and box packaging" width="1200" height="896" loading="lazy">
            </picture>
            <div class="gallery-panel-overlay"></div>
          </div>
          <div class="gallery-vertical-label" aria-hidden="true">
            <span class="gallery-panel-vtitle">Wedding Packages</span>
          </div>
          <div class="gallery-panel-content">
            <div class="gallery-panel-header">
              <span class="gallery-panel-tag">WEDDING SUITES</span>
            </div>
            <h3 class="gallery-panel-title">Wedding Packages</h3>
            <p class="gallery-panel-desc">Coordinated printing for your wedding occasion.</p>
            <div class="gallery-panel-footer">
              <a class="gallery-panel-link" href="<?= url('contact') ?>" data-app-name="Wedding Packages"><span>Inquire About Wedding Packages</span><span aria-hidden="true">&nearr;</span></a>
            </div>
          </div>
        </article>
      </div>

      <!-- ROW 2 -->
      <div class="expanding-gallery-row" data-gallery-row="2">
        <!-- 5. Corporate Gifts -->
        <article class="gallery-panel" data-panel-index="4" tabindex="0" role="button" aria-expanded="false" aria-label="Corporate Gifts: Branded gifts for clients and teams.">
          <div class="gallery-panel-bg">
            <picture>
              <source srcset="<?= url('assets/images/corporate_swag_kit.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/corporate_swag_kit.jpg') ?>" alt="Corporate Gifts - Branded corporate welcome kits and gift sets" width="1200" height="896" loading="lazy">
            </picture>
            <div class="gallery-panel-overlay"></div>
          </div>
          <div class="gallery-vertical-label" aria-hidden="true">
            <span class="gallery-panel-vtitle">Corporate Gifts</span>
          </div>
          <div class="gallery-panel-content">
            <div class="gallery-panel-header">
              <span class="gallery-panel-tag">CORPORATE SWAG</span>
            </div>
            <h3 class="gallery-panel-title">Corporate Gifts</h3>
            <p class="gallery-panel-desc">Branded gifts for clients and teams.</p>
            <div class="gallery-panel-footer">
              <a class="gallery-panel-link" href="<?= service_url('corporate-printing') ?>" data-app-name="Corporate Gifts"><span>Explore Corporate Printing</span><span aria-hidden="true">&nearr;</span></a>
            </div>
          </div>
        </article>

        <!-- 6. Custom T-Shirts -->
        <article class="gallery-panel" data-panel-index="5" tabindex="0" role="button" aria-expanded="false" aria-label="Custom T-Shirts: Your artwork on everyday apparel.">
          <div class="gallery-panel-bg">
            <picture>
              <source srcset="<?= url('assets/images/streetwear_tee.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/streetwear_tee.jpg') ?>" alt="Custom T-Shirts - Premium graphic tees and custom apparel" width="1200" height="896" loading="lazy">
            </picture>
            <div class="gallery-panel-overlay"></div>
          </div>
          <div class="gallery-vertical-label" aria-hidden="true">
            <span class="gallery-panel-vtitle">Custom T-Shirts</span>
          </div>
          <div class="gallery-panel-content">
            <div class="gallery-panel-header">
              <span class="gallery-panel-tag">CUSTOM APPAREL</span>
            </div>
            <h3 class="gallery-panel-title">Custom T-Shirts</h3>
            <p class="gallery-panel-desc">Your artwork on everyday apparel.</p>
            <div class="gallery-panel-footer">
              <a class="gallery-panel-link" href="<?= service_url('t-shirt-printing') ?>" data-app-name="Custom T-Shirts"><span>Explore T-Shirt Printing</span><span aria-hidden="true">&nearr;</span></a>
            </div>
          </div>
        </article>

        <!-- 7. Printed Mugs -->
        <article class="gallery-panel" data-panel-index="6" tabindex="0" role="button" aria-expanded="false" aria-label="Printed Mugs: Personal messages and logos on drinkware.">
          <div class="gallery-panel-bg">
            <picture>
              <source srcset="<?= url('assets/images/uv_dtf_drinkware.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/uv_dtf_drinkware.jpg') ?>" alt="Printed Mugs - Personalized printed mugs, tumblers and drinkware" width="1200" height="896" loading="lazy">
            </picture>
            <div class="gallery-panel-overlay"></div>
          </div>
          <div class="gallery-vertical-label" aria-hidden="true">
            <span class="gallery-panel-vtitle">Printed Mugs</span>
          </div>
          <div class="gallery-panel-content">
            <div class="gallery-panel-header">
              <span class="gallery-panel-tag">DRINKWARE &amp; MUGS</span>
            </div>
            <h3 class="gallery-panel-title">Printed Mugs</h3>
            <p class="gallery-panel-desc">Personal messages and logos on drinkware.</p>
            <div class="gallery-panel-footer">
              <a class="gallery-panel-link" href="<?= service_url('uv-dtf-printing') ?>" data-app-name="Printed Mugs"><span>Explore UV DTF Printing</span><span aria-hidden="true">&nearr;</span></a>
            </div>
          </div>
        </article>

        <!-- 8. Branded Merchandise (Default Expanded Panel for Row 2) -->
        <article class="gallery-panel active" data-panel-index="7" tabindex="0" role="button" aria-expanded="true" aria-label="Branded Merchandise: Products that carry your business identity.">
          <div class="gallery-panel-bg">
            <picture>
              <source srcset="<?= url('assets/images/branding_stationery.webp') ?>" type="image/webp">
              <img src="<?= url('assets/images/branding_stationery.jpg') ?>" alt="Branded Merchandise - Custom promotional products and stationery" width="1200" height="896" loading="lazy">
            </picture>
            <div class="gallery-panel-overlay"></div>
          </div>
          <div class="gallery-vertical-label" aria-hidden="true">
            <span class="gallery-panel-vtitle">Branded Merchandise</span>
          </div>
          <div class="gallery-panel-content">
            <div class="gallery-panel-header">
              <span class="gallery-panel-tag">BRANDED MERCH</span>
            </div>
            <h3 class="gallery-panel-title">Branded Merchandise</h3>
            <p class="gallery-panel-desc">Products that carry your business identity.</p>
            <div class="gallery-panel-footer">
              <a class="gallery-panel-link" href="<?= service_url('corporate-printing') ?>" data-app-name="Branded Merchandise"><span>Explore Corporate Merchandise</span><span aria-hidden="true">&nearr;</span></a>
            </div>
          </div>
        </article>
      </div>
    </div>
  </div>
</section>

<section class="print-faq" aria-labelledby="print-faq-title">
  <div class="print-showcase-inner print-faq-layout">
    <header data-print-motion>
      <div class="print-eyebrow">BEFORE YOU PRINT</div>
      <h2 id="print-faq-title">A little clarity.<br><em>A better print.</em></h2>
      <p>Artwork, materials and ordering — your questions, answered.</p>
    </header>
    <div class="print-faq-list">
      <article class="faq-item active" data-category="all">
        <h3>
          <button type="button" class="faq-trigger" id="home-faq-question-0" aria-expanded="true" aria-controls="home-faq-answer-0">
            <span>What's the difference between DTF and UV DTF?</span>
            <span class="print-faq-icon" aria-hidden="true">+</span>
          </button>
        </h3>
        <div class="print-faq-panel" id="home-faq-answer-0" role="region" aria-labelledby="home-faq-question-0">
          <div class="print-faq-answer">
            <p><strong>DTF (Direct-to-Film)</strong> is designed for apparel and fabrics (cotton, poly, canvas, hoodies). Artwork is printed onto PET transfer film and heat-pressed onto garments. <strong>UV DTF</strong> creates peel-and-stick decals for hard, non-porous surfaces such as glass, metal sipper bottles, acrylic, ceramic, wood, and rigid packaging with no heat press required.</p>
          </div>
        </div>
      </article>

      <article class="faq-item" data-category="all">
        <h3>
          <button type="button" class="faq-trigger" id="home-faq-question-1" aria-expanded="false" aria-controls="home-faq-answer-1">
            <span>What file formats and specifications should I upload?</span>
            <span class="print-faq-icon" aria-hidden="true">+</span>
          </button>
        </h3>
        <div class="print-faq-panel" id="home-faq-answer-1" role="region" aria-labelledby="home-faq-question-1">
          <div class="print-faq-answer">
            <p>We accept <strong>PNG, PDF, AI, PSD, and SVG</strong> up to 25 MB via our upload form. For best results, supply artwork at <strong>300 DPI</strong> at 100% target print size with a <strong>transparent background</strong>. Convert all typography to outlines in vector formats, and embed color profiles. Every submitted file receives a complimentary prepress check before production.</p>
          </div>
        </div>
      </article>

      <article class="faq-item" data-category="all">
        <h3>
          <button type="button" class="faq-trigger" id="home-faq-question-2" aria-expanded="false" aria-controls="home-faq-answer-2">
            <span>How fast is turnaround and do you deliver across India?</span>
            <span class="print-faq-icon" aria-hidden="true">+</span>
          </button>
        </h3>
        <div class="print-faq-panel" id="home-faq-answer-2" role="region" aria-labelledby="home-faq-question-2">
          <div class="print-faq-answer">
            <p>Standard production time is <strong>24–48 hours</strong> for DTF gang sheets and UV DTF decals once artwork is approved. Custom garment printing and corporate welcome kits generally dispatch within <strong>2–4 business days</strong>. We ship PAN-India with express tracked courier partners directly to your doorstep.</p>
          </div>
        </div>
      </article>

      <article class="faq-item" data-category="all">
        <h3>
          <button type="button" class="faq-trigger" id="home-faq-question-3" aria-expanded="false" aria-controls="home-faq-answer-3">
            <span>Is there a Minimum Order Quantity (MOQ)?</span>
            <span class="print-faq-icon" aria-hidden="true">+</span>
          </button>
        </h3>
        <div class="print-faq-panel" id="home-faq-answer-3" role="region" aria-labelledby="home-faq-question-3">
          <div class="print-faq-answer">
            <p>No large minimums! You can order single DTF gang sheets (from 1 meter) and single UV DTF sheets. Custom streetwear and combed cotton T-shirts start at just 5 pieces for custom runs, making us an ideal partner for startup brands, boutique studios, and test collections.</p>
          </div>
        </div>
      </article>

      <article class="faq-item" data-category="all">
        <h3>
          <button type="button" class="faq-trigger" id="home-faq-question-4" aria-expanded="false" aria-controls="home-faq-answer-4">
            <span>How durable are DTF transfers and how should I wash them?</span>
            <span class="print-faq-icon" aria-hidden="true">+</span>
          </button>
        </h3>
        <div class="print-faq-panel" id="home-faq-answer-4" role="region" aria-labelledby="home-faq-question-4">
          <div class="print-faq-answer">
            <p>Our DTF transfers are tested for <strong>50+ machine washes</strong> without cracking or color loss when heat-pressed properly. For maximum longevity, wash garments inside-out in cold or lukewarm water, tumble dry on low or line dry in shade, and do not iron directly on the printed graphic.</p>
          </div>
        </div>
      </article>

      <article class="faq-item" data-category="all">
        <h3>
          <button type="button" class="faq-trigger" id="home-faq-question-5" aria-expanded="false" aria-controls="home-faq-answer-5">
            <span>Can I gang multiple designs onto one single roll or sheet?</span>
            <span class="print-faq-icon" aria-hidden="true">+</span>
          </button>
        </h3>
        <div class="print-faq-panel" id="home-faq-answer-5" role="region" aria-labelledby="home-faq-question-5">
          <div class="print-faq-answer">
            <p>Yes! Gang sheets are our specialty. You can pack as many different graphics, chest logos, sleeve prints, and neck tags onto a 22-inch wide roll as will fit, with no per-design setup fees. Simply leave at least 0.25 to 0.5 inches of spacing between graphics for easy cutting.</p>
          </div>
        </div>
      </article>
    </div>
  </div>
</section>

</div>

<!-- Original homepage: preserved from project history. -->
<!-- ========================================================================
     SECTION 1: FULL-WIDTH EDITORIAL HERO SECTION
     ======================================================================== -->
<section class="hero-section">
  <div class="container">
    <div class="hero-grid">
      <!-- Left Content -->
      <div class="hero-content reveal slide-right">
        <div class="hero-badge-pill">
          <svg style="width:14px;height:14px;fill:var(--gold);" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
          </svg>
          DELHI-BASED DTF &amp; UV DTF SPECIALISTS
        </div>
        
        <h1 class="hero-title">
          Premium DTF &amp; UV DTF Transfers, Made in <span class="accent-serif">Delhi</span> for All of India
        </h1>
        
        <p class="hero-description">
          <?= e($heroDesc) ?>
        </p>

        <div class="hero-ctas">
          <a href="#upload-studio" class="btn btn-primary btn-lg">
            <span>Get Bulk Quote</span>
            <svg style="width:16px;height:16px;fill:currentColor;" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
            </svg>
          </a>
          <a href="<?= url('products') ?>" class="btn btn-navy btn-lg">
            <span>View DTF &amp; UV DTF Products</span>
            <svg style="width:16px;height:16px;fill:currentColor;" viewBox="0 0 20 20">
              <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"/>
            </svg>
          </a>
        </div>

        <div class="hero-highlights">
          <div class="highlight-item">
            <div class="highlight-icon">
              <svg style="width:18px;height:18px;fill:currentColor;" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
            </div>
            <div>
              <div class="highlight-text">ICC-Calibrated Color</div>
              <small style="color:var(--slate-light);">Accurate, repeatable prints every batch</small>
            </div>
          </div>

          <div class="highlight-item">
            <div class="highlight-icon">
              <svg style="width:18px;height:18px;fill:currentColor;" viewBox="0 0 20 20">
                <path d="M8 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM15 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/>
                <path d="M3 4a1 1 0 00-1 1v10a1 1 0 001 1h1.05a2.5 2.5 0 014.9 0H10a1 1 0 001-1V5a1 1 0 00-1-1H3zM14 7a1 1 0 00-1 1v6.05A2.5 2.5 0 0115.95 16H17a1 1 0 001-1v-5a1 1 0 00-.293-.707l-2-2A1 1 0 0015 7h-1z"/>
              </svg>
            </div>
            <div>
              <div class="highlight-text">Delivery Across India</div>
              <small style="color:var(--slate-light);">Dispatch in 1–3 business days after proof approval</small>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Visual Composition -->
      <div class="hero-visual reveal slide-left">
        <div class="hero-visual-card">
          <picture>
            <source srcset="<?= url('assets/images/dtf_fabric_print.webp') ?>" type="image/webp">
            <img src="<?= url('assets/images/dtf_fabric_print.jpg') ?>" alt="PRINTEX Delhi Studio DTF Production" width="1200" height="896" fetchpriority="high">
          </picture>
        </div>

        <!-- Floating Studio Quality Badge -->
        <div class="floating-badge">
          <h4>Made for Bulk Orders</h4>
          <p>Soft-hand finish &bull; Strong adhesion &bull; Wash-durable &bull; Consistent batches</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ========================================================================
     SEAMLESS INFINITE MARQUEE TICKER
     ======================================================================== -->
<div class="marquee-container" aria-hidden="true">
  <div class="marquee-track">
    <div class="marquee-item">WASH-DURABLE DTF PRINTS <span class="marquee-dot"></span></div>
    <div class="marquee-item">ICC-CALIBRATED COLOR <span class="marquee-dot"></span></div>
    <div class="marquee-item">TIERED BULK PRICING <span class="marquee-dot"></span></div>
    <div class="marquee-item">1–3 DAY TURNAROUND <span class="marquee-dot"></span></div>
    <div class="marquee-item">TRACKED DELIVERY PAN-INDIA <span class="marquee-dot"></span></div>
    <div class="marquee-item">PREMIUM INKS &amp; FILMS <span class="marquee-dot"></span></div>
  </div>
  <div class="marquee-track">
    <div class="marquee-item">WASH-DURABLE DTF PRINTS <span class="marquee-dot"></span></div>
    <div class="marquee-item">ICC-CALIBRATED COLOR <span class="marquee-dot"></span></div>
    <div class="marquee-item">TIERED BULK PRICING <span class="marquee-dot"></span></div>
    <div class="marquee-item">1–3 DAY TURNAROUND <span class="marquee-dot"></span></div>
    <div class="marquee-item">TRACKED DELIVERY PAN-INDIA <span class="marquee-dot"></span></div>
    <div class="marquee-item">PREMIUM INKS &amp; FILMS <span class="marquee-dot"></span></div>
  </div>
</div>

<!-- ========================================================================
     SECTION 2: PROMINENT UPLOAD YOUR DESIGN WORKBENCH
     ======================================================================== -->
<section class="section section-white" id="upload-studio">
  <div class="container">
    <div class="section-header text-center reveal slide-up">
      <div class="section-label">FREE PREPRESS CHECK</div>
      <h2>Send Your Artwork, Get a Detailed Quote</h2>
      <p class="section-subtitle">
        Upload your design and our prepress team will check the resolution, transparency and sheet layout before quoting. No advance payment needed.
      </p>
    </div>

    <?= render_flash() ?>

    <div class="upload-card reveal scale-in artwork-upload-component">
      <form action="<?= url('api/submit-enquiry.php') ?>" method="POST" enctype="multipart/form-data" id="homepageUploadForm">
        <?= csrf_field() ?>

        <div class="upload-studio-grid">
          
          <!-- Left: Drag & Drop Dropzone + File Preview -->
          <div>
            <div class="dropzone-container" id="artworkDropzone">
              <input type="file" name="artwork_file" class="file-input" id="artworkFileInput" accept=".png,.jpg,.jpeg,.pdf,.ai,.psd,.svg" style="display:none;">
              <div class="dropzone-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                  <polyline points="17 8 12 3 7 8"/>
                  <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
              </div>
              <div class="dropzone-title">Drag and drop your artwork here, or <span class="text-gold" style="text-decoration:underline; cursor:pointer;">Browse Files</span></div>
              <div class="dropzone-hint">PNG, JPG, PDF, AI, PSD, SVG (max 25 MB). 300 DPI with a transparent background.</div>
              <button type="button" class="btn btn-sm btn-outline-gold" onclick="document.getElementById('artworkFileInput').click();">Choose Artwork File</button>
            </div>

            <!-- Real-time File Preview Area -->
            <div class="file-preview-area" id="filePreviewArea"></div>

            <!-- Print Dimensions Footprint Meter -->
            <div style="background:var(--ivory); padding:1.25rem; border-radius:var(--radius-sm); margin-top:1.25rem; border:1px solid var(--border-light);">
              <div style="display:flex; justify-content:space-between; align-items:center;">
                <span style="font-size:0.85rem; font-weight:700; color:var(--navy);">Estimated Print Area</span>
                <strong class="sq-inches-display text-navy" style="font-size:1.15rem; color:var(--blue);">—</strong>
              </div>
              <small style="color:var(--slate-light); display:block; margin-top:4px; font-size:0.78rem;">
                Enter width and height to see the sheet area. It helps us plan your layout and keep your cost low.
              </small>
            </div>
          </div>

          <!-- Right: Print Specs & Customer Details -->
          <div>
            <div class="form-grid">
              <div class="form-group">
                <label class="form-label" for="serviceSelect">
                  Service Required <span class="required">*</span>
                </label>
                <select name="service_name" id="serviceSelect" class="form-control" required
                        data-enable-other="true"
                        data-other-name="custom_service_name"
                        data-other-label="Specify Custom Printing Service"
                        data-other-placeholder="e.g. Sublimation Mugs, Screen Printed Posters, Metallic Decals">
                  <option value="DTF Printing" selected>DTF Printing (Garment Transfers)</option>
                  <option value="UV DTF Printing">UV DTF Printing (Hard Surface Decals)</option>
                  <option value="T-Shirt Printing">T-Shirt Printing</option>
                  <option value="Corporate Printing">Corporate Gifts &amp; Merchandise</option>
                  <option value="other">Other (Specify Custom Service)</option>
                </select>
              </div>

              <div class="form-group">
                <label class="form-label" for="qtyInput">
                  Quantity / Sheets <span class="required">*</span>
                </label>
                <input type="number" name="quantity" id="qtyInput" class="form-control" min="1" placeholder="e.g. 50" required>
              </div>

              <div class="form-group">
                <label class="form-label" for="widthInput">Width (Inches)</label>
                <input type="number" step="0.1" name="width_inches" id="widthInput" class="form-control" placeholder="e.g. 22">
              </div>

              <div class="form-group">
                <label class="form-label" for="heightInput">Height / Length (Inches)</label>
                <input type="number" step="0.1" name="height_inches" id="heightInput" class="form-control" placeholder="e.g. 36">
              </div>

              <div class="form-group full-width">
                <label class="form-label" for="notesInput">Special Instructions</label>
                <textarea name="customer_notes" id="notesInput" class="form-control" placeholder="Fabric or surface type, color notes, deadline or any other detail"></textarea>
              </div>

              <div class="form-group">
                <label class="form-label" for="custName">Your Name / Brand <span class="required">*</span></label>
                <input type="text" name="customer_name" id="custName" class="form-control" placeholder="e.g. Rahul Sharma / Your Brand" required>
              </div>

              <div class="form-group">
                <label class="form-label" for="custEmail">Email Address <span class="required">*</span></label>
                <input type="email" name="customer_email" id="custEmail" class="form-control" placeholder="you@example.com" required>
              </div>

              <div class="form-group full-width">
                <label class="form-label" for="custPhone">Phone / WhatsApp Number <span class="required">*</span></label>
                <input type="tel" name="customer_phone" id="custPhone" class="form-control" placeholder="+91 98XXX XXXXX" required>
              </div>
            </div>

            <div class="quote-submit-bar" style="margin-top:2rem; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1.25rem;">
              <small style="color:var(--slate-subtle); font-size:0.825rem;">
                ✓ Free file check &bull; Quote within 24 hours &bull; Dispatch across India
              </small>
              <button type="submit" class="btn btn-primary btn-lg quote-submit-btn">
                <span>Submit Artwork &amp; Get Quote</span>
                <svg style="width:16px;height:16px;fill:currentColor;" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"/>
                </svg>
              </button>
            </div>
          </div>

        </div>
      </form>
    </div>
  </div>
</section>

<!-- ========================================================================
     SECTION 3: COMMERCIAL SHOWCASE / POPULAR PRINTING PRODUCTS (EXACTLY 3 PRODUCTS)
     ======================================================================== -->
<section class="section section-ivory" id="products-showcase">
  <div class="container">
    <div class="section-header text-center reveal slide-up">
      <div class="section-label" style="justify-content:center;">OUR BESTSELLERS</div>
      <h2>Popular DTF, UV DTF and Custom Printing Products</h2>
      <p class="section-subtitle">
        Printed in our Delhi workshop with sharp detail, rich color and strong wash durability. Order a single sheet or go bulk.
      </p>
    </div>

    <?php
    // Fetch live product data mapped strictly by exact product slug to guarantee correct routing
    $showcaseDb = [];
    $rawShowcase = db_fetch_all("
        SELECT p.id, p.sku, p.title, p.slug, p.short_desc, p.image_url, p.badge,
               p.starting_price, p.price_unit, p.min_order, c.name as category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.slug IN ('custom-dtf-gang-sheet', 'custom-uv-dtf-decal-sheet', 'streetwear-oversized-tee')
    ") ?: [];
    foreach ($rawShowcase as $item) {
        $showcaseDb[$item['slug']] = $item;
    }

    $showcaseProducts = [
      [
        'badge' => $showcaseDb['custom-dtf-gang-sheet']['badge'] ?? 'BESTSELLER',
        'category_name' => 'DTF GANG SHEETS',
        'sku' => $showcaseDb['custom-dtf-gang-sheet']['sku'] ?? 'DTF-001',
        'title' => 'Custom DTF Gang Sheet',
        'short_desc' => $showcaseDb['custom-dtf-gang-sheet']['short_desc'] ?? 'Full-color DTF transfers on PET film with a strong white underbase. Soft-hand finish for repeated washes.',
        'starting_price' => $showcaseDb['custom-dtf-gang-sheet']['starting_price'] ?? '249.00',
        'price_unit' => $showcaseDb['custom-dtf-gang-sheet']['price_unit'] ?? '/ Foot',
        'min_order' => $showcaseDb['custom-dtf-gang-sheet']['min_order'] ?? 'Min. 1 Meter',
        'alt' => 'Custom DTF transfer printed on apparel fabric',
        'image_url' => 'assets/images/dtf_fabric_print.jpg',
        'slug' => 'custom-dtf-gang-sheet',
        'quote_service' => 'DTF Printing'
      ],
      [
        'badge' => $showcaseDb['custom-uv-dtf-decal-sheet']['badge'] ?? 'TRENDING',
        'category_name' => 'UV DTF DECALS',
        'sku' => $showcaseDb['custom-uv-dtf-decal-sheet']['sku'] ?? 'UV-001',
        'title' => 'High-Gloss UV DTF Decal Sheet',
        'short_desc' => $showcaseDb['custom-uv-dtf-decal-sheet']['short_desc'] ?? 'Waterproof, scratch-resistant peel-and-stick decals. Stick to glass, metal, plastic and wood with no heat press.',
        'starting_price' => $showcaseDb['custom-uv-dtf-decal-sheet']['starting_price'] ?? '349.00',
        'price_unit' => $showcaseDb['custom-uv-dtf-decal-sheet']['price_unit'] ?? '/ Sheet',
        'min_order' => $showcaseDb['custom-uv-dtf-decal-sheet']['min_order'] ?? 'Min. 1 Sheet',
        'alt' => 'UV DTF decal applied on branded drinkware',
        'image_url' => 'assets/images/uv_dtf_drinkware.jpg',
        'slug' => 'custom-uv-dtf-decal-sheet',
        'quote_service' => 'UV DTF Printing'
      ],
      [
        'badge' => $showcaseDb['streetwear-oversized-tee']['badge'] ?? 'STREETWEAR',
        'category_name' => 'CUSTOM T-SHIRTS',
        'sku' => $showcaseDb['streetwear-oversized-tee']['sku'] ?? 'STR-001',
        'title' => 'Heavyweight 240 GSM Oversized T-Shirt',
        'short_desc' => $showcaseDb['streetwear-oversized-tee']['short_desc'] ?? 'Drop-shoulder streetwear tee in pre-shrunk, super-combed cotton, printed with high-density DTF graphics.',
        'starting_price' => $showcaseDb['streetwear-oversized-tee']['starting_price'] ?? '449.00',
        'price_unit' => $showcaseDb['streetwear-oversized-tee']['price_unit'] ?? '/ Piece',
        'min_order' => $showcaseDb['streetwear-oversized-tee']['min_order'] ?? 'Min. 5 Pcs',
        'alt' => 'Custom printed heavyweight streetwear oversized t-shirt',
        'image_url' => 'assets/images/streetwear_tee.jpg',
        'slug' => 'streetwear-oversized-tee',
        'quote_service' => 'T-Shirt Printing'
      ]
    ];
    ?>

    <div class="products-grid products-grid-3">
      <?php foreach ($showcaseProducts as $idx => $prod): ?>
        <article class="product-card opx-product-card reveal slide-up stagger-<?= ($idx % 3) + 1 ?>">
          <div class="product-media" style="background:#121212; border-bottom:1px solid var(--border-color); display:flex; align-items:center; justify-content:center; padding:1.25rem; height:280px; position:relative;">
            <?php if (!empty($prod['badge'])): ?>
              <span class="product-badge-tag"><?= e($prod['badge']) ?></span>
            <?php endif; ?>
            <a href="<?= product_url($prod['slug']) ?>" title="View details for <?= e($prod['title']) ?>" style="display:flex; align-items:center; justify-content:center; width:100%; height:100%;">
              <img src="<?= url($prod['image_url']) ?>" 
                   alt="<?= e($prod['alt']) ?>" 
                   width="1200" 
                   height="896" 
                   loading="lazy" 
                   style="max-width:100%; max-height:100%; object-fit:contain;">
            </a>
          </div>
          <div class="product-body">
            <div class="opx-product-card__meta">
              <span class="product-category-label"><?= e($prod['category_name']) ?></span>
            </div>
            
            <h3 class="product-title">
              <a href="<?= product_url($prod['slug']) ?>" title="View details for <?= e($prod['title']) ?>">
                <?= e($prod['title']) ?>
              </a>
            </h3>
            
            <p class="product-desc" style="display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
              <?= e($prod['short_desc']) ?>
            </p>

            <!-- Starting Price Row -->
            <div class="product-pricing-row">
              <div class="product-price-box">
                <span class="price-label">Starting at</span>
                <span class="price-val"><?= format_product_price($prod['starting_price']) ?></span>
                <span class="price-unit"><?= e($prod['price_unit']) ?></span>
              </div>
              <span class="product-min-order"><?= e($prod['min_order']) ?></span>
            </div>

            <div class="product-card-actions">
              <a href="<?= product_url($prod['slug']) ?>" class="btn btn-outline" aria-label="View details for <?= e($prod['title']) ?>">
                View Details
              </a>
              <a href="<?= url('contact?service=' . urlencode($prod['quote_service'])) ?>" class="btn btn-primary" aria-label="Get a Quote for <?= e($prod['title']) ?>">
                Request Quote
              </a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <!-- Prominent "View All Products" Button -->
    <div style="text-align:center; margin-top:3.5rem;" class="reveal slide-up">
      <a href="<?= url('products') ?>" class="btn btn-outline btn-lg cta-wide-btn" style="border-color:var(--primary-gold); color:var(--bright-gold); background:var(--bg-surface);">
        <span>View All Products</span>
        <svg style="width:18px;height:18px;" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"/>
        </svg>
      </a>
      <div style="margin-top:1.25rem;">
        <small style="color:var(--slate-subtle); font-size:0.82rem;">
          &bull; Prices shown are starting rates. Final quote depends on your artwork, size and quantity.
        </small>
      </div>
    </div>
  </div>
</section>

<!-- ========================================================================
     SECTION 4: FEATURED PORTFOLIO SHOWCASE (4 PREVIEWS)
     ======================================================================== -->
<section class="section section-white">
  <div class="container">
    <div class="section-header text-center reveal slide-up">
      <div class="section-label" style="justify-content:center;">OUR WORK</div>
      <h2>Recent DTF, UV DTF and Merchandise Projects</h2>
      <p class="section-subtitle">
        A look at our DTF transfers, UV DTF decals and finished merchandise, printed and checked at our Delhi facility.
      </p>
    </div>

    <?php
    $homepagePortfolio = [
      [
        'title' => 'Multi-Color DTF Print on Dark Cotton',
        'category' => 'DTF PRINTING',
        'image' => 'assets/images/dtf_fabric_print.jpg',
        'desc' => 'Multi-color DTF transfer pressed on a dark cotton T-shirt'
      ],
      [
        'title' => 'UV DTF Decals on Drinkware',
        'category' => 'UV DTF DECALS',
        'image' => 'assets/images/uv_dtf_drinkware.jpg',
        'desc' => 'UV DTF decal applied on a steel tumbler and glass bottle'
      ],
      [
        'title' => 'Printed Streetwear Tees in Bulk',
        'category' => 'CUSTOM T-SHIRTS',
        'image' => 'assets/images/custom_tshirt_apparel.jpg',
        'desc' => 'Model wearing a custom printed red T-shirt'
      ],
      [
        'title' => 'Branded Corporate Welcome Kit',
        'category' => 'CORPORATE MERCHANDISE',
        'image' => 'assets/images/corporate_swag_kit.jpg',
        'desc' => 'Corporate welcome kit with printed mug, diary and keychain'
      ]
    ];
    ?>

    <div class="gallery-grid">
      <?php foreach ($homepagePortfolio as $idx => $item): ?>
        <div class="gallery-item reveal scale-in stagger-<?= $idx + 1 ?>" style="height:300px; border-radius:var(--radius-md);">
          <img src="<?= url($item['image']) ?>" alt="<?= e($item['title']) ?>" width="1200" height="896" loading="lazy" style="width:100%; height:100%; object-fit:cover;">
          <div class="gallery-overlay">
            <div class="gallery-category" style="color:var(--beige);"><?= e($item['category']) ?></div>
            <h4 class="gallery-title" style="font-size:1.05rem;"><?= e($item['title']) ?></h4>
            <p style="font-size:0.8rem; color:rgba(255,255,255,0.85); margin:0;"><?= e($item['desc']) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Prominent "View Full Portfolio" Button -->
    <div style="text-align:center; margin-top:3.25rem;" class="reveal slide-up">
      <a href="<?= url('gallery') ?>" class="btn btn-outline btn-lg cta-wide-btn">
        <span>View Full Portfolio</span>
        <svg style="width:18px;height:18px;" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"/>
        </svg>
      </a>
    </div>
  </div>
</section>

<!-- ========================================================================
     SECTION 7: FORWARD WORKFLOW
     ======================================================================== -->
<section class="section section-workflow" id="workflow">
  <div class="container">
    <div class="section-header text-center reveal slide-up">
      <div class="section-label" style="justify-content:center;">HOW IT WORKS</div>
      <h2>How to Order DTF &amp; UV DTF Prints in 3 Simple Steps</h2>
      <p class="section-subtitle">
        From your digital file to doorstep delivery, with a free proof before we print.
      </p>
    </div>

    <div class="workflow-grid">
      <!-- 01 -->
      <div class="workflow-card reveal slide-up stagger-1">
        <div class="workflow-header">
          <span class="workflow-num">01</span>
          <div class="workflow-line"></div>
        </div>
        <h3 class="workflow-title">01 &mdash; Upload Your Artwork</h3>
        <p class="workflow-desc">
          Upload an AI or PDF file, or a 300 DPI transparent PNG, on our site. You can also send your design and details on WhatsApp.
        </p>
      </div>

      <!-- 02 -->
      <div class="workflow-card reveal slide-up stagger-2">
        <div class="workflow-header">
          <span class="workflow-num">02</span>
          <div class="workflow-line"></div>
        </div>
        <h3 class="workflow-title">02 &mdash; Review Proof &amp; Quote</h3>
        <p class="workflow-desc">
          Our team checks resolution and sheet layout, then sends you an itemized quote and a proof to approve before printing starts.
        </p>
      </div>

      <!-- 03 -->
      <div class="workflow-card reveal slide-up stagger-3">
        <div class="workflow-header">
          <span class="workflow-num">03</span>
        </div>
        <h3 class="workflow-title">03 &mdash; Production &amp; Dispatch</h3>
        <p class="workflow-desc">
          We print, cure and quality-check your order, then ship it with tracked courier delivery anywhere in India.
        </p>
      </div>
    </div>
  </div>
</section>

<!-- ========================================================================
     SECTION 8: LATEST BLOG POSTS & PRINTING GUIDES
     ======================================================================== -->
<section class="section section-white">
  <div class="container">
    <div class="section-header text-center reveal slide-up">
      <div class="section-label" style="justify-content:center;">PRINTING GUIDES</div>
      <h2>DTF &amp; UV DTF Printing Guides and Tips</h2>
      <p class="section-subtitle">
        Practical tutorials and comparisons from our printing team, to help you choose the right transfer and get the best results.
      </p>
    </div>

    <?php
    $guidePosts = [
      [
        'category_name' => 'GARMENT & APPAREL',
        'title' => 'DTF Printing Explained: How Direct-to-Film Transfers Work',
        'excerpt' => 'Learn how DTF printing works, how it compares with vinyl and screen printing, and the pressing temperature and time that give the best wash durability.',
        'alt' => 'DTF transfer printed on a dark T-shirt',
        'featured_image' => $latestBlogPosts[0]['featured_image'] ?? 'assets/images/dtf_fabric_print.jpg',
        'created_at' => $latestBlogPosts[0]['created_at'] ?? date('Y-m-d'),
        'read_time' => $latestBlogPosts[0]['read_time'] ?? '5 min read',
        'slug' => $latestBlogPosts[0]['slug'] ?? 'dtf-printing-explained'
      ],
      [
        'category_name' => 'COMPARISONS',
        'title' => 'DTF vs UV DTF: Which Transfer Should You Choose?',
        'excerpt' => 'A simple breakdown of where each one works best: DTF for fabrics and apparel, UV DTF for mugs, bottles, glass and other hard surfaces.',
        'alt' => 'DTF and UV DTF transfers shown side by side',
        'featured_image' => $latestBlogPosts[1]['featured_image'] ?? 'assets/images/uv_dtf_drinkware.jpg',
        'created_at' => $latestBlogPosts[1]['created_at'] ?? date('Y-m-d'),
        'read_time' => $latestBlogPosts[1]['read_time'] ?? '4 min read',
        'slug' => $latestBlogPosts[1]['slug'] ?? 'dtf-vs-uv-dtf'
      ],
      [
        'category_name' => 'PRINTING GUIDES',
        'title' => 'How to Prepare Artwork for DTF Gang Sheets',
        'excerpt' => 'File formats, 300 DPI resolution, transparent backgrounds and spacing tips that save film and help you avoid reprints.',
        'alt' => 'Designer arranging artwork on a DTF gang sheet',
        'featured_image' => $latestBlogPosts[2]['featured_image'] ?? 'assets/images/custom_tshirt_apparel.jpg',
        'created_at' => $latestBlogPosts[2]['created_at'] ?? date('Y-m-d'),
        'read_time' => $latestBlogPosts[2]['read_time'] ?? '6 min read',
        'slug' => $latestBlogPosts[2]['slug'] ?? 'how-to-prepare-artwork-for-dtf-gang-sheets'
      ]
    ];
    ?>

    <div class="home-blog-grid" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:2rem;">
      <?php foreach ($guidePosts as $idx => $post): ?>
        <article class="blog-card reveal slide-up stagger-<?= $idx + 1 ?>">
          <div style="position:relative; height:200px; overflow:hidden; background:#121212;">
            <img src="<?= url($post['featured_image']) ?>" alt="<?= e($post['alt']) ?>" width="1200" height="896" style="width:100%; height:100%; object-fit:cover; transition:transform 0.4s ease;" loading="lazy">
            <span style="position:absolute; top:12px; left:12px; background:var(--bg-card); color:var(--primary-gold); border:1px solid rgba(212,175,55,0.4); font-size:0.75rem; font-weight:700; padding:4px 10px; border-radius:4px; text-transform:uppercase; letter-spacing:0.04em;">
              <?= e($post['category_name']) ?>
            </span>
          </div>
          
          <div style="padding:1.75rem; display:flex; flex-direction:column; flex:1;">
            <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.8rem; color:var(--slate-light); margin-bottom:0.75rem;">
              <span><?= date('M d, Y', strtotime($post['created_at'])) ?></span>
              <span><?= e($post['read_time']) ?></span>
            </div>

            <h3 style="font-size:1.15rem; line-height:1.4; margin-bottom:0.75rem; font-family:var(--font-sans); font-weight:700;">
              <a href="<?= blog_url($post['slug']) ?>" style="color:var(--navy); text-decoration:none;">
                <?= e($post['title']) ?>
              </a>
            </h3>

            <p style="color:var(--slate); font-size:0.88rem; line-height:1.55; margin-bottom:1.5rem; flex:1; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden;">
              <?= e($post['excerpt']) ?>
            </p>

            <div>
              <a href="<?= blog_url($post['slug']) ?>" style="color:var(--blue); font-weight:700; font-size:0.88rem; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                <span>Read Full Article</span> &rarr;
              </a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div style="text-align:center; margin-top:3.5rem;" class="reveal slide-up">
      <a href="<?= blog_url() ?>" class="btn btn-navy btn-lg cta-wide-btn">
        <span>View All Articles</span>
        <svg style="width:18px;height:18px;" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"/>
        </svg>
      </a>
    </div>
  </div>
</section>

<!-- ========================================================================
     SECTION 9: CLOSING STUDIO CALL TO ACTION
     ======================================================================== -->
<section class="section section-navy" style="text-align:center; border-top:2px solid var(--border-gold);">
  <div class="container container-readable reveal slide-up">
    <div class="section-label" style="justify-content:center;">READY TO PRINT?</div>
    <h2 style="font-size:clamp(2.2rem, 3.8vw, 3.5rem); margin-bottom:1.25rem;">
      Turn Your Designs into Print-Ready DTF &amp; UV DTF Transfers
    </h2>
    <p style="font-size:1.2rem; color:rgba(255,255,255,0.85); max-width:680px; margin:0 auto 2.5rem; line-height:1.6;">
      Send us your artwork today. Our Delhi team will check your file for free and send you an itemized quote within 24 hours.
    </p>

    <div style="display:flex; justify-content:center; gap:1.25rem; flex-wrap:wrap;">
      <a href="https://wa.me/919354028199" target="_blank" rel="noopener" class="btn btn-navy btn-lg" style="color:#25D366; border-color:#25D366;">
        <span>Chat on WhatsApp</span>
      </a>
      <a href="#upload-studio" class="btn btn-primary btn-lg">
        <span>Upload Your Design</span>
        <svg style="width:16px;height:16px;fill:currentColor;" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
        </svg>
      </a>
    </div>
  </div>
</section>

<script src="<?= url('assets/js/home-services.js?v=' . filemtime(__DIR__ . '/assets/js/home-services.js')) ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
