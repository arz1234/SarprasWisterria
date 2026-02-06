# 🔄 ALUR SISTEM SARPRASONE
**School Infrastructure Management System - Workflow Documentation**

---

## 📋 DAFTAR ISI
1. [Alur Umum Sistem](#alur-umum-sistem)
2. [Alur Berdasarkan Role](#alur-berdasarkan-role)
3. [Alur Peminjaman (TIER 1)](#alur-peminjaman-tier-1)
4. [Alur Pengembalian (TIER 1)](#alur-pengembalian-tier-1)
5. [Alur Pengaduan (TIER 1)](#alur-pengaduan-tier-1)
6. [Alur Pre-Borrow Inspection (TIER 2)](#alur-pre-borrow-inspection-tier-2)
7. [Alur Preventive Maintenance (TIER 2)](#alur-preventive-maintenance-tier-2)
8. [Alur Data Flow](#alur-data-flow)

---

## 🎯 ALUR UMUM SISTEM

```
┌─────────────────────────────────────────────────────────────┐
│                    SARPRASONE SYSTEM                         │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
                    ┌──────────────────┐
                    │  Landing Page    │
                    │  (index.php)     │
                    └──────────────────┘
                              │
                    ┌─────────┴─────────┐
                    │                   │
                    ▼                   ▼
            ┌──────────────┐    ┌──────────────┐
            │    Login     │    │   Register   │
            │ (login.php)  │    │(register.php)│
            └──────────────┘    └──────────────┘
                    │                   │
                    └─────────┬─────────┘
                              ▼
                    ┌──────────────────┐
                    │  Authentication  │
                    │   & Role Check   │
                    └──────────────────┘
                              │
            ┌─────────────────┼─────────────────┐
            │                 │                 │
            ▼                 ▼                 ▼
    ┌──────────────┐  ┌──────────────┐  ┌──────────────┐
    │    ADMIN     │  │   OPERATOR   │  │     USER     │
    │  Dashboard   │  │  Dashboard   │  │  Dashboard   │
    └──────────────┘  └──────────────┘  └──────────────┘
```

---

## 👥 ALUR BERDASARKAN ROLE

### 1️⃣ **ADMIN** (Full Access)

```
┌─────────────────────────────────────────────────────────────┐
│                      ADMIN WORKFLOW                          │
└─────────────────────────────────────────────────────────────┘

Login → Admin Dashboard
   │
   ├─→ [Manajemen User]
   │   ├─ Create User (Admin/Operator/User)
   │   ├─ Edit User
   │   ├─ Delete User
   │   └─ View User Statistics
   │
   ├─→ [Manajemen Kategori]
   │   ├─ Create Category
   │   ├─ Edit Category
   │   ├─ Delete Category
   │   └─ View Categories
   │
   ├─→ [Manajemen Equipment]
   │   ├─ Create Equipment (Code, Name, Stock, Location, Image)
   │   ├─ Edit Equipment
   │   ├─ Delete Equipment
   │   ├─ View Equipment List
   │   └─ Track Equipment Condition
   │
   ├─→ [Approval Peminjaman]
   │   ├─ View Pending Requests
   │   ├─ Approve Request → Stock Update
   │   ├─ Reject Request (with reason)
   │   └─ View Active Borrowings
   │
   ├─→ [Manajemen Pengembalian]
   │   ├─ Process Return
   │   ├─ Inspect Condition (Baik/Rusak/Hilang)
   │   ├─ Record Damage (Photo, Description, Category)
   │   ├─ Update Equipment Condition
   │   └─ Restore Stock
   │
   ├─→ [Manajemen Pengaduan]
   │   ├─ View All Complaints
   │   ├─ Update Status (Pending→In Progress→Completed)
   │   ├─ Add Follow-up Notes
   │   └─ Set Priority
   │
   ├─→ [Pre-Borrow Inspection] (TIER 2)
   │   ├─ Create Inspection Record
   │   ├─ Add Checklist Items
   │   ├─ Upload Photos
   │   └─ Link to Borrowing
   │
   ├─→ [Preventive Maintenance] (TIER 2)
   │   ├─ Create Maintenance Schedule
   │   ├─ Assign Personnel
   │   ├─ Track Overdue Maintenance
   │   ├─ Record Maintenance History
   │   └─ Track Costs
   │
   ├─→ [Analytics & Reports] (TIER 2)
   │   ├─ View Damage Trends (Charts)
   │   ├─ Asset Lifecycle Analysis
   │   ├─ User Statistics
   │   ├─ Borrowing Reports
   │   ├─ Complaint Reports
   │   └─ Export Data
   │
   ├─→ [Audit Trail] (TIER 2)
   │   ├─ View All Activities
   │   ├─ Filter by User/Action/Date
   │   ├─ Track Changes (Before/After)
   │   └─ Export Audit Logs
   │
   └─→ [Landing Page Settings]
       └─ Customize Landing Page Content
```

---

### 2️⃣ **OPERATOR** (Operational Access)

```
┌─────────────────────────────────────────────────────────────┐
│                    OPERATOR WORKFLOW                         │
└─────────────────────────────────────────────────────────────┘

Login → Operator Dashboard
   │
   ├─→ [Manajemen Equipment]
   │   ├─ View Equipment List
   │   ├─ Update Equipment Info
   │   └─ Track Stock
   │
   ├─→ [Approval Peminjaman]
   │   ├─ View Pending Requests
   │   ├─ Approve Request
   │   ├─ Reject Request
   │   └─ View Active Borrowings
   │
   ├─→ [Manajemen Pengembalian]
   │   ├─ Process Return
   │   ├─ Inspect Condition
   │   ├─ Record Damage
   │   └─ Update Stock
   │
   ├─→ [Manajemen Pengaduan]
   │   ├─ View Complaints
   │   ├─ Update Status
   │   └─ Add Notes
   │
   ├─→ [Pre-Borrow Inspection] (TIER 2)
   │   ├─ Conduct Inspection
   │   ├─ Fill Checklist
   │   └─ Upload Photos
   │
   └─→ [Reports]
       ├─ Borrowing Reports
       └─ Equipment Reports
```

---

### 3️⃣ **USER** (Peminjam)

```
┌─────────────────────────────────────────────────────────────┐
│                      USER WORKFLOW                           │
└─────────────────────────────────────────────────────────────┘

Login/Register → User Dashboard
   │
   ├─→ [Browse Equipment]
   │   ├─ View Available Equipment
   │   ├─ Filter by Category
   │   ├─ Search Equipment (TIER 2)
   │   ├─ View Equipment Details
   │   └─ Check Available Stock
   │
   ├─→ [Ajukan Peminjaman]
   │   ├─ Select Equipment
   │   ├─ Choose Quantity
   │   ├─ Set Borrow Date
   │   ├─ Set Return Date
   │   ├─ Input Purpose
   │   └─ Submit Request
   │
   ├─→ [Riwayat Peminjaman]
   │   ├─ View Personal History
   │   ├─ Track Status (Pending/Approved/Rejected/Active/Returned)
   │   ├─ View Approval/Rejection Reason
   │   └─ Filter by Status
   │
   ├─→ [Ajukan Pengaduan]
   │   ├─ Create Complaint
   │   ├─ Upload Photo
   │   ├─ Set Location & Equipment Type
   │   └─ Track Complaint Status
   │
   └─→ [Profile Management]
       ├─ Update Profile Photo
       ├─ Update Email
       ├─ Change Password
       └─ View Activity
```

---

## 📦 ALUR PEMINJAMAN (TIER 1)

### **Flow Diagram Lengkap**

```
┌─────────────────────────────────────────────────────────────────┐
│                    BORROWING WORKFLOW                            │
└─────────────────────────────────────────────────────────────────┘

[USER] Browse Equipment
   │
   ├─ Filter by Category
   ├─ Search by Name/Code (TIER 2)
   └─ View Available Stock
   │
   ▼
Select Equipment
   │
   ├─ Check Stock Availability
   ├─ View Equipment Details
   └─ View Equipment Condition
   │
   ▼
Fill Borrowing Form
   │
   ├─ Equipment: [Selected]
   ├─ Quantity: [1-Stock]
   ├─ Borrow Date: [Date Picker]
   ├─ Estimated Return Date: [Date Picker]
   └─ Purpose: [Text Area]
   │
   ▼
Submit Request
   │
   ├─ Validation:
   │  ├─ Stock Available? ✓
   │  ├─ Date Valid? ✓
   │  └─ No Double Booking? ✓
   │
   ▼
[SYSTEM] Create Borrowing Record
   │
   ├─ Status: "Pending"
   ├─ Log Activity
   └─ Notify Admin/Operator
   │
   ▼
┌──────────────────────────────────────┐
│  WAITING FOR APPROVAL                │
│  Status: PENDING                     │
└──────────────────────────────────────┘
   │
   ├─────────────┬─────────────┐
   │             │             │
   ▼             ▼             ▼
[APPROVED]   [REJECTED]   [PENDING]
   │             │             │
   │             ▼             │
   │      Send Rejection      │
   │      Reason to User      │
   │      Status: REJECTED    │
   │                          │
   ▼                          │
[ADMIN/OPERATOR] Review Request
   │
   ├─ View User Details
   ├─ View Equipment Details
   ├─ Check Stock Availability
   └─ Check Date Conflicts
   │
   ▼
Decision: APPROVE
   │
   ├─ Add Approval Notes (Optional)
   ├─ Record Approver ID
   └─ Record Approval Timestamp
   │
   ▼
[SYSTEM] Update Status
   │
   ├─ Status: "Approved" → "Active"
   ├─ Update Stock (Reduce)
   ├─ Log Activity
   └─ Notify User
   │
   ▼
┌──────────────────────────────────────┐
│  PRE-BORROW INSPECTION (TIER 2)      │
│  Optional but Recommended            │
└──────────────────────────────────────┘
   │
   ├─ Inspect Equipment Condition
   ├─ Fill Checklist
   ├─ Take Photos
   └─ Record Initial Condition
   │
   ▼
Equipment Handover
   │
   └─ Status: "Active"
   │
   ▼
[USER] Using Equipment
   │
   └─ Status remains "Active"
   │
   ▼
Return Process (See Return Flow)
```

---

## 🔄 ALUR PENGEMBALIAN (TIER 1)

```
┌─────────────────────────────────────────────────────────────────┐
│                     RETURN WORKFLOW                              │
└─────────────────────────────────────────────────────────────────┘

[USER] Brings Equipment Back
   │
   ▼
[ADMIN/OPERATOR] Process Return
   │
   ├─ Select Active Borrowing
   ├─ Verify Equipment
   └─ Set Return Date
   │
   ▼
INSPECTION PROCESS
   │
   ├─ Compare with Pre-Inspection (TIER 2)
   ├─ Check Physical Condition
   └─ Count Quantity
   │
   ▼
Record Condition
   │
   ├─────────┬─────────┬─────────┬─────────┐
   │         │         │         │         │
   ▼         ▼         ▼         ▼         ▼
[BAIK]  [RUSAK    [RUSAK   [HILANG] [MAINTENANCE]
         RINGAN]   BERAT]
   │         │         │         │         │
   │         ├─────────┴─────────┴─────────┤
   │         │                             │
   │         ▼                             │
   │    DAMAGE REPORTING                   │
   │         │                             │
   │         ├─ Description                │
   │         ├─ Upload Photo               │
   │         ├─ Damage Category            │
   │         └─ Estimated Repair Cost      │
   │         │                             │
   └─────────┴─────────────────────────────┘
                      │
                      ▼
        [SYSTEM] Update Records
                      │
                      ├─ Update Borrowing Status: "Returned"
                      ├─ Set Actual Return Date
                      ├─ Update Equipment Condition
                      ├─ Create Condition History Record
                      ├─ Restore Stock (if Baik/Rusak Ringan)
                      ├─ Reduce Stock (if Hilang)
                      └─ Log Activity
                      │
                      ▼
        ┌─────────────────────────────┐
        │  If Condition = RUSAK/HILANG │
        └─────────────────────────────┘
                      │
                      ├─ Trigger Maintenance Schedule (TIER 2)
                      ├─ Update Equipment Status
                      └─ Notify Admin
                      │
                      ▼
              Return Complete
                      │
                      └─ User can borrow again
```

---

## 📢 ALUR PENGADUAN (TIER 1)

```
┌─────────────────────────────────────────────────────────────────┐
│                   COMPLAINT WORKFLOW                             │
└─────────────────────────────────────────────────────────────────┘

[USER] Submit Complaint
   │
   ├─ Title: [Text]
   ├─ Description: [Text Area]
   ├─ Location: [Text]
   ├─ Equipment Type: [Text]
   ├─ Category: [Dropdown]
   ├─ Priority: [Low/Medium/High]
   └─ Photo: [Upload - Optional]
   │
   ▼
[SYSTEM] Create Complaint Record
   │
   ├─ Status: "Pending"
   ├─ Assign Complaint ID
   ├─ Record Timestamp
   ├─ Link to User
   └─ Log Activity
   │
   ▼
┌──────────────────────────────────────┐
│  COMPLAINT STATUS: PENDING           │
└──────────────────────────────────────┘
   │
   ▼
[ADMIN/OPERATOR] Review Complaint
   │
   ├─ View Complaint Details
   ├─ View User Information
   ├─ View Photo (if any)
   └─ Assess Priority
   │
   ▼
Update Status: "In Progress"
   │
   ├─ Add Follow-up Note
   ├─ Assign to Personnel (Optional)
   └─ Notify User
   │
   ▼
Work on Resolution
   │
   ├─ Add Progress Notes
   ├─ Update Status as needed
   └─ Document Actions Taken
   │
   ▼
Update Status: "Completed"
   │
   ├─ Add Final Note
   ├─ Document Resolution
   └─ Notify User
   │
   ▼
[USER] View Resolution
   │
   ├─ Read Notes
   ├─ View Status History
   └─ Can provide feedback
   │
   ▼
[ADMIN] Close Complaint
   │
   └─ Status: "Closed"
```

---

## 🔍 ALUR PRE-BORROW INSPECTION (TIER 2)

```
┌─────────────────────────────────────────────────────────────────┐
│              PRE-BORROW INSPECTION WORKFLOW                      │
└─────────────────────────────────────────────────────────────────┘

Borrowing Request APPROVED
   │
   ▼
[ADMIN/OPERATOR] Create Inspection
   │
   ├─ Link to Borrowing ID
   ├─ Link to Equipment ID
   └─ Assign Inspector
   │
   ▼
PHYSICAL INSPECTION
   │
   ├─ Overall Condition Assessment
   │  ├─ Baik
   │  ├─ Rusak Ringan
   │  └─ Rusak Berat
   │
   ├─ CHECKLIST ITEMS
   │  ├─ Item 1: [✓] Condition: [Good]
   │  ├─ Item 2: [✓] Condition: [Good]
   │  ├─ Item 3: [✗] Condition: [Scratched]
   │  └─ Item N: [✓] Condition: [Good]
   │
   ├─ PHOTO DOCUMENTATION
   │  ├─ Upload Photo 1
   │  ├─ Upload Photo 2
   │  └─ Upload Photo N
   │
   └─ NOTES
      └─ Additional observations
   │
   ▼
[SYSTEM] Save Inspection Record
   │
   ├─ Create inspection_record
   ├─ Save checklist_items
   ├─ Store photos
   ├─ Link to borrowing
   └─ Log activity
   │
   ▼
Equipment Handover to User
   │
   └─ User acknowledges condition
   │
   ▼
┌──────────────────────────────────────┐
│  BENEFIT: Dispute Prevention         │
│  - Clear initial condition           │
│  - Photo evidence                    │
│  - Checklist proof                   │
└──────────────────────────────────────┘
   │
   ▼
When Returned: Compare with Inspection
   │
   ├─ Same condition? → OK
   └─ Different? → User responsible for damage
```

---

## 🔧 ALUR PREVENTIVE MAINTENANCE (TIER 2)

```
┌─────────────────────────────────────────────────────────────────┐
│            PREVENTIVE MAINTENANCE WORKFLOW                       │
└─────────────────────────────────────────────────────────────────┘

[ADMIN] Create Maintenance Schedule
   │
   ├─ Select Equipment
   ├─ Schedule Type:
   │  ├─ Harian (Daily)
   │  ├─ Mingguan (Weekly)
   │  ├─ Bulanan (Monthly)
   │  └─ Tahunan (Yearly)
   ├─ Next Maintenance Date
   ├─ Assign Personnel
   └─ Add Notes
   │
   ▼
[SYSTEM] Create Schedule Record
   │
   ├─ Status: "Scheduled"
   ├─ Calculate Next Date
   └─ Log Activity
   │
   ▼
┌──────────────────────────────────────┐
│  AUTOMATIC MONITORING                │
└──────────────────────────────────────┘
   │
   ├─ Daily Check: Is maintenance due?
   │
   ├─ If Date Passed:
   │  └─ Status: "Scheduled" → "Overdue"
   │
   └─ Send Reminder Notification
   │
   ▼
[ADMIN/OPERATOR] Perform Maintenance
   │
   ├─ Update Status: "In Progress"
   ├─ Equipment Status: "Maintenance"
   └─ Equipment becomes UNBORROWABLE
   │
   ▼
MAINTENANCE PROCESS
   │
   ├─ Perform Actions
   ├─ Replace Parts (if needed)
   ├─ Clean Equipment
   ├─ Test Functionality
   └─ Document Work
   │
   ▼
Record Maintenance History
   │
   ├─ Link to Schedule
   ├─ Performed By: [User ID]
   ├─ Performed Date: [Timestamp]
   ├─ Actions Taken: [Text]
   ├─ Parts Replaced: [Text]
   ├─ Cost: [Decimal]
   ├─ Upload Photos
   └─ Next Schedule Date
   │
   ▼
[SYSTEM] Update Records
   │
   ├─ Schedule Status: "Completed"
   ├─ Equipment Status: "Baik"
   ├─ Equipment becomes BORROWABLE again
   ├─ Calculate Next Maintenance Date
   ├─ Create New Schedule (Auto)
   └─ Log Activity
   │
   ▼
┌──────────────────────────────────────┐
│  ANALYTICS TRACKING                  │
└──────────────────────────────────────┘
   │
   ├─ Maintenance Cost Trend
   ├─ Frequency Analysis
   ├─ Equipment Lifecycle
   └─ ROI Calculation
```

---

## 📊 ALUR DATA FLOW

### **Database Flow**

```
┌─────────────────────────────────────────────────────────────────┐
│                      DATA FLOW DIAGRAM                           │
└─────────────────────────────────────────────────────────────────┘

[USER INPUT]
     │
     ├─→ Login Form → [users] table
     │                    │
     │                    ├─→ Session Created
     │                    └─→ [activity_logs] table
     │
     ├─→ Equipment Browse → [equipment] table
     │                         │
     │                         ├─→ JOIN [categories]
     │                         └─→ VIEW [v_available_equipment]
     │
     ├─→ Borrowing Request → [borrowings] table
     │                          │
     │                          ├─→ Validation
     │                          ├─→ Stock Check
     │                          └─→ [activity_logs]
     │
     ├─→ Approval → UPDATE [borrowings]
     │                 │
     │                 ├─→ UPDATE [equipment] (stock)
     │                 ├─→ [pre_borrow_inspections] (TIER 2)
     │                 └─→ [activity_logs]
     │
     ├─→ Return → [returns] table
     │               │
     │               ├─→ UPDATE [borrowings]
     │               ├─→ UPDATE [equipment]
     │               ├─→ [condition_history]
     │               └─→ [activity_logs]
     │
     ├─→ Complaint → [complaints] table
     │                  │
     │                  ├─→ [complaint_notes]
     │                  └─→ [activity_logs]
     │
     ├─→ Maintenance Schedule → [maintenance_schedules]
     │                             │
     │                             ├─→ [maintenance_history]
     │                             ├─→ UPDATE [equipment]
     │                             └─→ [activity_logs]
     │
     └─→ All Actions → [activity_logs] (TIER 2 Enhanced)
                          │
                          ├─→ User tracking
                          ├─→ IP logging
                          ├─→ Request/Response data
                          └─→ Before/After values

[ANALYTICS VIEWS]
     │
     ├─→ v_damage_trend_monthly
     ├─→ v_category_damage_stats
     ├─→ v_borrowing_trend_monthly
     ├─→ v_top_borrowed_equipment
     └─→ v_maintenance_cost_trend
```

---

## 🔐 ALUR SECURITY & AUTHENTICATION

```
┌─────────────────────────────────────────────────────────────────┐
│                   SECURITY FLOW                                  │
└─────────────────────────────────────────────────────────────────┘

User Access Attempt
     │
     ▼
Check Session
     │
     ├─→ Session Exists?
     │   ├─ YES → Verify Session Data
     │   │         │
     │   │         ├─→ Valid? → Allow Access
     │   │         └─→ Invalid? → Redirect to Login
     │   │
     │   └─ NO → Redirect to Login
     │
     ▼
Login Page
     │
     ├─ Input: Username + Password
     │
     ▼
Validation
     │
     ├─→ Check [users] table
     ├─→ Verify password (bcrypt)
     ├─→ Check is_active status
     │
     ▼
Authentication Result
     │
     ├─────────┬─────────┐
     │         │         │
     ▼         ▼         ▼
  SUCCESS   FAILED   INACTIVE
     │         │         │
     │         ├─────────┤
     │         │         │
     │         ▼         │
     │    Log Failed     │
     │    Attempt        │
     │         │         │
     │         └─────────┘
     │              │
     ▼              ▼
Create Session   Show Error
     │
     ├─ Store user_id
     ├─ Store role
     ├─ Store username
     └─ Log login activity
     │
     ▼
Role-Based Redirect
     │
     ├─→ Admin → admin/dashboard.php
     ├─→ Operator → operator/dashboard.php
     └─→ User → user/dashboard.php
     │
     ▼
Page Access Check
     │
     ├─→ requireAdmin()
     ├─→ requireOperator()
     └─→ requireUser()
     │
     ├─ Authorized? → Allow
     └─ Not Authorized? → Redirect
```

---

## 📱 ALUR USER INTERFACE

```
┌─────────────────────────────────────────────────────────────────┐
│                      UI NAVIGATION FLOW                          │
└─────────────────────────────────────────────────────────────────┘

Landing Page (index.php)
     │
     ├─→ [Login Button] → login.php
     ├─→ [Register Button] → register.php
     └─→ [Browse Features] → View only
     │
     ▼
After Login → Role-Based Dashboard
     │
     ├─→ [ADMIN]
     │   │
     │   ├─ Sidebar Menu:
     │   │  ├─ Dashboard
     │   │  ├─ Users
     │   │  ├─ Categories
     │   │  ├─ Equipment
     │   │  ├─ Borrowings
     │   │  ├─ Returns
     │   │  ├─ Complaints
     │   │  ├─ Pre-Inspection (TIER 2)
     │   │  ├─ Maintenance (TIER 2)
     │   │  ├─ Analytics (TIER 2)
     │   │  ├─ Reports
     │   │  ├─ Audit Trail (TIER 2)
     │   │  ├─ Landing Settings
     │   │  └─ Profile
     │   │
     │   └─ Each page has:
     │      ├─ Header with search
     │      ├─ Main content area
     │      ├─ Action buttons
     │      └─ Data tables/forms
     │
     ├─→ [OPERATOR]
     │   │
     │   └─ Sidebar Menu:
     │      ├─ Dashboard
     │      ├─ Equipment
     │      ├─ Borrowings
     │      ├─ Returns
     │      ├─ Complaints
     │      ├─ Pre-Inspection (TIER 2)
     │      ├─ Reports
     │      └─ Profile
     │
     └─→ [USER]
         │
         └─ Sidebar Menu:
            ├─ Dashboard
            ├─ Browse Equipment
            ├─ My Borrowings
            ├─ My Complaints
            └─ Profile
```

---

## 🎯 RINGKASAN ALUR UTAMA

### **1. Alur Peminjaman Sederhana**
```
User Browse → Select → Request → Admin Approve → Handover → Use → Return
```

### **2. Alur Peminjaman dengan TIER 2**
```
User Browse → Select → Request → Admin Approve → Pre-Inspection → 
Handover → Use → Return → Compare Inspection → Update Records
```

### **3. Alur Maintenance**
```
Create Schedule → Monitor → Due Date → Perform → Record → 
Update Equipment → Calculate Next → Repeat
```

### **4. Alur Pengaduan**
```
User Submit → Admin Review → In Progress → Resolved → Closed
```

### **5. Alur Data Analytics**
```
User Actions → Database Records → Analytics Views → 
Chart.js Visualization → Admin Dashboard
```

---

## 📋 CHECKLIST IMPLEMENTASI

### ✅ TIER 1 Flows
- ✅ Login/Logout Flow
- ✅ User Registration Flow
- ✅ Equipment Management Flow
- ✅ Borrowing Request Flow
- ✅ Approval Flow
- ✅ Return & Inspection Flow
- ✅ Complaint Flow
- ✅ Reporting Flow

### ✅ TIER 2 Flows
- ✅ Pre-Borrow Inspection Flow
- ✅ Preventive Maintenance Flow
- ✅ Advanced Search Flow
- ✅ Analytics & Visualization Flow
- ✅ Enhanced Audit Trail Flow

---

## 🔄 INTEGRATION POINTS

```
┌─────────────────────────────────────────────────────────────────┐
│                    SYSTEM INTEGRATION                            │
└─────────────────────────────────────────────────────────────────┘

Frontend (HTML/CSS/JS)
     │
     ├─→ AJAX Requests → API Endpoints
     │                      │
     │                      ├─ search_equipment.php
     │                      ├─ analytics/*.php
     │                      └─ Other APIs
     │
     ├─→ Form Submissions → PHP Pages
     │                         │
     │                         ├─ Validation
     │                         ├─ Processing
     │                         └─ Database Update
     │
     └─→ Chart.js → Data from PHP → Database Views

Backend (PHP)
     │
     ├─→ Models (Business Logic)
     │   ├─ User.php
     │   ├─ Equipment.php
     │   ├─ Borrowing.php
     │   ├─ Return.php
     │   ├─ Complaint.php
     │   ├─ PreInspection.php (TIER 2)
     │   └─ Maintenance.php (TIER 2)
     │
     ├─→ Config (System)
     │   ├─ database.php
     │   ├─ auth.php
     │   ├─ helpers.php
     │   └─ audit_logger.php (TIER 2)
     │
     └─→ Views (Layouts)
         ├─ admin_sidebar.php
         ├─ operator_sidebar.php
         └─ user_sidebar.php

Database (MySQL)
     │
     ├─→ Tables (Data Storage)
     ├─→ Views (Complex Queries)
     ├─→ Triggers (Automation)
     └─→ Stored Procedures (Maintenance)
```

---

**Dokumentasi Dibuat**: 2026-01-19  
**Versi**: 1.0  
**Status**: Complete ✅
