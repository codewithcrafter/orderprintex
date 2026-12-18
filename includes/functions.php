<?php
/**
 * OrderPrintex - General Utility & Security Functions
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

/**
 * Escape string for safe HTML output (XSS protection)
 */
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generate application URL
 */
function url(string $path = ''): string {
    $trimmed = trim($path);
    if (strpos($trimmed, 'http://') === 0 || strpos($trimmed, 'https://') === 0 || strpos($trimmed, '//') === 0) {
        return $trimmed;
    }
    $cleanPath = ltrim($path, '/');
    return BASE_URL . $cleanPath;
}

/**
 * Generate clean SEO product URL: /product/slug-name
 */
function product_url(string $slug): string {
    $cleanSlug = trim(trim($slug), '/');
    return url('product/' . $cleanSlug);
}

/**
 * Generate clean SEO category URL: /product/category/slug-name or /products
 */
function category_url(?string $slug = null): string {
    if (empty($slug)) {
        return url('products');
    }
    $cleanSlug = trim(trim($slug), '/');
    return url('product/category/' . $cleanSlug);
}

/**
 * Generate clean SEO blog URL: /blog or /blog/slug-name
 */
function blog_url(?string $slug = null): string {
    if (empty($slug)) {
        return url('blog');
    }
    $cleanSlug = trim(trim($slug), '/');
    return url('blog/' . $cleanSlug);
}

/**
 * Generate clean SEO blog category URL: /blog/category/slug-name
 */
function blog_category_url(string $slug): string {
    $cleanSlug = trim(trim($slug), '/');
    return url('blog/category/' . $cleanSlug);
}

/**
 * Split a blog post's comma-separated tags into a clean, de-duplicated list.
 * A leading "#" typed in admin is dropped (the page adds its own).
 */
function blog_parse_tags(?string $tags): array {
    $out = [];
    foreach (explode(',', (string)$tags) as $tag) {
        $tag = trim(preg_replace('/\s+/u', ' ', ltrim(trim($tag), '#')));
        if ($tag !== '' && !isset($out[mb_strtolower($tag)])) {
            $out[mb_strtolower($tag)] = $tag;
        }
    }
    return array_values($out);
}

/**
 * Blog listing filtered by one tag: /blog?tag=Tag+Name
 */
function blog_tag_url(string $tag): string {
    return blog_url() . '?tag=' . rawurlencode(trim($tag));
}

/**
 * Generate clean SEO service URL: /services/slug-name
 */
function service_url(string $slug): string {
    $cleanSlug = trim(trim($slug), '/');
    return url('services/' . $cleanSlug);
}

/**
 * Clean URLs for static and functional pages
 */
function page_url(string $page): string {
    $clean = trim(trim($page), '/');
    return url($clean);
}

function cart_url(): string {
    return url('cart');
}

function checkout_url(): string {
    return url('checkout');
}

function pricing_url(): string {
    return url('pricing');
}

function quote_url(): string {
    return url('contact');
}

function account_url(string $subpath = ''): string {
    if (empty($subpath)) {
        return url('account');
    }
    return url('account/' . trim(trim($subpath), '/'));
}

/**
 * Helper alias for static asset URLs
 */
function asset_url(string $path = ''): string {
    return url($path);
}

/**
 * Generate CSRF Token
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output hidden CSRF input field
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify CSRF Token
 */
function csrf_verify(?string $token = null): bool {
    $submittedToken = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (empty($_SESSION['csrf_token']) || empty($submittedToken)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submittedToken);
}

/**
 * Flash Messages
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

function render_flash(): string {
    $flash = get_flash();
    if (!$flash) {
        return '';
    }
    $type = e($flash['type']);
    $msg = e($flash['message']);
    return <<<HTML
    <div class="alert alert-{$type} fade-in" role="alert">
        <div class="alert-content">
            <span class="alert-icon"></span>
            <span class="alert-text">{$msg}</span>
        </div>
        <button type="button" class="alert-close" onclick="this.parentElement.remove();">&times;</button>
    </div>
HTML;
}

/**
 * Unique Reference Generators
 */
function generate_ref(string $prefix = 'OP'): string {
    $year = date('Y');
    $random = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    return sprintf('%s-%s-%s', $prefix, $year, $random);
}

/**
 * Settings Cache & Getter
 */
