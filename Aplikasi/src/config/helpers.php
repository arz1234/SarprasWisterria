<?php
/**
 * Helper Functions
 * SarprasONE - School Infrastructure Management System
 */

require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/cloudinary_config.php';

if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

use Cloudinary\Configuration\Configuration;
use Cloudinary\Api\Upload\UploadApi;

/**
 * Format date for display
 */
function formatDate($date, $format = DISPLAY_DATE_FORMAT)
{
    if (empty($date))
        return '-';

    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date($format, $timestamp);
}

/**
 * Format datetime for display
 */
function formatDateTime($datetime, $format = DISPLAY_DATETIME_FORMAT)
{
    if (empty($datetime))
        return '-';

    $timestamp = is_numeric($datetime) ? $datetime : strtotime($datetime);
    return date($format, $timestamp);
}

/**
 * Get condition badge HTML
 */
function getConditionBadge($condition)
{
    $badges = [
        CONDITION_GOOD => '<span class="badge badge-success">Baik</span>',
        CONDITION_MINOR_DAMAGE => '<span class="badge badge-warning">Rusak Ringan</span>',
        CONDITION_MAJOR_DAMAGE => '<span class="badge badge-danger">Rusak Berat</span>',
        CONDITION_LOST => '<span class="badge badge-dark">Hilang</span>',
        CONDITION_MAINTENANCE => '<span class="badge badge-info">Maintenance</span>'
    ];

    return $badges[$condition] ?? '<span class="badge badge-secondary">' . $condition . '</span>';
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status)
{
    $badges = [
        STATUS_PENDING => '<span class="badge badge-warning">Menunggu</span>',
        STATUS_APPROVED => '<span class="badge badge-success">Disetujui</span>',
        STATUS_REJECTED => '<span class="badge badge-danger">Ditolak</span>',
        STATUS_ACTIVE => '<span class="badge badge-primary">Aktif</span>',
        STATUS_RETURNED => '<span class="badge badge-secondary">Dikembalikan</span>'
    ];

    return $badges[$status] ?? '<span class="badge badge-secondary">' . $status . '</span>';
}

/**
 * Get complaint status badge HTML
 */
function getComplaintStatusBadge($status)
{
    $badges = [
        COMPLAINT_PENDING => '<span class="badge badge-warning">Belum Ditindaklanjuti</span>',
        COMPLAINT_IN_PROGRESS => '<span class="badge badge-info">Sedang Diproses</span>',
        COMPLAINT_COMPLETED => '<span class="badge badge-success">Selesai</span>',
        COMPLAINT_CLOSED => '<span class="badge badge-secondary">Ditutup</span>'
    ];

    return $badges[$status] ?? '<span class="badge badge-secondary">' . $status . '</span>';
}

/**
 * Get priority badge HTML
 */
function getPriorityBadge($priority)
{
    $badges = [
        PRIORITY_LOW => '<span class="badge badge-secondary">Rendah</span>',
        PRIORITY_MEDIUM => '<span class="badge badge-warning">Sedang</span>',
        PRIORITY_HIGH => '<span class="badge badge-danger">Tinggi</span>'
    ];

    return $badges[$priority] ?? '<span class="badge badge-secondary">' . $priority . '</span>';
}

/**
 * Get role label
 */
function getRoleLabel($role)
{
    global $ROLE_LABELS;
    return $ROLE_LABELS[$role] ?? $role;
}

/**
 * Upload file
 */
function uploadFile($file, $directory = 'general')
{
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }

    // CLOUDINARY UPLOAD
    if (defined('USE_CLOUD_STORAGE') && USE_CLOUD_STORAGE) {
        try {
            Configuration::instance([
                'cloud' => [
                    'cloud_name' => CLOUDINARY_CLOUD_NAME,
                    'api_key' => CLOUDINARY_API_KEY,
                    'api_secret' => CLOUDINARY_API_SECRET
                ],
                'url' => [
                    'secure' => true
                ]
            ]);

            // Sanitize filename for Cloudinary public_id
            $filename = pathinfo($file['name'], PATHINFO_FILENAME);
            $cleanFilename = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $filename);

            $result = (new UploadApi())->upload($file['tmp_name'], [
                'folder' => 'sarpras_one/' . $directory,
                'public_id' => $cleanFilename . '_' . time(),
                'overwrite' => true,
                'resource_type' => 'auto'
            ]);

            return [
                'success' => true,
                'filename' => $file['name'],
                'path' => $result['secure_url'],
                'storage' => 'cloud'
            ];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Cloud Upload Gagal: ' . $e->getMessage()];
        }
    }

    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File terlalu besar. Maksimal 5MB'];
    }

    // Check file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'message' => 'Tipe file tidak diizinkan. Hanya JPG, JPEG, PNG'];
    }

    // Create upload directory if not exists
    $uploadPath = UPLOAD_DIR . $directory . '/';
    if (!is_dir($uploadPath)) {
        mkdir($uploadPath, 0755, true);
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $destination = $uploadPath . $filename;

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return [
            'success' => true,
            'filename' => $filename,
            'path' => $directory . '/' . $filename
        ];
    }

    return ['success' => false, 'message' => 'Gagal menyimpan file'];
}

