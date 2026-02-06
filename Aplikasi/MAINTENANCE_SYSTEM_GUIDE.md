# 🔧 MAINTENANCE SYSTEM - Complete Guide

## 📋 Overview

Sistem Maintenance di SarprasONE memiliki **3 komponen utama**:

1. **Maintenance Schedule** - Jadwal preventive maintenance (rutin)
2. **Maintenance Log** - Catatan eksekusi maintenance (aktual)
3. **Maintenance History** - Riwayat maintenance yang sudah selesai

---

## 🔄 WORKFLOW MAINTENANCE

### **Flow 1: Preventive Maintenance (Rutin)**

```
┌─────────────────────────────────────────────────────────┐
│  STEP 1: Buat Jadwal                                    │
│  Admin → Maintenance Schedule → Create Schedule         │
│  Input: Equipment, Schedule Type, Next Date             │
│  Status: "Scheduled" ⏰                                  │
└─────────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────────┐
│  STEP 2: Mulai Maintenance                              │
│  Click "Start Maintenance" button                       │
│  System creates Maintenance Log                         │
│  Equipment status → "Maintenance" 🔧                     │
│  Status: "In Progress" ⚙️                               │
└─────────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────────┐
│  STEP 3: Kerjakan Maintenance                           │
│  Teknisi melakukan perbaikan/perawatan                  │
│  Input: Actions taken, Parts replaced, Photos           │
│  Status: "In Progress" ⚙️                               │
└─────────────────────────────────────────────────────────┘
                          ↓
┌─────────────────────────────────────────────────────────┐
│  STEP 4: Selesaikan Maintenance                         │
│  Click "Complete Maintenance" button                    │
│  Input: BIAYA (Cost), Completion Date, Notes            │
│  Equipment status → "Baik" ✅                            │
│  Status: "Completed" ✓                                  │
│  Record masuk ke Maintenance History                    │
└─────────────────────────────────────────────────────────┘
```

---

## 💰 TRACKING BIAYA (Cost Tracking)

### **Dimana Input Biaya?**

**Step 4: Complete Maintenance**

Saat admin/teknisi menyelesaikan maintenance, ada form:

```
┌──────────────────────────────────────────┐
│  Complete Maintenance                    │
├──────────────────────────────────────────┤
│  Equipment: Laptop Asus Zephyrus         │
│  Started: 2026-02-01                     │
│                                          │
│  Completion Date: [2026-02-04]           │
│                                          │
│  Total Biaya (Rp): [150000] ← INPUT DI SINI  │
│                                          │
│  Notes/Keterangan:                       │
│  [Ganti thermal paste + cleaning]        │
│                                          │
│  [✓ Complete Maintenance]                │
└──────────────────────────────────────────┘
```

### **Cara System Hitung Total Biaya:**

1. **Per Maintenance Log** - Ada field `cost` (Decimal 10,2)
2. **Agregasi Otomatis** - System auto-sum semua biaya
3. **Query di Statistics:**

```sql
SELECT 
    SUM(cost) as total_cost,
    COUNT(*) as total_maintenance,
    AVG(cost) as average_cost
FROM maintenance_logs 
WHERE status = 'completed'
```

### **Dimana Lihat Total Biaya?**

**Dashboard Maintenance Schedule:**

```
┌─────────────────────────────────────────────────┐
│  STATISTICS CARDS (Top of Page)                 │
├─────────────────────────────────────────────────┤
│  Total Biaya          Total Jadwal    In Progress  │
│  Rp 2,450,000         15              3            │
│  📊 All Time          📅 Scheduled    ⚙️ Active    │
└─────────────────────────────────────────────────┘
```

---

## 📊 TRACKING PROGRESS

### **1. Status Lifecycle:**

```
Scheduled (⏰) 
    ↓ [Click "Start"]
In Progress (⚙️)
    ↓ [Click "Complete"]
Completed (✓)
```

### **2. Dimana Lihat Progress?**

#### **A. Maintenance Schedule Page:**

URL: `admin/maintenance_schedule.php`

