# License System Setup Guide

## Overview
SansConomy Pro menggunakan sistem license **hybrid** yang menggabungkan keamanan online verification dengan fleksibilitas offline mode.

## 📁 Files dalam folder ini:
- `index.php` - Web interface untuk generate & manage license keys
- `verify.php` - License verification endpoint (dipanggil oleh plugin)
- `README.md` - Dokumentasi ini
- `licenses.txt` - Database license keys (auto-generated)

## Cara Kerja

### 1. Online Verification (Otomatis)
- Plugin mencoba verifikasi ke license server saat startup
- Jika berhasil, license di-cache dengan expiry 7 hari
- Auto-renew di background setiap 6 jam (silent, tidak mengganggu)

### 2. Offline Mode (Grace Period)
- Jika license server offline/unavailable, plugin tetap berjalan
- Grace period: **7 hari** (dapat diubah di `LicenseManager.java`)
- Setelah 7 hari offline, plugin akan meminta verifikasi online lagi
- Auto-renew saat server kembali online

### 3. Fallback Verification
- Jika online verification gagal, menggunakan offline verification (hash-based)
- Tetap aman dengan hardware fingerprinting

## 🚀 Quick Setup

### Step 1: Upload Files
1. Upload semua file di folder `license-server/` ke web server Anda
   - Contoh: `https://yoursite.com/license-server/`
   - Atau bisa langsung di root: `https://yoursite.com/`

### Step 2: Update Configuration
1. **Buka `index.php` dan `verify.php`**
2. **Ubah `$SECRET_KEY`** agar sama dengan di `LicenseManager.java`:
   ```php
   $SECRET_KEY = "YourUniqueSecretKey123!@#";
   ```
   **PENTING:** Harus sama persis dengan SECRET_KEY di plugin!

### Step 3: Set File Permissions
```bash
chmod 644 verify.php index.php
chmod 666 licenses.txt  # Untuk allow write access
```

### Step 4: Update Plugin Configuration
Di `LicenseManager.java`, update URL:
```java
private static final String LICENSE_SERVER = "https://yoursite.com/license-server/verify.php";
```

### Step 5: Test
1. Akses `https://yoursite.com/license-server/` di browser
2. Masukkan test fingerprint (16 karakter)
3. Generate license key
4. Test verifikasi

## 📝 Cara Menggunakan Web Interface

### Generate License Key (Recommended)
1. Customer jalankan plugin → Dapat fingerprint di console/log
2. Customer kirim fingerprint ke Anda (16 karakter, contoh: `ABCD1234EFGH5678`)
3. Anda buka web interface → Masukkan fingerprint → Klik "Generate"
4. Copy license key yang dihasilkan → Kirim ke customer
5. Customer jalankan: `/sansconomy license <key>`

### Add License Key Manual
1. Jika sudah punya license key, bisa langsung tambahkan
2. Isi license key dan fingerprint (opsional)
3. Klik "Add License Key"

### Manage Licenses
- Lihat semua license keys yang sudah terdaftar
- Copy license key dengan tombol "Copy"
- Delete license key jika perlu (hati-hati!)

## 🔧 Advanced Setup

### Menggunakan MySQL (Lebih Profesional)

1. **Buat database:**
   ```sql
   CREATE DATABASE licenses;
   
   CREATE TABLE valid_licenses (
       id INT AUTO_INCREMENT PRIMARY KEY,
       license_key VARCHAR(50) UNIQUE NOT NULL,
       fingerprint VARCHAR(50),
       created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
       expires_at TIMESTAMP NULL,
       active BOOLEAN DEFAULT TRUE
   );
   ```

2. **Update `verify.php`**:
   - Uncomment bagian MySQL verification
   - Set database credentials

3. **Update `index.php`** (opsional):
   - Bisa ditambah fungsi untuk read/write dari database juga

### Offline Only Mode

Jika tidak ingin menggunakan license server:

1. **Set LICENSE_SERVER ke null** di `LicenseManager.java`:
   ```java
   private static final String LICENSE_SERVER = null; // Disable online verification
   ```

2. Generate license key dengan command:
   ```
   /sansconomy generatekey
   ```

## 🔒 Security Tips

1. ✅ **Gunakan HTTPS** - Jangan gunakan HTTP untuk license server!
2. ✅ **Ganti SECRET_KEY** - Gunakan random string yang kuat
3. ✅ **Protect .htaccess** - File sudah disiapkan untuk protect `licenses.txt`
4. ✅ **Backup berkala** - Backup `licenses.txt` secara berkala
5. ✅ **Monitor logs** - Cek `verification_log.txt` untuk deteksi abuse
6. ✅ **Restrict access** - Gunakan password protection atau IP whitelist untuk `index.php`

### Tambahkan Password Protection (Optional)

Tambahkan di `index.php` sebelum `<!DOCTYPE html>`:
```php
session_start();
if (!isset($_SESSION['authenticated'])) {
    if (isset($_POST['password']) && $_POST['password'] === 'your_password_here') {
        $_SESSION['authenticated'] = true;
    } else {
        echo '<form method="POST"><input type="password" name="password" placeholder="Password" required><button type="submit">Login</button></form>';
        exit;
    }
}
```

## 📊 License Workflow

```
Customer Server                License Server              Your Management
─────────────────             ─────────────────            ───────────────
1. Plugin startup
   ↓
2. Generate fingerprint ────→
   ↓
3. Request verification ────→ verify.php
   ↓                          (checks licenses.txt)
4. Receives "valid" ←─────────┘
   ↓
5. Cache for 7 days
   ↓
6. Auto-renew every 6 hours → verify.php
                               ↓
                              Returns status
```

## 🔍 Troubleshooting

### License selalu "INVALID"
- ✅ Cek SECRET_KEY di `index.php`, `verify.php`, dan `LicenseManager.java` sama
- ✅ Cek license key sudah terdaftar di `licenses.txt`
- ✅ Cek fingerprint match (jika menggunakan fingerprint binding)
- ✅ Cek file permissions (`licenses.txt` harus writable)

### Plugin tidak auto-renew
- ✅ Cek internet connection server customer
- ✅ Cek LICENSE_SERVER URL benar di plugin
- ✅ Cek license server masih aktif (coba akses verify.php di browser)
- ✅ Cek server response (harus return "valid" atau "invalid")

### Web interface tidak bisa generate
- ✅ Cek PHP version (min PHP 5.6)
- ✅ Cek file permissions (licenses.txt harus writable)
- ✅ Cek error log PHP

### Grace period terlalu pendek
- ✅ Ubah `GRACE_PERIOD_DAYS` di `LicenseManager.java`:
  ```java
  private static final long GRACE_PERIOD_DAYS = 7; // Ubah ke 14, 21, atau 30
  ```

## 📞 Support

Jika ada masalah:
1. Cek error log di `verification_log.txt`
2. Cek PHP error log di web server
3. Test `verify.php` langsung di browser dengan parameter:
   ```
   https://yoursite.com/license-server/verify.php?key=TEST-KEY-1234&fingerprint=ABCD1234EFGH5678
   ```

## 🎯 Best Practices

1. **Gunakan HTTPS** - Kritis untuk keamanan
2. **Regular Backup** - Backup `licenses.txt` setiap hari
3. **Monitor Usage** - Cek log untuk pattern yang mencurigakan
4. **Rotate Keys** - Generate key baru untuk customer baru
5. **Document Everything** - Catat license key yang diberikan ke siapa
