<?php
/**
 * OrderPrintex - Admin Product Management
 * Complete Dynamic SKU, Variations Builder, 4 Scroll Sections, Images & Inventory Control
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/seo_helper.php';

require_permission('products.view');
$adminUser = auth_user();

// Ensure newer product columns exist (auto-upgrade for live DB)
$opxProductColumns = [
    'price_on_request'       => ['TINYINT(1) NOT NULL DEFAULT 0', 'INTEGER NOT NULL DEFAULT 0'],
    'artwork_cards_json'     => ['TEXT NULL', 'TEXT'],
    'application_cards_json' => ['TEXT NULL', 'TEXT'],
    'section_headings_json'  => ['TEXT NULL', 'TEXT'],
];
foreach ($opxProductColumns as $opxCol => [$opxMysqlType, $opxSqliteType]) {
    try {
        if (Database::getActiveDriver() === 'mysql') {
            if (!db_fetch_one("SHOW COLUMNS FROM products LIKE '{$opxCol}'")) {
                db_query("ALTER TABLE products ADD COLUMN {$opxCol} {$opxMysqlType}");
            }
        } else {
            $hasCol = array_filter(db_fetch_all("PRAGMA table_info(products)"), fn($c) => $c['name'] === $opxCol);
            if (!$hasCol) {
                db_query("ALTER TABLE products ADD COLUMN {$opxCol} {$opxSqliteType}");
            }
        }
    } catch (Throwable $e) {
        // Non-fatal: product pages fall back to defaults when a column is missing
    }
}

/**
 * Build the JSON stored for Section 3 / Section 4 info cards from the posted form.
 */
function opx_cards_json_from_post(string $type): ?string {
    $post = $_POST[$type . '_cards'] ?? null;
    if (!is_array($post)) {
        return null;
    }
    $mode = in_array($post['mode'] ?? '', ['default', 'custom', 'hide'], true) ? $post['mode'] : 'default';
    if ($mode !== 'custom') {
        return json_encode(['mode' => $mode], JSON_UNESCAPED_UNICODE);
    }
    $cards = [];
    foreach ((array)($post['cards'] ?? []) as $c) {
        $cards[] = [
            'title' => trim((string)($c['title'] ?? '')),
            'value' => trim((string)($c['value'] ?? '')),
            'desc'  => trim((string)($c['desc'] ?? '')),
        ];
    }
    return json_encode(['mode' => 'custom', 'cards' => $cards], JSON_UNESCAPED_UNICODE);
}

// Helper for SKU abbreviation
function generate_val_code(string $val): string {
    if (preg_match('/\(([A-Za-z0-9]+)\)/', $val, $m)) {
        return strtoupper($m[1]);
    }
    $clean = trim(preg_replace('/[^A-Za-z0-9\s]/', '', $val));
    $words = array_values(array_filter(explode(' ', $clean)));
    if (empty($words)) return 'VAR';
    if (count($words) === 1) {
        return strtoupper(substr($words[0], 0, 3));
    }
    $abbr = '';
    foreach ($words as $w) {
        if (!empty($w)) $abbr .= strtoupper($w[0]);
    }
    return substr($abbr, 0, 4);
}

// Cartesian product helper for variation generation
function build_combinations(array $arrays): array {
    $result = [[]];
    foreach ($arrays as $key => $values) {
        $append = [];
        foreach ($result as $product) {
            foreach ($values as $item) {
                $product[$key] = $item;
                $append[] = $product;
            }
        }
        $result = $append;
    }
    return $result;
}

