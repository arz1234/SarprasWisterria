# 📱 Mobile Camera Access - Troubleshooting Guide

## ⚠️ PENTING: HTTPS Requirement

**getUserMedia API (Camera Access) HANYA BEKERJA DI:**
- ✅ HTTPS (Secure Connection)
- ✅ `localhost` dan `127.0.0.1`
- ❌ TIDAK bekerja di HTTP biasa (seperti `192.168.x.x`)

---

## 🔐 Kenapa Harus HTTPS?

Browser modern (Chrome, Firefox, Safari) membutuhkan **secure context** untuk akses kamera karena alasan security dan privacy. Ini adalah standar Web API yang tidak bisa di-bypass.

### **Error yang Akan Muncul di HTTP:**
```
"Camera streaming not supported by the browser"
"getUserMedia is not supported by this browser"
"NotAllowedError: Permission denied"
```

---

## ✅ Solusi 1: Setup HTTPS di XAMPP (Development)

### **Windows (XAMPP):**

1. **Generate SSL Certificate:**
```bash
# Buka XAMPP Control Panel
# Klik Apache > Config > httpd-ssl.conf
```

2. **Enable SSL Module:**
```bash
# Di httpd.conf, uncomment:
LoadModule ssl_module modules/mod_ssl.so
Include conf/extra/httpd-ssl.conf
```

3. **Create Self-Signed Certificate:**
```bash
cd C:\xampp\apache
mkdir conf\ssl.crt
mkdir conf\ssl.key

# Generate certificate (gunakan OpenSSL dari XAMPP)
.\bin\openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
-keyout conf\ssl.key\server.key \
-out conf\ssl.crt\server.crt
```

4. **Update httpd-ssl.conf:**
```apache
<VirtualHost _default_:443>
    DocumentRoot "C:/xampp/htdocs"
    ServerName localhost:443
    
    SSLEngine on
    SSLCertificateFile "conf/ssl.crt/server.crt"
    SSLCertificateKeyFile "conf/ssl.key/server.key"
    
    <Directory "C:/xampp/htdocs">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

5. **Restart Apache**
6. **Access:** `https://localhost/SarprasONE`

---

## ✅ Solusi 2: Tunneling dengan ngrok (Recommended untuk Testing)

### **Install ngrok:**

1. **Download:** https://ngrok.com/download
2. **Extract** ke folder
3. **Signup** dan get auth token

### **Setup:**
```bash
# Login
ngrok config add-authtoken YOUR_AUTH_TOKEN

# Start tunnel ke XAMPP
ngrok http 80
```

### **Output:**
```
Forwarding   https://xxxx-xx-xx-xx-xx.ngrok-free.app -> http://localhost:80
```

### **Access:**
```
https://xxxx-xx-xx-xx-xx.ngrok-free.app/SarprasONE/Aplikasi/public/admin/returns.php
```

**Keuntungan ngrok:**
- ✅ Instant HTTPS
- ✅ Public URL (bisa diakses dari mana saja)
- ✅ Test di real mobile device
- ✅ No configuration needed

---

## ✅ Solusi 3: Cloudflare Tunnel (Production-Ready)

### **Free & Easy Setup:**

1. **Install cloudflared:**
```bash
# Download dari https://developers.cloudflare.com/cloudflare-one/connections/connect-apps/install-and-setup/installation/
```

2. **Start Tunnel:**
```bash
cloudflared tunnel --url http://localhost:80
```

3. **Get HTTPS URL:**
```
https://random-name.trycloudflare.com
```

---

## 🧪 Testing di Mobile

### **1. ngrok Method (Recommended):**
```bash
# Terminal 1: Start XAMPP Apache

# Terminal 2: Start ngrok
ngrok http 80
```

**Dari Mobile:**
1. Buka browser (Chrome/Safari)
2. Access: `https://xxxx.ngrok-free.app/SarprasONE/...`
3. Klik "Scan QR"
4. Browser akan minta permission → **Allow**
5. Kamera akan aktif! ✅

