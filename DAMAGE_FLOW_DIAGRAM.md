# 🔄 Diagram Flow Business Logic Kerusakan

## 1️⃣ Main Flow: Damage Management

```mermaid
flowchart TD
    A[👤 User Meminjam Equipment] --> B[📦 Equipment Status: ACTIVE]
    B --> C[⏰ Waktu Pengembalian Tiba]
    C --> D{👮 Operator/Admin Inspeksi}
    
    D -->|✅ Kondisi Baik| E[📝 Record Return: BAIK]
    D -->|⚠️ Rusak Ringan| F[📝 Record Return: RUSAK_RINGAN]
    D -->|❌ Rusak Berat| G[📝 Record Return: RUSAK_BERAT]
    D -->|🔍 Hilang| H[📝 Record Return: HILANG]
    
    E --> I[✅ Update Borrowing: RETURNED]
    F --> J[📸 Upload Foto + Deskripsi]
    G --> K[📸 Upload Foto + Deskripsi]
    H --> L[📸 Upload Foto + Deskripsi]
    
    J --> M[💾 Save to condition_history]
    K --> M
    L --> M
    
    M --> N[🔄 Update Equipment current_condition]
    N --> O[📊 Update Analytics Views]
    I --> O
    
    O --> P[✅ Process Complete]
    
    style E fill:#90EE90
    style F fill:#FFD700
    style G fill:#FF6B6B
    style H fill:#9370DB
    style P fill:#87CEEB
```

---

## 2️⃣ Detailed: Return Recording Process

```mermaid
sequenceDiagram
    participant U as 👤 User/Borrower
    participant O as 👮 Operator/Admin
    participant S as 💻 System
    participant DB as 🗄️ Database
    
    U->>O: Mengembalikan Equipment
    O->>O: Inspeksi Fisik Equipment
    
    alt Kondisi Baik
        O->>S: Submit Return (condition: baik)
        S->>DB: INSERT returns (baik)
        S->>DB: UPDATE borrowings (returned)
        DB-->>S: Success
        S-->>O: ✅ Pengembalian Berhasil
    else Kondisi Rusak
        O->>S: Submit Return (condition: rusak)
        O->>S: Upload Foto Kerusakan
        O->>S: Isi Deskripsi Kerusakan
        S->>DB: INSERT returns (rusak)
        S->>DB: INSERT condition_history
        S->>DB: UPDATE equipment.current_condition
        S->>DB: UPDATE borrowings (returned)
        DB-->>S: Success
        S->>S: Log Activity (RECORD_RETURN)
        S-->>O: ✅ Kerusakan Tercatat
    end
    
    S->>S: Refresh Analytics
    S->>O: Show Updated Dashboard
```

---

## 3️⃣ Condition State Machine

```mermaid
stateDiagram-v2
    [*] --> Baik: Equipment Baru
    
    Baik --> RusakRingan: Kerusakan Minor
    Baik --> RusakBerat: Kerusakan Parah
    Baik --> Hilang: Equipment Hilang
    Baik --> Maintenance: Scheduled Maintenance
    
    RusakRingan --> Baik: Diperbaiki
    RusakRingan --> RusakBerat: Kerusakan Bertambah
    RusakRingan --> Maintenance: Masuk Perbaikan
    
    RusakBerat --> Maintenance: Masuk Perbaikan
    RusakBerat --> [*]: Dihapus/Afkir
    
    Maintenance --> Baik: Selesai Diperbaiki
    Maintenance --> RusakBerat: Tidak Bisa Diperbaiki
    
    Hilang --> [*]: Tidak Ditemukan
    
    note right of Baik
        ✅ Available for Borrowing
    end note
    
    note right of RusakRingan
        ⚠️ Admin Decision
    end note
    
    note right of RusakBerat
        ❌ Not Available
    end note
    
    note right of Hilang
        ❌ Stock Reduced
    end note
    
    note right of Maintenance
        🔧 Temporarily Unavailable
    end note
```

---

## 4️⃣ Database Relationship: Damage Tables

