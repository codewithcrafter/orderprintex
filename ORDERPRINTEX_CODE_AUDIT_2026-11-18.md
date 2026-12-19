# OrderPrintex code-level audit — 18 November 2026

## Scope and execution status

- **Public URLs inventoried:** 45 sitemap URLs, plus clean account, admin, CMS, product, service, and blog route handlers.
- **Static checks completed:** PHP lint (89 application PHP files), JavaScript syntax checks, JSON schema parsing (61 files), sitemap XML parsing, route/link source inspection, forms/upload flow inspection, redirects, robots, and responsive CSS structure.
- **Runtime checks completed:** local PHP server started with `C:\xampp\php\php.exe`; `/`, `/about`, `/services`, and all three legal URLs returned HTTP 200 before the wider sequential request run exceeded the command time budget.
- **Not treated as passed:** complete browser interaction, email delivery, database persistence, payment/WhatsApp delivery, or every URL in the 45-entry sitemap.

## Page-wise summary

| URL group | Static result | Notes |
|---|---|---|
| `/` | Reviewed | CTA paths normalized; responsive CSS repaired separately. |
| `/about` | Reviewed | Copy contains unsupported historical/durability claims; owner confirmation required. |
| `/services`, 7 `/services/*` pages | Reviewed | Clean service routing exists. Two product CTAs normalized. |
| `/products`, 9 `/product/*`, 7 category URLs | Reviewed | Search/reset/CTA links normalized; CMS image upload path fixed. |
| `/blog`, 5 `/blog/*`, 4 blog categories | Reviewed | Catalog CTA normalized; dynamic posts require browser/database verification. |
| `/gallery`, `/contact`, `/faq`, `/pricing`, `/get-quote`, `/cart`, `/checkout` | Reviewed | Source routes and forms inspected; contact/policy claims require confirmation. |
| `/privacy-policy`, `/terms-and-conditions`, `/shipping-policy` | **Fixed** | These sitemap URLs previously had no public route. They now render published CMS pages and are linked in the footer. |

## Verified issues fixed

1. **Critical — malformed responsive CSS.** Removed orphan declarations/unmatched braces from the `max-width: 380px` block. CSS now has balanced braces.
2. **High — three indexable legal URLs were effectively 404s.** Added `page.php`, router rules, Apache rewrite rules, canonical metadata, and footer links for the three published legal CMS pages.
3. **High — CMS image uploads could throw a PHP type error.** Product and service upload callers supplied an extension array where the helper required a path. The upload helper now accepts an explicit extension allowlist.
4. **High — CMS images could be stored in a protected artwork path.** Product, service, category, and gallery image uploads now use public `uploads/`; customer artwork remains in protected `uploads/artwork/`.
5. **Medium — avoidable internal redirects.** Normalized 13 CTA, filter, reset, and form URLs from trailing-slash or `.php` forms to their final clean URLs.
6. **Medium — open redirect in enquiry errors.** The enquiry endpoint now accepts a `Referer` redirect only when it's host matches the active site; otherwise it safely returns to `/get-quote`.

## Remaining issues requiring business-owner confirmation

- `about.php` conflicts between **“Since 2010”** and **“10 Years of Experience.”**
- Unverified performance/durability claims occur in site copy and seeded content, including **50+ wash**, waterproof/scratch-resistant, dishwasher-safe, ICC-calibrated, shipping timelines, and carrier/packaging guarantees.
- The repository contains default credentials and database connection secrets in source/configuration and migration data. Rotate those credentials, move deployment values to environment configuration, and remove any production secrets from Git history before deployment.

## Test prerequisites and commands

The required executables are present locally:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8080 router.php
node scratch/test_final_audit.js
```

Before using the existing Playwright audit, change it's hard-coded `CHROME_PATH` to:

```text
C:\Program Files\Google\Chrome\Application\chrome.exe
```

The test script also requires the local PHP server above and it's expected seeded admin account. Run full browser checks at 320, 375, 425, 768, 1024, 1440, and 1920 pixels, including successful and invalid form submissions, after business data is confirmed.