**Tab: Dashboard**
- Statistics cards menunjukkan:
  - Total Scheduled: Berapa maintenance yang dijadwalkan
  - In Progress: Berapa yang sedang dikerjakan
  - Completed This Month: Berapa yang sudah selesai bulan ini

**Tab: Schedules**
- List semua jadwal preventive
- Status indicator per schedule

**Tab: Logs**
- List maintenance yang sedang/sudah dikerjakan
- Filter by status:
  - 🔵 Scheduled
  - 🟡 In Progress  
  - 🟢 Completed
  - 🔴 Cancelled

#### **B. Maintenance History Page:**

URL: `admin/maintenance_history.php`

Table menampilkan:
```
┌──────────┬──────────────┬────────────┬──────────┬────────────┬────────┐
│ Tanggal  │ Equipment    │ Tipe       │ Teknisi  │ Biaya      │ Status │
├──────────┼──────────────┼────────────┼──────────┼────────────┼────────┤
│ 04 Feb   │ Laptop Asus  │ Preventive │ Ahmad    │ Rp 150,000 │ ✓ Selesai │
│ 03 Feb   │ Monitor LCD  │ Corrective │ Budi     │ Rp 300,000 │ ✓ Selesai │
│ 01 Feb   │ AC Split     │ Preventive │ Vendor X │ Rp 500,000 │ ⚙️ Progress │
└──────────┴──────────────┴────────────┴──────────┴────────────┴────────┘
```

---

## 🎯 CONTOH SCENARIO

### **Scenario: Laptop Rusak, Perlu Maintenance**

**Day 1 - Create Schedule:**
```
Admin masuk ke: Maintenance Schedule
Click: "Buat Jadwal"
Input:
  - Equipment: Laptop Asus Zephyrus DUO
  - Schedule Type: Corrective (perbaikan)
  - Next Date: 2026-02-04
  - Assigned To: Teknisi Ahmad
  - Notes: Keyboard macet, perlu cleaning
  
Status: ⏰ Scheduled
Biaya: Rp 0 (belum dikerjakan)
```

**Day 2 - Start Maintenance:**
```
Teknisi Ahmad login
Masuk: Maintenance Schedule → Tab "Schedules"
Find: Laptop Asus Zephyrus DUO
Click: "Start Maintenance"

System:
  - Creates Maintenance Log
  - Changes equipment status → "Maintenance" 🔧
  - Status → ⚙️ In Progress
  
Teknisi input:
  - Start Date: 2026-02-04
  - Description: Membongkar laptop, cleaning keyboard
  
Biaya: Still Rp 0 (belum selesai)
```

**Day 3 - Complete Maintenance:**
```
Teknisi Ahmad kembali
Masuk: Maintenance Schedule → Tab "Logs"
Find: Laptop Asus (status: In Progress)
Click: "Complete Maintenance"

Input Form:
  - Completion Date: 2026-02-05
  - Total Biaya: Rp 150,000 ← INPUT DI SINI
  - Notes: Sudah dibersihkan, ganti thermal paste
  - Parts Replaced: Thermal paste
  - Photo: [Upload bukti]

System:
  - Changes status → ✓ Completed
  - Equipment status → "Baik" ✅
  - Updates next schedule (calculate next preventive)
  - Adds to Maintenance History
  - Updates Total Cost statistics
  
SEKARANG BIAYA TERCATAT: Rp 150,000
```

**View Progress:**
```
Dashboard Statistics NOW shows:
  - Total Biaya: Rp 150,000 (updated!)
  - Completed This Month: 1 (incremented)
  - In Progress: 0 (decreased)
```

---

## 📍 LOKASI FITUR

### **1. Maintenance Schedule (Main Hub)**
**Path:** `public/admin/maintenance_schedule.php`

**Tabs:**
- 📊 **Dashboard** - Statistics & Overview
- 📅 **Schedules** - List jadwal preventive
- 📝 **Logs** - List maintenance yang dikerjakan

**Actions:**
- ➕ Buat Jadwal Baru
- ▶️ Start Maintenance (from Schedules)
- ⏸️ Update Progress (from Logs)
- ✅ Complete Maintenance (from Logs)