function &get_settings_cache(): array {
    static $settingsCache = null;
    if ($settingsCache === null) {
        $settingsCache = [];
        $rows = db_fetch_all("SELECT setting_key, setting_value FROM site_settings");
        foreach ($rows as $row) {
            $settingsCache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settingsCache;
}

function get_setting(string $key, string $default = ''): string {
    $cache = &get_settings_cache();
    return $cache[$key] ?? $default;
}

/**
 * Update or Insert Setting
 */
function set_setting(string $key, string $value, string $group = 'general'): bool {
    $exists = db_fetch_one("SELECT id FROM site_settings WHERE setting_key = :k", ['k' => $key]);
    if ($exists) {
        db_update('site_settings', ['setting_value' => $value], 'setting_key = :k', ['k' => $key]);
    } else {    
        db_insert('site_settings', [
            'setting_key' => $key,
            'setting_value' => $value,
            'group_name' => $group
        ]);
    }
    $cache = &get_settings_cache();
    $cache[$key] = $value;
    return true;
}

/**
 * Format Currency (INR ₹)
 */
function format_currency(float $amount): string {
    return '₹' . number_format($amount, 2, '.', ',');
}

function format_price(float $amount): string {
    return format_currency($amount);
}

/**
 * Format Product Price for Cards & Badges (e.g. ₹249 or ₹1.50)
 */
/**
 * Default info cards for product page Section 3 (artwork) and Section 4 (application).
 * Artwork cards use title + desc; application cards use title + value + desc.
 */
function product_info_card_defaults(string $type): array {
    if ($type === 'application') {
        return [
            ['title' => '1. Temperature',     'value' => '155°C – 165°C', 'desc' => 'Optimal for polyurethane adhesive activation.'],
            ['title' => '2. Pressure & Time', 'value' => '15 Seconds',    'desc' => 'Medium-high pressure (40–50 PSI) for fiber lock.'],
            ['title' => '3. Peel Method',     'value' => 'Cold Peel',     'desc' => 'Allow sheet to reach room temperature before peel.'],
            ['title' => '4. Post-Press',      'value' => '5 Seconds',     'desc' => 'Finish with silicone parchment for a soft hand feel.'],
        ];
    }
    return [
        ['title' => 'Resolution & Scale', 'value' => '', 'desc' => 'Minimum 300 DPI at 100% finished reproduction scale. Never upscale low-res raster imagery.'],
        ['title' => 'Accepted Formats',   'value' => '', 'desc' => 'PNG (transparent), Adobe Illustrator (.AI), PDF (vector curves), PSD, or SVG.'],
        ['title' => 'Color Profile',      'value' => '', 'desc' => 'CMYK or RGB embedded with standard ICC profiles. Prepress RIP auto-maps to vivid gamut.'],
        ['title' => 'Transparency Check', 'value' => '', 'desc' => 'Background must be 100% transparent. Feathered edges should maintain sharp anti-aliasing.'],
    ];
}

/**
 * Read a product's card setting (stored as JSON in artwork_cards_json / application_cards_json).
 * Returns ['mode' => default|custom|hide, 'cards' => [...]] where cards are the ones to show.
 */
function product_info_cards(array $product, string $type): array {
    $raw = $product[$type . '_cards_json'] ?? '';
    $data = $raw !== '' && $raw !== null ? json_decode($raw, true) : null;
    $mode = is_array($data) && in_array($data['mode'] ?? '', ['default', 'custom', 'hide'], true) ? $data['mode'] : 'default';

    if ($mode === 'hide') {
        return ['mode' => 'hide', 'cards' => []];
    }
    if ($mode === 'custom') {
        $cards = [];
        foreach ((array)($data['cards'] ?? []) as $c) {
            $title = trim((string)($c['title'] ?? ''));
            $value = trim((string)($c['value'] ?? ''));
            $desc  = trim((string)($c['desc'] ?? ''));
            if ($title !== '' || $value !== '' || $desc !== '') {
                $cards[] = ['title' => $title, 'value' => $value, 'desc' => $desc];
            }
        }
        return ['mode' => 'custom', 'cards' => $cards];
    }
    return ['mode' => 'default', 'cards' => product_info_card_defaults($type)];
}

/**
 * Default eyebrow + heading of the editable product-page sections.
 */
function product_section_heading_defaults(): array {
    return [
        'specs'       => ['eyebrow' => 'Calibrated Parameters',  'title' => 'Technical Specifications'],
        'artwork'     => ['eyebrow' => 'Prepress Standards',     'title' => 'Artwork & File Guidelines'],
        'application' => ['eyebrow' => 'Substrate Engineering',  'title' => 'Application & Heat Press Guide'],
        'shipping'    => ['eyebrow' => 'Logistics & Delivery',   'title' => 'Turnaround & PAN-India Shipping'],
    ];
}

/**
 * A product section's eyebrow + heading: the admin's text (section_headings_json), else the default.
 * Returns plain text; escape on output.
 */
function product_section_heading(array $product, string $key): array {
    $defaults = product_section_heading_defaults()[$key] ?? ['eyebrow' => '', 'title' => ''];
    $saved = json_decode((string)($product['section_headings_json'] ?? ''), true);
    $saved = is_array($saved[$key] ?? null) ? $saved[$key] : [];
    return [
        'eyebrow' => trim((string)($saved['eyebrow'] ?? '')) ?: $defaults['eyebrow'],
        'title'   => trim((string)($saved['title'] ?? '')) ?: $defaults['title'],
    ];
}

/**
 * Price box for product cards. Products in "Price on Request" mode show no price
 * (their starting price is still sent to Google via the Product schema).
 */
function render_card_price(array $p): string {
    if (!empty($p['price_on_request'])) {
        return '<div class="product-price-box"><span class="price-label">Price</span>'
             . '<span class="price-val">On Request</span></div>';
    }
    return '<div class="product-price-box"><span class="price-label">Starting at</span>'
         . '<span class="price-val">' . format_product_price($p['starting_price'] ?? '') . '</span>'
         . '<span class="price-unit">' . e($p['price_unit'] ?? '') . '</span></div>';
}

function format_product_price($amount): string {
    if ($amount === null || $amount === '') {
        return '₹0';
    }
    $val = (float)preg_replace('/[^0-9.]/', '', (string)$amount);
    if (floor($val) == $val) {
        return '₹' . number_format($val, 0);
    }
    return '₹' . number_format($val, 2);
}

/**
 * Format Date & Time
 */
function format_date(?string $datetime, string $format = 'd M Y, h:i A'): string {
    if (!$datetime) {
        return '—';
    }
    $time = strtotime($datetime);
    return $time ? date($format, $time) : '—';
}

/**
 * Format File Size
 */
function format_file_size(int $bytes): string {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return '1 byte';
    } else {
        return '0 bytes';
    }
}

/**
 * Return human-readable label and CSS badge for statuses
 */
function get_status_badge(string $status, string $context = 'order'): string {
    $map = [
        // Enquiries
        'received'           => ['label' => 'Received', 'class' => 'badge-info'],
        'under_review'       => ['label' => 'Under Review', 'class' => 'badge-warning'],
        'quoted'             => ['label' => 'Quotation Sent', 'class' => 'badge-primary'],
        'converted'          => ['label' => 'Converted to Order', 'class' => 'badge-success'],
        'rejected'           => ['label' => 'Declined', 'class' => 'badge-danger'],
        'closed'             => ['label' => 'Closed', 'class' => 'badge-secondary'],

        // Quotations
        'draft'              => ['label' => 'Draft', 'class' => 'badge-secondary'],
        'sent'               => ['label' => 'Awaiting Customer', 'class' => 'badge-warning'],
        'accepted'           => ['label' => 'Approved by Customer', 'class' => 'badge-success'],
        'change_requested'   => ['label' => 'Revision Requested', 'class' => 'badge-info'],

        // Orders
        'enquiry_received'   => ['label' => 'Enquiry Received', 'class' => 'badge-info'],
        'quotation_sent'     => ['label' => 'Quotation Sent', 'class' => 'badge-primary'],
        'quotation_approved' => ['label' => 'Quotation Approved', 'class' => 'badge-success'],
        'payment_pending'    => ['label' => 'Payment Pending', 'class' => 'badge-warning'],
        'artwork_review'     => ['label' => 'Artwork Review', 'class' => 'badge-info'],
        'proof_approval'     => ['label' => 'Proof Pending', 'class' => 'badge-warning'],
        'production'         => ['label' => 'In Production', 'class' => 'badge-primary'],
        'quality_check'      => ['label' => 'Quality Check', 'class' => 'badge-info'],
        'dispatched'         => ['label' => 'Dispatched', 'class' => 'badge-accent'],
        'delivered'          => ['label' => 'Delivered', 'class' => 'badge-success'],
        'cancelled'          => ['label' => 'Cancelled', 'class' => 'badge-danger'],

        // Payments
        'pending'            => ['label' => 'Payment Pending', 'class' => 'badge-warning'],
        'partial'            => ['label' => 'Partially Paid', 'class' => 'badge-info'],
        'paid'               => ['label' => 'Paid in Full', 'class' => 'badge-success'],
        'refunded'           => ['label' => 'Refunded', 'class' => 'badge-secondary'],
    ];

    $info = $map[$status] ?? ['label' => ucfirst(str_replace('_', ' ', $status)), 'class' => 'badge-secondary'];
    return sprintf('<span class="status-badge %s">%s</span>', e($info['class']), e($info['label']));
}

function status_badge(string $status, string $context = 'order'): string {
    return get_status_badge($status, $context);
}

/**
 * Handle File Upload with full security checks
 */
function handle_file_upload(array $file, string $targetDir = ARTWORK_PATH, ?array $allowedExtensions = null): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid file parameter.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE   => 'Uploaded file exceeds server size limit.',
            UPLOAD_ERR_FORM_SIZE  => 'Uploaded file exceeds form size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the file upload.'
        ];
        return ['success' => false, 'error' => $errors[$file['error']] ?? 'Unknown upload error.'];
    }

    if ($file['size'] > MAX_FILE_SIZE_BYTES) {
        return ['success' => false, 'error' => 'File size exceeds 25 MB limit.'];
    }

    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $permittedExtensions = $allowedExtensions ?? ALLOWED_EXTENSIONS;
    if (!in_array($extension, $permittedExtensions, true)) {
        return ['success' => false, 'error' => 'File type .' . $extension . ' is not permitted. Only PNG, JPG, PDF, AI, PSD, and SVG are accepted.'];
    }

    // MIME type check using finfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    // Allow known safe types and standard image/document headers
    $isAllowedMime = false;
    foreach (ALLOWED_MIME_TYPES as $allowed) {
        if ($mimeType === $allowed || str_starts_with($mimeType, 'image/')) {
            $isAllowedMime = true;
            break;
        }
    }

    // Create target directory if needed
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    // Cryptographically secure randomized filename to prevent collisions and path traversal
    $storedName = sprintf('%s_%s.%s', date('Ymd_His'), bin2hex(random_bytes(10)), $extension);
    $destination = $targetDir . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Could not save file to disk.'];
    }

    // Calculate a public path relative to the application root. This keeps
    // artwork private under uploads/artwork while allowing CMS images stored
    // directly in uploads/ to resolve correctly.
    $normalizedTargetDir = rtrim(str_replace('\\', '/', $targetDir), '/');
    $normalizedRoot = rtrim(str_replace('\\', '/', ROOT_PATH), '/');
    if (str_starts_with($normalizedTargetDir, $normalizedRoot . '/')) {
        $relativeDir = substr($normalizedTargetDir, strlen($normalizedRoot) + 1);
    } else {
        $relativeDir = 'uploads/' . basename($normalizedTargetDir);
    }
    $relativePath = trim($relativeDir, '/') . '/' . $storedName;

    return [
        'success'        => true,
        'original_name'  => $originalName,
        'stored_name'    => $storedName,
        'file_path'      => $relativePath,
        'file_size'      => $file['size'],
        'mime_type'      => $mimeType,
        'file_extension' => $extension
    ];
}