/**
 * Upload multiple files
 */
function uploadMultipleFiles($files, $directory = 'general')
{
    $paths = [];
    $errors = [];

    // Count items
    $count = count($files['name']);

    for ($i = 0; $i < $count; $i++) {
        if ($files['error'][$i] === UPLOAD_ERR_OK) {
            $singleFile = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            ];

            $result = uploadFile($singleFile, $directory);
            if ($result['success']) {
                $paths[] = $result['path'];
            } else {
                $errors[] = $files['name'][$i] . ': ' . $result['message'];
            }
        }
    }

    if (empty($paths) && !empty($errors)) {
        return ['success' => false, 'message' => implode(', ', $errors)];
    }

    return ['success' => true, 'paths' => $paths, 'errors' => $errors];
}

/**
 * Delete file
 */
function deleteFile($filepath)
{
    // Jika URL Cloudinary (dimulai http)
    if (filter_var($filepath, FILTER_VALIDATE_URL)) {
        return true;
    }

    $fullPath = UPLOAD_DIR . $filepath;
    if (file_exists($fullPath)) {
        return unlink($fullPath);
    }
    return false;
}

/**
 * Get file URL
 */
function getFileUrl($filepath)
{
    if (empty($filepath))
        return '';

    // Jika sudah full URL (Cloudinary), kembalikan langsung
    if (filter_var($filepath, FILTER_VALIDATE_URL)) {
        return $filepath;
    }

    return '/SarprasONE/Aplikasi/public/uploads/' . $filepath;
}

/**
 * Get profile photo URL (handles legacy and new paths)
 */
function getProfilePhotoUrl($filename)
{
    if (empty($filename))
        return '';

    // If full URL (Cloudinary)
    if (filter_var($filename, FILTER_VALIDATE_URL)) {
        return $filename;
    }

    // If explicitly has path structure (new local uploads return 'profiles/filename.jpg')
    if (strpos($filename, '/') !== false) {
        return getFileUrl($filename);
    }

    // Legacy: simple filename -> assume profiles/ subdirectory
    return getFileUrl('profiles/' . $filename);
}

/**
 * Redirect with message
 */
function redirect($url, $message = '', $type = 'success')
{
    if (!empty($message)) {
        $_SESSION[$type] = $message;
    }
    header('Location: ' . $url);
    exit;
}

/**
 * Get flash message
 */
function getFlashMessage($type = 'success')
{
    if (isset($_SESSION[$type])) {
        $message = $_SESSION[$type];
        unset($_SESSION[$type]);
        return $message;
    }
    return null;
}

/**
 * Display alert
 */
function displayAlert()
{
    $types = ['success', 'error', 'warning', 'info'];

    foreach ($types as $type) {
        $message = getFlashMessage($type);
        if ($message) {
            $alertClass = $type === 'error' ? 'danger' : $type;
            echo '<div class="alert alert-' . $alertClass . ' alert-dismissible fade show" role="alert">';
            echo htmlspecialchars($message);
            echo '<button type="button" class="close" data-dismiss="alert">&times;</button>';
            echo '</div>';
        }
    }
}

/**
 * Pagination helper
 */
function paginate($totalItems, $currentPage = 1, $itemsPerPage = ITEMS_PER_PAGE)
{
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $itemsPerPage;

    return [
        'total_items' => $totalItems,
        'total_pages' => $totalPages,
        'current_page' => $currentPage,
        'items_per_page' => $itemsPerPage,
        'offset' => $offset
    ];
}

/**
 * Generate pagination HTML
 */
function renderPagination($pagination, $baseUrl)
{
    if ($pagination['total_pages'] <= 1)
        return '';

    $html = '<nav><ul class="pagination justify-content-center">';

    // Previous button
    if ($pagination['current_page'] > 1) {
        $prevPage = $pagination['current_page'] - 1;
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $prevPage . '">Previous</a></li>';
    }

    // Page numbers
    for ($i = 1; $i <= $pagination['total_pages']; $i++) {
        $active = $i === $pagination['current_page'] ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a></li>';
    }

    // Next button
    if ($pagination['current_page'] < $pagination['total_pages']) {
        $nextPage = $pagination['current_page'] + 1;
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $nextPage . '">Next</a></li>';
    }

    $html .= '</ul></nav>';

    return $html;
}
