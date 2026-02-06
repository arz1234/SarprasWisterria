# 🚀 NGROK QUICK START GUIDE

## ✅ File yang Sudah Dibuat:

1. **`setup-ngrok.bat`** - Download & install ngrok
2. **`start-ngrok.bat`** - Jalankan ngrok tunnel

---

## 📋 LANGKAH-LANGKAH:

### **Step 1: Install ngrok**

**Double-click:** `setup-ngrok.bat`

Script akan otomatis:
- ✅ Download ngrok
- ✅ Extract file
- ✅ Setup ngrok

**Tunggu sampai selesai!**

---

### **Step 2: Signup & Get Token**

1. **Buka browser:** https://dashboard.ngrok.com/signup
2. **Sign up** (gratis, bisa pakai Google)
3. **Copy Auth Token** dari dashboard

**Contoh token:**
```
2abc123def456ghi789jkl012mno345pqr678stu
```

---

### **Step 3: Setup Auth Token**

**Buka Command Prompt/PowerShell:**

```bash
C:\ngrok\ngrok.exe config add-authtoken PASTE_TOKEN_DISINI
```

**Contoh:**
```bash
C:\ngrok\ngrok.exe config add-authtoken 2abc123def456ghi789jkl012mno345pqr678stu
```

**Output:**
```
Authtoken saved to configuration file: C:\Users\YourName\.ngrok2\ngrok.yml
```

---

### **Step 4: Pastikan XAMPP Running**

**Buka XAMPP Control Panel:**
- ✅ Apache: **Running** (hijau)
- ✅ MySQL: **Running** (hijau)

---

### **Step 5: Start ngrok**

**Double-click:** `start-ngrok.bat`

**Akan muncul:**
```
ngrok

Session Status                online
Account                       Your Name (Plan: Free)
Forwarding                    https://1a2b-3c4d.ngrok-free.app -> http://localhost:80
                              ^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
                              COPY URL INI!
```

---

### **Step 6: Test di Mobile**

1. **Copy URL HTTPS** dari ngrok
2. **Buka browser di HP**
3. **Paste URL + path:**
   ```
   https://1a2b-3c4d.ngrok-free.app/SarprasONE/Aplikasi/public/admin/returns.php
   ```
4. **Login**
5. **Klik "Scan QR"**
6. **Allow Camera** → ✅ **BERHASIL!**

---

## 🎯 QUICK REFERENCE

### **Jalankan ngrok:**
```bash
# Option 1: Double-click
start-ngrok.bat

# Option 2: Manual
C:\ngrok\ngrok.exe http 80
```

### **Stop ngrok:**
```
Tekan Ctrl + C di terminal ngrok
```

### **Check ngrok version:**
```bash
C:\ngrok\ngrok.exe version
```

### **View web interface:**
```
http://127.0.0.1:4040
```

---

## ⚠️ TROUBLESHOOTING

### **"authtoken is not configured"**
```bash
# Jalankan setup token:
C:\ngrok\ngrok.exe config add-authtoken YOUR_TOKEN
```

### **"port 80 already in use"**
```bash
# Pastikan Apache XAMPP running
# Atau coba port lain:
C:\ngrok\ngrok.exe http 8080
```

### **URL berubah setiap restart**
```
Ini normal untuk free plan.
Copy URL baru setiap kali restart ngrok.
```

### **"tunnel not found"**
```bash
# Token salah atau expired
# Get token baru dari dashboard
# Setup ulang
```

---

## 💡 TIPS

### **Auto-start dengan Windows (Optional):**

1. Tekan `Win + R`
2. Ketik: `shell:startup`
3. Copy `start-ngrok.bat` ke folder tersebut

### **Fixed URL (Paid Plan):**

Upgrade ke paid plan ($8/bulan) untuk:
- ✅ Fixed URL (tidak berubah)
- ✅ Custom domain
- ✅ No request limit

---

## 📱 COMPLETE EXAMPLE

```bash
# 1. Install
Double-click: setup-ngrok.bat

# 2. Setup token (sekali saja)
C:\ngrok\ngrok.exe config add-authtoken 2abc123...

# 3. Start XAMPP
Apache: Running ✓

# 4. Start ngrok
Double-click: start-ngrok.bat

# 5. Copy URL
https://abc123.ngrok-free.app

# 6. Test di mobile
https://abc123.ngrok-free.app/SarprasONE/Aplikasi/public/admin/returns.php

# 7. Scan QR
Login → Returns → Scan QR → Allow Camera ✅
```

---

## 🎉 SELESAI!

Sekarang QR Scanner akan bekerja di mobile karena menggunakan HTTPS!

**Questions?** Check dokumentasi lengkap di `docs/MOBILE_CAMERA_SETUP.md`