```mermaid
erDiagram
    EQUIPMENT ||--o{ BORROWINGS : "has many"
    EQUIPMENT ||--o{ CONDITION_HISTORY : "tracks"
    USERS ||--o{ BORROWINGS : "creates"
    BORROWINGS ||--o| RETURNS : "has one"
    RETURNS ||--o{ CONDITION_HISTORY : "records"
    USERS ||--o{ RETURNS : "inspects"
    
    EQUIPMENT {
        int id PK
        varchar code UK
        varchar name
        int category_id FK
        enum current_condition
        int stock
        datetime created_at
    }
    
    BORROWINGS {
        int id PK
        int user_id FK
        int equipment_id FK
        int quantity
        date borrow_date
        date estimated_return
        enum status
        datetime created_at
    }
    
    RETURNS {
        int id PK
        int borrowing_id FK UK
        date return_date
        int returned_quantity
        enum condition_on_return
        text damage_description
        varchar damage_photo
        varchar damage_category
        int inspected_by FK
        datetime created_at
    }
    
    CONDITION_HISTORY {
        int id PK
        int equipment_id FK
        int return_id FK
        enum previous_condition
        enum new_condition
        text description
        varchar photo
        int recorded_by FK
        datetime recorded_at
    }
    
    USERS {
        int id PK
        varchar username UK
        varchar full_name
        enum role
        datetime created_at
    }
```

---

## 5️⃣ Decision Tree: Damage Categorization

```mermaid
flowchart TD
    A[Equipment Dikembalikan] --> B{Apakah Equipment Masih Ada?}
    
    B -->|Ya| C{Apakah Berfungsi Normal?}
    B -->|Tidak| D[🔍 Status: HILANG]
    
    C -->|Ya| E{Ada Kerusakan Fisik?}
    C -->|Tidak| F[❌ Status: RUSAK_BERAT]
    
    E -->|Tidak| G[✅ Status: BAIK]
    E -->|Ya, Minor| H{Masih Bisa Digunakan?}
    E -->|Ya, Parah| F
    
    H -->|Ya| I[⚠️ Status: RUSAK_RINGAN]
    H -->|Tidak| F
    
    G --> J[✅ Equipment Available]
    I --> K{Admin Approval}
    F --> L[❌ Equipment Not Available]
    D --> L
    
    K -->|Approved| J
    K -->|Rejected| L
    
    style G fill:#90EE90
    style I fill:#FFD700
    style F fill:#FF6B6B
    style D fill:#9370DB
```

---

## 6️⃣ Analytics Pipeline

```mermaid
flowchart LR
    A[📊 Raw Data: returns table] --> B[🔄 Processing]
    
    B --> C[📈 v_equipment_damage_stats]
    B --> D[📊 v_damage_trend_monthly]
    B --> E[📉 v_category_damage_stats]
    
    C --> F[Dashboard: Equipment Stats]
    D --> G[Dashboard: Trend Chart]
    E --> H[Dashboard: Category Report]
    
    F --> I[📱 Admin Dashboard]
    G --> I
    H --> I
    
    I --> J{Export Options}
    J -->|PDF| K[📄 PDF Report]
    J -->|Excel| L[📊 Excel Export]
    J -->|API| M[🔌 JSON API]
    
    style A fill:#87CEEB
    style I fill:#90EE90
```

---

## 7️⃣ Permission Matrix

```mermaid
flowchart TD
    subgraph Admin
        A1[✅ View All Damage Reports]
        A2[✅ Record Damage]
        A3[✅ Export Reports]
        A4[✅ View Analytics]
        A5[✅ Manage Damage Photos]
    end
    
    subgraph Operator
        O1[✅ View Assigned Damage Reports]
        O2[✅ Record Damage]
        O3[❌ Export Reports]
        O4[✅ View Analytics Limited]
        O5[✅ Upload Damage Photos]
    end
    
    subgraph Teacher/User
        T1[⚠️ View Own Reports Only]
        T2[❌ Record Damage]
        T3[❌ Export Reports]
        T4[❌ View Analytics]
        T5[❌ Upload Photos]
    end
    
    subgraph Student
        S1[❌ View Damage Reports]
        S2[❌ Record Damage]
        S3[❌ Export Reports]
        S4[❌ View Analytics]
        S5[❌ Upload Photos]
    end
    
    style Admin fill:#90EE90
    style Operator fill:#FFD700
    style Teacher/User fill:#87CEEB
    style Student fill:#FFB6C1
```