### **2. Maintenance History (Read-Only)**
**Path:** `public/admin/maintenance_history.php`

**Shows:**
- All completed maintenance
- Total costs
- Maintenance types
- Technician names

---

## 🔢 DATABASE SCHEMA

### **Table: maintenance_schedules**
```sql
CREATE TABLE maintenance_schedules (
    id INT PRIMARY KEY,
    equipment_id INT,
    schedule_type ENUM('Harian', 'Mingguan', 'Bulanan', 'Tahunan'),
    last_maintenance_date DATE,
    next_maintenance_date DATE,
    status ENUM('Scheduled', 'In Progress', 'Completed', 'Overdue'),
    notes TEXT
);
```

### **Table: maintenance_logs**
```sql
CREATE TABLE maintenance_logs (
    id INT PRIMARY KEY,
    equipment_id INT,
    start_date DATE,
    completion_date DATE,
    maintenance_type ENUM('preventive', 'corrective', 'inspection'),
    cost DECIMAL(15,2), ← BIAYA DI SINI
    status ENUM('scheduled', 'in_progress', 'completed', 'cancelled'),
    proof_photo VARCHAR(255),
    technician_name VARCHAR(150),
    vendor_name VARCHAR(150),
    notes TEXT
);
```

### **Table: maintenance_history**
```sql
CREATE TABLE maintenance_history (
    id INT PRIMARY KEY,
    equipment_id INT,
    performed_date DATETIME,
    actions_taken TEXT,
    parts_replaced TEXT,
    cost DECIMAL(10,2), ← BIAYA DI SINI
    photo_path VARCHAR(255)
);
```

---

## 📱 MONITORING DASHBOARD

### **Real-time Statistics:**

```php
$stats = $maintenanceModel->getStats();

// Returns:
[
    'total_cost' => 2450000,           // Total semua biaya
    'total_schedules' => 15,            // Jadwal yang ada
    'in_progress' => 3,                 // Sedang dikerjakan
    'completed_this_month' => 8,        // Selesai bulan ini
    'overdue' => 2                      // Terlambat
]
```

### **Visual Display:**

```
┌──────────────┬──────────────┬──────────────┬──────────────┐
│ TOTAL BIAYA  │ IN PROGRESS  │ COMPLETED    │ OVERDUE      │
│ Rp 2,450,000 │      3       │      8       │      2       │
│ 📊 All Time  │   ⚙️ Active  │   ✓ Done     │   ⚠️ Late    │
└──────────────┴──────────────┴──────────────┴──────────────┘
```

---

## ✅ QUICK CHECKLIST

**Untuk track biaya maintenance:**
- [ ] Masuk ke `maintenance_schedule.php`
- [ ] Lihat card "Total Biaya" di dashboard
- [ ] Click tab "Logs" untuk detail per-maintenance
- [ ] Saat complete, WAJIB input biaya di form

**Untuk track progress:**
- [ ] Check tab "Logs" di maintenance_schedule.php
- [ ] Filter by status (In Progress)
- [ ] Lihat berapa equipment sedang maintenance
- [ ] Check equipment status di equipment page (🔧 icon)

**Untuk review history:**
- [ ] Masuk ke `maintenance_history.php`
- [ ] Lihat all completed maintenance
- [ ] Sort by date/cost
- [ ] Export for reporting (optional)

---

## 🎓 SUMMARY

### **Biaya dicatat di:**
1. Form "Complete Maintenance" (field: Total Biaya)
2. Tersimpan di database: `maintenance_logs.cost`
3. Teragregasi di Statistics card

### **Progress monitored via:**
1. Status field: Scheduled → In Progress → Completed
2. Dashboard statistics (real-time count)
3. Equipment status indicator (🔧 icon saat maintenance)
4. Tab "Logs" dengan filter status

### **Key Pages:**
- **Input/Track:** `maintenance_schedule.php`
- **View History:** `maintenance_history.php`
- **Check Equipment:** `equipment.php` atau `equipment_condition.php`

---

**File ini dibuat untuk dokumentasi SarprasONE Maintenance System**  
**Last Updated:** 2026-02-04
