<?php
/**
 * "Visit our studio" block for service pages.
 * Optional before including: $locationTitle, $locationIntro.
 * Address, phone, WhatsApp and map link come from the same settings as the footer.
 */
$locationTitle = $locationTitle ?? 'Printing in Delhi: Visit Our Studio';
$locationIntro = $locationIntro ?? 'Order directly from our Delhi studio.';
$locPhone    = get_setting('phone', '+91 93540 28199');
$locPhoneRaw = get_setting('phone_raw', '919354028199');
$locAddress  = get_setting('address', 'Shop E-6, Chanakya Palace, Street No 21, Pankha Rd, near 40 Feet Road, Block C, Sitapuri Part 1, Rani Bagh, Delhi, 110059');
$locMapsUrl  = get_setting('google_maps_url', 'https://www.google.com/maps/dir/?api=1&destination=Shop+E-6%2C+Chanakya+Palace%2C+Street+No.+21%2C+Pankha+Road%2C+near+40+Feet+Road%2C+Block+C%2C+Sitapuri+Part+1%2C+Delhi%2C+110059%2C+India&travelmode=driving');
?>
<!-- Visit Studio Section -->
<section class="section svc-visit" aria-labelledby="svc-visit-title">
  <div class="container svc-visit-inner reveal slide-up">
    <div class="svc-visit-eyebrow">Location</div>
    <h2 id="svc-visit-title" class="svc-visit-title"><?= e($locationTitle) ?></h2>
    <p class="svc-visit-intro"><?= e($locationIntro) ?></p>

    <div class="svc-visit-card">
      <div class="svc-visit-address">
        <span class="svc-visit-pin" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="10" r="2.6"/></svg>
        </span>
        <div>
          <div class="svc-visit-label">Printex Studio, Delhi</div>
          <address><?= e($locAddress) ?></address>
        </div>
      </div>

      <div class="svc-visit-actions">
        <a class="svc-visit-btn svc-visit-btn--gold" href="tel:+<?= e($locPhoneRaw) ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>
          <span>Call <?= e($locPhone) ?></span>
        </a>
        <a class="svc-visit-btn svc-visit-btn--wa" href="https://wa.me/<?= e($locPhoneRaw) ?>?text=<?= urlencode('Hi Printex, I would like to visit your studio / get a quote.') ?>" target="_blank" rel="noopener noreferrer">
          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1s-.5-.1-.7.1-.8 1-1 1.2-.4.2-.7.1a8.2 8.2 0 0 1-2.4-1.5 9 9 0 0 1-1.7-2.1c-.2-.3 0-.5.1-.6l.5-.5.3-.5a.5.5 0 0 0 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.1 1.1 0 0 0-.8.4 3.4 3.4 0 0 0-1.1 2.5 5.9 5.9 0 0 0 1.2 3.1 13.4 13.4 0 0 0 5.2 4.6c.7.3 1.3.5 1.7.6a4.2 4.2 0 0 0 1.9.1 3.1 3.1 0 0 0 2-1.4 2.5 2.5 0 0 0 .2-1.4c-.1-.1-.3-.2-.6-.3zM12 21.8a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zm8.4-18.2A11.8 11.8 0 0 0 1.8 17.8L.1 24l6.4-1.7a11.8 11.8 0 0 0 5.6 1.4A11.8 11.8 0 0 0 20.4 3.6z"/></svg>
          <span>WhatsApp Us</span>
        </a>
        <a class="svc-visit-btn svc-visit-btn--outline" href="<?= e($locMapsUrl) ?>" target="_blank" rel="noopener noreferrer">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
          <span>Get Directions</span>
        </a>
      </div>
    </div>

    <a class="svc-visit-contact" href="<?= url('contact') ?>">Prefer email? Visit our contact page &rarr;</a>
  </div>
