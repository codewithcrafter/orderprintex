<?php
/**
 * OrderPrintex - Single Blog Post & Technical Guide
 * Modern 2-Column Editorial Blog Layout with Sticky Table of Contents
 * Inspired by modern high-converting editorial layouts (Buzzspire Media)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$requestUri = $_SERVER['REQUEST_URI'] ?? '';
if (strpos($requestUri, 'blog-details.php') !== false) {
    if (!empty($_GET['slug'])) {
        header('HTTP/1.1 301 Moved Permanently');
        header('Location: ' . blog_url($_GET['slug']));
        exit;
    }
    header('HTTP/1.1 301 Moved Permanently');
    header('Location: ' . blog_url());
    exit;
}

$slug = trim($_GET['slug'] ?? '');

if (empty($slug)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// Fetch article with category
$post = db_fetch_one("SELECT p.*, c.name as category_name, c.slug as category_slug 
                      FROM blog_posts p 
                      LEFT JOIN blog_categories c ON p.category_id = c.id 
                      WHERE p.slug = :slug AND p.status = 'published'", [
    'slug' => $slug
]);

if (!$post) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// Increment view count
db_query("UPDATE blog_posts SET views = views + 1 WHERE id = :id", ['id' => $post['id']]);

// Fetch 3 Related Articles
$relatedPosts = db_fetch_all("SELECT p.*, c.name as category_name, c.slug as category_slug 
                              FROM blog_posts p 
                              LEFT JOIN blog_categories c ON p.category_id = c.id 
                              WHERE p.id != :id AND p.status = 'published' 
                              ORDER BY p.id ASC LIMIT 3", [
    'id' => $post['id']
]);

// Fetch Structured FAQs for this article
$postFaqs = [];
try {
    $postFaqs = db_fetch_all("SELECT * FROM blog_post_faqs WHERE post_id = :pid ORDER BY display_order ASC, id ASC", [
        'pid' => $post['id']
    ]);
} catch (Throwable $e) {
    $postFaqs = [];
}

/**
 * Give every H2/H3 in the article an id (slug of it's text) and collect a Table of Contents.
 * Existing ids are kept. The "Frequently Asked Questions" H2 and it's H3s get ids but stay out of
 * the TOC. Returns [html with ids, [['id','text','level'], ...]].
 */
function blog_headings_with_toc(string $html): array {
    $toc = [];
    $used = [];
    $inFaq = false;
    $n = 0;

    $html = preg_replace_callback('~<h([23])(\s[^>]*)?>(.*?)</h\1>~is', function ($m) use (&$toc, &$used, &$inFaq, &$n) {
        $level = (int)$m[1];
        $attrs = $m[2] ?? '';
        $inner = $m[3];
        $n++;

        $text = html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
        if ($text === '') {
            return $m[0];
        }

        if (preg_match('~\bid\s*=\s*["\']([^"\']+)["\']~i', $attrs, $idm)) {
            $id = $idm[1];
        } else {
            $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');
            if ($base === '') {
                $base = 'section-' . $n;
            }
            $id = $base;
            for ($i = 2; isset($used[$id]); $i++) {
                $id = $base . '-' . $i;
            }
            $attrs = ' id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"' . $attrs;
        }
        $used[$id] = true;

        if ($level === 2) {
            $inFaq = (bool)preg_match('/frequently\s+asked/i', $text);
        }
        if (!$inFaq) {
            $toc[] = ['id' => $id, 'text' => $text, 'level' => $level];
        }

        return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
    }, $html) ?? $html;

    return [$html, $toc];
}

[$articleHtml, $articleToc] = blog_headings_with_toc((string)($post['content'] ?? ''));
$postTags = blog_parse_tags($post['tags'] ?? '');

/**
 * Render the TOC links (shared by the desktop sidebar and the mobile dropdown).
 */
function blog_render_toc_links(array $toc): string {
    $out = '';
    foreach ($toc as $item) {
        $out .= '<a href="#' . e($item['id']) . '" class="blog-toc-link' . ($item['level'] === 3 ? ' is-sub' : '') . '" data-target="' . e($item['id']) . '">'
              . e($item['text']) . '</a>';
    }
    return $out;
}


$pageTitle = $post['seo_title'] ?: $post['title'] . ' | OrderPrintex Blog';
$pageDesc  = $post['seo_description'] ?: $post['excerpt'];
$canonical = !empty($post['canonical_url']) ? $post['canonical_url'] : blog_url($post['slug']);
$ogImage   = !empty($post['og_image']) ? url($post['og_image']) : (!empty($post['featured_image']) ? url($post['featured_image']) : url('assets/images/logo.png'));
$ogType    = 'article';
$articleTags = $postTags; // header prints one <meta property="article:tag"> per #tag