/**
 * Convert an image file (JPEG or PNG) to WebP format using GD
 */
function convert_to_webp(string $sourcePath, string $destPath, int $quality = 85): bool {
    if (!file_exists($sourcePath)) {
        return false;
    }
    if (!function_exists('imagewebp')) {
        return false;
    }

    $imgInfo = @getimagesize($sourcePath);
    $mime = $imgInfo['mime'] ?? '';
    $img = null;

    if ($mime === 'image/jpeg') {
        $img = @imagecreatefromjpeg($sourcePath);
    } elseif ($mime === 'image/png') {
        $img = @imagecreatefrompng($sourcePath);
        if ($img !== null && $img !== false) {
            imagepalettetotruecolor($img);
            imagealphablending($img, false);
            imagesavealpha($img, true);
        }
    } elseif ($mime === 'image/webp') {
        if ($sourcePath !== $destPath) {
            return @copy($sourcePath, $destPath);
        }
        return true;
    } else {
        // Fallback by extension
        $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
        if ($ext === 'jpg' || $ext === 'jpeg') {
            $img = @imagecreatefromjpeg($sourcePath);
        } elseif ($ext === 'png') {
            $img = @imagecreatefrompng($sourcePath);
        } elseif ($ext === 'webp') {
            return $sourcePath !== $destPath ? @copy($sourcePath, $destPath) : true;
        }
    }

    if ($img === null || $img === false) {
        return false;
    }

    $destDir = dirname($destPath);
    if (!is_dir($destDir)) {
        @mkdir($destDir, 0755, true);
    }

    $result = @imagewebp($img, $destPath, $quality);
    @imagedestroy($img);
    return (bool)$result;
}

