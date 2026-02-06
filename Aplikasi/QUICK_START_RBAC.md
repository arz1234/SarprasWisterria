# 🚀 Quick Start Guide - RBAC & Audit System

## ✅ Migration Berhasil!

Sistem RBAC & Audit telah berhasil diinstall dengan hasil:

### 📊 User Distribution:
- **Super Admin**: 1 user (baru dibuat)
- **Admin Sarpras**: 2 users (migrasi dari 'admin')
- **Petugas**: 1 user (migrasi dari 'operator')
- **Guru/Staf**: 2 users (migrasi dari 'teacher')
- **Siswa**: 5 users (migrasi dari 'user')

### 📁 Database Tables Created:
✅ `audit_logs` - Full audit trail logging
✅ `role_permissions` - Custom permission management
✅ `user_lab_assignments` - Lab/room assignments for Kepala Lab

---

## 🔐 Login Pertama Kali

### Super Admin Credentials:
```
URL: http://localhost/SarprasONE/Aplikasi/public/login.php
Username: superadmin
Password: superadmin123
```

⚠️ **PENTING**: Segera ubah password default setelah login pertama!

---

## 📋 Langkah-Langkah Selanjutnya

### 1. Login & Ubah Password
1. Login menggunakan credentials Super Admin di atas
2. Klik profile Anda (pojok kanan atas)
3. Pilih "Change Password"
4. Masukkan password baru yang kuat

### 2. Akses RBAC Management
```
URL: http://localhost/SarprasONE/Aplikasi/public/admin/rbac_management.php
```

Di halaman ini Anda bisa:
- ✅ Melihat hierarki role (6 levels)
- ✅ Melihat permissions untuk setiap role
- ✅ Assign/ubah role untuk user
- ✅ Semua perubahan tercatat di audit log

### 3. Akses Audit Logs
```
URL: http://localhost/SarprasONE/Aplikasi/public/admin/audit_logs.php
```

Fitur Audit Logs:
- ✅ View semua aktivitas sistem
- ✅ Filter berdasarkan tanggal, user, action, severity
- ✅ Export ke CSV/JSON untuk compliance
- ✅ Detail lengkap setiap event

---

## 🎯 Role & Permissions Overview

### 🔴 Super Admin (Level 1)
**Full Access** - Dapat melakukan semua hal di sistem
- Manage RBAC (assign roles, permissions)
- View & export audit logs
- Delete permanen data
- Manage encryption settings

### 🟣 Admin Sarpras (Level 2)
**Admin Operasional** - Manage daily operations
- Manage alat, user, laporan
- View audit logs (read-only)
- ❌ Tidak bisa delete permanen
- ❌ Tidak bisa assign Super Admin role

### 🔵 Kepala Lab/Ruang (Level 3)
**Area Manager** - Manage specific lab/room
- Manage asset di area mereka
- Approve/reject peminjaman
- View laporan area mereka
- ❌ Tidak bisa manage user atau master data

### 🟢 Petugas (Level 4)
**Operator** - Process transactions
- Proses peminjaman & pengembalian
- Manage pengaduan
- ❌ Tidak bisa CRUD master data

### 🟠 Guru/Staf (Level 5)
**Staff User** - Limited access
- Pinjam alat
- Lihat riwayat sendiri
- Akses Barang Bekas/Afkir
- ❌ Hanya bisa lihat data sendiri

### ⚪ Siswa (Level 6)
**Student User** - Most restricted
- Pinjam alat tertentu (terbatas)
- Lihat riwayat sendiri
- Akses paling terbatas

---

## 🔧 Cara Menggunakan RBAC

### Assign Role ke User Baru
1. Buka RBAC Management
2. Cari user yang ingin diubah rolenya
3. Klik tombol "Ubah Role"
4. Pilih role baru dari dropdown
5. Klik "Simpan Perubahan"
6. ✅ Perubahan langsung berlaku & tercatat di audit log

### Check Permission di Code
```php
// Check if user has specific permission
if (hasPermission('equipment.create')) {
    // User can create equipment
    echo "You can create equipment";
}

// Require permission (redirect if not authorized)
requirePermission('user.delete');

// Check role hierarchy
if (canManageUser($targetUserRole)) {
    // Can manage this user
}
```