// Handle All Product & Variation POST Actions
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify()) {
        set_flash('error', 'Security token expired. Please try again.');
        header('Location: ' . url('admin/products.php'));
        exit;
    }

    $action = $_POST['action'];

    // =========================================================================
    // 1. SAVE / UPDATE PRODUCT
    // =========================================================================
    if ($action === 'save_product') {
        $productId = intval($_POST['product_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $sku = strtoupper(trim($_POST['sku'] ?? ''));

        // Handle Dynamic "Other" for Category
        $rawCatId = $_POST['category_id'] ?? '';
        $customCat = trim($_POST['custom_category'] ?? '');
        $categoryId = !empty($_POST['category_id']) && is_numeric($_POST['category_id']) ? intval($_POST['category_id']) : null;
        if (strtolower($rawCatId) === 'other' || !empty($customCat)) {
            if (!empty($customCat)) {
                $existingCat = db_fetch_one("SELECT id FROM categories WHERE name = :name LIMIT 1", ['name' => $customCat]);
                if ($existingCat) {
                    $categoryId = (int)$existingCat['id'];
                } else {
                    $catSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $customCat)));
                    if (empty($catSlug)) $catSlug = 'cat-' . time();
                    $categoryId = db_insert('categories', [
                        'name'          => $customCat,
                        'slug'          => $catSlug,
                        'description'   => 'Custom category created via product management',
                        'display_order' => 99
                    ]);
                }
            } else {
                set_flash('error', 'Please enter a name for the custom product category.');
                header('Location: ' . url('admin/products.php' . ($productId ? '?edit_id=' . $productId : '?action=new')));
                exit;
            }
        }

        // Handle Dynamic "Other" for Printing Service
        $rawSvcId = $_POST['service_id'] ?? '';
        $customSvc = trim($_POST['custom_service'] ?? '');
        $serviceId = !empty($_POST['service_id']) && is_numeric($_POST['service_id']) ? intval($_POST['service_id']) : null;
        if (strtolower($rawSvcId) === 'other' || !empty($customSvc)) {
            if (!empty($customSvc)) {
                $existingSvc = db_fetch_one("SELECT id FROM services WHERE title = :title LIMIT 1", ['title' => $customSvc]);
                if ($existingSvc) {
                    $serviceId = (int)$existingSvc['id'];
                } else {
                    $svcSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $customSvc)));
                    if (empty($svcSlug)) $svcSlug = 'svc-' . time();
                    $serviceId = db_insert('services', [
                        'title'             => $customSvc,
                        'slug'              => $svcSlug,
                        'short_description' => 'Custom printing service',
                        'is_active'         => 1,
                        'display_order'     => 99
                    ]);
                }
            } else {
                set_flash('error', 'Please enter a name for the custom printing service.');
                header('Location: ' . url('admin/products.php' . ($productId ? '?edit_id=' . $productId : '?action=new')));
                exit;
            }
        }

        $badge = trim($_POST['badge'] ?? '');
        $startingPrice = trim($_POST['starting_price'] ?? '₹249');
        $priceUnit = trim($_POST['price_unit'] ?? '/ Unit');
        $minOrder = trim($_POST['min_order'] ?? 'Min. 1');
        $regularPrice = floatval($_POST['regular_price'] ?? 0);
        $salePrice = !empty($_POST['sale_price']) ? floatval($_POST['sale_price']) : null;
        $stockQuantity = intval($_POST['stock_quantity'] ?? 50);
        $stockStatus = trim($_POST['stock_status'] ?? 'in_stock');
        $shortDesc = trim($_POST['short_desc'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $specifications = trim($_POST['specifications'] ?? '');
        $artworkNotes = trim($_POST['artwork_notes'] ?? '');
        $applicationGuide = trim($_POST['application_guide'] ?? '');
        $shippingInfo = trim($_POST['shipping_info'] ?? '');
        $metaTitle = trim($_POST['meta_title'] ?? '');
        $metaDescription = trim($_POST['meta_description'] ?? '');
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $priceOnRequest = !empty($_POST['price_on_request']) ? 1 : 0;
        $displayOrder = intval($_POST['display_order'] ?? 0);

        if (empty($title)) {
            set_flash('error', 'Product title is required.');
            header('Location: ' . url('admin/products.php' . ($productId ? '?edit_id=' . $productId : '?action=new')));
            exit;
        }

        // Auto-generate SKU if blank
        if (empty($sku)) {
            $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $title), 0, 3));
            if (strlen($prefix) < 3) $prefix = 'PRD';
            $sku = sprintf('%s-%03d', $prefix, rand(10, 999));
        }

        // Check SKU uniqueness across products
        $skuCheck = db_fetch_one("SELECT id FROM products WHERE sku = :sku AND id != :id", ['sku' => $sku, 'id' => $productId]);
        if ($skuCheck) {
            $sku .= '-' . rand(10, 99);
        }

        // Generate / sanitize slug
        $slug = trim($_POST['slug'] ?? '');
        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
        } else {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $slug)));
        }

        // Handle Image Upload if provided
        $imageUrl = null;
        if (!empty($_FILES['product_image']['name'])) {
            $uploadResult = handle_file_upload($_FILES['product_image'], UPLOADS_PATH, ['jpg', 'jpeg', 'png', 'webp']);
            if ($uploadResult['success']) {
                $imageUrl = 'uploads/' . $uploadResult['stored_name'];
            } else {
                set_flash('error', 'Image upload failed: ' . $uploadResult['error']);
                header('Location: ' . url('admin/products.php' . ($productId ? '?edit_id=' . $productId : '?action=new')));
                exit;
            }
        } elseif (!empty($_POST['current_image_url'])) {
            $imageUrl = trim($_POST['current_image_url']);
        }

        $productData = [
            'sku'               => $sku,
            'category_id'       => $categoryId,
            'service_id'        => $serviceId,
            'title'             => $title,
            'slug'              => $slug,
            'badge'             => $badge,
            'starting_price'    => $startingPrice,
            'price_unit'        => $priceUnit,
            'min_order'         => $minOrder,
            'regular_price'     => $regularPrice,
            'sale_price'        => $salePrice,
            'stock_quantity'    => $stockQuantity,
            'stock_status'      => $stockStatus,
            'short_desc'        => $shortDesc,
            'description'       => $description,
            'specifications'    => $specifications,
            'artwork_notes'     => $artworkNotes,
            'application_guide' => $applicationGuide,
            'shipping_info'     => $shippingInfo,
            'meta_title'        => $metaTitle,
            'meta_description'  => $metaDescription,
            'is_featured'       => $isFeatured,
            'is_active'         => $isActive,
            'price_on_request'  => $priceOnRequest,
            'display_order'     => $displayOrder
        ];

        if ($imageUrl) {
            $productData['image_url'] = $imageUrl;
        }

        // Section 3 / Section 4 info cards (only when the main form sent them)
        foreach (['artwork', 'application'] as $cardType) {
            $cardsJson = opx_cards_json_from_post($cardType);
            if ($cardsJson !== null) {
                $productData[$cardType . '_cards_json'] = $cardsJson;
            }
        }

        // Editable section headings (eyebrow + title); blank fields fall back to the defaults
        if (isset($_POST['section_headings']) && is_array($_POST['section_headings'])) {
            $headings = [];
            foreach (array_keys(product_section_heading_defaults()) as $hKey) {
                $eyebrow = trim((string)($_POST['section_headings'][$hKey]['eyebrow'] ?? ''));
                $hTitle  = trim((string)($_POST['section_headings'][$hKey]['title'] ?? ''));
                if ($eyebrow !== '' || $hTitle !== '') {
                    $headings[$hKey] = ['eyebrow' => $eyebrow, 'title' => $hTitle];
                }
            }
            $productData['section_headings_json'] = $headings ? json_encode($headings, JSON_UNESCAPED_UNICODE) : null;
        }

        if ($productId > 0) {
            db_update('products', $productData, 'id = :id', ['id' => $productId]);
            @seo_sync_all();
            log_activity($adminUser['id'], 'update_product', "Updated product: {$title} (SKU: {$sku})");
            set_flash('success', "Product '{$title}' [SKU: {$sku}] updated successfully.");
            header('Location: ' . url('admin/products.php?edit_id=' . $productId));
            exit;
        } else {
            // Check slug uniqueness
            $check = db_fetch_one("SELECT id FROM products WHERE slug = :s", ['s' => $slug]);
            if ($check) {
                $slug .= '-' . rand(100, 999);
                $productData['slug'] = $slug;
            }
            if (!$imageUrl) {
                $productData['image_url'] = 'assets/images/gallery_1.jpg';
            }

            $newId = db_insert('products', $productData);
            @seo_sync_all();
            log_activity($adminUser['id'], 'create_product', "Created new product: {$title} (SKU: {$sku})");
            set_flash('success', "New product '{$title}' [SKU: {$sku}] created successfully.");
            header('Location: ' . url('admin/products.php?edit_id=' . $newId));
            exit;
        }
    }

    // =========================================================================
    // 2. ASSIGN ATTRIBUTES TO PRODUCT
    // =========================================================================
    if ($action === 'save_product_attributes') {
        $productId = intval($_POST['product_id'] ?? 0);
        $assignedAttrs = $_POST['assigned_attributes'] ?? [];

        if ($productId > 0) {
            db_delete('product_attributes', 'product_id = :pid', ['pid' => $productId]);
            $order = 1;
            foreach ($assignedAttrs as $attrId) {
                db_insert('product_attributes', [
                    'product_id'    => $productId,
                    'attribute_id'  => intval($attrId),
                    'display_order' => $order++
                ]);
            }
            set_flash('success', "Product variation attributes updated. You can now generate or manage variations.");
        }
        header('Location: ' . url('admin/products.php?edit_id=' . $productId . '#variations-workbench'));
        exit;
    }

    // =========================================================================
    // 3. GENERATE VARIATIONS AUTOMATICALLY (Cartesian Product & Unique SKUs)
    // =========================================================================
    if ($action === 'generate_variations') {
        $productId = intval($_POST['product_id'] ?? 0);
        $prod = db_fetch_one("SELECT * FROM products WHERE id = :id", ['id' => $productId]);

        if ($prod) {
            $baseSku = !empty($prod['sku']) ? $prod['sku'] : ('PRD-' . $productId);
            // Prefix for variations: strip trailing -001 or use whole base
            $skuPrefix = preg_replace('/-\d+$/', '', $baseSku);

            // Fetch assigned attributes
            $assigned = db_fetch_all("
                SELECT pa.attribute_id, a.name, a.slug
                FROM product_attributes pa
                JOIN attributes a ON pa.attribute_id = a.id
                WHERE pa.product_id = :pid
                ORDER BY pa.display_order ASC
            ", ['pid' => $productId]);

            if (empty($assigned)) {
                set_flash('error', "Please select and save at least one attribute (e.g. Size or Colour) before generating variations.");
                header('Location: ' . url('admin/products.php?edit_id=' . $productId . '#variations-workbench'));
                exit;
            }

            // Gather values for each attribute
            $attrValuesMap = [];
            foreach ($assigned as $attr) {
                $vals = db_fetch_all("SELECT * FROM attribute_values WHERE attribute_id = :aid ORDER BY display_order ASC, id ASC", ['aid' => $attr['attribute_id']]);
                if (!empty($vals)) {
                    $attrValuesMap[$attr['attribute_id']] = $vals;
                }
            }

            if (empty($attrValuesMap)) {
                set_flash('error', "No attribute values found. Go to 'Product Attributes' to add values like S, M, L or Black, White.");
                header('Location: ' . url('admin/products.php?edit_id=' . $productId . '#variations-workbench'));
                exit;
            }

            // Compute Cartesian product
            $combinations = build_combinations($attrValuesMap);
            $createdCount = 0;

            foreach ($combinations as $combo) {
                // Build combination key: attr_id:val_id-attr_id:val_id
                $comboParts = [];
                $skuParts = [$skuPrefix];

                foreach ($combo as $attrId => $valRow) {
                    $comboParts[] = $attrId . ':' . $valRow['id'];
                    $skuParts[] = generate_val_code($valRow['value']);
                }

                $combinationKey = implode('-', $comboParts);
                $generatedSku = implode('-', $skuParts);

                // Check if this combination already exists for this product
                $existing = db_fetch_one("SELECT id FROM product_variations WHERE product_id = :pid AND combination_key = :k", [
                    'pid' => $productId,
                    'k'   => $combinationKey
                ]);

                if (!$existing) {
                    // Check duplicate SKU across entire store
                    $skuConflict = db_fetch_one("SELECT id FROM product_variations WHERE sku = :s", ['s' => $generatedSku]);
                    if ($skuConflict) {
                        $generatedSku .= '-' . rand(10, 99);
                    }

                    $regPrice = $prod['regular_price'] > 0 ? $prod['regular_price'] : (float)preg_replace('/[^0-9.]/', '', $prod['starting_price'] ?? '249');
                    $salePrice = $prod['sale_price'] > 0 ? $prod['sale_price'] : null;

                    $varId = db_insert('product_variations', [
                        'product_id'      => $productId,
                        'sku'             => $generatedSku,
                        'combination_key' => $combinationKey,
                        'regular_price'   => $regPrice,
                        'sale_price'      => $salePrice,
                        'stock_quantity'  => $prod['stock_quantity'] ?: 50,
                        'is_in_stock'     => 1,
                        'image_url'       => $prod['image_url'],
                        'is_active'       => 1
                    ]);

                    // Insert mapping rows
                    foreach ($combo as $attrId => $valRow) {
                        db_insert('product_variation_values', [
                            'variation_id'       => $varId,
                            'attribute_value_id' => $valRow['id']
                        ]);
                    }

                    $createdCount++;
                }
            }

            log_activity($adminUser['id'], 'generate_variations', "Generated {$createdCount} variations for product {$prod['title']}");
            set_flash('success', "Generated {$createdCount} new variation(s) with unique SKUs and assigned inventory.");
        }

        header('Location: ' . url('admin/products.php?edit_id=' . $productId . '#variations-workbench'));
        exit;
    }

    // =========================================================================
    // 4. REGENERATE ALL SKUs FOR THIS PRODUCT
    // =========================================================================
    if ($action === 'regenerate_skus') {
        $productId = intval($_POST['product_id'] ?? 0);
        $prod = db_fetch_one("SELECT * FROM products WHERE id = :id", ['id' => $productId]);

        if ($prod) {
            $skuPrefix = preg_replace('/-\d+$/', '', $prod['sku']);
            $currentVars = db_fetch_all("SELECT * FROM product_variations WHERE product_id = :pid", ['pid' => $productId]);
            $updated = 0;

            foreach ($currentVars as $var) {
                $valRows = db_fetch_all("
                    SELECT av.value
                    FROM product_variation_values pvv
                    JOIN attribute_values av ON pvv.attribute_value_id = av.id
                    JOIN attributes a ON av.attribute_id = a.id
                    WHERE pvv.variation_id = :vid
                    ORDER BY a.display_order ASC
                ", ['vid' => $var['id']]);

                $skuParts = [$skuPrefix];
                foreach ($valRows as $vr) {
                    $skuParts[] = generate_val_code($vr['value']);
                }

                $newSku = implode('-', $skuParts);
                // Duplicate check
                $dup = db_fetch_one("SELECT id FROM product_variations WHERE sku = :s AND id != :id", ['s' => $newSku, 'id' => $var['id']]);
                if ($dup) {
                    $newSku .= '-' . rand(10, 99);
                }

                db_update('product_variations', ['sku' => $newSku], 'id = :id', ['id' => $var['id']]);
                $updated++;
            }

            set_flash('success', "Regenerated {$updated} unique variation SKUs based on product code and attribute values.");
        }
        header('Location: ' . url('admin/products.php?edit_id=' . $productId . '#variations-workbench'));
        exit;
    }

    // =========================================================================
    // 5. BULK SAVE ALL VARIATIONS
    // =========================================================================
    if ($action === 'save_all_variations') {
        $productId = intval($_POST['product_id'] ?? 0);
        $varSkus = $_POST['var_sku'] ?? [];
        $varRegular = $_POST['var_regular_price'] ?? [];
        $varSale = $_POST['var_sale_price'] ?? [];
        $varStock = $_POST['var_stock_quantity'] ?? [];
        $varInStock = $_POST['var_is_in_stock'] ?? [];
        $varActive = $_POST['var_is_active'] ?? [];
        $varImg = $_POST['var_image_url'] ?? [];

        $saved = 0;
        $duplicates = 0;

        foreach ($varSkus as $vid => $skuRaw) {
            $vid = intval($vid);
            $cleanSku = strtoupper(trim($skuRaw));

            // Check duplicate SKU
            $dup = db_fetch_one("SELECT id FROM product_variations WHERE sku = :s AND id != :id", ['s' => $cleanSku, 'id' => $vid]);
            if ($dup) {
                $duplicates++;
                continue;
            }

            $reg = floatval($varRegular[$vid] ?? 0);
            $sale = !empty($varSale[$vid]) ? floatval($varSale[$vid]) : null;
            $stock = intval($varStock[$vid] ?? 0);
            $inStock = isset($varInStock[$vid]) ? 1 : 0;
            $active = isset($varActive[$vid]) ? 1 : 0;
            $img = trim($varImg[$vid] ?? '');

            db_update('product_variations', [
                'sku'            => $cleanSku,
                'regular_price'  => $reg,
                'sale_price'     => $sale,
                'stock_quantity' => $stock,
                'is_in_stock'    => $inStock,
                'is_active'      => $active,
                'image_url'      => !empty($img) ? $img : null,
                'updated_at'     => date('Y-m-d H:i:s')
            ], 'id = :id', ['id' => $vid]);

            $saved++;
        }

        if ($duplicates > 0) {
            set_flash('warning', "Saved {$saved} variations. {$duplicates} variation(s) were not updated due to duplicate SKUs.");
        } else {
            set_flash('success', "All {$saved} variations successfully updated.");
        }

        header('Location: ' . url('admin/products.php?edit_id=' . $productId . '#variations-workbench'));
        exit;
    }

    // =========================================================================
    // 6. DELETE A VARIATION
    // =========================================================================
    if ($action === 'delete_variation') {
        $varId = intval($_POST['variation_id'] ?? 0);
        $productId = intval($_POST['product_id'] ?? 0);

        if ($varId > 0) {
            db_delete('product_variation_values', 'variation_id = :id', ['id' => $varId]);
            db_delete('product_variations', 'id = :id', ['id' => $varId]);
            set_flash('success', "Variation removed.");
        }
        header('Location: ' . url('admin/products.php?edit_id=' . $productId . '#variations-workbench'));
        exit;
    }

    // =========================================================================
    // 7. TRADITIONAL SIZE & TIER ACTIONS (FOR CALCULATORS / GANG SHEETS)
    // =========================================================================
    if ($action === 'add_size') {
        $productId = intval($_POST['product_id'] ?? 0);
        $sizeLabel = trim($_POST['size_label'] ?? '');
        $dimensions = trim($_POST['dimensions'] ?? '');
        $basePrice = floatval($_POST['base_price'] ?? 0);

        if ($productId > 0 && !empty($sizeLabel)) {
            db_insert('product_sizes', [
                'product_id'    => $productId,
                'size_label'    => $sizeLabel,
                'dimensions'    => $dimensions,
                'base_price'    => $basePrice,
                'display_order' => 0
            ]);
            set_flash('success', "Added size option '{$sizeLabel}' (₹{$basePrice}).");
        }
        header('Location: ' . url('admin/products.php?edit_id=' . $productId));
        exit;
    }

    if ($action === 'delete_size') {
        $sizeId = intval($_POST['size_id'] ?? 0);
        $productId = intval($_POST['product_id'] ?? 0);
        if ($sizeId > 0) {
            db_delete('product_sizes', 'id = :id', ['id' => $sizeId]);
            set_flash('success', "Size option removed.");
        }
        header('Location: ' . url('admin/products.php?edit_id=' . $productId));
        exit;
    }

    if ($action === 'add_tier') {
        $productId = intval($_POST['product_id'] ?? 0);
        $minQty = intval($_POST['min_quantity'] ?? 1);
        $maxQty = !empty($_POST['max_quantity']) ? intval($_POST['max_quantity']) : null;
        $discountPct = floatval($_POST['discount_percent'] ?? 0);

        if ($productId > 0 && $minQty > 0) {
            db_insert('product_pricing_tiers', [
                'product_id'       => $productId,
                'min_quantity'     => $minQty,
                'max_quantity'     => $maxQty,
                'discount_percent' => $discountPct,
                'unit_price'       => 0.00
            ]);
            set_flash('success', "Wholesale pricing tier added ({$discountPct}% off for {$minQty}+ qty).");
        }
        header('Location: ' . url('admin/products.php?edit_id=' . $productId));
        exit;
    }

    if ($action === 'delete_tier') {
        $tierId = intval($_POST['tier_id'] ?? 0);
        $productId = intval($_POST['product_id'] ?? 0);
        if ($tierId > 0) {
            db_delete('product_pricing_tiers', 'id = :id', ['id' => $tierId]);
            set_flash('success', "Pricing tier removed.");
        }
        header('Location: ' . url('admin/products.php?edit_id=' . $productId));
        exit;
    }

    // =========================================================================
    // 8. DELETE PRODUCT & TOGGLE STATUS
    // =========================================================================
    if ($action === 'delete_product') {
        $productId = intval($_POST['product_id'] ?? 0);
        $prod = db_fetch_one("SELECT * FROM products WHERE id = :id", ['id' => $productId]);
        if ($prod) {
            db_delete('product_sizes', 'product_id = :id', ['id' => $productId]);
            db_delete('product_pricing_tiers', 'product_id = :id', ['id' => $productId]);
            db_delete('product_reviews', 'product_id = :id', ['id' => $productId]);
            db_delete('product_attributes', 'product_id = :id', ['id' => $productId]);
            db_delete('product_variations', 'product_id = :id', ['id' => $productId]);
            db_delete('products', 'id = :id', ['id' => $productId]);
            @seo_sync_all();
            log_activity($adminUser['id'], 'delete_product', "Deleted product: {$prod['title']}");
            set_flash('success', "Product '{$prod['title']}' deleted.");
        }
        header('Location: ' . url('admin/products.php'));
        exit;
    }

    if ($action === 'toggle_price_request') {
        $productId = intval($_POST['product_id'] ?? 0);
        $prod = db_fetch_one("SELECT id, title, price_on_request FROM products WHERE id = :id", ['id' => $productId]);
        if ($prod) {
            $newMode = !empty($prod['price_on_request']) ? 0 : 1;
            db_update('products', ['price_on_request' => $newMode], 'id = :id', ['id' => $productId]);
            @seo_sync_all();
            log_activity($adminUser['id'], 'update_product', "Price on Request " . ($newMode ? 'ON' : 'OFF') . " for: {$prod['title']}");
            set_flash('success', "'{$prod['title']}' " . ($newMode ? 'ab website par "Price on Request" dikhayega.' : 'ab website par price dikhayega.'));
        }
        header('Location: ' . url('admin/products.php'));
        exit;
    }

    if ($action === 'toggle_status') {
        $productId = intval($_POST['product_id'] ?? 0);
        $prod = db_fetch_one("SELECT id, is_active FROM products WHERE id = :id", ['id' => $productId]);
        if ($prod) {
            $newStatus = $prod['is_active'] ? 0 : 1;
            db_update('products', ['is_active' => $newStatus], 'id = :id', ['id' => $productId]);
            @seo_sync_all();
            set_flash('success', "Product visibility updated.");
        }
        header('Location: ' . url('admin/products.php'));
        exit;
    }

    // =========================================================================
    // 9. UNIFIED ATTRIBUTE ACTIONS (MERGED FROM ATTRIBUTES MODULE)
    // =========================================================================
    if ($action === 'create_attribute') {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $productId = intval($_POST['product_id'] ?? 0);
        if (!empty($name)) {
            if (empty($slug)) {
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
            }
            $check = db_fetch_one("SELECT id FROM attributes WHERE slug = :s", ['s' => $slug]);
            if ($check) $slug .= '-' . rand(10, 99);
            db_insert('attributes', ['name' => $name, 'slug' => $slug]);
            set_flash('success', "Attribute '{$name}' created.");
        }
        header('Location: ' . url('admin/products.php' . ($productId ? '?edit_id=' . $productId . '#tab-attributes' : '')));
        exit;
    }

    if ($action === 'add_attribute_value') {
        $rawAttrId = $_POST['attribute_id'] ?? '';
        $customAttr = trim($_POST['custom_attribute'] ?? '');
        $attrId = !empty($_POST['attribute_id']) && is_numeric($_POST['attribute_id']) ? intval($_POST['attribute_id']) : 0;
        $productId = intval($_POST['product_id'] ?? 0);

        if (strtolower($rawAttrId) === 'other' || !empty($customAttr)) {
            if (!empty($customAttr)) {
                $existingAttr = db_fetch_one("SELECT id FROM attributes WHERE name = :name LIMIT 1", ['name' => $customAttr]);
                if ($existingAttr) {
                    $attrId = (int)$existingAttr['id'];
                } else {
                    $attrSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $customAttr)));
                    if (empty($attrSlug)) $attrSlug = 'attr-' . time();
                    $attrId = db_insert('attributes', [
                        'name' => $customAttr,
                        'slug' => $attrSlug
                    ]);
                }
            } else {
                set_flash('error', 'Please enter a name for the custom attribute.');
                header('Location: ' . url('admin/products.php' . ($productId ? '?edit_id=' . $productId . '#tab-attributes' : '')));
                exit;
            }
        }

        $value = trim($_POST['value'] ?? '');
        if ($attrId > 0 && !empty($value)) {
            db_insert('attribute_values', [
                'attribute_id' => $attrId,
                'value'        => $value,
                'color_code'   => !empty($_POST['color_code']) ? trim($_POST['color_code']) : null,
                'display_order'=> intval($_POST['display_order'] ?? 0)
            ]);
            set_flash('success', "Added value '{$value}' to attribute.");
        }
        header('Location: ' . url('admin/products.php' . ($productId ? '?edit_id=' . $productId . '#tab-attributes' : '')));
        exit;
    }

    if ($action === 'delete_attribute_value') {
        $valId = intval($_POST['value_id'] ?? 0);
        $productId = intval($_POST['product_id'] ?? 0);
        if ($valId > 0) {
            db_delete('product_variation_values', 'attribute_value_id = :vid', ['vid' => $valId]);
            db_delete('attribute_values', 'id = :id', ['id' => $valId]);
            set_flash('success', "Attribute value removed.");
        }
        header('Location: ' . url('admin/products.php' . ($productId ? '?edit_id=' . $productId . '#tab-attributes' : '')));
        exit;
    }
}