</section>
<?php if (empty($GLOBALS['svcVisitStylesPrinted'])): $GLOBALS['svcVisitStylesPrinted'] = true; ?>
<style>
.svc-visit {
  padding-block: clamp(3.5rem, 6vw, 5.5rem);
  background:
    radial-gradient(55% 60% at 50% 0%, rgba(212, 175, 55, 0.08), transparent 70%),
    var(--bg-secondary, #111111);
}
.svc-visit .svc-visit-inner {
  max-width: 760px;
  margin-inline: auto;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
}
.svc-visit-eyebrow {
  color: var(--primary-gold, #D4AF37);
  font-size: 0.78rem;
  font-weight: 800;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  margin-bottom: 0.75rem;
}
.svc-visit .svc-visit-title {
  margin: 0 0 0.85rem;
  color: #F8FAFC;
  font-size: clamp(1.7rem, 3vw, 2.4rem);
  font-weight: 800;
  line-height: 1.2;
  text-align: center;
}
.svc-visit .svc-visit-intro {
  margin: 0 0 1.75rem;
  color: #CBD5E1;
  font-size: 1.05rem;
  line-height: 1.6;
  text-align: center;
}
.svc-visit-card {
  width: 100%;
  padding: clamp(1.25rem, 3vw, 1.9rem);
  border-radius: 18px;
  border: 1px solid rgba(212, 175, 55, 0.28);
  border-top: 3px solid var(--primary-gold, #D4AF37);
  background: linear-gradient(180deg, rgba(255, 255, 255, 0.035), rgba(255, 255, 255, 0.01)), #0d0d0d;
  box-shadow: 0 22px 50px rgba(0, 0, 0, 0.4);
  text-align: left;
}
.svc-visit-address {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
}
.svc-visit-pin {
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  width: 48px;
  height: 48px;
  border-radius: 14px;
  background: rgba(212, 175, 55, 0.12);
  border: 1px solid rgba(212, 175, 55, 0.35);
  color: #FFD76A;
}
.svc-visit-pin svg { width: 24px; height: 24px; }
.svc-visit-label {
  color: rgba(255, 255, 255, 0.55);
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  margin-bottom: 0.3rem;
}
.svc-visit-address address {
  margin: 0;
  font-style: normal;
  color: #FFD76A;
  font-weight: 700;
  font-size: 1.02rem;
  line-height: 1.55;
}
.svc-visit-actions {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
  margin-top: 1.4rem;
  padding-top: 1.4rem;
  border-top: 1px dashed rgba(212, 175, 55, 0.25);
}
.svc-visit-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  min-height: 48px;
  padding: 0.7rem 1rem;
  border-radius: 12px;
  font-weight: 700;
  font-size: 0.92rem;
  text-decoration: none;
  white-space: nowrap;
  transition: transform 0.25s ease, box-shadow 0.25s ease, background 0.25s ease, color 0.25s ease;
}
.svc-visit-btn svg { width: 18px; height: 18px; flex: 0 0 auto; }
.svc-visit-btn:hover { transform: translateY(-2px); }
.svc-visit-btn--gold {
  background: linear-gradient(135deg, #D4AF37, #FFD76A);
  color: #0b0b0d;
  box-shadow: 0 10px 24px rgba(212, 175, 55, 0.22);
}
.svc-visit-btn--wa {
  background: #1fa855;
  color: #fff;
  box-shadow: 0 10px 24px rgba(31, 168, 85, 0.22);
}
.svc-visit-btn--outline {
  border: 1px solid rgba(212, 175, 55, 0.55);
  color: #FFD76A;
}
.svc-visit-btn--outline:hover { background: rgba(212, 175, 55, 0.1); }
.svc-visit-contact {
  margin-top: 1.35rem;
  color: rgba(255, 255, 255, 0.65);
  font-size: 0.92rem;
  text-decoration: none;
  border-bottom: 1px solid rgba(212, 175, 55, 0.4);
  padding-bottom: 2px;
}
.svc-visit-contact:hover { color: #FFD76A; }
@media (max-width: 720px) {
  .svc-visit-actions { grid-template-columns: 1fr; }
  .svc-visit-btn { white-space: normal; }
}
</style>
<?php endif; ?>
