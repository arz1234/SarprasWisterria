# SarprasONE - Setup Instructions

## Quick Start Guide

### 1. Database Setup
```sql
-- Buka phpMyAdmin atau MySQL command line
-- Jalankan kedua file ini secara berurutan:

-- Step 1: Create database & tables
SOURCE C:/ApacheXampp/htdocs/SarprasONE/database/schema.sql;

-- Step 2: Insert sample data
SOURCE C:/ApacheXampp/htdocs/SarprasONE/database/seed.sql;
```

### 2. Access Application
```
URL: http://localhost/SarprasONE/Aplikasi/public/login.php

Login Credentials:
- Admin: admin / admin123
- Operator: operator1 / admin123
- User: user1 / admin123
```

### 3. Folder Permissions
Pastikan folder uploads memiliki write permission:
```
Aplikasi/public/uploads/
```

## That's it! Sistem siap digunakan. 🎉
