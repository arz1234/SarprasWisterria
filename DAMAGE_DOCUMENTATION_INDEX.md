# 📚 INDEX: Dokumentasi Business Logic Kerusakan

## 🎯 Tujuan Dokumentasi

Dokumentasi lengkap mengenai **business logic pengelolaan kerusakan equipment** (damage management) di aplikasi **SarprasONE - School Infrastructure Management System**.

---

## 📖 Daftar Dokumentasi

### **1. 📘 BUSINESS_LOGIC_KERUSAKAN.md**
**Comprehensive Guide**

File: [`BUSINESS_LOGIC_KERUSAKAN.md`](./BUSINESS_LOGIC_KERUSAKAN.md)

**Isi:**
- ✅ Overview sistem kerusakan
- ✅ Tingkat kondisi equipment (5 levels)
- ✅ Flow detail: Peminjaman → Pengembalian → Inspeksi → Update
- ✅ Field-field yang wajib diisi
- ✅ Validasi business logic
- ✅ Impact terhadap stock & availability
- ✅ Analytics & reporting system
- ✅ Permission & access control (RBAC)
- ✅ Photo upload logic & security
- ✅ Best practices & recommendations
- ✅ Integration dengan sistem lain
- ✅ UI/UX implementation
- ✅ Testing checklist
- ✅ Future enhancements roadmap

**Target Audience:** Developer, System Analyst, Project Manager

**Estimasi Waktu Baca:** 20-30 menit

---

### **2. 🎨 DAMAGE_FLOW_DIAGRAM.md**
**Visual Diagrams & Flowcharts**

File: [`DAMAGE_FLOW_DIAGRAM.md`](./DAMAGE_FLOW_DIAGRAM.md)

**Isi:**
- ✅ Main Flow: Damage Management (Mermaid Flowchart)
- ✅ Sequence Diagram: Return Recording Process
- ✅ State Machine: Condition Lifecycle
- ✅ ERD: Database Relationship
- ✅ Decision Tree: Damage Categorization
- ✅ Analytics Pipeline Diagram
- ✅ Permission Matrix Visual
- ✅ Photo Upload Flow
- ✅ Integration Map (Mindmap)
- ✅ Timeline: Damage Lifecycle (Gantt Chart)

**Target Audience:** Developer, Designer, Business Analyst

**Estimasi Waktu Baca:** 15-20 menit

