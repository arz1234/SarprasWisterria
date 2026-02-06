# 🚀 CARA INSTALL NGROK - SUPER SIMPLE!

## ⚡ CARA TERCEPAT (5 Menit)

### **Step 1: Download Manual**

1. **Buka browser**
2. **Kunjungi:** https://ngrok.com/download
3. **Klik:** "Download for Windows (64-bit)"
4. **File ter-download:** `ngrok-v3-stable-windows-amd64.zip`

---

### **Step 2: Extract**

1. **Buka folder Downloads**
2. **Klik kanan** pada `ngrok-v3-stable-windows-amd64.zip`
3. **Pilih:** "Extract All..."
4. **Extract ke:** `C:\ngrok\`
5. **Klik:** "Extract"

**Hasil:** File `ngrok.exe` ada di `C:\ngrok\ngrok.exe`

---

### **Step 3: Test Installation**

**Buka Command Prompt (CMD):**

```cmd
C:\ngrok\ngrok.exe version
```

**Output yang benar:**
```
ngrok version 3.x.x
```

✅ **Jika muncul version number = BERHASIL!**

---

### **Step 4: Signup & Get Token**

1. **Buka:** https://dashboard.ngrok.com/signup
2. **Sign up** dengan:
   - Google account (tercepat)
   - Atau email biasa
3. **Setelah login**, akan muncul halaman "Setup & Installation"
4. **Copy Auth Token** (panjang, seperti: `2abc123def456...`)

---

### **Step 5: Setup Token**

**Di Command Prompt, jalankan:**

```cmd
C:\ngrok\ngrok.exe config add-authtoken PASTE_TOKEN_DISINI
```

**Contoh:**
```cmd
C:\ngrok\ngrok.exe config add-authtoken 2abc123def456ghi789jkl012mno345pqr678stu
```

**Output yang benar:**
```
Authtoken saved to configuration file: C:\Users\YourName\.ngrok2\ngrok.yml
```

✅ **Setup token SELESAI!** (hanya perlu sekali)

---

### **Step 6: Start XAMPP**

**Buka XAMPP Control Panel:**
- ✅ **Apache:** Klik "Start" → Status jadi hijau
- ✅ **MySQL:** Klik "Start" → Status jadi hijau

---

### **Step 7: Start ngrok**

**Di Command Prompt, jalankan:**

```cmd
C:\ngrok\ngrok.exe http 80
```

**Akan muncul tampilan seperti ini:**

```
ngrok

Session Status                online
Account                       Your Name (Plan: Free)
Version                       3.x.x
Region                        Asia Pacific (ap)
Latency                       -
Web Interface                 http://127.0.0.1:4040
Forwarding                    https://1a2b-3c4d-5e6f.ngrok-free.app -> http://localhost:80
                              ^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
                              ⭐ COPY URL INI! ⭐

Connections                   ttl     opn     rt1     rt5     p50     p90
                              0       0       0.00    0.00    0.00    0.00
```

**PENTING:** Copy URL HTTPS yang muncul!

---

### **Step 8: Test di Mobile**

1. **Buka browser di HP** (Chrome/Safari)
2. **Paste URL + path aplikasi:**
   ```
   https://1a2b-3c4d-5e6f.ngrok-free.app/SarprasONE/Aplikasi/public/admin/returns.php
   ```
3. **Login** dengan akun admin
4. **Klik tombol "Scan QR"**
5. **Browser minta permission** → Klik **"Allow"**
6. **✅ CAMERA AKTIF!** 🎉

---

## 🎯 RINGKASAN COMMAND

```cmd
# 1. Test ngrok
C:\ngrok\ngrok.exe version

# 2. Setup token (sekali saja)
C:\ngrok\ngrok.exe config add-authtoken YOUR_TOKEN

# 3. Start tunnel
C:\ngrok\ngrok.exe http 80

# 4. Stop ngrok
Tekan Ctrl + C
```

---

## 📱 CONTOH LENGKAP URL

**Ngrok URL:**
```
https://abc123-def456.ngrok-free.app
```

**Akses dari mobile:**
```
https://abc123-def456.ngrok-free.app/SarprasONE/Aplikasi/public/admin/returns.php
https://abc123-def456.ngrok-free.app/SarprasONE/Aplikasi/public/operator/returns.php
https://abc123-def456.ngrok-free.app/SarprasONE/Aplikasi/public/user/browse.php
```

**Ganti `abc123-def456` dengan URL yang muncul di ngrok Anda!**

---

## ⚠️ TROUBLESHOOTING

### **"ngrok is not recognized"**
```cmd
# Gunakan full path:
C:\ngrok\ngrok.exe http 80
```

### **"authtoken is not configured"**
```cmd
# Setup token dulu:
C:\ngrok\ngrok.exe config add-authtoken YOUR_TOKEN
```

### **"port 80 already in use"**
```
# Pastikan XAMPP Apache running
# Cek di XAMPP Control Panel
```

### **URL berubah setiap restart**
```
Ini normal untuk free plan.
Copy URL baru setiap kali restart ngrok.

Untuk fixed URL, upgrade ke paid plan ($8/bulan)
```

---

## 💡 TIPS

### **Buat Shortcut:**

1. **Klik kanan** di Desktop → New → Shortcut
2. **Location:** `C:\ngrok\ngrok.exe http 80`
3. **Name:** "Start ngrok"
4. **Double-click shortcut** untuk start ngrok!

### **View Web Interface:**

Saat ngrok running, buka browser:
```
http://127.0.0.1:4040
```

Bisa lihat:
- ✅ Semua HTTP requests
- ✅ Request/response details
- ✅ Replay requests

---

## ✅ CHECKLIST

- [ ] Download ngrok dari https://ngrok.com/download
- [ ] Extract ke C:\ngrok\
- [ ] Test: `C:\ngrok\ngrok.exe version`
- [ ] Signup di https://dashboard.ngrok.com/signup
- [ ] Copy auth token
- [ ] Setup token: `C:\ngrok\ngrok.exe config add-authtoken TOKEN`
- [ ] Start XAMPP Apache
- [ ] Start ngrok: `C:\ngrok\ngrok.exe http 80`
- [ ] Copy HTTPS URL
- [ ] Test di mobile browser
- [ ] Scan QR → Camera works! ✅

---

## 🎉 SELESAI!

Setelah ngrok running, QR Scanner akan bekerja di mobile!

**Questions?** 
- Check web interface: http://127.0.0.1:4040
- Lihat console ngrok untuk errors
- Pastikan XAMPP Apache running

---

**Good luck!** 🚀
