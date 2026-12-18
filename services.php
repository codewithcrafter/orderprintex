<?php
/**
 * OrderPrintex - All Printing Services Overview
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = "Printing Services in Delhi | DTF, UV DTF, T-Shirt | Printex";
$pageDesc = "DTF Printing, UV DTF Stickers, T-Shirt, Hoodie, and Mug Printing in Delhi - We've got you covered. Printex is the go to for brands, shops and businesses across India . We'll get you a quote in no time.";
$canonical = url('services');
$pageSchemaKey = 'services';

require_once __DIR__ . '/includes/header.php';

$rawDbServices = db_fetch_all("SELECT * FROM services WHERE is_active = 1 ORDER BY display_order ASC") ?: [];

// Master catalog of all 7 production services offered at OrderPrintex Delhi Studio
$masterServices = [
  'dtf-printing' => [
    'id' => 1,
    'slug' => 'dtf-printing',
    'title' => '1. DTF Printing Services in Delhi',
    'badge' => 'Garment & Fabric Transfers',
    'hero_tagline' => 'Full-Color Direct-to-Film Transfers with Ultra Soft-Hand Feel & 50+ Wash Longevity',
    'full_description' => "Our industrial DTF (Direct-to-Film) printing produces high-opacity transfers engineered for 100% cotton, polyester, poly-blends, fleece, and denim. Printed with calibrated CMYK inks and a dense white underbase, your colors remain radiant and true even on jet-black textiles. Available as ready-to-press individual transfers or continuous 24-inch gang sheets for apparel brands, merchandise creators, and local print shops.",
    'image_url' => 'assets/images/dtf_fabric_print.jpg',
    'specifications' => 'Substrates: 100% Cotton, Poly-Blends, French Terry, Fleece, Canvas | Roll Width: 24-Inch Full Roll & Custom Gang Sheets | Durability: 50+ Machine Washes with Zero Cracking'
  ],
  'uv-dtf-printing' => [
    'id' => 2,
    'slug' => 'uv-dtf-printing',
    'title' => '2. UV DTF Printing & 3D Gloss Decals',
    'badge' => 'Hard-Surface Peel & Stick',
    'hero_tagline' => 'Tactile 3D Gloss UV Decals for Glassware, Stainless Steel, Wood & Hard Surfaces',
    'full_description' => "Peel-and-stick UV DTF decals transfer directly onto rigid and curved surfaces with zero heat press required. Formulated with high-build clear spot varnish, they deliver an embossed 3D tactile finish that is completely waterproof, scratch-resistant, and dishwasher-safe. Engineered for custom drinkware, stainless steel bottles, glassware, acrylic signs, cosmetic jars, and luxury product packaging.",
    'image_url' => 'assets/images/uv_dtf_drinkware.jpg',
    'specifications' => 'Ink Layers: CMYK + High-Opacity White + 3D Spot Gloss Varnish | Substrates: Stainless Steel, Glass, Metal, Ceramic, Wood, Acrylic, Plastic | Application: Instant Cold-Peel (No heat required)'
  ],
  't-shirt-printing' => [
    'id' => 3,
    'slug' => 't-shirt-printing',
    'title' => '3. Custom T-Shirt Printing Studio in Delhi',
    'badge' => 'Custom Apparel Production',
    'hero_tagline' => 'Screen-Quality Digital Printing on 180–240 GSM Combed Cotton T-Shirts',
    'full_description' => "Complete end-to-end t-shirt manufacturing and custom printing from our Pankha Road studio. We supply pre-shrunk 180 GSM bio-washed regular crewnecks, 240 GSM drop-shoulder oversized streetwear tees, and poly-rich athletic wear printed with high-definition DTF graphics. Enjoy zero minimum order constraints, retail-grade neck-label branding, and fast fulfillment for colleges, clothing brands, and corporate uniforms.",
    'image_url' => 'assets/images/custom_tshirt_apparel.jpg',
    'specifications' => 'Garment Styles: 180 GSM Bio-Washed Crewneck, 240 GSM Heavyweight Streetwear, Dry-Fit Activewear | Sizes: XS to 3XL Unisex | Turnaround: Single sample to thousands of pieces per week'
  ],
  'corporate-printing' => [
    'id' => 4,
    'slug' => 'corporate-printing',
    'title' => '4. Corporate Printing & Swag Kits',
    'badge' => 'B2B Gifting & Uniforms',
    'hero_tagline' => 'Corporate Welcome Kits, Branded Uniforms & Promotional Merchandise',
    'full_description' => "Turnkey corporate merchandise and client gifting runs engineered for fast-growing businesses, enterprises, and corporate events across India. We manufacture branded polo t-shirts, insulated thermal drinkware, ceramic coffee mugs, embossed notebooks, stylus pens, and luxury presentation boxes. Benefit from exact Pantone brand-color consistency across the entire batch, volume tier discounts, and official GST invoices.",
    'image_url' => 'assets/images/corporate_swag_kit.jpg',
    'specifications' => 'Kit Contents: Insulated Bottles, Ceramic Mugs, Hardbound Diaries, Metal Pens, Branded Apparel | Invoicing: Official B2B GST tax invoice | Delivery: Pan-India multi-location dispatch'
  ],
  'custom-hoodie-printing' => [
    'id' => 5,
    'slug' => 'custom-hoodie-printing',
    'title' => '5. Custom Hoodie & Sweatshirt Printing',
    'badge' => 'Streetwear & Winterwear',
    'hero_tagline' => 'Heavyweight Fleece & Streetwear Hoodie Printing in Delhi',
    'full_description' => "Industrial-grade hoodie and sweatshirt printing engineered for 280 to 450 GSM cotton fleece, French terry, and poly-cotton blends. Our high-elasticity bio-polymer DTF transfers and precision screen printing flex naturally with the fabric without cracking, peeling, or fading over repeated machine washes. Custom center chest, full back, kangaroo pocket, and sleeve placements for streetwear drops and winter uniforms.",
    'image_url' => 'assets/images/streetwear_tee.jpg',
    'specifications' => 'Fleece Weights: 280 GSM, 320 GSM, 380 GSM & 450 GSM French Terry | Placements: Full Back, Left Chest, Center Chest, Kangaroo Pocket, Sleeves | Durability: High-stretch TPU adhesive withstands 50+ machine washes'
  ]
];

// Merge DB records into master services to guarantee all 7 services are always fully presented
$services = [];
$dbBySlug = [];
foreach ($rawDbServices as $d) {
  if (!empty($d['slug'])) {
    $dbBySlug[$d['slug']] = $d;
  }
}

foreach ($masterServices as $slug => $def) {
  if (isset($dbBySlug[$slug])) {
    $dbItem = $dbBySlug[$slug];
    // Ensure image_url is valid and not a missing image
    if (!empty($dbItem['image_url']) && strpos($dbItem['image_url'], 'merch_box') === false) {
      $def['image_url'] = $dbItem['image_url'];
    }
    if (!empty($dbItem['title'])) {
      $def['title'] = $dbItem['title'];
    }
    if (!empty($dbItem['hero_tagline'])) {
      $def['hero_tagline'] = $dbItem['hero_tagline'];
    }
    if (!empty($dbItem['full_description']) && strlen($dbItem['full_description']) > 50) {
      $def['full_description'] = $dbItem['full_description'];
    }
    if (!empty($dbItem['specifications'])) {
      $def['specifications'] = $dbItem['specifications'];
    }
  }
  $services[] = $def;
}
?>

<section class="page-intro-header">
  <div class="container">
    <div class="page-intro-box">
      <div class="page-intro-eyebrow">
        <span class="page-intro-dot"></span>
        <span>Our Printing Services in Delhi</span>
      </div>
      <h1 class="page-intro-title">DTF, UV DTF &amp; T-Shirt Printing Services in Delhi</h1>
      <div class="page-intro-divider"></div>
      <p class="page-intro-desc">
        At Printex we print DTF transfers, UV DTF stickers, t-shirts, hoodies and mugs from our studio in Pankha Road,
        Delhi. Whether you're looking to order a small sample or a bulk batch , we deliver across India.
      </p>
    </div>
  </div>
</section>

<!-- Services Grid -->
<section class="section section-white">
  <div class="container">
    <div style="display:flex; flex-direction:column; gap:3.5rem;">
      <?php if (!empty($services)): ?>
        <?php foreach ($services as $idx => $svc): ?>
          <div class="service-showcase-row <?= ($idx % 2 !== 0) ? 'reverse' : '' ?> reveal slide-up">
            <div class="service-showcase-content">
              <span class="service-feature-pill"><?= e($svc['badge']) ?></span>
              <h2
                style="margin-bottom:0.75rem; font-size:clamp(1.8rem, 2.8vw, 2.35rem); color:var(--text-primary); font-weight:800;">
                <?= e($svc['title']) ?></h2>
              <p style="font-size:1.05rem; color:var(--primary-gold); font-weight:600; margin-bottom:0.85rem;">
                <?= e($svc['hero_tagline']) ?>
              </p>
              <p style="margin-bottom:1.5rem; color:var(--text-secondary); line-height:1.7;">
                <?= e($svc['full_description']) ?>
              </p>

              <?php if (!empty($svc['specifications'])): ?>
                <div class="service-key-specs"
                  style="background-color:var(--bg-surface-elevated); border:1px solid var(--border-color); border-left:3px solid var(--primary-gold); padding:1rem 1.25rem; border-radius:var(--radius-sm); margin-bottom:1.75rem; font-size:0.88rem; color:var(--text-primary); line-height:1.6;">
                  <?= e($svc['specifications']) ?>
                </div>
              <?php endif; ?>

              <div class="service-cta-group">
                <a href="<?= service_url($svc['slug']) ?>" class="btn service-btn-secondary">
                  <span>Know More &rarr;</span>
                </a>
                <a href="<?= service_url($svc['slug']) ?>#serviceLeadHeroForm" class="btn service-btn-primary">
                  <span>Get a Quote</span>
                </a>
              </div>
            </div>

            <div class="service-showcase-media">
              <img src="<?= url(e($svc['image_url'])) ?>" alt="<?= e($svc['title']) ?>" width="1200" height="896"
                loading="lazy" style="width:100%; height:100%; object-fit:contain; display:block; padding:0.75rem;">
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Direct Upload Prompt -->
<section class="section section-ivory text-center">
  <div class="container container-narrow reveal scale-in">
    <div class="section-label" style="justify-content:center;">Ready to Produce?</div>
    <h2 style="margin-bottom:1rem;">Send Us Your Artwork for Free Prepress File Analysis</h2>
    <p style="margin-bottom:2rem;">
      Upload your artwork now. Our prepress team will check color trapping, resolution, and transparency, then deliver
      an itemized quote within hours.
    </p>
    <a href="<?= url('contact') ?>" class="btn btn-primary btn-lg">
      <span>Upload Artwork for Instant Quote</span> &rarr;
    </a>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>