// Fetch categories and services
$categories = db_fetch_all("SELECT * FROM categories ORDER BY name ASC");
$services = db_fetch_all("SELECT id, title FROM services ORDER BY title ASC");
$allAttributes = db_fetch_all("SELECT a.*, COUNT(av.id) as val_count FROM attributes a LEFT JOIN attribute_values av ON a.id = av.attribute_id GROUP BY a.id ORDER BY a.name ASC");

// Check if Editing or Creating
$subAction = $_GET['action'] ?? '';
$editId = intval($_GET['edit_id'] ?? ($_GET['id'] ?? 0));
$editProduct = null;
$productSizes = [];
$productTiers = [];
$assignedAttrIds = [];
$productVariations = [];

if ($editId > 0) {
    $editProduct = db_fetch_one("SELECT * FROM products WHERE id = :id", ['id' => $editId]);
    if ($editProduct) {
        $productSizes = db_fetch_all("SELECT * FROM product_sizes WHERE product_id = :id ORDER BY display_order ASC, id ASC", ['id' => $editId]);
        $productTiers = db_fetch_all("SELECT * FROM product_pricing_tiers WHERE product_id = :id ORDER BY min_quantity ASC", ['id' => $editId]);
        
        $assignedRows = db_fetch_all("SELECT attribute_id FROM product_attributes WHERE product_id = :id ORDER BY display_order ASC", ['id' => $editId]);
        $assignedAttrIds = array_column($assignedRows, 'attribute_id');

        $concatExpr = Database::getActiveDriver() === 'mysql'
            ? "GROUP_CONCAT(CONCAT(a.name, ': ', av.value) SEPARATOR ' | ')"
            : "GROUP_CONCAT(a.name || ': ' || av.value, ' | ')";

        $productVariations = db_fetch_all("
            SELECT pv.*,
                   {$concatExpr} as combination_summary
            FROM product_variations pv
            LEFT JOIN product_variation_values pvv ON pv.id = pvv.variation_id
            LEFT JOIN attribute_values av ON pvv.attribute_value_id = av.id
            LEFT JOIN attributes a ON av.attribute_id = a.id
            WHERE pv.product_id = :id
            GROUP BY pv.id
            ORDER BY pv.id ASC
        ", ['id' => $editId]);
    }
}

// Filters for catalog table
$categoryFilter = intval($_GET['category'] ?? 0);
$searchTerm = trim($_GET['search'] ?? '');

$sql = "SELECT p.*, c.name as category_name, s.title as service_title, COUNT(DISTINCT pv.id) as variation_count
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN services s ON p.service_id = s.id
        LEFT JOIN product_variations pv ON p.id = pv.product_id
        WHERE 1=1";
$params = [];

if ($categoryFilter) {
    $sql .= " AND p.category_id = :cid";
    $params['cid'] = $categoryFilter;
}

if ($searchTerm) {
    $sql .= " AND (p.title LIKE :s OR p.sku LIKE :s OR p.short_desc LIKE :s OR p.slug LIKE :s)";
    $params['s'] = '%' . $searchTerm . '%';
}

$sql .= " GROUP BY p.id ORDER BY p.display_order ASC, p.id DESC";
$products = db_fetch_all($sql, $params);

$adminTitle = ($editProduct ? "Edit: " . $editProduct['title'] : ($subAction === 'new' ? "Add New Product" : "Manage Products Catalog"));
require_once __DIR__ . '/header.php';
?>

<div class="admin-topbar" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.75rem; flex-wrap:wrap; gap:1rem;">
  <div>
    <h1 class="admin-page-title" style="font-size:1.6rem; color:var(--navy); font-weight:800; margin-bottom:0.25rem;">
      Manage Product Catalog
    </h1>
    <p class="admin-page-subtitle" style="color:var(--slate); margin:0; font-size:0.9rem;">
      Configure dynamic product SKUs, variations builder, inventory status, and 6-section content.
    </p>
  </div>
  <div class="admin-topbar-actions" style="display:flex; gap:0.75rem;">
    <?php if ($editProduct || $subAction === 'new'): ?>
      <a href="<?= url('admin/products.php') ?>" class="btn btn-outline btn-sm">
        &larr; Back to Catalog
      </a>
    <?php else: ?>
      <a href="<?= url('admin/categories.php') ?>" class="btn btn-outline btn-sm">
        📁 Categories
      </a>
      <a href="<?= url('admin/products.php?action=new') ?>" class="btn btn-primary btn-sm">
        + Add New Product
      </a>
    <?php endif; ?>
  </div>
</div>

<?php if ($editProduct || $subAction === 'new'): ?>
  <!-- UNIFIED PRODUCT MANAGEMENT TABS -->
  <div class="admin-filter-bar" style="margin-bottom: 1.5rem;">
    <div class="admin-filter-tabs" id="productEditTabs">
      <button type="button" class="admin-tab-btn active" data-tab="tab-basic" onclick="switchProductTab('tab-basic', this)">A. Basic Information</button>
      <button type="button" class="admin-tab-btn" data-tab="tab-skus" onclick="switchProductTab('tab-skus', this)">B. SKU Management</button>
      <button type="button" class="admin-tab-btn" data-tab="tab-attributes" onclick="switchProductTab('tab-attributes', this)">C. Product Attributes</button>
      <?php if ($editProduct): ?>
        <button type="button" class="admin-tab-btn" data-tab="tab-variations" onclick="switchProductTab('tab-variations', this)">D. Product Variations (<?= count($productVariations) ?>)</button>
      <?php endif; ?>
    </div>
  </div>

  <!-- TAB A: BASIC INFORMATION -->
  <div id="tab-basic" class="product-tab-pane">
  <!-- ===================================================================== -->
  <!-- PRODUCT EDIT / CREATE FORM -->
  <!-- ===================================================================== -->
  <form method="POST" action="<?= url('admin/products.php') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_product">
    <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?? 0 ?>">
    <input type="hidden" name="current_image_url" value="<?= e($editProduct['image_url'] ?? '') ?>">    

    <div class="admin-split-grid" style="align-items:flex-start; margin-bottom:2rem;">

      <!-- Left Column: Details, Pricing, & The 4 Scroll Sections -->
      <div style="display:flex; flex-direction:column; gap:1.5rem;">

        <!-- Card 1: Core Details -->
        <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.75rem; box-shadow: var(--shadow-card);">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem; border-bottom:1px solid rgba(20,35,60,0.08); padding-bottom:0.65rem;">
            <h3 style="font-size:1.15rem; color:var(--navy); font-weight:800; margin:0;">
              1. Basic Information &amp; Primary SKU
            </h3>
            <?php if ($editProduct): ?>
              <a href="<?= product_url($editProduct['slug']) ?>" target="_blank" class="btn btn-xs btn-outline">
                View Live Page ↗
              </a>
            <?php endif; ?>
          </div>

          <div class="admin-form-2col" style="margin-bottom:1rem;">
            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">Product Title *</label>
              <input type="text" name="title" class="form-control" required placeholder="e.g. Streetwear Oversized Heavyweight Tee" value="<?= e($editProduct['title'] ?? '') ?>">
            </div>
            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">Base SKU *</label>
              <input type="text" name="sku" class="form-control" required placeholder="e.g. STR-001" style="font-weight:700; text-transform:uppercase;" value="<?= e($editProduct['sku'] ?? '') ?>">
              <small style="color:var(--text-muted); font-size:0.75rem;">Unique base identifier</small>
            </div>
          </div>

          <div class="admin-form-2col" style="margin-bottom:1rem;">
            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">URL Slug</label>
              <input type="text" name="slug" class="form-control" placeholder="e.g. streetwear-oversized-tee" value="<?= e($editProduct['slug'] ?? '') ?>">
            </div>
            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">Category</label>
              <select name="category_id" class="form-control dynamic-other-select"
                      data-enable-other="true"
                      data-other-name="custom_category"
                      data-other-label="Enter New Category Name"
                      data-other-placeholder="e.g. Custom Mugs, Packaging Boxes, Corporate Drinkware">
                <option value="">-- Select Category --</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= $cat['id'] ?>" <?= ($editProduct && $editProduct['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
                <option value="other">Other (Create New Category)</option>
              </select>
            </div>
          </div>

          <div class="admin-form-2col" style="margin-bottom:1rem;">
            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">Associated Service</label>
              <select name="service_id" class="form-control dynamic-other-select"
                      data-enable-other="true"
                      data-other-name="custom_service"
                      data-other-label="Enter Custom Printing Service"
                      data-other-placeholder="e.g. Screen Printing, Laser Engraving, Flex Banner Printing">
                <option value="">-- General Merchandise / None --</option>
                <?php foreach ($services as $srv): ?>
                  <option value="<?= $srv['id'] ?>" <?= ($editProduct && $editProduct['service_id'] == $srv['id']) ? 'selected' : '' ?>>
                    <?= e($srv['title']) ?>
                  </option>
                <?php endforeach; ?>
                <option value="other">Other (Specify Custom Service)</option>
              </select>
            </div>
            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">Badge / Promotion Tag</label>
              <input type="text" name="badge" class="form-control" placeholder="e.g. Bestseller, 240 GSM, Express" value="<?= e($editProduct['badge'] ?? '') ?>">
            </div>
          </div>

          <div>
            <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">Short Overview (Grid Summary)</label>
            <textarea name="short_desc" class="form-control" rows="2"><?= e($editProduct['short_desc'] ?? '') ?></textarea>
          </div>
        </div>

        <!-- Card 2: Pricing, Stock & Inventory -->
        <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.75rem; box-shadow: var(--shadow-card);">
          <h3 style="font-size:1.15rem; color:var(--navy); font-weight:800; margin-bottom:1.25rem; border-bottom:1px solid rgba(20,35,60,0.08); padding-bottom:0.65rem;">
            2. Base Pricing &amp; Stock Inventory
          </h3>

          <?php $porOn = !empty($editProduct['price_on_request']); ?>
          <style>
            .por-admin-toggle{display:flex;align-items:flex-start;gap:0.85rem;padding:1rem 1.1rem;margin-bottom:1.25rem;border:1px solid var(--border-color);border-radius:10px;background:rgba(20,35,60,0.03);cursor:pointer;transition:all .2s}
            .por-admin-toggle.is-on{border-color:rgba(185,154,97,0.6);background:rgba(185,154,97,0.10)}
            .por-switch{position:relative;flex:0 0 42px;height:24px;margin-top:2px}
            .por-switch input{opacity:0;width:0;height:0;position:absolute}
            .por-switch span{position:absolute;inset:0;border-radius:999px;background:#cbd5e1;transition:.2s}
            .por-switch span::after{content:"";position:absolute;left:3px;top:3px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:.2s}
            .por-switch input:checked + span{background:#b99a61}
            .por-switch input:checked + span::after{transform:translateX(18px)}
            .por-admin-toggle strong{display:block;color:var(--navy);font-size:0.92rem}
            .por-admin-toggle small{display:block;color:var(--text-muted,#64748b);font-size:0.78rem;line-height:1.5;margin-top:2px}
            .por-schema-note{display:none;font-size:0.72rem;color:#8a6d1f;font-weight:600;margin-top:3px}
            .por-is-on .por-schema-note{display:block}
          </style>
          <label class="por-admin-toggle <?= $porOn ? 'is-on' : '' ?>" id="porAdminToggle">
            <span class="por-switch">
              <input type="checkbox" name="price_on_request" value="1" id="porCheckbox" <?= $porOn ? 'checked' : '' ?>>
              <span></span>
            </span>
            <span>
              <strong>Price on Request (Lead Mode)</strong>
              <small id="porHelpText"><?= $porOn
                ? 'ON: Website par price nahi dikhega, sirf "Price on Request" + Get Price button. Customer lead form bharega. Neeche wala price sirf Google schema me jayega.'
                : 'OFF: Website par "Starting at" price dikhega. ON karne par price chhup jayega aur customer se lead form bharwaya jayega.' ?></small>
            </span>
          </label>

          <div class="admin-form-2col <?= $porOn ? 'por-is-on' : '' ?>" id="porPriceFields" style="margin-bottom:1rem;">
            <div>
              <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--navy); margin-bottom:0.25rem;">Regular Price (₹)</label>
              <input type="number" step="0.01" name="regular_price" class="form-control" value="<?= e($editProduct['regular_price'] ?? '699.00') ?>">
            </div>
            <div>
              <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--navy); margin-bottom:0.25rem;">Sale Price (₹)</label>
              <input type="number" step="0.01" name="sale_price" class="form-control" placeholder="Optional" value="<?= e($editProduct['sale_price'] ?? '') ?>">
            </div>
            <div>
              <label id="porStartLabel" style="display:block; font-size:0.8rem; font-weight:700; color:var(--navy); margin-bottom:0.25rem;"><?= $porOn ? 'Google Schema Price (₹)' : 'Starting Display' ?></label>
              <input type="text" name="starting_price" class="form-control" value="<?= e($editProduct['starting_price'] ?? '₹249') ?>">
              <span class="por-schema-note">Website par nahi dikhega &ndash; sirf Google ke liye</span>
              <script>
                (function () {
                  var cb = document.getElementById('porCheckbox');
                  if (!cb) return;
                  cb.addEventListener('change', function () {
                    var on = cb.checked;
                    document.getElementById('porAdminToggle').classList.toggle('is-on', on);
                    document.getElementById('porPriceFields').classList.toggle('por-is-on', on);
                    document.getElementById('porStartLabel').textContent = on ? 'Google Schema Price (₹)' : 'Starting Display';
                    document.getElementById('porHelpText').textContent = on
                      ? 'ON: Website par price nahi dikhega, sirf "Price on Request" + Get Price button. Customer lead form bharega. Neeche wala price sirf Google schema me jayega.'
                      : 'OFF: Website par "Starting at" price dikhega. ON karne par price chhup jayega aur customer se lead form bharwaya jayega.';
                  });
                })();
              </script>
            </div>
            <div>
              <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--navy); margin-bottom:0.25rem;">Price Unit</label>
              <input type="text" name="price_unit" class="form-control" value="<?= e($editProduct['price_unit'] ?? '/ Unit') ?>">
            </div>
          </div>

          <div class="admin-form-3col">
            <div>
              <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--navy); margin-bottom:0.25rem;">Warehouse Stock Quantity</label>
              <input type="number" name="stock_quantity" class="form-control" value="<?= e($editProduct['stock_quantity'] ?? '50') ?>">
            </div>
            <div>
              <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--navy); margin-bottom:0.25rem;">Stock Status</label>
              <select name="stock_status" class="form-control">
                <option value="in_stock" <?= (!isset($editProduct) || ($editProduct['stock_status'] ?? '') === 'in_stock') ? 'selected' : '' ?>>In Stock</option>
                <option value="out_of_stock" <?= (($editProduct['stock_status'] ?? '') === 'out_of_stock') ? 'selected' : '' ?>>Out of Stock</option>
              </select>
            </div>
            <div>
              <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--navy); margin-bottom:0.25rem;">Min. Order Quantity</label>
              <input type="text" name="min_order" class="form-control" value="<?= e($editProduct['min_order'] ?? 'Min. 1') ?>">
            </div>
          </div>
        </div>

        <!-- Card 3: The 4 Dedicated Product Sections (Directly Controlled in Admin) -->
        <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.75rem; box-shadow: var(--shadow-card);">
          <div style="margin-bottom:1.25rem; border-bottom:1px solid rgba(20,35,60,0.08); padding-bottom:0.65rem;">
            <h3 style="font-size:1.15rem; color:var(--navy); font-weight:800; margin:0;">
              3. The 4 Product Scroll Content Sections
            </h3>
            <small style="color:var(--text-muted); font-size:0.8rem;">
              These correspond directly to the 6 sequential scroll sections on the storefront product page.
            </small>
          </div>

          <div style="display:flex; flex-direction:column; gap:1.25rem;">
            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">
                Detailed Production Description
              </label>
              <textarea name="description" class="form-control" rows="3"><?= e($editProduct['description'] ?? '') ?></textarea>
            </div>

            <div>
              <?php
              /**
               * Eyebrow + heading inputs for one product-page section. Blank = default text (shown as placeholder).
               */
              $renderHeadingFields = function (string $key) use ($editProduct) {
                  $defaults = product_section_heading_defaults()[$key];
                  $saved = json_decode((string)($editProduct['section_headings_json'] ?? ''), true);
                  $saved = is_array($saved[$key] ?? null) ? $saved[$key] : [];
                  ?>
                  <div style="display:grid; grid-template-columns:minmax(160px, 1fr) minmax(220px, 2fr); gap:0.5rem; margin-bottom:0.5rem;">
                    <input type="text" name="section_headings[<?= $key ?>][eyebrow]" class="form-control" style="font-size:0.8rem; text-transform:uppercase;" maxlength="60"
                           placeholder="Chhota upar wala text: <?= e($defaults['eyebrow']) ?>" title="Eyebrow (khaali = default)" value="<?= e($saved['eyebrow'] ?? '') ?>">
                    <input type="text" name="section_headings[<?= $key ?>][title]" class="form-control" style="font-size:0.85rem; font-weight:700;" maxlength="120"
                           placeholder="Heading: <?= e($defaults['title']) ?>" title="Section heading (khaali = default)" value="<?= e($saved['title'] ?? '') ?>">
                  </div>
                  <?php
              };
              ?>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">
                Section 2: Technical Specifications &amp; Calibrated Parameters
              </label>
              <?php $renderHeadingFields('specs'); ?>
              <textarea name="specifications" class="form-control" rows="3" placeholder="Resolution: 2400 x 1200 DPI&#10;Substrate: 100% Combed Cotton&#10;Longevity: 50+ Wash Cycles"><?= e($editProduct['specifications'] ?? '') ?></textarea>
            </div>

            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">
                Section 3: Artwork &amp; File Guidelines
              </label>
              <?php $renderHeadingFields('artwork'); ?>
              <textarea name="artwork_notes" class="form-control" rows="3" placeholder="Provide transparent PNG at 300 DPI. CMYK or RGB color profile..."><?= e($editProduct['artwork_notes'] ?? '') ?></textarea>
              <?php
              /**
               * Editor for the 4 info cards shown under Section 3 / Section 4 on the product page.
               */
              $renderCardsEditor = function (string $type, string $heading, bool $withValue) use ($editProduct) {
                  $state = product_info_cards($editProduct ?? [], $type);
                  $mode = $state['mode'];
                  // Pre-fill: saved custom cards, else the defaults (so editing starts from current text)
                  $cards = $mode === 'custom' ? $state['cards'] : product_info_card_defaults($type);
                  $cards = array_pad(array_slice($cards, 0, 4), 4, ['title' => '', 'value' => '', 'desc' => '']);
                  $uid = 'cards_' . $type;
                  ?>
                  <div class="opx-cards-editor" style="margin-top:0.75rem; padding:0.9rem 1rem; border:1px dashed var(--border-color); border-radius:8px; background:rgba(20,35,60,0.025);">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap;">
                      <strong style="font-size:0.82rem; color:var(--navy);"><?= e($heading) ?></strong>
                      <select name="<?= $type ?>_cards[mode]" class="form-control" style="width:auto; min-width:230px; height:34px; font-size:0.82rem;"
                              onchange="document.getElementById('<?= $uid ?>').style.display = this.value === 'custom' ? 'grid' : 'none'">
                        <option value="default" <?= $mode === 'default' ? 'selected' : '' ?>>Default cards (sab products jaise)</option>
                        <option value="custom" <?= $mode === 'custom' ? 'selected' : '' ?>>Custom cards (is product ke liye)</option>
                        <option value="hide" <?= $mode === 'hide' ? 'selected' : '' ?>>Cards mat dikhao</option>
                      </select>
                    </div>
                    <div id="<?= $uid ?>" style="display:<?= $mode === 'custom' ? 'grid' : 'none' ?>; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0.75rem; margin-top:0.85rem;">
                      <?php foreach ($cards as $i => $c): ?>
                        <div style="padding:0.7rem; border:1px solid var(--border-color); border-radius:6px; background:var(--bg-surface);">
                          <div style="font-size:0.72rem; font-weight:800; color:var(--text-muted,#64748b); margin-bottom:0.35rem;">CARD <?= $i + 1 ?></div>
                          <input type="text" name="<?= $type ?>_cards[cards][<?= $i ?>][title]" class="form-control" style="margin-bottom:0.4rem; font-size:0.82rem;" placeholder="Title (e.g. <?= $withValue ? '1. Temperature' : 'Accepted Formats' ?>)" value="<?= e($c['title']) ?>">
                          <?php if ($withValue): ?>
                          <input type="text" name="<?= $type ?>_cards[cards][<?= $i ?>][value]" class="form-control" style="margin-bottom:0.4rem; font-size:0.82rem; font-weight:700;" placeholder="Big value (e.g. 155°C – 165°C, No Heat)" value="<?= e($c['value']) ?>">
                          <?php endif; ?>
                          <textarea name="<?= $type ?>_cards[cards][<?= $i ?>][desc]" class="form-control" rows="2" style="font-size:0.82rem;" placeholder="Short description"><?= e($c['desc']) ?></textarea>
                        </div>
                      <?php endforeach; ?>
                    </div>
                    <small style="display:block; margin-top:0.5rem; color:var(--text-muted,#64748b); font-size:0.74rem;">Khaali card page par nahi dikhega. Upar wala textbox khaali ho to poora section chhup jata hai.</small>
                  </div>
                  <?php
              };
              $renderCardsEditor('artwork', 'Section 3 ke neeche 4 cards', false);
              ?>
            </div>

            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">
                Section 4: Application &amp; Heat Press Guide
              </label>
              <?php $renderHeadingFields('application'); ?>
              <textarea name="application_guide" class="form-control" rows="3" placeholder="Press at 160°C for 15 seconds under medium-high pressure. Cold peel..."><?= e($editProduct['application_guide'] ?? '') ?></textarea>
              <?php $renderCardsEditor('application', 'Section 4 ke neeche 4 cards (Temperature, Pressure...)', true); ?>
            </div>

            <div>
              <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">
                Section 6: Turnaround &amp; PAN-India Shipping Info
              </label>
              <?php $renderHeadingFields('shipping'); ?>
              <textarea name="shipping_info" class="form-control" rows="3" placeholder="Digital prepress proof confirmed within 2–4 hours. 24–48H fast dispatch..."><?= e($editProduct['shipping_info'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- Card 4: SEO Metadata -->
        <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.75rem; box-shadow: var(--shadow-card);">
          <h3 style="font-size:1.15rem; color:var(--navy); font-weight:800; margin-bottom:1rem; border-bottom:1px solid rgba(20,35,60,0.08); padding-bottom:0.65rem;">
            4. Search Engine Optimization (SEO)
          </h3>

          <div style="margin-bottom:1rem;">
            <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">Custom Meta Title</label>
            <input type="text" name="meta_title" class="form-control" placeholder="Defaults to: Product Name (SKU: ...) | OrderPrintex" value="<?= e($editProduct['meta_title'] ?? '') ?>">
          </div>

          <div>
            <label style="display:block; font-size:0.85rem; font-weight:700; color:var(--navy); margin-bottom:0.35rem;">Meta Description</label>
            <textarea name="meta_description" class="form-control" rows="2" placeholder="Search result snippet..."><?= e($editProduct['meta_description'] ?? '') ?></textarea>
          </div>
        </div>

      </div>

      <!-- Right Column: Image, Visibility & Actions -->
      <div style="display:flex; flex-direction:column; gap:1.5rem;">

        <!-- Product Image -->
        <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.5rem; box-shadow: var(--shadow-card);">
          <h3 style="font-size:1rem; color:var(--navy); font-weight:700; margin-bottom:0.75rem;">Product Main Image</h3>
          
          <?php if (!empty($editProduct['image_url'])): ?>
            <div style="height:200px; background:var(--admin-bg-card-secondary, #171C2B); border:1px solid var(--border-light); border-radius:6px; display:flex; align-items:center; justify-content:center; padding:10px; margin-bottom:1rem;">
              <img src="<?= url(e($editProduct['image_url'])) ?>" alt="Preview" style="max-height:100%; max-width:100%; object-fit:contain;">
            </div>
            <div style="font-size:0.75rem; color:var(--text-muted); margin-bottom:0.5rem; overflow:hidden; text-overflow:ellipsis;">
              Current: <code><?= e($editProduct['image_url']) ?></code>
            </div>
          <?php endif; ?>

          <input type="file" name="product_image" class="form-control" accept="image/*">
          <small style="color:var(--text-muted); font-size:0.75rem; display:block; margin-top:0.35rem;">
            Or paste image path below:
          </small>
          <input type="text" name="current_image_url" class="form-control" style="margin-top:0.35rem; font-size:0.8rem;" placeholder="e.g. assets/images/streetwear_tee.jpg" value="<?= e($editProduct['image_url'] ?? '') ?>">
        </div>

        <!-- Visibility & Status -->
        <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.5rem; box-shadow: var(--shadow-card);">
          <h3 style="font-size:1rem; color:var(--navy); font-weight:700; margin-bottom:0.75rem;">Status &amp; Sorting</h3>

          <div style="display:flex; flex-direction:column; gap:0.75rem; margin-bottom:1rem;">
            <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer; font-weight:700; font-size:0.85rem; color:var(--navy);">
              <input type="checkbox" name="is_active" value="1" <?= (!isset($editProduct) || !empty($editProduct['is_active'])) ? 'checked' : '' ?>>
              <span>Active on Live Storefront</span>
            </label>

            <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer; font-weight:700; font-size:0.85rem; color:var(--navy);">
              <input type="checkbox" name="is_featured" value="1" <?= !empty($editProduct['is_featured']) ? 'checked' : '' ?>>
              <span>Show in Homepage Featured Grid</span>
            </label>
          </div>

          <div>
            <label style="display:block; font-size:0.8rem; font-weight:700; color:var(--navy); margin-bottom:0.25rem;">Display Sorting Order</label>
            <input type="number" name="display_order" class="form-control" value="<?= e($editProduct['display_order'] ?? '0') ?>">
          </div>
        </div>

        <!-- Save Button Card -->
        <div style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.25rem; box-shadow: var(--shadow-card); display:flex; flex-direction:column; gap:0.75rem;">
          <button type="submit" class="btn btn-primary btn-md" style="width:100%; justify-content:center;">
            <span><?= $editProduct ? '💾 Save Product Changes' : '✨ Publish New Product' ?></span>
          </button>
          <a href="<?= url('admin/products.php') ?>" class="btn btn-outline btn-sm" style="width:100%; text-align:center;">
            Cancel
          </a>
        </div>

      </div>

    </div>
  </form>
  </div> <!-- /#tab-basic -->

  <!-- TAB B: SKU MANAGEMENT -->
  <div id="tab-skus" class="product-tab-pane" style="display:none;">
    <div class="admin-card" style="margin-bottom:1.5rem;">
      <div class="admin-card-header">
        <h2 class="admin-card-title">Base SKU &amp; Commercial Pricing Architecture</h2>
      </div>
      <div class="admin-card-body" style="padding:1.5rem;">
        <form method="POST" action="<?= url('admin/products.php') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_product">
          <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?? 0 ?>">
          <input type="hidden" name="title" value="<?= e($editProduct['title'] ?? '') ?>">
          <input type="hidden" name="slug" value="<?= e($editProduct['slug'] ?? '') ?>">
          <input type="hidden" name="category_id" value="<?= e($editProduct['category_id'] ?? '') ?>">
          <input type="hidden" name="service_id" value="<?= e($editProduct['service_id'] ?? '') ?>">
          <input type="hidden" name="current_image_url" value="<?= e($editProduct['image_url'] ?? '') ?>">
          <input type="hidden" name="is_active" value="<?= !empty($editProduct['is_active']) ? 1 : 0 ?>">
          <input type="hidden" name="is_featured" value="<?= !empty($editProduct['is_featured']) ? 1 : 0 ?>">
          <input type="hidden" name="price_on_request" value="<?= !empty($editProduct['price_on_request']) ? 1 : 0 ?>">

          <div class="admin-form-3col" style="margin-bottom:1.25rem;">
            <div>
              <label class="form-label required">Primary Base SKU Code</label>
              <input type="text" name="sku" class="form-input" required style="font-weight:700; text-transform:uppercase;" value="<?= e($editProduct['sku'] ?? '') ?>">
              <small style="color:var(--admin-text-muted); font-size:0.75rem;">Root identifier prefix for all product variations</small>
            </div>
            <div>
              <label class="form-label">Base Regular Price (₹)</label>
              <input type="number" step="0.01" name="regular_price" class="form-input" value="<?= e($editProduct['regular_price'] ?? '699.00') ?>">
            </div>
            <div>
              <label class="form-label">Base Sale Price (₹)</label>
              <input type="number" step="0.01" name="sale_price" class="form-input" placeholder="Optional" value="<?= e($editProduct['sale_price'] ?? '') ?>">
            </div>
          </div>

          <div class="admin-form-3col" style="margin-bottom:1.25rem;">
            <div>
              <label class="form-label"><?= !empty($editProduct['price_on_request']) ? 'Google Schema Price (website par hidden)' : 'Starting Price Display' ?></label>
              <input type="text" name="starting_price" class="form-input" value="<?= e($editProduct['starting_price'] ?? '₹249') ?>">
            </div>
            <div>
              <label class="form-label">Price Unit</label>
              <input type="text" name="price_unit" class="form-input" value="<?= e($editProduct['price_unit'] ?? '/ Unit') ?>">
            </div>
            <div>
              <label class="form-label">Min. Order Requirement</label>
              <input type="text" name="min_order" class="form-input" value="<?= e($editProduct['min_order'] ?? 'Min. 1') ?>">
            </div>
          </div>

          <div class="admin-form-2col" style="margin-bottom:1.25rem;">
            <div>
              <label class="form-label">Warehouse Stock Level</label>
              <input type="number" name="stock_quantity" class="form-input" value="<?= e($editProduct['stock_quantity'] ?? '50') ?>">
            </div>
            <div>
              <label class="form-label">Stock Status</label>
              <select name="stock_status" class="form-select">
                <option value="in_stock" <?= (!isset($editProduct) || ($editProduct['stock_status'] ?? '') === 'in_stock') ? 'selected' : '' ?>>In Stock</option>
                <option value="out_of_stock" <?= (($editProduct['stock_status'] ?? '') === 'out_of_stock') ? 'selected' : '' ?>>Out of Stock</option>
              </select>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-sm">
            💾 Update Base SKU &amp; Pricing
          </button>
        </form>
      </div>
    </div>

    <?php if ($editProduct): ?>
    <!-- Itemized Variation SKUs Breakdown -->
    <div class="admin-card">
      <div class="admin-card-header" style="display:flex; justify-content:space-between; align-items:center;">
        <h2 class="admin-card-title">Assigned Variation SKUs (<?= count($productVariations) ?>)</h2>
        <button type="button" class="btn btn-outline btn-xs" onclick="switchProductTab('tab-variations', document.querySelector('#productEditTabs button[data-tab=\'tab-variations\']'))">+ Generate More SKUs &rarr;</button>
      </div>
      <div class="table-responsive">
        <table class="admin-table">
          <thead>
            <tr>
              <th>SKU Code</th>
              <th>Combination / Specs</th>
              <th>Regular Price</th>
              <th>Sale Price</th>
              <th>Stock Qty</th>
              <th>Status</th>
              <th>Quick Update</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($productVariations)): ?>
              <tr>
                <td colspan="7" style="text-align:center; padding:2.5rem; color:var(--admin-text-muted);">
                  No variation SKUs generated for this product yet. Switch to <strong>D. Product Variations</strong> to generate combinations.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($productVariations as $v): ?>
                <tr>
                  <form method="POST" action="<?= url('admin/products.php') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="quick_update_variation">
                    <input type="hidden" name="variation_id" value="<?= $v['id'] ?>">
                    <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">

                    <td style="font-weight:700; color:var(--admin-gold);">
                      <input type="text" name="sku" class="form-input form-input-sm" value="<?= e($v['sku']) ?>" style="font-weight:700; width:130px; text-transform:uppercase;">
                    </td>
                    <td style="font-size:0.85rem; color:var(--admin-text-main);">
                      <?= e($v['attributes_summary'] ?: 'Standard') ?>
                    </td>
                    <td>
                      <input type="number" step="0.01" name="regular_price" class="form-input form-input-sm" value="<?= e($v['regular_price']) ?>" style="width:90px;">
                    </td>
                    <td>
                      <input type="number" step="0.01" name="sale_price" class="form-input form-input-sm" value="<?= e($v['sale_price'] ?? '') ?>" placeholder="—" style="width:90px;">
                    </td>
                    <td>
                      <input type="number" name="stock_quantity" class="form-input form-input-sm" value="<?= e($v['stock_quantity']) ?>" style="width:75px;">
                    </td>
                    <td>
                      <span class="status-badge <?= $v['is_in_stock'] ? 'badge-success' : 'badge-danger' ?>">
                        <?= $v['is_in_stock'] ? 'In Stock' : 'Out of Stock' ?>
                      </span>
                    </td>
                    <td>
                      <button type="submit" class="btn btn-secondary btn-xs">Save</button>
                    </td>
                  </form>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div> <!-- /#tab-skus -->

  <!-- TAB C: PRODUCT ATTRIBUTES -->
  <div id="tab-attributes" class="product-tab-pane" style="display:none;">
    <?php if ($editProduct): ?>
      <div class="admin-card" style="margin-bottom:1.5rem;">
        <div class="admin-card-header">
          <h2 class="admin-card-title">Assign Attributes to <?= e($editProduct['title']) ?></h2>
        </div>
        <div class="admin-card-body" style="padding:1.5rem;">
          <p style="font-size:0.85rem; color:var(--admin-text-muted); margin-bottom:1.25rem;">
            Select which attributes apply to this product (e.g. Size, Colour, Paper Type, Finish). Once saved, variations can be generated automatically.
          </p>

          <form method="POST" action="<?= url('admin/products.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_product_attributes">
            <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">

            <div style="display:flex; flex-wrap:wrap; gap:1rem; margin-bottom:1.25rem;">
              <?php foreach ($allAttributes as $attr): ?>
                <label style="display:inline-flex; align-items:center; gap:0.5rem; background:var(--admin-bg-card-secondary, #171C2B); padding:0.6rem 1rem; border:1px solid rgba(255,255,255,0.1); border-radius:6px; cursor:pointer; font-weight:600; font-size:0.85rem; color:var(--admin-text-main);">
                  <input type="checkbox" name="assigned_attributes[]" value="<?= $attr['id'] ?>" <?= in_array($attr['id'], $assignedAttrIds) ? 'checked' : '' ?>>
                  <span><?= e($attr['name']) ?></span>
                  <span style="font-size:0.75rem; color:var(--admin-gold);">(<?= $attr['val_count'] ?> values)</span>
                </label>
              <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-sm">
              Save Assigned Attributes
            </button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <!-- Manage Global Attributes & Specification Values -->
    <div class="admin-split-grid">
      <!-- Create New Attribute -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h2 class="admin-card-title">+ Add New Attribute Type</h2>
        </div>
        <div class="admin-card-body" style="padding:1.25rem;">
          <form method="POST" action="<?= url('admin/products.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_attribute">
            <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?? 0 ?>">

            <div class="form-group">
              <label class="form-label required">Attribute Name</label>
              <input type="text" name="name" class="form-input" required placeholder="e.g. Paper GSM, Lamination, Foil Colour">
            </div>
            <div class="form-group">
              <label class="form-label">Slug (Optional)</label>
              <input type="text" name="slug" class="form-input" placeholder="e.g. paper-gsm">
            </div>
            <button type="submit" class="btn btn-secondary btn-sm btn-block" style="justify-content:center;">
              + Create Attribute
            </button>
          </form>
        </div>
      </div>

      <!-- Add Values to Existing Attribute -->
      <div class="admin-card">
        <div class="admin-card-header">
          <h2 class="admin-card-title">+ Add Value to Existing Attribute</h2>
        </div>
        <div class="admin-card-body" style="padding:1.25rem;">
          <form method="POST" action="<?= url('admin/products.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_attribute_value">
            <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?? 0 ?>">

            <div class="form-group">
              <label class="form-label required">Select Attribute</label>
              <select name="attribute_id" class="form-select dynamic-other-select" required
                      data-enable-other="true"
                      data-other-name="custom_attribute"
                      data-other-label="Enter New Attribute / Specification Name"
                      data-other-placeholder="e.g. Neck Cut, Paper Texture, Laminate Finish">
                <?php foreach ($allAttributes as $a): ?>
                  <option value="<?= $a['id'] ?>"><?= e($a['name']) ?></option>
                <?php endforeach; ?>
                <option value="other">Other (Create New Attribute)</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label required">Value / Specification</label>
              <input type="text" name="value" class="form-input" required placeholder="e.g. 350 GSM, Matt Gold, XXL">
            </div>
            <div class="form-group">
              <label class="form-label">Display Order</label>
              <input type="number" name="display_order" class="form-input form-input-sm" value="0" style="width:100px;">
            </div>
            <button type="submit" class="btn btn-secondary btn-sm btn-block" style="justify-content:center;">
              + Add Specification Value
            </button>
          </form>
        </div>
      </div>
    </div>
  </div> <!-- /#tab-attributes -->

  <!-- TAB D: PRODUCT VARIATIONS -->
  <?php if ($editProduct): ?>
  <div id="tab-variations" class="product-tab-pane" style="display:none;">
    <div id="variations-workbench" style="margin-top:0;">

      <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:2rem; box-shadow: 0 6px 18px rgba(15, 25, 45, 0.09); margin-bottom:2rem;">
        
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; border-bottom:1px solid rgba(20,35,60,0.08); padding-bottom:1rem; flex-wrap:wrap; gap:1rem;">
          <div>
            <div style="font-size:0.8rem; font-weight:800; text-transform:uppercase; color:var(--royal); letter-spacing:0.04em;">SKU &amp; Inventory Engine</div>
            <h2 style="font-size:1.4rem; color:var(--navy); font-weight:800; margin:0;">
              Dynamic Product Variations Builder
            </h2>
          </div>

          <!-- Actions: Generate & Regenerate -->
          <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
            <form method="POST" action="<?= url('admin/products.php') ?>" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="generate_variations">
              <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">
              <button type="button" data-confirm="Generate variations automatically for all assigned attributes? Existing matching variations will be preserved." data-confirm-title="Generate Variations?" data-confirm-btn="Generate Variations" class="btn btn-primary btn-sm">
                ⚡ Generate Variations Automatically
              </button>
            </form>

            <form method="POST" action="<?= url('admin/products.php') ?>" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="regenerate_skus">
              <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">
              <button type="button" data-confirm="Regenerate all variation SKUs based on base product SKU + attribute abbreviations?" data-confirm-title="Regenerate All SKUs?" data-confirm-btn="Regenerate SKUs" class="btn btn-outline btn-sm">
                ↻ Regenerate All SKUs
              </button>
            </form>
          </div>
        </div>

        <!-- Step 1: Assign Attributes -->
        <div style="background:var(--ivory); border:1px solid var(--border-light); border-radius:8px; padding:1.25rem; margin-bottom:1.75rem;">
          <h4 style="font-size:0.95rem; font-weight:700; color:var(--navy); margin-bottom:0.5rem;">
            Step 1: Choose Attributes Applicable to <?= e($editProduct['title']) ?>
          </h4>
          <p style="font-size:0.825rem; color:var(--slate); margin-bottom:1rem;">
            Select which attributes this product uses (e.g. Size, Colour, Material). Then click "Save Attributes", followed by "Generate Variations Automatically".
          </p>

          <form method="POST" action="<?= url('admin/products.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_product_attributes">
            <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">

            <div style="display:flex; flex-wrap:wrap; gap:1.25rem; margin-bottom:1rem;">
              <?php foreach ($allAttributes as $attr): ?>
                <label style="display:inline-flex; align-items:center; gap:0.5rem; background:var(--bg-surface); padding:0.5rem 0.85rem; border:1px solid var(--border-light); border-radius:6px; cursor:pointer; font-weight:700; font-size:0.85rem; color:var(--navy);">
                  <input type="checkbox" name="assigned_attributes[]" value="<?= $attr['id'] ?>" <?= in_array($attr['id'], $assignedAttrIds) ? 'checked' : '' ?>>
                  <span><?= e($attr['name']) ?></span>
                  <span style="font-size:0.75rem; color:var(--royal); font-weight:600;">(<?= $attr['val_count'] ?> values)</span>
                </label>
              <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-navy btn-sm">
              Save Assigned Attributes
            </button>
          </form>
        </div>

        <!-- Step 2: Variations Table with Bulk Edit -->
        <div>
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <h4 style="font-size:1.05rem; font-weight:700; color:var(--navy); margin:0;">
              Active Variations for this Product (<?= count($productVariations) ?>)
            </h4>
            <span style="font-size:0.8rem; color:var(--text-muted);">
              All changes to SKUs, pricing and stock will be validated against storewide duplicates upon saving.
            </span>
          </div>

          <?php if (empty($productVariations)): ?>
            <div style="text-align:center; padding:2.5rem; background:var(--ivory); border-radius:8px; border:1px dashed var(--border-light); color:var(--text-muted);">
              <p style="margin:0 0 0.5rem; font-weight:700; color:var(--navy);">No variations generated yet.</p>
              <p style="margin:0; font-size:0.85rem;">Check the attributes above and click "⚡ Generate Variations Automatically" to auto-create all combinations with unique SKUs.</p>
            </div>
          <?php else: ?>
            <form method="POST" action="<?= url('admin/products.php') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="save_all_variations">
              <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">

              <div class="table-responsive" style="margin-bottom:1.25rem;">
                <table class="data-table" style="width:100%; font-size:0.85rem;">
                  <thead>
                    <tr>
                      <th>Attributes Combination</th>
                      <th style="min-width:140px;">Unique SKU *</th>
                      <th style="min-width:100px;">Regular ₹</th>
                      <th style="min-width:100px;">Sale ₹</th>
                      <th style="min-width:85px;">Stock</th>
                      <th>In Stock</th>
                      <th>Active</th>
                      <th style="min-width:140px;">Custom Image URL</th>
                      <th style="text-align:right;">Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($productVariations as $var): ?>
                      <tr>
                        <td>
                          <strong style="color:var(--navy); font-size:0.88rem;">
                            <?= e($var['combination_summary'] ?: $var['combination_key']) ?>
                          </strong>
                        </td>

                        <td>
                          <input type="text" name="var_sku[<?= $var['id'] ?>]" value="<?= e($var['sku']) ?>" class="form-control" style="font-weight:700; height:32px; font-size:0.8rem; text-transform:uppercase;" required>
                        </td>

                        <td>
                          <input type="number" step="0.01" name="var_regular_price[<?= $var['id'] ?>]" value="<?= $var['regular_price'] ?>" class="form-control" style="height:32px; font-size:0.8rem;" required>
                        </td>

                        <td>
                          <input type="number" step="0.01" name="var_sale_price[<?= $var['id'] ?>]" value="<?= $var['sale_price'] ?>" class="form-control" style="height:32px; font-size:0.8rem;" placeholder="None">
                        </td>

                        <td>
                          <input type="number" name="var_stock_quantity[<?= $var['id'] ?>]" value="<?= $var['stock_quantity'] ?>" class="form-control" style="height:32px; font-size:0.8rem; width:75px;" min="0">
                        </td>

                        <td style="text-align:center;">
                          <input type="checkbox" name="var_is_in_stock[<?= $var['id'] ?>]" value="1" <?= $var['is_in_stock'] ? 'checked' : '' ?>>
                        </td>

                        <td style="text-align:center;">
                          <input type="checkbox" name="var_is_active[<?= $var['id'] ?>]" value="1" <?= $var['is_active'] ? 'checked' : '' ?>>
                        </td>

                        <td>
                          <input type="text" name="var_image_url[<?= $var['id'] ?>]" value="<?= e($var['image_url'] ?? '') ?>" class="form-control" style="height:32px; font-size:0.75rem;" placeholder="assets/images/...">
                        </td>

                        <td style="text-align:right;">
                          <button type="button" class="btn btn-xs btn-danger" onclick="AdminModal.confirm({ title: 'Delete Variation?', message: 'Are you sure you want to delete this variation?', itemName: 'SKU: <?= e($var['sku']) ?>', isDestructive: true, confirmText: 'Yes, Delete' }).then(c => { if(c) document.getElementById('del_var_single_<?= $var['id'] ?>').submit(); })">
                            ✕
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--border-light); padding-top:1rem;">
                <span style="font-size:0.85rem; color:var(--slate);">
                  Click "Save All Variations" to write all row changes to database with duplicate prevention.
                </span>
                <button type="submit" class="btn btn-primary btn-md">
                  <span>💾 Save All Variations</span>
                </button>
              </div>
            </form>

            <!-- Hidden delete forms for each variation -->
            <?php foreach ($productVariations as $var): ?>
              <form id="del_var_single_<?= $var['id'] ?>" method="POST" action="<?= url('admin/products.php') ?>" style="display:none;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_variation">
                <input type="hidden" name="variation_id" value="<?= $var['id'] ?>">
                <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">
              </form>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

      </div>

      <!-- SIZES & WHOLESALE PRICING TIERS (FOR GANG SHEETS / CALCULATORS) -->
      <div class="admin-split-grid" style="margin-bottom:2rem;">
        
        <!-- Product Sizes Box -->
        <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.5rem; box-shadow: var(--shadow-card);">
          <h3 style="font-size:1.05rem; color:var(--navy); font-weight:700; margin-bottom:1rem; border-bottom:1px solid rgba(20,35,60,0.08); padding-bottom:0.5rem;">
            Gang Sheet Sizes &amp; Dimensions (Calculator Fallback)
          </h3>

          <form method="POST" action="<?= url('admin/products.php') ?>" style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:1rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_size">
            <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">
            <input type="text" name="size_label" class="form-control" style="font-size:0.8rem; height:34px; flex:1 1 120px;" placeholder="Size Name (e.g. 24x60)" required>
            <input type="text" name="dimensions" class="form-control" style="font-size:0.8rem; height:34px; flex:1 1 120px;" placeholder="Dimensions (e.g. 24 x 60 in)">
            <input type="number" step="0.01" name="base_price" class="form-control" style="font-size:0.8rem; height:34px; flex:1 1 90px;" placeholder="₹ Base" required>
            <button type="submit" class="btn btn-primary btn-sm" style="height:34px;">+ Add</button>
          </form>

          <div class="table-responsive">
          <table class="data-table" style="width:100%; font-size:0.825rem;">
            <thead>
              <tr>
                <th>Size Label</th>
                <th>Dimensions</th>
                <th>Base ₹</th>
                <th style="text-align:right;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($productSizes)): ?>
                <tr><td colspan="4" style="text-align:center; color:var(--text-muted); padding:1rem;">No sizes configured.</td></tr>
              <?php else: ?>
                <?php foreach ($productSizes as $s): ?>
                  <tr>
                    <td><strong><?= e($s['size_label']) ?></strong></td>
                    <td><?= e($s['dimensions']) ?></td>
                    <td style="color:var(--navy); font-weight:700;">₹<?= number_format($s['base_price'], 2) ?></td>
                    <td style="text-align:right;">
                      <form method="POST" action="<?= url('admin/products.php') ?>" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_size">
                        <input type="hidden" name="size_id" value="<?= $s['id'] ?>">
                        <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">
                        <button type="button" data-confirm="Are you sure you want to remove size '<?= e($s['size_label']) ?>'?" data-confirm-title="Remove Size?" data-confirm-item="<?= e($s['size_label']) ?>" data-destructive="true" data-confirm-btn="Remove" class="btn btn-xs btn-danger">✕</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
          </div>
        </div>

        <!-- Wholesale Tiers Box -->
        <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.5rem; box-shadow: var(--shadow-card);">
          <h3 style="font-size:1.05rem; color:var(--navy); font-weight:700; margin-bottom:1rem; border-bottom:1px solid rgba(20,35,60,0.08); padding-bottom:0.5rem;">
            Wholesale Quantity Discount Tiers
          </h3>

          <form method="POST" action="<?= url('admin/products.php') ?>" style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:1rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_tier">
            <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">
            <input type="number" name="min_quantity" class="form-control" style="font-size:0.8rem; height:34px; flex:1 1 80px;" placeholder="Min Qty" required>
            <input type="number" name="max_quantity" class="form-control" style="font-size:0.8rem; height:34px; flex:1 1 80px;" placeholder="Max Qty">
            <input type="number" step="0.1" name="discount_percent" class="form-control" style="font-size:0.8rem; height:34px; flex:1 1 80px;" placeholder="Discount %" required>
            <button type="submit" class="btn btn-primary btn-sm" style="height:34px;">+ Add</button>
          </form>

          <div class="table-responsive">
          <table class="data-table" style="width:100%; font-size:0.825rem;">
            <thead>
              <tr>
                <th>Quantity Range</th>
                <th>Discount</th>
                <th style="text-align:right;">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($productTiers)): ?>
                <tr><td colspan="3" style="text-align:center; color:var(--text-muted); padding:1rem;">No tiers configured.</td></tr>
              <?php else: ?>
                <?php foreach ($productTiers as $t): ?>
                  <tr>
                    <td><strong><?= $t['min_quantity'] ?><?= $t['max_quantity'] ? ' – ' . $t['max_quantity'] : '+' ?> units</strong></td>
                    <td><span class="badge" style="background:#ECFDF5; color:#065F46; font-weight:700;"><?= $t['discount_percent'] ?>% Off</span></td>
                    <td style="text-align:right;">
                      <form method="POST" action="<?= url('admin/products.php') ?>" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_tier">
                        <input type="hidden" name="tier_id" value="<?= $t['id'] ?>">
                        <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">
                        <button type="button" data-confirm="Are you sure you want to remove wholesale tier '<?= $t['min_quantity'] ?>+ units'?" data-confirm-title="Remove Tier?" data-confirm-item="<?= $t['min_quantity'] ?>+ units" data-destructive="true" data-confirm-btn="Remove" class="btn btn-xs btn-danger">✕</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
          </div>
        </div>

      </div>

    </div>
  </div> <!-- /#tab-variations -->
  <?php endif; ?>

  <script>
  function switchProductTab(tabId, btn) {
    document.querySelectorAll('.product-tab-pane').forEach(function(pane) {
      pane.style.display = 'none';
    });
    document.querySelectorAll('#productEditTabs .admin-tab-btn').forEach(function(b) {
      b.classList.remove('active');
    });
    var target = document.getElementById(tabId);
    if (target) {
      target.style.display = 'block';
    }
    if (btn) {
      btn.classList.add('active');
    }
    history.replaceState(null, null, '#' + tabId);
  }
  document.addEventListener('DOMContentLoaded', function() {
    var hash = window.location.hash.replace('#', '');
    if (hash && document.getElementById(hash)) {
      var btn = document.querySelector('#productEditTabs button[data-tab="' + hash + '"]');
      if (btn) switchProductTab(hash, btn);
    }
  });
  </script>

