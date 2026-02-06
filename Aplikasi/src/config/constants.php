<?php
/**
 * Application Constants
 * SarprasONE - School Infrastructure Management System
 */

// Application Info
define('APP_NAME', 'SarprasONE');
define('APP_VERSION', '1.0.0');
define('APP_DESCRIPTION', 'School Infrastructure Management System');

// User Roles (Simple)
define('ROLE_ADMIN', 'admin');
define('ROLE_OPERATOR', 'operator');
define('ROLE_TEACHER', 'teacher');
define('ROLE_USER', 'user');

// Equipment Conditions
define('CONDITION_GOOD', 'baik');
define('CONDITION_MINOR_DAMAGE', 'rusak_ringan');
define('CONDITION_MAJOR_DAMAGE', 'rusak_berat');
define('CONDITION_LOST', 'hilang');
define('CONDITION_MAINTENANCE', 'maintenance');

// Borrowing Status
define('STATUS_PENDING', 'pending');
define('STATUS_APPROVED', 'approved');
define('STATUS_REJECTED', 'rejected');
define('STATUS_ACTIVE', 'active');
define('STATUS_RETURNED', 'returned');

// Complaint Status
define('COMPLAINT_PENDING', 'pending');
define('COMPLAINT_IN_PROGRESS', 'in_progress');
define('COMPLAINT_COMPLETED', 'completed');
define('COMPLAINT_CLOSED', 'closed');

// Priority Levels
define('PRIORITY_LOW', 'low');
define('PRIORITY_MEDIUM', 'medium');
define('PRIORITY_HIGH', 'high');

// File Upload Settings
define('UPLOAD_DIR', __DIR__ . '/../../public/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg']);

// Pagination
define('ITEMS_PER_PAGE', 10);

// Date Format
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DISPLAY_DATE_FORMAT', 'd/m/Y');
define('DISPLAY_DATETIME_FORMAT', 'd/m/Y H:i');

// Session Settings
define('SESSION_TIMEOUT', 3600); // 1 hour

// Condition Labels (Indonesian)
$CONDITION_LABELS = [
    CONDITION_GOOD => 'Baik',
    CONDITION_MINOR_DAMAGE => 'Rusak Ringan',
    CONDITION_MAJOR_DAMAGE => 'Rusak Berat',
    CONDITION_LOST => 'Hilang',
    CONDITION_MAINTENANCE => 'Maintenance'
];

// Status Labels (Indonesian)
$STATUS_LABELS = [
    STATUS_PENDING => 'Menunggu Persetujuan',
    STATUS_APPROVED => 'Disetujui',
    STATUS_REJECTED => 'Ditolak',
    STATUS_ACTIVE => 'Aktif',
    STATUS_RETURNED => 'Dikembalikan'
];

// Complaint Status Labels (Indonesian)
$COMPLAINT_STATUS_LABELS = [
    COMPLAINT_PENDING => 'Belum Ditindaklanjuti',
    COMPLAINT_IN_PROGRESS => 'Sedang Diproses',
    COMPLAINT_COMPLETED => 'Selesai',
    COMPLAINT_CLOSED => 'Ditutup'
];

// Priority Labels (Indonesian)
$PRIORITY_LABELS = [
    PRIORITY_LOW => 'Rendah',
    PRIORITY_MEDIUM => 'Sedang',
    PRIORITY_HIGH => 'Tinggi'
];

// Role Labels (Indonesian)
// Role Labels (Indonesian)
$ROLE_LABELS = [
    ROLE_ADMIN => 'Administrator',
    ROLE_OPERATOR => 'Operator/Petugas',
    ROLE_TEACHER => 'Guru',
    ROLE_USER => 'Siswa/User'
];