/**
 * Dedicated upload handler for blog images with automatic WebP conversion
 */
function handle_blog_image_upload(array $file): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid file parameter.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE   => 'Uploaded file exceeds server size limit.',
            UPLOAD_ERR_FORM_SIZE  => 'Uploaded file exceeds form size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the file upload.'
        ];
        return ['success' => false, 'error' => $errors[$file['error']] ?? 'Unknown upload error.'];
    }

    // 15 MB limit for blog assets
    if ($file['size'] > 15 * 1024 * 1024) {
        return ['success' => false, 'error' => 'File size exceeds 15 MB limit.'];
    }

    $originalName = basename($file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

    if (!in_array($extension, $allowed, true)) {
        return ['success' => false, 'error' => 'Only JPG, PNG, and WebP images are permitted for blog articles.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!str_starts_with($mimeType, 'image/')) {
        return ['success' => false, 'error' => 'Uploaded file is not a valid image.'];
    }

    $blogUploadDir = ROOT_PATH . 'uploads' . DIRECTORY_SEPARATOR . 'blog' . DIRECTORY_SEPARATOR;
    if (!is_dir($blogUploadDir)) {
        @mkdir($blogUploadDir, 0755, true);
    }

    $baseName = sprintf('blog_%s_%s', date('Ymd_His'), bin2hex(random_bytes(6)));
    $storedOriginal = $baseName . '.' . $extension;
    $destination = $blogUploadDir . $storedOriginal;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Could not save file to disk.'];
    }

    $storedWebp = $baseName . '.webp';
    $webpDestination = $blogUploadDir . $storedWebp;
    $webpSuccess = convert_to_webp($destination, $webpDestination, 85);

    $chosenFile = $webpSuccess ? $storedWebp : $storedOriginal;
    $relativePath = 'uploads/blog/' . $chosenFile;

    return [
        'success'       => true,
        'original_name' => $originalName,
        'stored_name'   => $chosenFile,
        'file_path'     => $relativePath,
        'webp_path'     => $webpSuccess ? ('uploads/blog/' . $storedWebp) : null,
        'original_path' => 'uploads/blog/' . $storedOriginal,
        'file_size'     => filesize($webpSuccess ? $webpDestination : $destination),
        'mime_type'     => $webpSuccess ? 'image/webp' : $mimeType
    ];
}