### **2. Self-Signed Certificate Method:**

**Di Mobile:**
1. Access: `https://192.168.x.x/SarprasONE` (IP komputer Anda)
2. Browser akan warning "Not Secure"
3. Klik "Advanced" → "Proceed anyway"
4. Trust certificate
5. Kamera akan aktif!

**Note:** Self-signed certificate akan tetap show warning, tapi camera access akan bekerja.

---

## 🔧 Code Improvements (Already Applied)

### **Multiple Fallback Methods:**

Kode scanner sekarang sudah di-update dengan 3 fallback methods:

```javascript
async function openQRScanner() {
    try {
        // Try 1: Environment camera (back camera)
        await html5QrCode.start({ facingMode: "environment" }, ...);
    } catch (err1) {
        try {
            // Try 2: Exact environment camera
            await html5QrCode.start({ facingMode: { exact: "environment" } }, ...);
        } catch (err2) {
            try {
                // Try 3: Use device camera list
                const devices = await Html5Qrcode.getCameras();
                const cameraId = devices[devices.length - 1].id; // Back camera
                await html5QrCode.start(cameraId, ...);
            } catch (err3) {
                // Show detailed error message
                showErrorMessage();
            }
        }
    }
}
```

### **Better Error Messages:**

Error sekarang lebih informatif dengan checklist:
- ✅ Browser permissions
- ✅ HTTPS requirement
- ✅ No other app using camera

---

## 📱 Browser Permissions

### **Chrome Mobile:**
1. Settings → Site Settings → Camera
2. Find your site
3. Allow camera access

### **Safari iOS:**
1. Settings → Safari → Camera
2. Allow (or Ask)

### **First Time Access:**
- Browser will show popup: "Allow to access camera?"
- Click "Allow"
- Refresh page if needed

---

## 🐛 Troubleshooting

### **"Camera streaming not supported"**
**Cause:** Using HTTP instead of HTTPS
**Solution:** Use ngrok or setup HTTPS

### **"Permission denied"**
**Cause:** User denied camera permission
**Solution:** 
1. Check browser settings
2. Allow camera for the site
3. Refresh page

### **"No camera detected"**
**Cause:** 
- Camera is being used by another app
- Browser doesn't have camera access
**Solution:**
1. Close other apps using camera
2. Check browser permissions
3. Restart browser

### **Camera shows but doesn't scan**
**Cause:** QR code too small or blurry
**Solution:**
1. Move closer to QR code
2. Ensure good lighting
3. Keep camera steady

---

## 📊 Compatibility

| Browser | HTTP | HTTPS | localhost |
|---------|------|-------|-----------|
| Chrome Mobile | ❌ | ✅ | ✅ |
| Safari iOS | ❌ | ✅ | ✅ |
| Firefox Mobile | ❌ | ✅ | ✅ |
| Chrome Desktop | ❌ | ✅ | ✅ |

**Legend:**
- ✅ Camera access works
- ❌ Camera access blocked

---

## 🚀 Quick Start untuk Testing

### **Fastest Way (ngrok):**

```bash
# 1. Start XAMPP
# 2. Open terminal, run:
ngrok http 80

# 3. Copy the HTTPS URL
# 4. Open di mobile browser
# 5. Navigate ke returns.php
# 6. Click "Scan QR"
# 7. Allow camera → Done! ✅
```

---

## 📞 Support

**If still not working:**

1. **Check browser console** (F12)
2. **Check ngrok/tunnel logs**
3. **Try different browser**
4. **Ensure HTTPS is active** (check padlock icon)

**Common Issues:**
- Using IP address without HTTPS → Use ngrok
- Self-signed cert not trusted → Click "Proceed anyway"
- Permissions not granted → Check browser settings

---

**Created by:** SarprasONE Development Team  
**Last Updated:** 25 Januari 2026  
**Version:** 2.0.0