<?php else: ?>
  <!-- ===================================================================== -->
  <!-- PRODUCT LISTING TABLE -->
  <!-- ===================================================================== -->
  <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.25rem; box-shadow:0 4px 12px rgba(15, 25, 45, 0.06); margin-bottom:1.5rem;">
    <form method="GET" action="<?= url('admin/products.php') ?>" style="display:flex; flex-wrap:wrap; gap:1rem; align-items:flex-end; justify-content:space-between;">
      <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
        <a href="<?= url('admin/products.php') ?>" class="btn btn-xs <?= empty($categoryFilter) ? 'btn-primary' : 'btn-outline' ?>">
          All Categories (<?= count($products) ?>)
        </a>
        <?php foreach ($categories as $c): ?>
          <a href="<?= url('admin/products.php?category=' . $c['id']) ?>" class="btn btn-xs <?= $categoryFilter === (int)$c['id'] ? 'btn-primary' : 'btn-outline' ?>">
            <?= e($c['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <div style="display:flex; gap:0.5rem;">
        <?php if ($categoryFilter): ?>
          <input type="hidden" name="category" value="<?= $categoryFilter ?>">
        <?php endif; ?>
        <input type="text" name="search" value="<?= e($searchTerm) ?>" placeholder="Search title or SKU..." class="form-control" style="width:220px; height:34px; font-size:0.85rem;">
        <button type="submit" class="btn btn-primary btn-sm" style="height:34px;">Search</button>
        <?php if ($searchTerm || $categoryFilter): ?>
          <a href="<?= url('admin/products.php') ?>" class="btn btn-outline btn-sm" style="height:34px; display:inline-flex; align-items:center;">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="admin-card" style="background:var(--bg-surface); border:1px solid var(--border-color); border-radius:var(--radius-md); padding:1.5rem; box-shadow:0 4px 14px rgba(15, 25, 45, 0.08);">
    <div class="table-responsive">
      <table class="data-table" style="width:100%; font-size:0.88rem;">
        <thead>
          <tr>
            <th style="width:60px;">Image</th>
            <th style="width:100px;">Base SKU</th>
            <th>Product Title &amp; Slug</th>
            <th>Category</th>
            <th>Price / Mode</th>
            <th>Variations</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($products)): ?>
            <tr>
              <td colspan="8" style="text-align:center; padding:3rem; color:var(--text-muted);">
                No products found matching your filter criteria.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($products as $p): ?>
              <tr>
                <td>
                  <div style="width:48px; height:48px; border-radius:4px; overflow:hidden; background:var(--bg-surface); border:1px solid var(--border-light); display:flex; align-items:center; justify-content:center; padding:3px;">
                    <img src="<?= url(e($p['image_url'] ?: 'assets/images/gallery_1.jpg')) ?>" alt="" style="max-width:100%; max-height:100%; object-fit:contain;">
                  </div>
                </td>

                <td>
                  <span class="sku-badge">
                    <?= e($p['sku']) ?>
                  </span>
                </td>

                <td>
                  <strong style="color:var(--navy); display:block; font-size:0.9rem;">
                    <a href="<?= url('admin/products.php?edit_id=' . $p['id']) ?>" style="color:var(--navy); text-decoration:none;">
                      <?= e($p['title']) ?>
                    </a>
                  </strong>
                  <span style="font-size:0.75rem; color:var(--royal);">/product/<?= e($p['slug']) ?>/</span>
                </td>

                <td>
                  <span class="badge" style="background:rgba(29,78,216,0.08); color:var(--royal); font-weight:600; font-size:0.75rem;">
                    <?= e($p['category_name'] ?: 'General') ?>
                  </span>
                </td>

                <td style="font-size:0.85rem; white-space:nowrap;">
                  <form method="POST" action="<?= url('admin/products.php') ?>" style="display:inline;" title="Click to switch Price on Request ON/OFF">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_price_request">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <?php if (!empty($p['price_on_request'])): ?>
                      <button type="submit" class="btn btn-xs" style="background:rgba(185,154,97,0.18); color:#8a6d1f; border:1px solid rgba(185,154,97,0.45); font-weight:800; padding:2px 8px; border-radius:4px;">
                        ● On Request
                      </button>
                      <span style="display:block; font-size:0.72rem; color:var(--text-muted); margin-top:3px;">Schema: <?= e(format_product_price($p['starting_price'])) ?></span>
                    <?php else: ?>
                      <span style="font-weight:700; color:var(--navy);"><?= e($p['starting_price'] ? format_product_price($p['starting_price']) : '—') ?></span>
                      <button type="submit" class="btn btn-xs" style="display:block; margin-top:3px; background:none; color:var(--text-muted); border:1px dashed var(--border-color); font-size:0.7rem; font-weight:600; padding:1px 6px; border-radius:4px;">
                        Set On Request
                      </button>
                    <?php endif; ?>
                  </form>
                </td>

                <td>
                  <a href="<?= url('admin/products.php?action=edit&id=' . $p['id'] . '#tab-variations') ?>" class="badge" style="background:rgba(185,154,97,0.15); color:var(--admin-gold); font-weight:700; text-decoration:none;">
                    <?= $p['variation_count'] ?> variations &rarr;
                  </a>
                </td>

                <td>
                  <form method="POST" action="<?= url('admin/products.php') ?>" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <button type="submit" class="btn btn-xs" style="background:<?= $p['is_active'] ? 'rgba(16,185,129,0.12)' : 'rgba(239,68,68,0.12)' ?>; color:<?= $p['is_active'] ? '#059669' : '#DC2626' ?>; border:none; font-weight:700; padding:2px 8px; border-radius:4px;">
                      <?= $p['is_active'] ? '● Active' : '○ Hidden' ?>
                    </button>
                  </form>
                </td>

                <td style="text-align:right; white-space:nowrap;">
                  <a href="<?= product_url($p['slug']) ?>" target="_blank" class="btn btn-xs btn-outline" title="View live page">
                    👁
                  </a>
                  <a href="<?= url('admin/products.php?edit_id=' . $p['id']) ?>" class="btn btn-xs btn-outline" title="Edit Product">
                    ✎ Edit
                  </a>
                  <form method="POST" action="<?= url('admin/products.php') ?>" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_product">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <button type="button" data-confirm="Are you sure you want to permanently delete this product? All variations and associated sizes will be removed." data-confirm-title="Delete Product?" data-confirm-item="<?= e($p['title']) ?>" data-destructive="true" data-confirm-btn="Yes, Delete Product" class="btn btn-xs btn-danger" title="Delete">✕</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
