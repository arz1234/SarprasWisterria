# RBAC & Audit System - SarprasONE

## 📋 Overview

Sistem **Role-Based Access Control (RBAC) & Audit** yang komprehensif untuk SarprasONE dengan 6 tingkat role, granular permissions, full audit trail, dan data encryption.

## 🎯 Fitur Utama

### 1. Granular RBAC (6 Role Levels)

#### **Super Admin** (Level 1)
- ✅ Full access ke semua fitur
- ✅ Manage semua user dan role
- ✅ Assign custom permissions
- ✅ View & export audit logs
- ✅ Manage data encryption
- ✅ Delete permanen data

#### **Admin Sarpras** (Level 2)
- ✅ Manage alat, user, laporan
- ✅ View audit logs (read-only)
- ❌ Tidak boleh delete permanen data
- ❌ Tidak bisa assign role Super Admin

#### **Kepala Lab/Ruang** (Level 3)
- ✅ Manage asset & pinjam/kembalian di area mereka sendiri
- ✅ Approve/reject peminjaman
- ✅ View laporan area mereka
- ❌ Tidak bisa manage user
- ❌ Tidak bisa manage master data

#### **Petugas** (Level 4)
- ✅ Proses peminjaman
- ✅ Input pengembalian
- ✅ Manage pengaduan
- ❌ Tidak bisa CRUD master data
- ❌ Tidak bisa manage user

#### **Guru/Staf** (Level 5)
- ✅ Pinjam alat
- ✅ Lihat riwayat sendiri
- ✅ Akses fitur Barang Bekas/Afkir
- ❌ Hanya bisa lihat data sendiri

#### **Siswa** (Level 6)
- ✅ Pinjam alat tertentu (terbatas)
- ✅ Lihat riwayat sendiri
- ❌ Akses paling terbatas

### 2. Full Audit Trail & Compliance Logging

#### Fitur Audit:
- 📝 **Siapa**: User ID, Username, Role
- 📅 **Kapan**: Timestamp dengan timezone
- 🎯 **Apa**: Action type (LOGIN, CREATE, UPDATE, DELETE, etc.)
- 📄 **Detail Lengkap**: Old values vs New values
- 🌐 **IP Address & User Agent**: Tracking lokasi dan device
- 🔍 **Request Details**: Method, URI, parameters
- ⚠️ **Severity Levels**: Info, Warning, Critical

#### Log Events:
- ✅ Login/Logout (success & failed attempts)
- ✅ Data creation (semua entity)
- ✅ Data updates (dengan old/new values)
- ✅ Data deletion (critical event)
- ✅ Permission changes (critical event)
- ✅ Role assignments (critical event)
- ✅ Export operations
- ✅ System errors

### 3. Compliance Report

#### Export Formats:
- 📊 **CSV**: Untuk analisis di Excel
- 📋 **JSON**: Untuk integrasi sistem lain

#### Filter Options:
- 📅 Date range
- 👤 User
- 🎯 Action type
- ⚠️ Severity level
- 🔍 Keyword search

### 4. Data Encryption & Security Hardening

#### Encrypted Data:
- 🔒 **Photo kerusakan** (complaints)
- 🔒 **Riwayat alat mahal** (equipment notes)
- 🔒 **Sensitive user data**

#### Encryption Method:
- Algorithm: **AES-256-CBC**
- Key Management: Secure file-based storage
- IV: Random per encryption

#### Security Features:
- 🔐 Field-level encryption
- 🔐 File encryption/decryption
- 🔐 Secure file deletion (3-pass overwrite)
- 🔐 Hash verification

## 📁 File Structure

```
Aplikasi/
├── src/
│   ├── config/
│   │   ├── rbac.php                 # RBAC configuration & permissions
│   │   └── auth.php                 # Updated with RBAC integration
│   ├── models/
│   │   └── AuditLog.php            # Audit logging model
│   └── helpers/
│       └── encryption.php           # Data encryption helper
├── public/
│   └── admin/
│       ├── rbac_management.php      # RBAC management interface
│       └── audit_logs.php           # Audit log viewer
└── migrate_rbac.php                 # Database migration script
```

## 🚀 Installation & Setup

### Step 1: Run Migration

```bash
cd c:\laragon\www\SarprasONE\Aplikasi
php migrate_rbac.php
```

Migration akan:
- ✅ Update struktur database
- ✅ Migrate existing roles ke RBAC baru
- ✅ Create audit_logs table
- ✅ Create role_permissions table
- ✅ Create user_lab_assignments table
- ✅ Add encryption columns
- ✅ Create default Super Admin

### Step 2: Login sebagai Super Admin

```
URL: http://localhost/SarprasONE/Aplikasi/public/login.php
Username: superadmin
Password: superadmin123
```

⚠️ **PENTING**: Segera ubah password default!

### Step 3: Assign Roles

1. Akses **RBAC Management**: `/public/admin/rbac_management.php`
2. Lihat hierarki role dan permissions
3. Assign role yang sesuai untuk setiap user
4. Semua perubahan akan tercatat di audit log

