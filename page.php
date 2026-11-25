<?php
/** Public renderer for CMS-managed standalone pages, such as legal policies. */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

$slug = strtolower(trim((string) ($_GET['slug'] ?? ''), '/'));
if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$page = db_fetch_one(
    'SELECT title, slug, content, meta_title, meta_description FROM pages WHERE slug = :slug AND is_published = 1 LIMIT 1',
    ['slug' => $slug]
);
if (!$page) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$pageTitle = trim((string) $page['meta_title']) ?: $page['title'] . ' | OrderPrintex';
$pageDesc = trim((string) $page['meta_description']) ?: 'Read the ' . $page['title'] . ' for OrderPrintex.';
$canonical = url($page['slug']);
$pageSchemaKey = 'page-' . $page['slug'];
$bodyClass = 'page-cms';
require __DIR__ . '/includes/header.php';
?>
<main>
  <section class="page-hero page-cms-hero">
    <div class="container">
      <div class="breadcrumb"><a href="<?= url('') ?>">Home</a><span>/</span><span><?= e($page['title']) ?></span></div>
      <h1><?= e($page['title']) ?></h1>
    </div>
  </section>
  <section class="section page-cms-content">
    <div class="container"><article class="legal-content"><?= sanitize_blog_content((string) $page['content']) ?></article></div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