### Log Custom Audit Events
```php
// Simple audit log
auditLog('CUSTOM_ACTION', 'Description of what happened');

// Detailed audit log
auditLog('UPDATE_EQUIPMENT', 'Updated equipment details', [
    'entity_type' => 'equipment',
    'entity_id' => $equipmentId,
    'old_values' => $oldData,
    'new_values' => $newData,
    'severity' => 'info' // info, warning, critical
]);
```

---

## 📊 Monitoring & Compliance

### Daily Monitoring
- ✅ Review critical events di Audit Logs
- ✅ Check failed login attempts
- ✅ Monitor suspicious activities

### Monthly Compliance
- ✅ Export audit logs (CSV/JSON)
- ✅ Review role assignments
- ✅ Verify access patterns

### Export Audit Logs
1. Buka Audit Logs page
2. Set filter sesuai kebutuhan (date range, severity, etc.)
3. Klik "Export" → Pilih CSV atau JSON
4. File akan didownload otomatis

---

## 🔒 Security Best Practices

### 1. Password Policy
- ✅ Minimum 12 karakter
- ✅ Kombinasi huruf besar, kecil, angka, simbol
- ✅ Tidak menggunakan password yang mudah ditebak
- ✅ Ubah password secara berkala

### 2. Role Assignment
- ✅ Principle of Least Privilege (berikan akses minimal yang dibutuhkan)
- ✅ Review role assignments setiap bulan
- ✅ Revoke akses untuk user yang tidak aktif

### 3. Audit Monitoring
- ✅ Review critical events setiap hari
- ✅ Investigate failed login attempts
- ✅ Monitor data deletion events

### 4. Data Protection
- ✅ Backup database secara berkala
- ✅ Encrypt sensitive data
- ✅ Secure file permissions

---

## 🆘 Troubleshooting

### Issue: "Permission Denied"
**Solusi**: 
1. Check role user di RBAC Management
2. Verify permission yang dibutuhkan
3. Assign role yang sesuai jika perlu

### Issue: "Cannot access RBAC Management"
**Solusi**: 
- Hanya Super Admin yang bisa akses RBAC Management
- Login dengan account `superadmin`

### Issue: "Audit log tidak tercatat"
**Solusi**:
1. Check apakah table `audit_logs` exists
2. Verify database connection
3. Check error logs di `logs/` directory

### Issue: "User tidak bisa login setelah migration"
**Solusi**:
- Role sudah dimigrate otomatis
- User bisa login dengan credentials yang sama
- Jika masih error, reset password via Super Admin

---

## 📞 Support & Documentation

### Dokumentasi Lengkap
📄 `RBAC_AUDIT_DOCUMENTATION.md` - Full documentation

### File Penting
- `src/config/rbac.php` - RBAC configuration
- `src/models/AuditLog.php` - Audit logging model
- `src/helpers/encryption.php` - Data encryption helper
- `public/admin/rbac_management.php` - RBAC management UI
- `public/admin/audit_logs.php` - Audit logs viewer

### Database Tables
- `users` - User accounts (updated with new roles)
- `audit_logs` - Full audit trail
- `role_permissions` - Custom permissions
- `user_lab_assignments` - Lab/room assignments

---

## ✨ Fitur Tambahan (Coming Soon)

### Data Encryption
- 🔒 Encrypt sensitive photos
- 🔒 Encrypt equipment notes
- 🔒 Secure file deletion

### Advanced RBAC
- 🎯 Custom permissions per user
- 🎯 Time-based access control
- 🎯 IP-based restrictions

### Enhanced Audit
- 📊 Real-time audit dashboard
- 📊 Automated compliance reports
- 📊 Anomaly detection

---

## 🎉 Selamat!

Sistem RBAC & Audit sudah siap digunakan!

**Next Actions:**
1. ✅ Login sebagai Super Admin
2. ✅ Ubah password default
3. ✅ Review & assign roles yang sesuai
4. ✅ Monitor audit logs secara berkala
5. ✅ Baca dokumentasi lengkap

**Happy Managing! 🚀**
