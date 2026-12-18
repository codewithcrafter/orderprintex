<?php
/**
 * OrderPrintex - Universal Reusable Service Hero Component with Attractive Lead Form
 * Features: High-converting 2-column layout (Content on Left, Glassmorphic Lead Form on Right)
 */
$heroEyebrow  = $heroEyebrow ?? 'Printing Services in Delhi';
$heroTitle    = $heroTitle ?? 'Premium Industrial Printing Solutions';
$heroDesc     = $heroDesc ?? 'Supplying high-durability custom print solutions across India with calibrated color fidelity, prepress verification, and rapid bulk fulfillment.';
$heroLeadName = $heroLeadName ?? ($pageTitle ?? 'Custom Printing Service');
$heroBadges   = $heroBadges ?? [
    'Same-Day Production Available',
    'Direct Factory Bulk Rates',
    'Pan-India Doorstep Dispatch'
];
?>

<section class="page-intro-header service-hero-section">
  <div class="container">
    <div class="service-hero-grid">
      <!-- Left Column: Service Information & Value Proposition -->
      <div class="service-hero-content">
        <div class="page-intro-eyebrow">
          <span class="page-intro-dot"></span>
          <span><?= e($heroEyebrow) ?></span>
        </div>
        <h1 class="service-hero-title"><?= e($heroTitle) ?></h1>
        <div class="page-intro-divider"></div>
        <p class="service-hero-desc">
          <?= e($heroDesc) ?>
        </p>

        <!-- Guarantee & Trust Badges -->
        <div class="service-hero-badges">
          <?php foreach ($heroBadges as $badge): ?>
            <div class="hero-badge-pill">
              <svg class="badge-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
              </svg>
              <span><?= e($badge) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Right Column: High-Converting Attractive Lead Capture Form -->
      <div class="service-hero-form-col">
        <div class="service-lead-card">
          <div class="service-lead-header">
            <div class="lead-badge">⚡ Instant Factory Quote</div>
            <h3 class="lead-title">Request Direct Pricing</h3>
            <p class="lead-sub">Fast response from our Delhi printing specialists</p>
          </div>

          <form action="<?= url('api/submit-enquiry.php') ?>" method="POST" class="service-lead-form" id="serviceLeadHeroForm">
            <?= csrf_field() ?>
            <input type="hidden" name="service_name" value="<?= e($heroLeadName) ?>">

            <!-- Full Name -->
            <div class="lead-field-group">
              <label for="lead_customer_name" class="lead-label">Full Name *</label>
              <div class="lead-input-wrap">
                <svg class="lead-input-icon" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/>
                </svg>
                <input type="text" id="lead_customer_name" name="customer_name" class="lead-input" placeholder="Your Name or Business" required autocomplete="name">
              </div>
            </div>

            <!-- Phone Number -->
            <div class="lead-field-group">
              <label for="lead_customer_phone" class="lead-label">Phone Number *</label>
              <div class="lead-input-wrap">
                <svg class="lead-input-icon" viewBox="0 0 20 20" fill="currentColor">
                  <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 4V3z"/>
                </svg>
                <input type="tel" id="lead_customer_phone" name="customer_phone" class="lead-input" placeholder="+91 98765 43210" required autocomplete="tel">
              </div>
            </div>

            <!-- Email Address -->
            <div class="lead-field-group">
              <label for="lead_customer_email" class="lead-label">Email Address <span class="optional-hint" style="font-weight:400; opacity:0.65;">(Optional)</span></label>
              <div class="lead-input-wrap">
                <svg class="lead-input-icon" viewBox="0 0 20 20" fill="currentColor">
                  <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                  <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                </svg>
                <input type="email" id="lead_customer_email" name="customer_email" class="lead-input" placeholder="name@domain.com" autocomplete="email">
              </div>
            </div>

            <!-- Message (Optional) -->
            <div class="lead-field-group">
              <label for="lead_customer_notes" class="lead-label">Requirements / Quantity <span class="lead-optional">(Optional)</span></label>
              <div class="lead-input-wrap">
                <textarea id="lead_customer_notes" name="customer_notes" class="lead-textarea" rows="2" placeholder="e.g. 50 pcs, 24-inch gang sheet, size specifications..."></textarea>
              </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-primary lead-submit-btn" id="leadSubmitBtn">
              <span>Submit &amp; Get Quote</span>
              <svg style="width:17px;height:17px;" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10.293 3.293a1 1 0 011.414 0l6 6a1 1 0 010 1.414l-6 6a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-4.293-4.293a1 1 0 010-1.414z" clip-rule="evenodd"/>
              </svg>
            </button>

            <!-- Trust Footer -->
            <div class="lead-trust-text">
              <svg style="width:13px;height:13px;color:var(--bright-gold, #ffd76a);" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
              </svg>
              <span>100% Confidential • Direct Factory Wholesale Rates</span>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