**Tools Required:** Mermaid renderer (GitHub, GitLab, VS Code, atau https://mermaid.live/)

---

### **3. 💻 damage_management_examples.php**
**Practical Code Examples**

File: [`Aplikasi/examples/damage_management_examples.php`](./Aplikasi/examples/damage_management_examples.php)

**Isi:**
- ✅ Example 1: Record pengembalian kondisi baik
- ✅ Example 2: Record pengembalian rusak ringan
- ✅ Example 3: Record pengembalian rusak berat
- ✅ Example 4: Record pengembalian item hilang
- ✅ Example 5: Validasi sebelum record return
- ✅ Example 6: Upload damage photo
- ✅ Example 7: Get damage statistics
- ✅ Example 8: Get equipment damage history
- ✅ Example 9: Damage trend analysis
- ✅ Example 10: Most damaged equipment (Top 10)
- ✅ Helper functions untuk maintenance, notifications, penalties

**Target Audience:** Developer (Backend/Full-stack)

**Cara Penggunaan:**
```bash
# Via CLI
php Aplikasi/examples/damage_management_examples.php

# Via Browser
http://localhost/SarprasONE/Aplikasi/examples/damage_management_examples.php
```

---

### **4. ⚡ DAMAGE_QUICK_REFERENCE.md**
**Quick Reference & Cheat Sheet**

File: [`DAMAGE_QUICK_REFERENCE.md`](./DAMAGE_QUICK_REFERENCE.md)

**Isi:**
- ✅ TL;DR summary
- ✅ Cheat sheet kondisi & field wajib
- ✅ Code snippets (copy-paste ready)
- ✅ Database tables & views
- ✅ UI components (HTML + JS)
- ✅ Permission matrix
- ✅ Analytics queries (SQL)
- ✅ Workflow integration
- ✅ Photo management
- ✅ Common pitfalls (DO's & DON'Ts)
- ✅ Best practices
- ✅ API endpoints
- ✅ Testing checklist
- ✅ Tips & tricks

**Target Audience:** Developer (quick lookup), QA Tester

**Estimasi Waktu Baca:** 5-10 menit (untuk quick lookup)

---

## 🗂️ Struktur Folder

```
c:\laragon\www\SarprasONE\
│
├── BUSINESS_LOGIC_KERUSAKAN.md          ← Dokumentasi Utama
├── DAMAGE_FLOW_DIAGRAM.md               ← Visual Diagrams
├── DAMAGE_QUICK_REFERENCE.md            ← Quick Reference
├── DAMAGE_DOCUMENTATION_INDEX.md        ← Index (file ini)
│
└── Aplikasi\
    ├── examples\
    │   └── damage_management_examples.php  ← Code Examples
    │
    ├── src\
    │   └── models\
    │       └── Return.php                  ← Main Model (Implementation)
    │
    ├── public\
    │   ├── admin\
    │   │   └── returns.php                 ← Admin UI
    │   ├── operator\
    │   │   └── returns.php                 ← Operator UI
    │   └── api\
    │       └── analytics\
    │           └── damage_trend.php        ← API Endpoint
    │
    └── database\
        └── schema.sql                      ← Database Schema
```

---

## 🎓 Learning Path

### **Untuk Developer Baru:**

1. **Mulai dari:** `DAMAGE_QUICK_REFERENCE.md` (5-10 menit)
   - Pahami konsep dasar
   - Lihat cheat sheet
   - Review code snippets

2. **Lanjut ke:** `BUSINESS_LOGIC_KERUSAKAN.md` (20-30 menit)
   - Baca full documentation
   - Pahami flow detail
   - Review best practices

3. **Visual Learning:** `DAMAGE_FLOW_DIAGRAM.md` (15-20 menit)
   - Lihat diagram flow
   - Pahami database relationship
   - Review state machine

4. **Hands-on Practice:** `damage_management_examples.php` (30-60 menit)
   - Run examples
   - Modify code
   - Test different scenarios

5. **Implementation:** Review actual code
   - `src/models/Return.php` - Model implementation
   - `public/admin/returns.php` - UI implementation
   - `database/schema.sql` - Database structure

**Total Estimasi:** 2-3 jam untuk pemahaman lengkap

---

### **Untuk Business Analyst / PM:**

1. **Mulai dari:** `BUSINESS_LOGIC_KERUSAKAN.md` (focus pada business logic section)
2. **Visual:** `DAMAGE_FLOW_DIAGRAM.md` (focus pada flowchart & decision tree)
3. **Summary:** `DAMAGE_QUICK_REFERENCE.md` (untuk quick reference)

**Total Estimasi:** 45-60 menit

---

### **Untuk QA Tester:**

1. **Mulai dari:** `DAMAGE_QUICK_REFERENCE.md` (focus pada testing checklist)
2. **Reference:** `BUSINESS_LOGIC_KERUSAKAN.md` (untuk validation rules)
3. **Test Cases:** `damage_management_examples.php` (untuk scenario testing)

**Total Estimasi:** 30-45 menit

---

## 🔍 Quick Search

**Cari informasi tentang:**

| Topic | Main Document | Section |
|-------|---------------|---------|
| Kondisi Equipment (5 levels) | BUSINESS_LOGIC_KERUSAKAN.md | §2 |
| Flow Pengembalian Detail | BUSINESS_LOGIC_KERUSAKAN.md | §3 |
| Field Wajib | DAMAGE_QUICK_REFERENCE.md | Cheat Sheet |
| Validasi Form | BUSINESS_LOGIC_KERUSAKAN.md | §3.1 |
| Upload Foto | BUSINESS_LOGIC_KERUSAKAN.md | §8 |
| Database Tables | DAMAGE_QUICK_REFERENCE.md | Database Tables |
| Code Examples | damage_management_examples.php | All Examples |
| Analytics Queries | DAMAGE_QUICK_REFERENCE.md | Analytics Queries |
| API Endpoints | DAMAGE_QUICK_REFERENCE.md | API Endpoints |
| Permission Matrix | DAMAGE_QUICK_REFERENCE.md | Permission Matrix |
| Testing Checklist | DAMAGE_QUICK_REFERENCE.md | Testing Checklist |
| Visual Flowchart | DAMAGE_FLOW_DIAGRAM.md | §1-2 |
| ERD Database | DAMAGE_FLOW_DIAGRAM.md | §4 |
| State Machine | DAMAGE_FLOW_DIAGRAM.md | §3 |

---

## 📌 Key Concepts

### **1. Kondisi Equipment (5 Levels)**
```
✅ Baik          → Available for borrowing
⚠️ Rusak Ringan  → Admin decision
❌ Rusak Berat   → Not available
🔍 Hilang        → Stock reduced
🔧 Maintenance   → Temporarily unavailable
```

### **2. Main Flow**
```
Borrow → Use → Return → Inspect → Record Condition → Auto Update Status
```

### **3. Required Documentation for Damage**
```
1. damage_description (TEXT) - MANDATORY
2. damage_photo (FILE) - RECOMMENDED
3. damage_category (ENUM) - RECOMMENDED
```

### **4. Database Tables**
```
returns → Main damage records
condition_history → Change tracking
equipment → Current status
borrowings → Link to borrowing
```

### **5. Permission (RBAC)**
```
Admin     → Full access
Operator  → Record & view
Teacher   → View own only
Student   → No access
```

---

## 🛠️ Implementation Files

**Core Implementation:**

1. **Model:** `src/models/Return.php`
   - `recordReturn()` - Main business logic
   - `getDamageStatistics()` - Analytics
   - Validation & error handling

2. **UI (Admin):** `public/admin/returns.php`
   - Return form with damage fields
   - Photo upload interface
   - Conditional field display

3. **UI (Operator):** `public/operator/returns.php`
   - Similar to admin but with permission restrictions

4. **API:** `public/api/analytics/damage_trend.php`
   - JSON endpoint untuk damage trend chart
   - Monthly statistics

5. **Database:** `database/schema.sql`
   - Table definitions
   - Views for analytics
   - Indexes for performance

---

## 🔗 Related Documentation

**Existing Documentation:**

1. `DATABASE_ANALYSIS.md` - Database structure analysis
2. `TIER_COMPLIANCE_ANALYSIS.md` - Tier compliance details
3. `ADMIN_VS_OPERATOR.md` - Role differences
4. `RBAC_AUDIT_DOCUMENTATION.md` - RBAC implementation
5. `UPDATE_SUMMARY.md` - System updates

**Related Features:**

1. Individual Equipment Tracking - `SISTEM_KODE_INDIVIDUAL_READY.md`
2. Borrowing System - `src/models/Borrowing.php`
3. Maintenance System - `src/models/Maintenance.php`
4. Complaint System - `src/models/Complaint.php`

---

## ❓ FAQ

### **Q: Bagaimana jika equipment rusak tapi belum dikembalikan?**
A: Equipment tetap tercatat sebagai borrowed. Kerusakan dicatat saat return/inspection.

### **Q: Apakah foto wajib untuk semua kerusakan?**
A: Tidak wajib, tapi **highly recommended** terutama untuk rusak berat & hilang.

### **Q: Bagaimana jika user tidak setuju dengan hasil inspeksi?**
A: Ada mekanisme complaint yang bisa diajukan. Admin bisa review & update jika perlu.

### **Q: Apakah bisa edit damage record setelah submit?**
A: Tergantung permission. Admin bisa edit, tapi akan tercatat di audit log.

### **Q: Bagaimana cara track user yang sering merusak?**
A: Gunakan query analytics untuk damage rate per user (tersedia di documentation).

---

## 🚀 Next Steps

**Setelah membaca dokumentasi ini:**

1. ✅ Pilih learning path yang sesuai dengan role Anda
2. ✅ Baca dokumentasi sesuai urutan yang direkomendasikan
3. ✅ Jalankan code examples untuk hands-on experience
4. ✅ Review actual implementation files
5. ✅ Test di development environment
6. ✅ Report issues atau improvement suggestions

**Jika menemukan bug atau ingin improvement:**
- Create issue di repository
- Diskusi dengan team lead
- Update documentation jika ada perubahan

---

## 📊 Documentation Stats

| Document | Lines | Words | Estimated Reading Time |
|----------|-------|-------|------------------------|
| BUSINESS_LOGIC_KERUSAKAN.md | ~600 | ~4,500 | 20-30 min |
| DAMAGE_FLOW_DIAGRAM.md | ~400 | ~2,000 | 15-20 min |
| damage_management_examples.php | ~700 | ~3,000 | 30-60 min (hands-on) |
| DAMAGE_QUICK_REFERENCE.md | ~500 | ~3,500 | 5-10 min (lookup) |
| **TOTAL** | **~2,200** | **~13,000** | **70-120 min** |

---

## 📝 Change Log

### Version 1.0 (2026-02-04)
- ✅ Initial documentation creation
- ✅ BUSINESS_LOGIC_KERUSAKAN.md - Comprehensive guide
- ✅ DAMAGE_FLOW_DIAGRAM.md - Visual diagrams
- ✅ damage_management_examples.php - Code examples
- ✅ DAMAGE_QUICK_REFERENCE.md - Quick reference
- ✅ DAMAGE_DOCUMENTATION_INDEX.md - This index file

---

## 👥 Contributors

**Documentation Author:** SarprasONE Development Team
**Last Updated:** 2026-02-04
**Version:** 1.0

**Maintainer:**
- Primary: Development Team
- Review: System Analyst
- Approval: Project Manager

---

## 📞 Support

**Jika ada pertanyaan:**

1. Cek FAQ di dokumentasi ini
2. Search di existing documentation
3. Hubungi development team
4. Create issue di repository

**Related Contact:**
- Development Team: dev@sarprasone.com
- System Support: support@sarprasone.com
- Documentation: docs@sarprasone.com

---

**🎯 Happy Coding!**

**Remember:** Good documentation is as important as good code! 📚✨