$pageSchemaKey = 'blog-details';
$pageSchemaData = [
    'post' => $post,
    'faqs' => $postFaqs,
    'canonical' => $canonical
];

require_once __DIR__ . '/includes/header.php';
?>

<style>
/* ==========================================================================
   BUZZSPIRE-INSPIRED MODERN EDITORIAL 2-COLUMN LAYOUT
   ========================================================================== */
html {
  scroll-behavior: smooth;
}

html, body {
  overflow-x: clip !important;
}

.site-wrapper,
section.blog-reading-section,
.blog-reading-section,
.blog-reading-section .container,
.blog-layout-grid {
  overflow: visible !important;
}

.blog-editorial-hero {
  position: relative;
  overflow: hidden;
  padding-top: clamp(5.75rem, 8vw, 7.5rem);
  padding-bottom: clamp(3rem, 4.5vw, 4rem);
  background: radial-gradient(circle at 80% 20%, rgba(212, 175, 55, 0.14) 0%, transparent 52%),
    radial-gradient(circle at 20% 80%, rgba(143, 107, 30, 0.10) 0%, transparent 52%),
    var(--bg-primary, #0B0E14);
  border-bottom: 1px solid var(--border-color, #1E2330);
}

.blog-category-pill {
  background: rgba(212, 175, 55, 0.12);
  color: #FFD76A;
  border: 1px solid rgba(212, 175, 55, 0.32);
  font-weight: 700;
  font-size: 0.8rem;
  padding: 0.35rem 0.95rem;
  border-radius: 999px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  display: inline-flex;
  align-items: center;
}

/* Category + #tags row (top of hero) */
.blog-hero-taxonomy {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.6rem 0.65rem;
  margin-bottom: 1.35rem;
}
.blog-hero-taxonomy .blog-category-pill {
  background: linear-gradient(135deg, #D4AF37, #F5D06F);
  color: #0B0E14;
  border-color: transparent;
  font-weight: 800;
  text-decoration: none;
  box-shadow: 0 4px 14px rgba(212, 175, 55, 0.25);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.blog-hero-taxonomy a.blog-category-pill:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(212, 175, 55, 0.38);
}
.blog-hash-tag {
  display: inline-flex;
  align-items: center;
  padding: 0.38rem 0.9rem;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(212, 175, 55, 0.22);
  color: #CBD5E1;
  font-size: 0.85rem;
  font-weight: 600;
  line-height: 1.3;
  text-decoration: none;
  transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
}
.blog-hash-tag:hover,
.blog-hash-tag:focus-visible {
  background: rgba(212, 175, 55, 0.12);
  border-color: rgba(212, 175, 55, 0.55);
  color: #FFD76A;
  transform: translateY(-1px);
}

/* Published date + read time beside the author */
.blog-hero-meta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.4rem 1.25rem;
  margin-left: 1rem;
  padding-left: 1.25rem;
  border-left: 1px solid rgba(212, 175, 55, 0.2);
  font-size: 0.85rem;
  color: #94A3B8;
}
.blog-hero-meta span {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.blog-hero-meta svg { color: #D4AF37; }
@media (max-width: 640px) {
  .blog-hash-tag { font-size: 0.8rem; padding: 0.32rem 0.75rem; }
  .blog-hero-meta { margin-left: 0; padding-left: 0; border-left: 0; width: 100%; }
}

.blog-hero-title {
  font-size: clamp(2rem, 3.8vw, 2.85rem);
  line-height: 1.24;
  color: #F5F1E8;
  margin-top: 0.75rem;
  margin-bottom: 1.25rem;
  font-weight: 800;
  letter-spacing: -0.01em;
  max-width: 980px;
}

.blog-hero-divider {
  width: 64px;
  height: 3px;
  background: var(--primary-gold, #D4AF37);
  margin-bottom: 1.25rem;
  border-radius: 2px;
}

.blog-author-avatar {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: #181818;
  border: 1.5px solid #D4AF37;
  color: #FFD76A;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 1rem;
  box-shadow: 0 0 10px rgba(212, 175, 55, 0.2);
}

.btn-outline-share {
  border: 1px solid rgba(212, 175, 55, 0.35);
  color: #F5F1E8;
  background: #12151C;
  padding: 0.4rem 0.8rem;
  font-size: 0.82rem;
  border-radius: 6px;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.btn-outline-share:hover {
  border-color: #D4AF37;
  color: #FFD76A;
  background: #1A1F2B;
}

/* 2-Column Desktop Grid (Article Content Left, Sticky TOC Right) */
.blog-layout-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 300px;
  gap: 2.5rem;
  align-items: start;
  position: relative;
  overflow: visible !important;
}

@media (max-width: 991px) {
  .blog-layout-grid {
    grid-template-columns: 1fr;
    gap: 2.25rem;
  }
}

/* Sticky TOC Sidebar (Right Column) */
.blog-sidebar-col {
  align-self: start;
  position: -webkit-sticky;
  position: sticky;
  top: 145px;
  max-height: calc(100vh - 165px);
  overflow-y: auto;
  z-index: 10;
}

.blog-sidebar-col::-webkit-scrollbar {
  width: 4px;
}

.blog-sidebar-col::-webkit-scrollbar-thumb {
  background: rgba(212, 175, 55, 0.35);
  border-radius: 4px;
}

@media (max-width: 991px) {
  .blog-sidebar-col {
    position: static;
    max-height: none;
    overflow-y: visible;
  }
}

.blog-toc-card {
  background: var(--bg-surface, #12151C);
  border: 1px solid var(--border-color, #232834);
  border-radius: 12px;
  padding: 1.35rem;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
}

.blog-toc-header {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  font-size: 0.88rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.1em;
  color: var(--primary-gold, #D4AF37);
  padding-bottom: 0.75rem;
  border-bottom: 1px solid rgba(212, 175, 55, 0.2);
  margin-bottom: 0.75rem;
}

.blog-toc-progress-track {
  width: 100%;
  height: 3px;
  background: rgba(255, 255, 255, 0.08);
  border-radius: 2px;
  margin-bottom: 0.95rem;
  overflow: hidden;
}

.blog-toc-progress-bar {
  height: 100%;
  width: 0%;
  background: var(--primary-gold, #D4AF37);
  transition: width 0.15s ease-out;
}

.blog-toc-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.blog-toc-item {
  margin: 0;
  padding: 0;
}

.blog-toc-link {
  display: block;
  font-size: 0.865rem;
  line-height: 1.45;
  color: var(--text-muted, #94A3B8);
  padding: 0.45rem 0.65rem;
  border-radius: 6px;
  border-left: 2px solid transparent;
  text-decoration: none;
  transition: all 0.2s ease;
}

.blog-toc-link:hover {
  color: #F5F1E8;
  background: rgba(255, 255, 255, 0.04);
}

.blog-toc-link.is-active {
  color: var(--primary-gold, #D4AF37);
  font-weight: 700;
  border-left: 2px solid var(--primary-gold, #D4AF37);
  background: rgba(212, 175, 55, 0.08);
  padding-left: 0.85rem;
}

/* TOC: links list, H3 sub-items, count badge */
.blog-toc-nav {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
}

.blog-toc-link.is-sub {
  margin-left: 0.85rem;
  font-size: 0.8rem;
  padding-top: 0.35rem;
  padding-bottom: 0.35rem;
}

.blog-toc-count {
  margin-left: auto;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0;
  text-transform: none;
  padding: 0.12rem 0.5rem;
  border-radius: 999px;
  background: rgba(212, 175, 55, 0.12);
  color: var(--primary-gold, #D4AF37);
}

.blog-layout-grid.no-toc {
  grid-template-columns: minmax(0, 1fr);
}

/* Mobile / tablet: collapsible TOC above the article; sidebar hidden */
.blog-toc-mobile {
  display: none;
  margin-bottom: 1.75rem;
  background: var(--bg-surface, #12151C);
  border: 1px solid rgba(212, 175, 55, 0.25);
  border-radius: 12px;
  overflow: hidden;
}

.blog-toc-mobile summary {
  list-style: none;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  min-height: 48px;
  padding: 0.85rem 1rem;
  cursor: pointer;
  user-select: none;
  background: rgba(255, 255, 255, 0.02);
}

.blog-toc-mobile summary::-webkit-details-marker {
  display: none;
}

.blog-toc-mobile-title {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  flex: 1;
  font-size: 0.9rem;
  font-weight: 800;
  color: #F5F1E8;
}

.blog-toc-chevron {
  color: var(--primary-gold, #D4AF37);
  transition: transform 0.2s ease;
}

.blog-toc-mobile[open] .blog-toc-chevron {
  transform: rotate(180deg);
}

.blog-toc-mobile .blog-toc-nav {
  padding: 0.5rem 0.75rem 0.85rem;
  max-height: 60vh;
  overflow-y: auto;
  border-top: 1px solid rgba(212, 175, 55, 0.15);
}

@media (max-width: 991px) {
  .blog-toc-mobile {
    display: block;
  }

  .blog-sidebar-col {
    display: none;
  }
}

/* Headings opened via #link: html scroll-padding-top (style.css) already clears the sticky header; this adds a little breathing room */
.article-body-content h2[id],
.article-body-content h3[id] {
  scroll-margin-top: 20px;
}

/* Article Body Typography */
.blog-main-content {
  min-width: 0;
  overflow: visible !important;
}

.article-body-content {
  font-size: 1.125rem;
  line-height: 1.85;
  color: var(--text-primary, #F5F1E8);
}

.article-body-content h2 {
  font-size: clamp(1.55rem, 2.4vw, 1.95rem);
  color: #F5F1E8;
  margin-top: 2.75rem;
  margin-bottom: 1.15rem;
  font-weight: 800;
  line-height: 1.3;
  padding-bottom: 0.5rem;
  border-bottom: 1px solid rgba(212, 175, 55, 0.2);
  position: relative;
  scroll-margin-top: 20px;
}

.article-body-content h2::after {
  content: "";
  position: absolute;
  bottom: -1px;
  left: 0;
  width: 48px;
  height: 2px;
  background: var(--primary-gold, #D4AF37);
}

.article-body-content h3 {
  font-size: clamp(1.2rem, 1.8vw, 1.4rem);
  color: var(--primary-gold, #D4AF37);
  margin-top: 2rem;
  margin-bottom: 0.85rem;
  font-weight: 700;
  line-height: 1.4;
  scroll-margin-top: 20px;
}

.article-body-content p {
  margin-bottom: 1.45rem;
  color: #E2E8F0;
  line-height: 1.85;
}

.article-body-content ul {
  list-style: none;
  padding-left: 0;
  margin: 1.25rem 0 1.75rem;
}

.article-body-content ul li {
  position: relative;
  padding-left: 1.65rem;
  margin-bottom: 0.65rem;
  color: #CBD5E1;
  line-height: 1.7;
}

.article-body-content ul li::before {
  content: "•";
  color: var(--primary-gold, #D4AF37);
  font-size: 1.4rem;
  line-height: 1;
  position: absolute;
  left: 0.35rem;
  top: 0;
  font-weight: bold;
}

.article-body-content ol {
  padding-left: 1.35rem;
  margin: 1.25rem 0 1.75rem;
  color: #CBD5E1;
}

.article-body-content ol li {
  margin-bottom: 0.65rem;
  line-height: 1.7;
}

.article-body-content table {
  width: 100%;
  border-collapse: collapse;
  margin: 2rem 0;
  background: var(--bg-surface, #12151C);
  border: 1px solid var(--border-color, #232834);
  border-radius: 8px;
  overflow: hidden;
}

.article-body-content th {
  background: var(--bg-surface-elevated, #1A1F2B);
  padding: 1rem 1.25rem;
  color: var(--primary-gold, #D4AF37);
  font-weight: 800;
  text-align: left;
  border-bottom: 2px solid var(--border-color, #232834);
}

.article-body-content td {
  padding: 0.85rem 1.25rem;
  border-bottom: 1px solid var(--border-color, #232834);
  color: #CBD5E1;
}

.article-body-content blockquote {
  background: rgba(212, 175, 55, 0.05);
  border-left: 4px solid var(--primary-gold, #D4AF37);
  padding: 1.25rem 1.5rem;
  margin: 2rem 0;
  border-radius: 6px;
  font-style: italic;
  color: #F5F1E8;
}

.article-body-content a {
  color: var(--primary-gold, #D4AF37);
  text-decoration: underline;
  text-underline-offset: 3px;
}

.article-body-content a:hover {
  color: #F5E5C9;
}

/* FAQ Accordion Styling */
.faq-accordion {
  margin: 1.75rem 0 2.5rem;
}

.faq-item {
  background: var(--bg-surface, #12151C);
  border: 1px solid var(--border-color, #232834);
  border-radius: 8px;
  margin-bottom: 0.85rem;
  overflow: hidden;
  transition: border-color 0.25s ease, box-shadow 0.25s ease;
}

.faq-item:hover {
  border-color: rgba(212, 175, 55, 0.4);
}

.faq-item.active {
  border-color: var(--primary-gold, #D4AF37);
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.35);
}

.faq-question {
  padding: 1.15rem 1.35rem;
  font-weight: 700;
  font-size: 1.05rem;
  color: var(--text-primary, #F5F1E8);
  cursor: pointer;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  user-select: none;
  transition: color 0.2s ease, background-color 0.2s ease;
}

.faq-question:hover {
  color: var(--primary-gold, #D4AF37);
}

.faq-icon {
  color: var(--primary-gold, #D4AF37);
  font-size: 1.35rem;
  font-weight: 700;
  line-height: 1;
  flex-shrink: 0;
  transition: transform 0.25s ease;
}

.faq-answer {
  max-height: 0 !important;
  overflow: hidden !important;
  opacity: 0 !important;
  padding: 0 1.35rem !important;
  transition: max-height 0.35s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s ease, padding 0.3s ease !important;
  color: var(--text-secondary, #CBD5E1);
  font-size: 0.98rem;
  line-height: 1.75;
}

.faq-item.active .faq-answer {
  max-height: 800px !important;
  opacity: 1 !important;
  padding: 0.5rem 1.35rem 1.35rem !important;
  border-top: 1px dashed rgba(212, 175, 55, 0.2);
}

/* Author Box */
.blog-author-box {
  margin-top: 3.5rem;
  padding: 1.75rem 2rem;
  background: var(--bg-surface, #12151C);
  border-radius: 12px;
  border: 1px solid var(--border-color, #232834);
  border-left: 4px solid var(--primary-gold, #D4AF37);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
  display: flex;
  gap: 1.5rem;
  align-items: flex-start;
}

.blog-author-avatar-lg {
  width: 54px;
  height: 54px;
  border-radius: 50%;
  background: #181818;
  border: 1.5px solid #D4AF37;
  color: #FFD76A;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 800;
  font-size: 1.25rem;
  flex-shrink: 0;
  box-shadow: 0 0 12px rgba(212, 175, 55, 0.25);
}

/* Bottom CTA Card */
.blog-cta-card {
  margin-top: 3rem;
  padding: 2.75rem 2rem;
  background: linear-gradient(135deg, #161A22 0%, #0D0F14 100%);
  border: 1.5px solid rgba(212, 175, 55, 0.35);
  border-radius: 14px;
  text-align: center;
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.5);
}
</style>

<!-- Breadcrumb Navigation -->
<nav class="breadcrumb-bar" style="background-color:#0A0C10; border-bottom:1px solid #1E2330; padding:0.85rem 0;" aria-label="Breadcrumb">
  <div class="container" style="max-width:1200px; margin:0 auto; font-size:0.85rem; color:#A0AEC0; display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
    <a href="<?= url('') ?>" style="color:#A0AEC0; font-weight:600; text-decoration:none;">Home</a>
    <span style="color:#64748B;">/</span>
    <a href="<?= blog_url() ?>" style="color:#A0AEC0; font-weight:600; text-decoration:none;">Blog</a>
    <?php if (!empty($post['category_slug'])): ?>
      <span style="color:#64748B;">/</span>
      <a href="<?= blog_category_url($post['category_slug']) ?>" style="color:#D4AF37; font-weight:600; text-decoration:none;">
        <?= e($post['category_name']) ?>
      </a>
    <?php endif; ?>
  </div>
</nav>

<!-- Clean Dark / Gold Editorial Hero Header -->
<header class="blog-editorial-hero">
  <div class="container" style="max-width:1200px; margin:0 auto;">
    <!-- Category + #tags row -->
    <div class="blog-hero-taxonomy">
      <?php if (!empty($post['category_slug'])): ?>
        <a href="<?= blog_category_url($post['category_slug']) ?>" class="blog-category-pill"><?= e($post['category_name'] ?? 'Printing Guide') ?></a>
      <?php else: ?>
        <span class="blog-category-pill"><?= e($post['category_name'] ?? 'Printing Guide') ?></span>
      <?php endif; ?>
      <?php foreach ($postTags as $tagItem): ?>
        <a href="<?= blog_tag_url($tagItem) ?>" class="blog-hash-tag" rel="tag">#<?= e($tagItem) ?></a>
      <?php endforeach; ?>
    </div>

    <h1 class="blog-hero-title">
      <?= e($post['title']) ?>
    </h1>

    <div class="blog-hero-divider"></div>

    <?php if (!empty($post['excerpt'])): ?>
      <p style="font-size:1.12rem; color:#CBD5E1; line-height:1.75; margin-bottom:1.75rem; max-width:920px;">
        <?= e($post['excerpt']) ?>
      </p>
    <?php endif; ?>

    <!-- Author & Social Share Strip -->
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1.25rem; padding-top:1.25rem; border-top:1px solid rgba(212,175,55,0.18);">
      <div style="display:flex; align-items:center; gap:0.85rem; flex-wrap:wrap;">
        <div class="blog-author-avatar">
          OP
        </div>
        <div>
          <div style="font-weight:700; color:#F5F1E8; font-size:0.95rem;">
            <?= e($post['author'] ?? 'By Printex') ?>
          </div>
          <div style="font-size:0.8rem; color:#94A3B8;">
            OrderPrintex Technical Prepress Studio
          </div>
        </div>
        <div class="blog-hero-meta">
          <span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Published on <?= date('F j, Y', strtotime($post['created_at'])) ?>
          </span>
          <span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            <?= e($post['read_time'] ?? '5 min read') ?>
          </span>
        </div>
      </div>

      <!-- Social / Share Pills -->
      <div style="display:flex; align-items:center; gap:0.6rem;">
        <span style="font-size:0.825rem; font-weight:600; color:#94A3B8;">Share:</span>
        <a href="https://api.whatsapp.com/send?text=<?= urlencode($post['title'] . ' ' . $canonical) ?>" target="_blank" rel="noopener" class="btn-outline-share" title="Share on WhatsApp">
          WhatsApp
        </a>
        <button type="button" onclick="navigator.clipboard.writeText('<?= $canonical ?>'); this.innerText='Copied!'; setTimeout(() => this.innerText='Copy Link', 2000);" class="btn-outline-share" title="Copy Link">
          Copy Link
        </button>
      </div>
    </div>
  </div>
</header>

<!-- Main Reading Container (2-Column Buzzspire-Inspired Grid) -->
<section class="section section-white blog-reading-section" style="padding-top:2.75rem; padding-bottom:5rem; background:var(--bg-primary, #0B0E14); overflow:visible !important;">
  <div class="container" style="max-width:1200px; margin:0 auto; overflow:visible !important;">

    <div class="blog-layout-grid<?= empty($articleToc) ? ' no-toc' : '' ?>">
      <!-- Left Column: Article Content -->
      <main class="blog-main-content">
        <!-- Featured Blog Image Frame -->
        <?php if (!empty($post['featured_image'])): ?>
          <div class="blog-featured-image-container" style="width: 100%; max-height: 440px; border-radius: 14px; overflow: hidden; margin-bottom: 2rem; border: 1px solid rgba(185, 154, 97, 0.25); box-shadow: 0 12px 32px rgba(0, 0, 0, 0.12); background: #12151C;">
            <img src="<?= url(e($post['featured_image'])) ?>" alt="<?= e(!empty($post['featured_image_alt']) ? $post['featured_image_alt'] : $post['title']) ?>" width="1200" height="896" style="width: 100%; height: 100%; max-height: 440px; object-fit: cover; object-position: center; display: block;">
          </div>
        <?php endif; ?>

        <?php if (!empty($articleToc)): ?>
          <!-- Mobile / tablet: collapsible Table of Contents before the article -->
          <details class="blog-toc-mobile">
            <summary>
              <span class="blog-toc-mobile-title">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#D4AF37" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                Table of Contents
                <span class="blog-toc-count"><?= count($articleToc) ?> sections</span>
              </span>
              <span class="blog-toc-chevron" aria-hidden="true">&#9662;</span>
            </summary>
            <nav class="blog-toc-nav" aria-label="Table of Contents">
              <?= blog_render_toc_links($articleToc) ?>
            </nav>
          </details>
        <?php endif; ?>

        <div class="article-body-content" id="articleBody">
          <?= $articleHtml ?>
        </div>

        <!-- Structured Article FAQs (Accordion) -->
        <?php if (!empty($postFaqs)): ?>
          <section class="blog-faqs-wrapper" style="margin-top:3rem; margin-bottom:2.5rem;">
            <div style="font-size:0.8rem; font-weight:800; text-transform:uppercase; letter-spacing:0.12em; color:var(--primary-gold, #D4AF37); margin-bottom:0.5rem;">
              Expert Knowledge Base &amp; Prepress QA
            </div>
            <h2 id="faqs" style="font-size:clamp(1.4rem, 2.2vw, 1.85rem); color:#F5F1E8; margin-bottom:1.5rem; font-weight:800; line-height:1.3; scroll-margin-top:20px;">
              Frequently Asked Questions About This Guide
            </h2>

            <div class="faq-accordion" id="blogFaqAccordion">
              <?php foreach ($postFaqs as $idx => $faqItem): ?>
                <div class="faq-item <?= $idx === 0 ? 'active' : '' ?>">
                  <div class="faq-question">
                    <span><?= e($faqItem['question']) ?></span>
                    <span class="faq-icon"><?= $idx === 0 ? '−' : '+' ?></span>
                  </div>
                  <div class="faq-answer">
                    <p style="margin:0;"><?= nl2br(e($faqItem['answer'])) ?></p>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <!-- Author Box -->
        <div class="blog-author-box">
          <div class="blog-author-avatar-lg">
            OP
          </div>
          <div>
            <h4 style="margin:0 0 0.35rem; color:#F5F1E8; font-size:1.1rem; font-weight:700;">
              <?= e($post['author'] ?? 'By Printex') ?>
            </h4>
            <p style="font-size:0.92rem; color:#94A3B8; margin:0 0 0.75rem; line-height:1.6;">
              Technical prepress specialists at OrderPrintex managing industrial direct-to-film, UV decal technology, and premium custom garment production in Delhi.
            </p>
            <a href="<?= url('contact') ?>" style="font-weight:700; color:#D4AF37; font-size:0.92rem; text-decoration:none; display:inline-flex; align-items:center; gap:5px;">
              Request a free prepress file inspection &rarr;
            </a>
          </div>
        </div>

        <!-- Bottom Conversion CTA Card -->
        <div class="blog-cta-card">
          <div style="font-size:0.78rem; font-weight:800; text-transform:uppercase; letter-spacing:0.14em; color:#D4AF37; margin-bottom:0.5rem;">
            Direct Production Support
          </div>
          <h3 style="font-size:clamp(1.5rem, 2.4vw, 2rem); color:#F5F1E8; margin:0 0 0.75rem; font-weight:800;">
            Ready to Start Your Print Order?
          </h3>
          <p style="color:#CBD5E1; max-width:620px; margin:0 auto 1.75rem; font-size:1.02rem; line-height:1.65;">
            Upload your design file or discuss fabric specifications, gang sheets, and custom merchandise runs with our Delhi prepress team.
          </p>
          <div style="display:flex; justify-content:center; gap:1rem; flex-wrap:wrap;">
            <a href="<?= url('contact') ?>" class="btn btn-primary btn-lg">
              <span>Contact for Instant Quote</span> &rarr;
            </a>
            <a href="<?= url('services') ?>" class="btn btn-outline btn-lg" style="border-color:rgba(212,175,55,0.4); color:#F5F1E8; background:#12151C;">
              <span>Explore All Services</span> &rarr;
            </a>
          </div>
        </div>
      </main>

      <!-- Right Column: Sticky Table of Contents (desktop) -->
      <?php if (!empty($articleToc)): ?>
      <aside class="blog-sidebar-col">
        <div class="blog-toc-card">
          <div class="blog-toc-header">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#D4AF37" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <line x1="8" y1="6" x2="21" y2="6"></line>
              <line x1="8" y1="12" x2="21" y2="12"></line>
              <line x1="8" y1="18" x2="21" y2="18"></line>
              <line x1="3" y1="6" x2="3.01" y2="6"></line>
              <line x1="3" y1="12" x2="3.01" y2="12"></line>
              <line x1="3" y1="18" x2="3.01" y2="18"></line>
            </svg>
            <span>Table of Contents</span>
            <span class="blog-toc-count"><?= count($articleToc) ?></span>
          </div>
          <div class="blog-toc-progress-track">
            <div class="blog-toc-progress-bar" id="blogTocProgressBar"></div>
          </div>
          <nav class="blog-toc-nav" id="blogTocNav" aria-label="Table of Contents">
            <?= blog_render_toc_links($articleToc) ?>
          </nav>
        </div>
      </aside>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Related Articles Section -->
<?php if (!empty($relatedPosts)): ?>
<section class="section section-ivory" style="padding-top:4rem; padding-bottom:4.5rem;">
  <div class="container" style="max-width:1200px; margin:0 auto;">
    <div class="section-header text-center reveal slide-up">
      <span class="section-label" style="justify-content:center;">Recommended Reading</span>
      <h2 style="font-size:2.2rem; color:var(--navy);">Related Printing &amp; Production Guides</h2>
    </div>

    <div class="blog-related-grid">
      <?php foreach ($relatedPosts as $rel): ?>
        <article class="blog-card">
          <div class="blog-card-media" style="height:190px;">
            <img src="<?= url(e($rel['featured_image'])) ?>" alt="<?= e($rel['title']) ?>" width="1200" height="896" loading="lazy">
            <span class="blog-card-badge">
              <?= e($rel['category_name']) ?>
            </span>
          </div>
          <div class="blog-card-body">
            <h3 class="blog-card-title">
              <a href="<?= blog_url($rel['slug']) ?>">
                <?= e($rel['title']) ?>
              </a>
            </h3>
            <p class="blog-card-desc">
              <?= e(mb_strimwidth($rel['excerpt'], 0, 110, '...')) ?>
            </p>
            <div class="blog-card-footer">
              <a href="<?= blog_url($rel['slug']) ?>" class="blog-card-link">
                Read Full Guide &rarr;
              </a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Dynamic TOC, Scroll Spy & Collapsible FAQ Accordion Engine -->
<script>
document.addEventListener('DOMContentLoaded', function() {
  const article = document.getElementById('articleBody');
  const tocNav = document.getElementById('blogTocNav');
  if (!article) return;

  // 1. Auto-detect and format FAQs in older posts if not already wrapped
  const faqHeadings = Array.from(article.querySelectorAll('h2')).filter(function(h2) {
    return /frequently\s+asked/i.test(h2.textContent);
  });

  faqHeadings.forEach(function(faqH2) {
    let next = faqH2.nextElementSibling;
    if (next && next.classList.contains('faq-accordion')) return;

    const accordion = document.createElement('div');
    accordion.className = 'faq-accordion';

    let curr = faqH2.nextElementSibling;
    const itemsToWrap = [];
    while (curr && curr.tagName !== 'H2' && !curr.classList.contains('blog-author-box') && !curr.classList.contains('blog-cta-card')) {
      itemsToWrap.push(curr);
      curr = curr.nextElementSibling;
    }

    if (itemsToWrap.length > 0) {
      itemsToWrap.forEach(function(el) {
        const h4 = el.querySelector('h4') || (el.tagName === 'H4' ? el : null);
        const p = el.querySelector('p') || (el.tagName === 'P' ? el : null);
        if (h4 && p) {
          const item = document.createElement('div');
          item.className = 'faq-item';

          const q = document.createElement('div');
          q.className = 'faq-question';
          q.innerHTML = `<span>${h4.innerHTML}</span><span class="faq-icon">+</span>`;

          const a = document.createElement('div');
          a.className = 'faq-answer';
          a.innerHTML = p.innerHTML;

          item.appendChild(q);
          item.appendChild(a);
          accordion.appendChild(item);
          el.remove();
        }
      });

      if (accordion.children.length > 0) {
        faqH2.parentNode.insertBefore(accordion, faqH2.nextSibling);
      }
    }
  });

  // 2. Table of Contents (rendered server-side): scroll spy, progress bar, mobile close-on-click
  const tocLinks = document.querySelectorAll('.blog-toc-link[data-target]');
  if (tocLinks.length > 0) {
    const seen = {};
    const headings = [];
    tocLinks.forEach(function(link) {
      const id = link.getAttribute('data-target');
      const el = document.getElementById(id);
      if (el && !seen[id]) {
        seen[id] = true;
        headings.push(el);
      }
    });

    const mobileToc = document.querySelector('.blog-toc-mobile');
    tocLinks.forEach(function(link) {
      link.addEventListener('click', function() {
        // Native #anchor jump + CSS scroll-margin-top; just close the mobile dropdown
        if (mobileToc && mobileToc.contains(link)) {
          mobileToc.open = false;
        }
      });
    });

    const progressBar = document.getElementById('blogTocProgressBar');
    const sidebarNav = document.getElementById('blogTocNav');
    let lastActive = '';

    function updateActiveToc() {
      let currentId = '';
      headings.forEach(function(h) {
        if (h.getBoundingClientRect().top <= 160) {
          currentId = h.id;
        }
      });
      if (!currentId && headings.length > 0 && headings[0].getBoundingClientRect().top < window.innerHeight * 0.7) {
        currentId = headings[0].id;
      }

      if (currentId !== lastActive) {
        lastActive = currentId;
        tocLinks.forEach(function(link) {
          const active = link.getAttribute('data-target') === currentId;
          link.classList.toggle('is-active', active);
          // Keep the active item visible inside the scrollable desktop sidebar
          if (active && sidebarNav && sidebarNav.contains(link)) {
            const box = sidebarNav.closest('.blog-sidebar-col');
            if (box) {
              const lt = link.offsetTop, bt = box.scrollTop, bh = box.clientHeight;
              if (lt < bt + 60 || lt > bt + bh - 60) {
                box.scrollTo({ top: Math.max(0, lt - bh / 2), behavior: 'smooth' });
              }
            }
          }
        });
      }

      if (progressBar) {
        const articleTop = window.scrollY + article.getBoundingClientRect().top;
        const progress = Math.min(100, Math.max(0, ((window.scrollY - articleTop + 150) / article.offsetHeight) * 100));
        progressBar.style.width = progress + '%';
      }
    }

    window.addEventListener('scroll', updateActiveToc, { passive: true });
    updateActiveToc();

    // Shared #section links: after images/fonts settle, land exactly on the heading
    if (location.hash.length > 1) {
      window.addEventListener('load', function() {
        let target = null;
        try { target = document.getElementById(decodeURIComponent(location.hash.slice(1))); } catch (e) {}
        if (target) {
          target.scrollIntoView({ behavior: 'instant', block: 'start' });
          updateActiveToc();
        }
      });
    }
  }

  // 3. Universal Interactive FAQ Accordion Click Handler
  document.addEventListener('click', function(e) {
    const q = e.target.closest('.faq-question');
    if (!q) return;

    const item = q.parentElement;
    const accordion = item.closest('.faq-accordion');
    const isActive = item.classList.contains('active');

    if (accordion) {
      accordion.querySelectorAll('.faq-item.active').forEach(function(other) {
        if (other !== item) {
          other.classList.remove('active');
          const otherIcon = other.querySelector('.faq-icon');
          if (otherIcon) otherIcon.textContent = '+';
        }
      });
    }

    item.classList.toggle('active', !isActive);
    const icon = q.querySelector('.faq-icon');
    if (icon) {
      icon.textContent = !isActive ? '−' : '+';
    }
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
