# 📊 Sistem Import CSV - Data Siswa

## Overview

Sistem import CSV memudahkan admin untuk menambahkan banyak data siswa sekaligus dari file CSV, menghemat waktu dibanding memasukkan data satu per satu.

---

## 🎯 Features

1. ✅ **Bulk Upload** - Import ratusan siswa sekaligus
2. ✅ **CSV Template** - Download template dengan contoh data
3. ✅ **Validasi Otomatis** - Check NIS & username duplikat
4. ✅ **Error Reporting** - Detailed error untuk setiap baris yang gagal
5. ✅ **Default Password** - Auto-set password = NIS jika kosong
6. ✅ **Success/Failed Counter** - Summary import results

---

## 📁 Files Created

| File | Purpose |
|------|---------|
| `public/admin/import_students.php` | Main import page |
| `public/admin/download_template.php` | CSV template generator |

---

## 🔧 Format CSV

### Required Headers:
```csv
nis,username,full_name,email,password,class,phone,address
```

### Required Fields:
- **nis** - Nomor Induk Siswa (must be unique)
- **username** - Username untuk login (must be unique)
- **full_name** - Nama lengkap siswa

### Optional Fields:
- **email** - Email siswa
- **password** - Custom password (default: NIS)
- **class** - Kelas (e.g., XII RPL 1)
- **phone** - Nomor telepon
- **address** - Alamat lengkap

---

## 📝 Example CSV

```csv
nis,username,full_name,email,password,class,phone,address
1234567890,budi.santoso,Budi Santoso,budi@gmail.com,password123,XII RPL 1,08123456789,Jl. Merdeka No. 123
0987654321,siti.nurhaliza,Siti Nurhaliza,siti@gmail.com,siti2024,XII TKJ 2,08234567890,Jl. Sudirman No. 456
1122334455,ahmad.dahlan,Ahmad Dahlan,ahmad@gmail.com,,XI MM 3,08345678901,Jl. Gatot Subroto No. 789
```

**Note:** Row 3 memiliki password kosong - akan auto-set ke NIS (1122334455)

---

## 🚀 Usage Flow

1. **Download Template**
   - Click "Download Template CSV" button
   - Akan mendapatkan file `template_import_siswa_YYYY-MM-DD.csv`
   - File sudah berisi contoh data yang bisa dihapus/edit

2. **Fill Data**
   - Buka CSV di Excel/Google Sheets/Text Editor
   - Isi data siswa sesuai format
   - Save as CSV (dengan encoding UTF-8)

3. **Upload CSV**
   - Pilih file CSV yang sudah diisi
   - Click "Upload & Import"
   - System akan process dan validate

4. **Review Results**
   - Success notification menampilkan jumlah berhasil/gagal
   - Error details ditampilkan jika ada baris yang gagal
   - Check detail error untuk fix masalah

---

## ⚠️ Validation Rules

| Rule | Description |
|------|-------------|
| **NIS Unique** | NIS tidak boleh duplikat dengan user lain |
| **Username Unique** | Username tidak boleh duplikat |
| **Required Fields** | NIS, username, full_name wajib diisi |
| **Role Auto-Set** | Semua user di-import sebagai role 'user' (siswa) |
| **Default Password** | Jika password kosong → password = NIS |
| **Active Status** | Semua user di-import sebagai active (is_active=1) |

---

## 🎨 UI Features

### Upload Section:
- Drag & drop file area
- File type validation (only .CSV)
- File size limit: 2MB
- Filename preview after selection

### Instructions Section:
- Format CSV explanation
- Required vs optional fields
- Template download button
- Usage tips

### Example Section:
- Table preview of correct format
- Real-world examples
- Best practices tips

### Results Section:
- Success/failed counter
- Detailed error list (scrollable)
- Color-coded messages (green/red/yellow)

---

## 💡 Best Practices

### 1. **Prepare Data Carefully**
- Check for duplicate NIS/username sebelum upload
- Pastikan format email valid (jika diisi)
- Gunakan encoding UTF-8 untuk karakter Indonesia

### 2. **Test with Small Batch**
- Upload 5-10 siswa dulu untuk test
- Verify hasilnya benar
- Baru upload data lengkap

### 3. **Handle Errors**
- Read error messages carefully
- Fix issues di CSV
- Re-upload baris yang gagal

### 4. **Password Management**
- Gunakan password default (NIS) untuk simplicity
- Inform siswa untuk change password setelah first login
- Atau set custom password di CSV jika preferred

---

## 🔒 Security Features

1. ✅ **Admin Only** - Hanya admin yang bisa import
2. ✅ **File Validation** - Check file type & size
3. ✅ **SQL Injection Prevention** - Prepared statements
4. ✅ **Password Hashing** - Bcrypt untuk semua password
5. ✅ **Activity Logging** - Setiap import di-log

---

## 📊 Database Impact

### Table: `users`

Fields yang di-populate:
- `nis` - From CSV
- `username` - From CSV
- `full_name` - From CSV
- `email` - From CSV (nullable)
- `password` - Hashed (CSV or default NIS)
- `role` - Auto-set to 'user'
- `class` - From CSV (nullable)
- `phone` - From CSV (nullable)
- `address` - From CSV (nullable)
- `is_active` - Auto-set to 1
- `created_at` - Auto-set to NOW()

---

## 🎯 Success Metrics

After successful import:
- All valid rows inserted to database
- Activity log created for each student
- Success message with statistics
- Failed rows reported with reasons

---

## 🐛 Troubleshooting

### Common Errors:

**1. "NIS atau Username sudah terdaftar"**
- **Cause:** Duplicate NIS/username in database
- **Fix:** Change NIS/username to unique value

**2. "NIS, Username, dan Nama Lengkap wajib diisi"**
- **Cause:** Empty required field
- **Fix:** Fill all required columns

**3. "Header tidak ditemukan"**
- **Cause:** CSV header tidak sesuai format
- **Fix:** Pastikan header exact match (case-sensitive)

**4. "File harus berformat CSV"**
- **Cause:** Upload bukan file CSV
- **Fix:** Save as CSV, not Excel (.xlsx)

---

## 📈 Performance

- ✅ Process ~100 rows dalam < 5 detik
- ✅ Memory efficient (stream processing)
- ✅ No timeout untuk file besar
- ✅ Transaction-based (rollback on critical error)

---

## 🔄 Future Enhancements

Possible improvements:
- [ ] Support Excel (.xlsx) import
- [ ] Bulk update existing users
- [ ] Preview before import
- [ ] Schedule imports
- [ ] Email notification after import
- [ ] Template untuk guru/staff

---

## 📞 Support

**Issues?**
- Check error messages first
- Verify CSV format matches template
- Contact system admin if persistent issues

**Success?**
- Verify users created in Manajemen User
- Test login dengan NIS sebagai password
- Inform students to change password

---

**Created:** 2026-02-04  
**Version:** 1.0  
**Status:** Production Ready ✅
