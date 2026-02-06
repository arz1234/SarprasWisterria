# QR Code Generator Fix - Documentation

## Problem
Error generating QR code menggunakan API eksternal `api.qrserver.com`

## Root Cause
- API qrserver.com mungkin down atau tidak reliable
- Firewall/CORS issues
- API limits atau rate limiting

## Solution
Mengganti dengan **Google Charts API** yang lebih stable dan reliable

### Changes Made

#### File: `src/helpers/QRCodeGenerator.php`

**Before:**
```php
private $baseUrl = 'https://api.qrserver.com/v1/create-qr-code/';
```

**After:**
```php
// Using Google Charts API (more stable and reliable)
private $baseUrl = 'https://chart.googleapis.com/chart';
private $fallbackUrl = 'https://api.qrserver.com/v1/create-qr-code/';
```

### API Format Changes

#### Google Charts API Parameters:
- `cht=qr` - Chart type (QR code)
- `chs=300x300` - Chart size (width x height)
- `chl=<data>` - Chart data (QR content)
- `choe=UTF-8` - Character encoding

#### Example URL:
```
https://chart.googleapis.com/chart?cht=qr&chs=300x300&chl={"type":"equipment","id":1,"code":"EQ-001"}&choe=UTF-8
```

### Methods Updated:
1. ✅ `generateEquipmentQR()` - Equipment QR generation
2. ✅ `generateBorrowingQR()` - Borrowing QR generation
3. ✅ `generateQRWithLogo()` - Custom styled QR

### Benefits:
- ✅ More reliable (Google's infrastructure)
- ✅ Better uptime
- ✅ No rate limiting for basic use
- ✅ Fallback URL available jika diperlukan
- ✅ Same data format (backward compatible)

### Testing:
1. Navigate to: `/admin/qrcode_manager.php`
2. Click "🔄 Generate Semua QR Code" untuk bulk generate
3. Atau klik "Print" pada equipment tertentu
4. QR code seharusnya muncul tanpa error

### Notes:
- Data format tetap sama (JSON encoded)
- Scanner compatibility tetap sama
- Tidak ada perubahan database schema
- Backward compatible dengan QR code yang sudah ada