---

## 8️⃣ Photo Upload Flow

```mermaid
flowchart TD
    A[👮 Operator Upload Foto] --> B{Validasi File}
    
    B -->|❌ Invalid Type| C[Error: Format tidak didukung]
    B -->|❌ Too Large| D[Error: File terlalu besar]
    B -->|✅ Valid| E[Process Upload]
    
    E --> F{Upload Method}
    
    F -->|Local| G[Save to /uploads/damage_photos/]
    F -->|Cloud| H[Upload to Cloudinary]
    
    G --> I[Generate Unique Filename]
    H --> J[Get Cloudinary URL]
    
    I --> K[Save Path to Database]
    J --> K
    
    K --> L[✅ Photo Saved]
    L --> M[Update returns.damage_photo]
    
    M --> N[🖼️ Display in UI]
    
    style C fill:#FF6B6B
    style D fill:#FF6B6B
    style L fill:#90EE90
```

---

## 9️⃣ Integration Map

```mermaid
mindmap
  root((Damage<br/>Management))
    Borrowing System
      Update Status
      Return Date Tracking
      Stock Calculation
    Equipment System
      Condition Update
      Availability Check
      Maintenance Schedule
    Analytics System
      Damage Statistics
      Trend Analysis
      Category Reports
    Notification System
      Email Alerts
      Telegram Notif
      Dashboard Badge
    Audit System
      Activity Log
      Condition History
      User Tracking
    Complaint System
      Cross-reference
      Auto-create
      Status Sync
    Maintenance System
      Auto-create Job
      Priority Queue
      Cost Estimation
    Reporting System
      PDF Export
      Excel Export
      Custom Reports
```

---

## 🔟 Timeline: Damage Lifecycle

```mermaid
gantt
    title Equipment Damage Lifecycle
    dateFormat  YYYY-MM-DD
    section Penggunaan Normal
    Equipment Available           :a1, 2024-01-01, 30d
    Equipment Borrowed            :a2, 2024-01-15, 15d
    
    section Kerusakan
    Equipment Damaged             :crit, a3, 2024-01-30, 1d
    Damage Reported               :crit, a4, 2024-01-30, 1d
    
    section Inspeksi
    Operator Inspection           :a5, 2024-01-30, 1d
    Photo Documentation           :a6, 2024-01-30, 1d
    
    section Perbaikan
    Waiting for Maintenance       :a7, 2024-01-31, 7d
    Under Repair                  :active, a8, 2024-02-07, 10d
    Quality Check                 :a9, 2024-02-17, 1d
    
    section Selesai
    Equipment Available Again     :milestone, a10, 2024-02-18, 0d
```

---

## Summary

Dokumentasi visual ini mencakup:

1. ✅ **Main Flow** - Alur utama damage management
2. ✅ **Sequence Diagram** - Proses return recording detail
3. ✅ **State Machine** - Status equipment lifecycle
4. ✅ **ERD** - Relasi database tables
5. ✅ **Decision Tree** - Logika kategorisasi kerusakan
6. ✅ **Analytics Pipeline** - Flow data analytics
7. ✅ **Permission Matrix** - RBAC untuk setiap role
8. ✅ **Photo Upload** - Alur upload dokumentasi
9. ✅ **Integration Map** - Integrasi dengan sistem lain
10. ✅ **Timeline** - Lifecycle equipment damage

**Note:** Diagram ini dibuat menggunakan Mermaid syntax dan bisa di-render di:
- GitHub README
- GitLab Wiki
- VS Code dengan Mermaid Preview extension
- Online: https://mermaid.live/

---

**Last Updated:** 2026-02-04
**Version:** 1.0