/**
 * Log System Activity
 */
function log_activity(?int $userId, string $action, ?string $details = null): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        db_insert('activity_logs', [
            'user_id'    => $userId,
            'action'     => $action,
            'details'    => $details,
            'ip_address' => $ip
        ]);
    } catch (Exception $e) {
        // Silently ignore activity log failures so main workflow is never blocked
    }
}

/**
 * Validate and Normalize Indian Mobile Numbers
 * Rules: Exactly 10 digits; first digit must be 6, 7, 8, or 9.
 * Strips out prefixes (+91, 91, 0), spaces, dashes.
 * Returns normalized '+91 XXXXXXXXXX' or null if invalid.
 */
function validate_indian_mobile(?string $rawPhone): ?string {
    if ($rawPhone === null) {
        return null;
    }
    $trimmed = trim($rawPhone);
    if ($trimmed === '') {
        return null;
    }

    // Strip non-digits
    $digits = preg_replace('/\D+/', '', $trimmed);

    // If starts with 91 and has 12 digits (+91 9876543210 -> 9876543210)
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
        $digits = substr($digits, 2);
    } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        // If starts with 0 and has 11 digits (09876543210 -> 9876543210)
        $digits = substr($digits, 1);
    }

    // Must be exactly 10 digits and start with 6, 7, 8, or 9
    if (strlen($digits) !== 10 || !preg_match('/^[6-9]\d{9}$/', $digits)) {
        return null;
    }

    return '+91 ' . $digits;
}