### Step 4: Monitor Audit Logs

1. Akses **Audit Logs**: `/public/admin/audit_logs.php`
2. Filter berdasarkan tanggal, user, action, severity
3. Export untuk compliance reporting
4. Review critical events secara berkala

## 🔧 Usage Examples

### Check Permission in Code

```php
// Check if user has permission
if (hasPermission('equipment.create')) {
    // User can create equipment
}

// Require permission (redirect if not authorized)
requirePermission('user.delete');

// Check if user can manage another user
if (canManageUser($targetUserRole)) {
    // Can manage
}
```

### Log Audit Events

```php
// Simple audit log
auditLog('CREATE_EQUIPMENT', 'Created new equipment: Laptop Dell');

// Detailed audit log with options
auditLog('UPDATE_USER', 'Updated user profile', [
    'entity_type' => 'user',
    'entity_id' => $userId,
    'old_values' => $oldData,
    'new_values' => $newData,
    'severity' => 'info'
]);

// Using AuditLog model directly
$audit = new AuditLog();
$audit->logDataChange(
    getCurrentUserId(),
    $_SESSION['username'],
    getCurrentUserRole(),
    'UPDATE_EQUIPMENT',
    'equipment',
    $equipmentId,
    $oldValues,
    $newValues
);
```

### Encrypt Sensitive Data

```php
// Encrypt text data
$encrypted = encryptData($sensitiveText);

// Decrypt data
$decrypted = decryptData($encrypted);

// Encrypt file
$result = encryptFile('/path/to/photo.jpg');

// Decrypt file
$result = decryptFile('/path/to/photo.jpg.enc');

// Secure delete
$result = secureDeleteFile('/path/to/sensitive-file.pdf');
```

## 📊 Permission Matrix

| Fitur | Super Admin | Admin Sarpras | Kepala Lab | Petugas | Guru | Siswa |
|-------|-------------|---------------|------------|---------|------|-------|
| Granular RBAC | ✅ | - | - | - | - | - |
| Assign Custom Permission | ✅ | - | - | - | - | - |
| Full Audit Trail | ✅ | - | - | - | - | - |
| Export Audit Log | ✅ | - | - | - | - | - |
| Data Encryption | ✅ | - | - | - | - | - |
| Manage Users | ✅ | ✅ | - | - | - | - |
| Delete Permanent Data | ✅ | - | - | - | - | - |
| Manage Equipment | ✅ | ✅ | ✅ (area) | - | - | - |
| Approve Borrowing | ✅ | ✅ | ✅ | ✅ | - | - |
| Process Return | ✅ | ✅ | ✅ | ✅ | - | - |
| Manage Complaints | ✅ | ✅ | - | ✅ | - | - |
| View Reports | ✅ | ✅ | ✅ (area) | ✅ | - | - |
| Borrow Equipment | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ (limited) |
| Barang Bekas/Afkir | ✅ | ✅ | ✅ | - | ✅ | - |

## 🔐 Security Best Practices

### 1. Password Policy
- Minimum 6 karakter (recommended: 12+)
- Kombinasi huruf, angka, simbol
- Tidak menggunakan password default

### 2. Role Assignment
- Principle of Least Privilege
- Review role assignments secara berkala
- Revoke akses untuk user yang tidak aktif

### 3. Audit Monitoring
- Review critical events harian
- Monitor failed login attempts
- Investigate suspicious activities

### 4. Data Encryption
- Encrypt semua data sensitif
- Rotate encryption keys secara berkala
- Secure backup encryption keys

### 5. Compliance
- Export audit logs bulanan
- Retention policy: 365 hari (default)
- Archive old logs untuk compliance

## 📈 Monitoring & Maintenance

### Daily Tasks
- ✅ Review critical audit events
- ✅ Monitor failed login attempts
- ✅ Check system health

### Weekly Tasks
- ✅ Review user access patterns
- ✅ Verify role assignments
- ✅ Check for anomalies

### Monthly Tasks
- ✅ Export audit logs untuk compliance
- ✅ Review and update permissions
- ✅ Clean up old audit logs (optional)

### Quarterly Tasks
- ✅ Security audit
- ✅ Role hierarchy review
- ✅ Update documentation

## 🆘 Troubleshooting

### Issue: "Permission Denied"
**Solution**: Check user role dan permissions di RBAC Management

### Issue: "Audit log tidak tercatat"
**Solution**: Verify audit_logs table exists dan writable

### Issue: "Encryption failed"
**Solution**: Check .encryption_key file permissions (should be 0600)

### Issue: "Cannot export audit logs"
**Solution**: Check public/uploads/exports/ directory permissions

## 📞 Support

Untuk pertanyaan atau issue:
1. Check dokumentasi ini
2. Review audit logs untuk error details
3. Contact system administrator

---

**Version**: 1.0.0  
**Last Updated**: 2026-01-29  
**Author**: SarprasONE Development Team
