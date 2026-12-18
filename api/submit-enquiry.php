<?php
/**
 * OrderPrintex - Submit Artwork & Quotation Enquiry Handler
 * Validates CSRF, File Upload, Dimensions & Stores in MySQL
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || 
          (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

// Only return a form visitor to this site. HTTP_REFERER is user-controlled and
// must never be used as an unrestricted Location header.
function enquiry_return_url(): string {
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $parts = $referer ? parse_url($referer) : false;
    if (is_array($parts) && !empty($parts['host']) && strcasecmp($parts['host'], $host) === 0) {
        $path = $parts['path'] ?? '/get-quote';
        $query = !empty($parts['query']) ? '?' . $parts['query'] : '';
        return $path . $query;
    }
    return url('get-quote');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    } else {
        header('Location: ' . url(''));
    }
    exit;
}

// 1. CSRF Verification
if (!csrf_verify()) {
    $error = 'Security session expired. Please refresh the page and try again.';
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $error]);
        exit;
    }
    set_flash('error', $error);
    header('Location: ' . enquiry_return_url());
    exit;
}

// 2. Validate Inputs
$name     = trim($_POST['customer_name'] ?? '');
$email    = trim(strtolower($_POST['customer_email'] ?? ''));
$phone    = trim($_POST['customer_phone'] ?? '');
$service  = trim($_POST['service_name'] ?? '');
$width    = !empty($_POST['width_inches']) ? floatval($_POST['width_inches']) : null;
$height   = !empty($_POST['height_inches']) ? floatval($_POST['height_inches']) : null;
$quantity = !empty($_POST['quantity']) ? max(1, intval($_POST['quantity'])) : 1;
$material = trim($_POST['material_options'] ?? '');
$notes    = trim($_POST['customer_notes'] ?? '');

// Handle Dynamic "Other" custom service name
$customService = trim($_POST['custom_service_name'] ?? '');
if (strtolower($service) === 'other' || !empty($customService)) {
    if (!empty($customService)) {
        $service = $customService;
    } elseif (strtolower($service) === 'other') {
        $error = 'Please specify your custom printing service specification.';
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $error]);
            exit;
        }
        set_flash('error', $error);
        header('Location: ' . enquiry_return_url());
        exit;
    }
}

// Handle Dynamic "Other" custom material/substrate
$customMaterial = trim($_POST['custom_material_options'] ?? '');
if (strtolower($material) === 'other' || !empty($customMaterial)) {
    if (!empty($customMaterial)) {
        $material = $customMaterial;
    } elseif (strtolower($material) === 'other') {
        $error = 'Please enter your custom substrate / product material specification.';
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $error]);
            exit;
        }
        set_flash('error', $error);
        header('Location: ' . enquiry_return_url());
        exit;
    }
}

// Append any specialized custom options to notes
if (!empty($_POST['custom_film_material'])) {
    $customFilm = trim($_POST['custom_film_material']);
    $notes = ($notes ? $notes . " | " : "") . "Custom Film: " . $customFilm;
}
if (!empty($_POST['custom_print_placement'])) {
    $customPlacement = trim($_POST['custom_print_placement']);
    $notes = ($notes ? $notes . " | " : "") . "Custom Placement: " . $customPlacement;
}

$currentUser = auth_user();
$userId = $currentUser ? $currentUser['id'] : null;

// Autofill if logged in
if ($currentUser) {
    if (empty($name)) $name = $currentUser['name'];
    if (empty($email)) $email = $currentUser['email'];
    if (empty($phone)) $phone = $currentUser['phone'] ?? '';
}

// Email is optional on every lead form; name + phone are required. A typed email must be valid.
if (empty($name) || empty($phone) || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    $error = ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))
        ? 'Please enter a valid email address, or leave the email field empty.'
        : 'Please provide your name and phone number.';
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $error]);
        exit;
    }
    set_flash('error', $error);
    header('Location: ' . enquiry_return_url());
    exit;
}

// 3. Handle File Uploads (Supports single file or multiple artwork uploads)
$uploadedFiles = [];
$candidateUploadKeys = ['artwork_file', 'artwork_files'];

foreach ($candidateUploadKeys as $uploadKey) {
    if (!empty($_FILES[$uploadKey]) && !empty($_FILES[$uploadKey]['name'])) {
        if (is_array($_FILES[$uploadKey]['name'])) {
            // Multi-file upload array
            $totalFiles = count($_FILES[$uploadKey]['name']);
            for ($i = 0; $i < $totalFiles; $i++) {
                if (empty($_FILES[$uploadKey]['name'][$i]) || $_FILES[$uploadKey]['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $singleUpload = [
                    'name'     => $_FILES[$uploadKey]['name'][$i],
                    'type'     => $_FILES[$uploadKey]['type'][$i] ?? '',
                    'tmp_name' => $_FILES[$uploadKey]['tmp_name'][$i],
                    'error'    => $_FILES[$uploadKey]['error'][$i],
                    'size'     => $_FILES[$uploadKey]['size'][$i]
                ];
                $fResult = handle_file_upload($singleUpload, ARTWORK_PATH);
                if (!$fResult['success']) {
                    if ($isAjax) {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => false, 'error' => $fResult['error']]);
                        exit;
                    }
                    set_flash('error', $fResult['error']);
                    header('Location: ' . enquiry_return_url());
                    exit;
                }
                $uploadedFiles[] = $fResult;
            }
        } else {
            // Standard single file upload
            if ($_FILES[$uploadKey]['error'] !== UPLOAD_ERR_NO_FILE) {
                $fResult = handle_file_upload($_FILES[$uploadKey], ARTWORK_PATH);
                if (!$fResult['success']) {
                    if ($isAjax) {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => false, 'error' => $fResult['error']]);
                        exit;
                    }
                    set_flash('error', $fResult['error']);
                    header('Location: ' . enquiry_return_url());
                    exit;
                }
                $uploadedFiles[] = $fResult;
            }
        }
    }
}

// 4. Resolve service ID if available
$serviceId = null;
if ($service) {
    $svc = db_fetch_one("SELECT id, title FROM services WHERE slug = :s OR title = :t LIMIT 1", [
        's' => $service,
        't' => $service
    ]);
    if ($svc) {
        $serviceId = $svc['id'];
        $service = $svc['title'];
    }
}

// 5. Generate Unique Reference Number
$refNumber = generate_ref('OP-ENQ');

// 6. Insert Enquiry into Database
try {
    $enquiryId = db_insert('enquiries', [
        'ref_number'       => $refNumber,
        'user_id'          => $userId,
        'customer_name'    => $name,
        'customer_email'   => $email,
        'customer_phone'   => $phone,
        'service_id'       => $serviceId,
        'service_name'     => $service ?: 'General Printing',
        'width_inches'     => $width,
        'height_inches'    => $height,
        'quantity'         => $quantity,
        'material_options' => $material,
        'customer_notes'   => $notes,
        'status'           => 'received'
    ]);

    // Save Uploaded Artwork File References
    if (!empty($uploadedFiles)) {
        foreach ($uploadedFiles as $fRes) {
            db_insert('enquiry_files', [
                'enquiry_id'     => $enquiryId,
                'original_name'  => $fRes['original_name'],
                'stored_name'    => $fRes['stored_name'],
                'file_path'      => $fRes['file_path'],
                'file_size'      => $fRes['file_size'],
                'mime_type'      => $fRes['mime_type'],
                'file_extension' => $fRes['file_extension']
            ]);
        }
    }

    log_activity($userId, 'submit_enquiry', "Created enquiry {$refNumber} for {$email}");

    $successMsg = "Your quotation enquiry has been submitted successfully! Your reference number is {$refNumber}. Our prepress studio will review your artwork and prepare your quotation.";

    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success'    => true,
            'ref_number' => $refNumber,
            'message'    => $successMsg
        ]);
        exit;
    }

    set_flash('success', $successMsg);
    // If logged in, go to enquiries page; otherwise return with flash
    if ($currentUser) {
        header('Location: ' . url('account/enquiries'));
    } else {
        header('Location: ' . url('contact?submitted=' . urlencode($refNumber)));
    }
    exit;

} catch (Exception $e) {
    $error = 'Database error while saving enquiry: ' . $e->getMessage();
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $error]);
        exit;
    }
    set_flash('error', $error);
    header('Location: ' . enquiry_return_url());
    exit;
}
