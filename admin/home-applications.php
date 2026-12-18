<?php
/**
 * OrderPrintex - Home Page "Printing Solutions & Applications" gallery manager
 * Items live in the home_applications table; section heading texts in site_settings.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_permission('portfolio.view');
$adminUser = auth_user();
$pageUrl = url('admin/home-applications.php');

home_applications_ensure_table();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    if (!csrf_verify()) {
        set_flash('error', 'Security token expired. Please try again.');
        header('Location: ' . $pageUrl);
        exit;
    }

    $action = $_POST['action'];

    // 1. Section heading texts
    if ($action === 'save_heading') {
        if (!has_permission('portfolio.edit')) {
            set_flash('error', 'You do not have permission to edit this section.');
            header('Location: ' . $pageUrl);
            exit;
        }
        foreach (['home_apps_eyebrow', 'home_apps_heading', 'home_apps_highlight', 'home_apps_subtitle'] as $key) {
            if (isset($_POST[$key])) {
                set_setting($key, trim(str_replace("\r\n", "\n", (string)$_POST[$key])), 'homepage');
            }
        }
        log_activity($adminUser['id'], 'update_home_applications_heading', 'Updated Printing Solutions section heading');
        set_flash('success', 'Section heading saved. It is live on the home page.');
        header('Location: ' . $pageUrl);
        exit;
    }

    // 2. Add / edit an item
    if ($action === 'save_item') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        if (!has_permission($itemId > 0 ? 'portfolio.edit' : 'portfolio.create')) {
            set_flash('error', 'You do not have permission to save gallery items.');
            header('Location: ' . $pageUrl);
            exit;
        }

        $data = [
            'title'         => mb_substr(trim($_POST['title'] ?? ''), 0, 120),
            'tag'           => mb_substr(trim($_POST['tag'] ?? ''), 0, 80),
            'description'   => mb_substr(trim($_POST['description'] ?? ''), 0, 255),
            'image_alt'     => mb_substr(trim($_POST['image_alt'] ?? ''), 0, 255),
            'button_text'   => mb_substr(trim($_POST['button_text'] ?? ''), 0, 120),
            'link_url'      => mb_substr(trim($_POST['link_url'] ?? ''), 0, 255),
            'button_action' => ($_POST['button_action'] ?? '') === 'link' ? 'link' : 'enquiry',
            'display_order' => (int)($_POST['display_order'] ?? 0),
            'is_active'     => isset($_POST['is_active']) ? 1 : 0,
        ];
        $back = $pageUrl . ($itemId > 0 ? '?edit_id=' . $itemId : '');

        if ($data['title'] === '') {
            set_flash('error', 'Title is required.');
            header('Location: ' . $back);
            exit;
        }
        if ($data['button_action'] === 'link' && $data['link_url'] === '') {
            set_flash('error', 'Please enter the Link URL for an "Open link" button.');
            header('Location: ' . $back);
            exit;
        }

        // Image: a new upload wins, else the typed path, else keep the current one
        $imagePath = trim($_POST['image_path'] ?? '');
        if (!empty($_FILES['image_file']['name'])) {
            $upload = handle_file_upload($_FILES['image_file'], UPLOADS_PATH, ['jpg', 'jpeg', 'png', 'webp']);
            if (!$upload['success']) {
                set_flash('error', 'Image upload failed: ' . $upload['error']);
                header('Location: ' . $back);
                exit;
            }
            $imagePath = $upload['file_path'];
        }
        if ($imagePath !== '') {
            $data['image_url'] = mb_substr($imagePath, 0, 255);
        } elseif ($itemId === 0) {
            set_flash('error', 'Please upload an image (JPG, PNG or WEBP) for the new item.');
            header('Location: ' . $back);
            exit;
        }

        if ($itemId > 0) {
            db_update('home_applications', $data, 'id = :id', ['id' => $itemId]);
            log_activity($adminUser['id'], 'update_home_application', "Updated home gallery item #{$itemId}: {$data['title']}");
            set_flash('success', "'{$data['title']}' updated. It is live on the home page.");
        } else {
            if ($data['display_order'] === 0) {
                $max = db_fetch_one("SELECT MAX(display_order) AS m FROM home_applications");
                $data['display_order'] = (int)($max['m'] ?? 0) + 10;
            }
            $itemId = db_insert('home_applications', $data);
            log_activity($adminUser['id'], 'create_home_application', "Added home gallery item: {$data['title']}");
            set_flash('success', "'{$data['title']}' added to the home page gallery.");
        }
        header('Location: ' . $pageUrl);
        exit;
    }

    // 3. Show / hide
    if ($action === 'toggle_item') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        if (has_permission('portfolio.publish') || has_permission('portfolio.edit')) {
            db_query("UPDATE home_applications SET is_active = 1 - is_active WHERE id = :id", ['id' => $itemId]);
            log_activity($adminUser['id'], 'toggle_home_application', "Toggled home gallery item #{$itemId}");
            set_flash('success', 'Visibility updated.');
        } else {
            set_flash('error', 'You do not have permission to change visibility.');
        }
        header('Location: ' . $pageUrl);
        exit;
    }

    // 4. Delete
    if ($action === 'delete_item') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        if (has_permission('portfolio.delete')) {
            db_delete('home_applications', 'id = :id', ['id' => $itemId]);
            log_activity($adminUser['id'], 'delete_home_application', "Deleted home gallery item #{$itemId}");
            set_flash('success', 'Item deleted from the home page gallery.');
        } else {
            set_flash('error', 'You do not have permission to delete gallery items.');
        }
        header('Location: ' . $pageUrl);
        exit;
    }
}

$editId = (int)($_GET['edit_id'] ?? 0);
$editItem = $editId ? db_fetch_one("SELECT * FROM home_applications WHERE id = :id", ['id' => $editId]) : null;
$items = db_fetch_all("SELECT * FROM home_applications ORDER BY display_order ASC, id ASC");
$activeCount = count(array_filter($items, fn($i) => (int)$i['is_active'] === 1));
$heading = home_applications_heading();

$adminTitle = "Home: Printing Solutions";
require_once __DIR__ . '/header.php';
?>

<div class="admin-topbar">
    <div>
        <h1 class="admin-page-title">Home: Printing Solutions &amp; Applications</h1>
        <p class="admin-page-subtitle">Home page ki expanding image gallery. Website par 4-4 cards ki rows banti hain (pehli row ka pehla card aur baaki rows ka aakhri card khula rehta hai).</p>
    </div>
    <div style="display:flex; gap:0.5rem;">
        <a href="<?= url('') ?>#print-solutions-section" target="_blank" class="btn btn-outline btn-sm">View on Home Page &rarr;</a>
    </div>
</div>

<!-- Section heading -->
<div class="admin-card" style="margin-bottom:1.5rem;">
    <div class="admin-card-header">
        <h2 class="admin-card-title">Section Heading</h2>
    </div>
    <div class="admin-card-body" style="padding:20px;">
        <form method="POST" action="<?= $pageUrl ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_heading">
            <div class="admin-form-2col">
                <div class="form-group">
                    <label class="form-label">Eyebrow (chhota upar wala text)</label>
                    <input type="text" name="home_apps_eyebrow" class="form-input" maxlength="80" value="<?= e($heading['eyebrow']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Gold highlight (heading ka aakhri hissa)</label>
                    <input type="text" name="home_apps_highlight" class="form-input" maxlength="80" value="<?= e($heading['highlight']) ?>">
                </div>
            </div>
            <div class="admin-form-2col">
                <div class="form-group">
                    <label class="form-label">Heading (nayi line = line break)</label>
                    <textarea name="home_apps_heading" class="form-input" rows="2" maxlength="160"><?= e($heading['heading']) ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Subtitle</label>
                    <textarea name="home_apps_subtitle" class="form-input" rows="2" maxlength="255"><?= e($heading['subtitle']) ?></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Save Heading</button>
        </form>
    </div>
</div>

<div class="admin-split-grid">

    <!-- Add / Edit item -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h2 class="admin-card-title"><?= $editItem ? 'Edit Card' : '+ Add New Card' ?></h2>
            <?php if ($editItem): ?>
                <a href="<?= $pageUrl ?>" class="btn btn-outline btn-xs">Cancel</a>
            <?php endif; ?>
        </div>
        <div class="admin-card-body" style="padding:20px;">
            <form method="POST" action="<?= $pageUrl ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_item">
                <input type="hidden" name="item_id" value="<?= (int)($editItem['id'] ?? 0) ?>">

                <div class="form-group">
                    <label class="form-label required">Title</label>
                    <input type="text" name="title" class="form-input" required maxlength="120" value="<?= e($editItem['title'] ?? '') ?>" placeholder="e.g. Personal Gifts">
                </div>

                <div class="admin-form-2col">
                    <div class="form-group">
                        <label class="form-label">Tag (gold label)</label>
                        <input type="text" name="tag" class="form-input" maxlength="80" value="<?= e($editItem['tag'] ?? '') ?>" placeholder="e.g. PERSONAL GIFTS">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Display Order</label>
                        <input type="number" name="display_order" class="form-input" value="<?= (int)($editItem['display_order'] ?? 0) ?>">
                        <small style="color:var(--color-text-muted); font-size:0.75rem;">Chhota number pehle. 0 = sabse aakhir me.</small>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Short Description</label>
                    <input type="text" name="description" class="form-input" maxlength="255" value="<?= e($editItem['description'] ?? '') ?>" placeholder="e.g. Print a personal design for someone special.">
                </div>

                <div class="form-group">
                    <label class="form-label<?= $editItem ? '' : ' required' ?>">Image (JPG, PNG, WEBP)</label>
                    <?php if (!empty($editItem['image_url'])): ?>
                        <img src="<?= e(url($editItem['image_url'])) ?>" alt="" style="display:block; width:100%; max-width:260px; aspect-ratio:4/3; object-fit:cover; border-radius:8px; margin-bottom:8px; border:1px solid var(--border-color);">
                    <?php endif; ?>
                    <input type="file" name="image_file" class="form-input" accept=".jpg,.jpeg,.png,.webp">
                    <input type="text" name="image_path" class="form-input" style="margin-top:6px; font-size:0.8rem;" maxlength="255" value="<?= e($editItem['image_url'] ?? '') ?>" placeholder="ya image ka path, e.g. assets/images/custom_stickers.jpg">
                    <small style="color:var(--color-text-muted); font-size:0.75rem;">Nayi file upload karoge to wahi lagegi. Landscape (4:3) image best dikhti hai.</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Image Alt Text (SEO)</label>
                    <input type="text" name="image_alt" class="form-input" maxlength="255" value="<?= e($editItem['image_alt'] ?? '') ?>" placeholder="Image me kya hai, short me">
                </div>

                <div class="form-group">
                    <label class="form-label">Button Text</label>
                    <input type="text" name="button_text" class="form-input" maxlength="120" value="<?= e($editItem['button_text'] ?? '') ?>" placeholder="Khaali = &quot;Inquire About {Title}&quot;">
                </div>

                <?php $action = $editItem['button_action'] ?? 'enquiry'; ?>
                <div class="form-group">
                    <label class="form-label">Button click par</label>
                    <label style="display:flex; align-items:center; gap:8px; font-size:0.85rem; margin-bottom:4px; cursor:pointer;">
                        <input type="radio" name="button_action" value="enquiry" <?= $action !== 'link' ? 'checked' : '' ?>> Enquiry popup khule (lead form, title service me bhara aata hai)
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; font-size:0.85rem; cursor:pointer;">
                        <input type="radio" name="button_action" value="link" <?= $action === 'link' ? 'checked' : '' ?>> Neeche wala link khule
                    </label>
                </div>

                <div class="form-group">
                    <label class="form-label">Link URL</label>
                    <input type="text" name="link_url" class="form-input" maxlength="255" value="<?= e($editItem['link_url'] ?? '') ?>" placeholder="e.g. services/t-shirt-printing ya https://...">
                    <small style="color:var(--color-text-muted); font-size:0.75rem;">Site ka page ho to sirf path likho (jaise <code>contact</code>, <code>products</code>).</small>
                </div>

                <label style="display:flex; align-items:center; gap:8px; font-size:0.85rem; font-weight:600; cursor:pointer; margin-bottom:16px;">
                    <input type="checkbox" name="is_active" value="1" <?= (!$editItem || (int)$editItem['is_active'] === 1) ? 'checked' : '' ?>>
                    Home page par dikhao
                </label>

                <button type="submit" class="btn btn-primary btn-block" style="padding:12px; font-weight:700; justify-content:center;">
                    <?= $editItem ? 'Update Card' : 'Add Card' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Items list -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h2 class="admin-card-title">Gallery Cards (<?= $activeCount ?> live / <?= count($items) ?> total)</h2>
        </div>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:90px;">Image</th>
                        <th>Card</th>
                        <th style="width:110px;">Button</th>
                        <th style="width:60px;">Order</th>
                        <th style="width:70px;">Status</th>
                        <th style="width:170px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr><td colspan="6" style="text-align:center; padding:40px; color:var(--color-text-muted);">Koi card nahi hai. Website par default cards dikh rahe hain.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($items as $it): ?>
                        <tr style="<?= (int)$it['is_active'] === 1 ? '' : 'opacity:0.55;' ?>">
                            <td><img src="<?= e(url($it['image_url'])) ?>" alt="" style="width:80px; height:60px; object-fit:cover; border-radius:6px; border:1px solid var(--border-color);"></td>
                            <td>
                                <strong style="display:block;"><?= e($it['title']) ?></strong>
                                <?php if ($it['tag']): ?><span style="font-size:0.72rem; font-weight:700; letter-spacing:0.05em; color:#B8902C;"><?= e($it['tag']) ?></span><?php endif; ?>
                                <div style="font-size:0.8rem; color:var(--color-text-muted);"><?= e($it['description']) ?></div>
                            </td>
                            <td style="font-size:0.78rem;">
                                <?= $it['button_action'] === 'link' ? 'Link: <code>' . e($it['link_url']) . '</code>' : 'Enquiry popup' ?>
                            </td>
                            <td style="text-align:center; font-weight:600;"><?= (int)$it['display_order'] ?></td>
                            <td><span class="badge <?= (int)$it['is_active'] === 1 ? 'badge-success' : 'badge-neutral' ?>"><?= (int)$it['is_active'] === 1 ? 'Live' : 'Hidden' ?></span></td>
                            <td>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <a href="<?= $pageUrl ?>?edit_id=<?= (int)$it['id'] ?>" class="btn btn-outline btn-xs">Edit</a>
                                    <form method="POST" action="<?= $pageUrl ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_item">
                                        <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-xs"><?= (int)$it['is_active'] === 1 ? 'Hide' : 'Show' ?></button>
                                    </form>
                                    <form method="POST" action="<?= $pageUrl ?>" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_item">
                                        <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                                        <button type="button" data-confirm="Ye card home page gallery se hamesha ke liye delete ho jayega." data-confirm-title="Delete card?" data-destructive="true" data-confirm-btn="Yes, Delete" class="btn btn-outline btn-xs" style="color:var(--color-crimson); border-color:rgba(168,62,60,0.4);">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