/**
 * Strict Email Format and Domain Validation
 */
function is_valid_email_strict(string $email): bool {
    $email = trim(strtolower($email));
    if (empty($email) || strlen($email) > 191) {
        return false;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    // Must contain a domain with a dot and at least 2 char TLD
    $parts = explode('@', $email);
    if (count($parts) !== 2) {
        return false;
    }
    $domain = $parts[1];
    if (!str_contains($domain, '.') || strlen(substr(strrchr($domain, '.'), 1)) < 2) {
        return false;
    }
    return true;
}

/**
 * Safe HTML Sanitizer for Blog Content
 * Preserves standard rich-text typography, headings, tables, lists, links, images and blockquotes
 * Strips executable scripts, event handlers, and dangerous iframe/object tags
 */
function sanitize_blog_content(string $html): string {
    if (trim($html) === '') {
        return '';
    }

    // Strip dangerous tags completely including their content
    $html = preg_replace('#<script(.*?)>(.*?)</script>#is', '', $html);
    $html = preg_replace('#<style(.*?)>(.*?)</style>#is', '', $html);
    $html = preg_replace('#<iframe(.*?)>(.*?)</iframe>#is', '', $html);
    $html = preg_replace('#<object(.*?)>(.*?)</object>#is', '', $html);
    $html = preg_replace('#<embed(.*?)>(.*?)</embed>#is', '', $html);
    $html = preg_replace('#<applet(.*?)>(.*?)</applet>#is', '', $html);

    // List of allowed tags for rich publishing
    $allowedTags = '<h1><h2><h3><h4><h5><h6><p><a><strong><b><em><i><u><s><ul><ol><li><blockquote><table><thead><tbody><tfoot><tr><th><td><img><code><pre><hr><br><span><div><figure><figcaption>';
    $clean = strip_tags($html, $allowedTags);

    // Strip evil inline javascript event handlers (onclick, onload, onerror, onmouseover, etc.)
    $clean = preg_replace('/\s*on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);

    // Strip javascript: and vbscript: URIs
    $clean = preg_replace('/href\s*=\s*("|\')\s*(javascript|vbscript|data):/i', 'href=$1#', $clean);
    $clean = preg_replace('/src\s*=\s*("|\')\s*(javascript|vbscript):/i', 'src=$1#', $clean);

    // Ensure external links have target="_blank" and rel="noopener"
    $clean = preg_replace_callback('/<a\s+([^>]*?)>/i', function ($matches) {
        $attrs = $matches[1];
        if (preg_match('/href=["\'](https?:\/\/[^"\']+)["\']/i', $attrs, $urlMatch)) {
            $url = $urlMatch[1];
            if (!str_contains($url, 'orderprintex.com') && !str_contains($url, 'localhost') && !str_starts_with($url, '/')) {
                if (!str_contains($attrs, 'target=')) {
                    $attrs .= ' target="_blank"';
                }
                if (!str_contains($attrs, 'rel=')) {
                    $attrs .= ' rel="noopener"';
                }
            }
        }
        return '<a ' . trim($attrs) . '>';
    }, $clean);

    return $clean;
}


/* ==========================================================================
   HOME PAGE: "Printing Solutions & Applications" gallery (admin: Home Applications)
   ========================================================================== */

/**
 * The gallery items the home page shipped with. Used to seed the table and as a
 * fallback when the database has no rows (the section never renders empty).
 */
function home_application_defaults(): array {
    $d = fn($t, $tag, $desc, $img, $alt, $btn, $link) => [
        'title' => $t, 'tag' => $tag, 'description' => $desc, 'image_url' => $img, 'image_alt' => $alt,
        'button_text' => $btn, 'link_url' => $link, 'button_action' => 'enquiry', 'is_active' => 1,
    ];
    return [
        $d('Personal Gifts', 'PERSONAL GIFTS', 'Print a personal design for someone special.', 'assets/images/custom_stickers.jpg', 'Personal Gifts - Personalized gift stickers and customized products', 'Inquire About Personal Gifts', 'contact'),
        $d('Couple T-Shirts', 'COUPLE APPAREL', 'Matching designs for two.', 'assets/images/custom_tshirt_apparel.jpg', 'Couple T-Shirts - Matching studio apparel and designs for two', 'Explore Couple T-Shirts', 'services/t-shirt-printing'),
        $d('Occasion Gifts', 'OCCASION GIFTS', 'Personalized prints for celebrations.', 'assets/images/dtf_fabric_print.jpg', 'Occasion Gifts - Birthday and celebration custom prints', 'Inquire About Occasion Gifts', 'contact'),
        $d('Wedding Packages', 'WEDDING SUITES', 'Coordinated printing for your wedding occasion.', 'assets/images/packaging_box.jpg', 'Wedding Packages - Customized wedding gift and box packaging', 'Inquire About Wedding Packages', 'contact'),
        $d('Corporate Gifts', 'CORPORATE SWAG', 'Branded gifts for clients and teams.', 'assets/images/corporate_swag_kit.jpg', 'Corporate Gifts - Branded corporate welcome kits and gift sets', 'Explore Corporate Printing', 'services/corporate-printing'),
        $d('Custom T-Shirts', 'CUSTOM APPAREL', 'Your artwork on everyday apparel.', 'assets/images/streetwear_tee.jpg', 'Custom T-Shirts - Premium graphic tees and custom apparel', 'Explore T-Shirt Printing', 'services/t-shirt-printing'),
        $d('Printed Mugs', 'DRINKWARE & MUGS', 'Personal messages and logos on drinkware.', 'assets/images/uv_dtf_drinkware.jpg', 'Printed Mugs - Personalized printed mugs, tumblers and drinkware', 'Explore UV DTF Printing', 'services/uv-dtf-printing'),
        $d('Branded Merchandise', 'BRANDED MERCH', 'Products that carry your business identity.', 'assets/images/branding_stationery.jpg', 'Branded Merchandise - Custom promotional products and stationery', 'Explore Corporate Merchandise', 'services/corporate-printing'),
    ];
}

/**
 * Create the home_applications table if it is missing, seeded with the default items.
 */
function home_applications_ensure_table(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    try {
        if (db_fetch_one("SHOW TABLES LIKE 'home_applications'")) {
            return;
        }
        db_query("CREATE TABLE home_applications (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(120) NOT NULL,
            tag VARCHAR(80) NULL,
            description VARCHAR(255) NULL,
            image_url VARCHAR(255) NOT NULL,
            image_alt VARCHAR(255) NULL,
            button_text VARCHAR(120) NULL,
            link_url VARCHAR(255) NULL,
            button_action VARCHAR(10) NOT NULL DEFAULT 'enquiry',
            display_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        foreach (home_application_defaults() as $i => $row) {
            db_insert('home_applications', $row + ['display_order' => ($i + 1) * 10]);
        }
    } catch (Throwable $e) {
        error_log('home_applications_ensure_table: ' . $e->getMessage());
    }
}

/**
 * Active gallery items for the home page, in display order (falls back to the defaults).
 */
function home_applications_active(): array {
    home_applications_ensure_table();
    try {
        $rows = db_fetch_all("SELECT * FROM home_applications WHERE is_active = 1 ORDER BY display_order ASC, id ASC");
    } catch (Throwable $e) {
        $rows = [];
    }
    return $rows ?: home_application_defaults();
}

/**
 * Public URL of a gallery image plus its .webp twin when one exists on disk.
 */
function home_application_image(string $path): array {
    $path = trim($path);
    $webp = null;
    if ($path !== '' && !preg_match('~^(https?:)?//~i', $path)) {
        $candidate = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
        if ($candidate !== $path && is_file(ROOT_PATH . ltrim($candidate, '/'))) {
            $webp = url($candidate);
        }
    }
    return ['src' => url($path), 'webp' => $webp];
}

/**
 * Section heading texts (editable in admin, stored in site_settings).
 */
function home_applications_heading(): array {
    return [
        'eyebrow'   => get_setting('home_apps_eyebrow', 'PRINTING SOLUTIONS & APPLICATIONS'),
        'heading'   => get_setting('home_apps_heading', "Custom Printing for Brands,\nBusinesses &"),
        'highlight' => get_setting('home_apps_highlight', 'Every Occasion'),
        'subtitle'  => get_setting('home_apps_subtitle', 'From a personal gift to your next collection, put your design where it belongs.'),
    ];
}
