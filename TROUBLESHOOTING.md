# 🔧 TROUBLESHOOTING - Perpustakaan Digital

## Error Path / File Not Found

### Problem
```
Warning: require_once(...): Failed to open stream: No such file or directory
```

### Solution
✅ **SUDAH DIPERBAIKI!** Pastikan Anda menggunakan versi terbaru dari ZIP file.

Struktur folder yang benar:
```
project_perpus_native/
├── config/
│   ├── config.php          ← Konfigurasi base URL
│   └── database.php
├── core/
│   ├── auth.php
│   ├── session.php
│   └── helpers.php
├── public/
│   ├── admin/
│   │   ├── dashboard.php
│   │   └── ...
│   ├── anggota/
│   │   ├── dashboard.php
│   │   └── ...
│   ├── css/
│   ├── js/
│   ├── img/
│   │   └── uploads/        ← Folder untuk upload
│   ├── login.php
│   └── index.php
└── views/
```

### Cara Test Path Sudah Benar:
1. Buka `http://localhost/project_perpus_native/public/login.php`
2. Seharusnya tidak ada error
3. Coba login dengan `admin` / `admin123`

---

## CSS Tidak Muncul

### Problem
Halaman tampil plain text tanpa styling.

### Solution 1: Check Path CSS
Di browser, buka DevTools (F12) → Network tab → Reload page
Lihat apakah `style.css` berhasil dimuat (status 200).

Jika error 404, berarti path salah.

### Solution 2: Pastikan File Ada
Check file ini ada: `public/css/style.css`

### Solution 3: Clear Browser Cache
- Chrome: Ctrl + Shift + Del
- Firefox: Ctrl + Shift + Del
- Atau gunakan Incognito/Private mode

---

## Login Tidak Berfungsi

### Problem
Setelah klik Login, tidak terjadi apa-apa atau muncul error.

### Solution 1: Session Not Started
Pastikan PHP session aktif. Check `php.ini`:
```ini
session.auto_start = 0
session.save_path = "path/to/tmp"
```

### Solution 2: Cookies Blocked
- Enable cookies di browser
- Tidak menggunakan mode Private/Incognito untuk testing session

### Solution 3: Check Error Log
Aktifkan error display untuk debugging:

Tambahkan di awal file `login.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

---

## Redirect Tidak Bekerja

### Problem
Setelah login, tidak redirect ke dashboard.

### Solution
Check fungsi `redirect()` di `core/helpers.php` sudah benar.

Atau ganti redirect manual di `login.php`:
```php
if (Auth::login($username, $password)) {
    $role = Session::getUserRole();
    if ($role === 'admin' || $role === 'petugas') {
        header('Location: admin/dashboard.php');
        exit;
    } else {
        header('Location: anggota/dashboard.php');
        exit;
    }
}
```

---

## Dashboard Blank / White Screen

### Problem
Setelah login, halaman dashboard blank.

### Solution 1: Check PHP Error
Tambahkan di awal file:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Solution 2: Missing Variables
Pastikan variabel `$pageTitle`, `$userName`, `$userRole` sudah didefinisikan sebelum include header.

### Solution 3: Path CSS/JS
Check di DevTools apakah CSS dan JS berhasil dimuat.

---

## Base URL Salah

### Problem
Link menu mengarah ke URL yang salah.

### Solution
Edit file `config/config.php` dan set manual base URL:

```php
// Ganti auto-detect dengan manual:
define('BASE_URL', 'http://localhost/project_perpus_native');
define('PUBLIC_URL', BASE_URL . '/public');
```

Atau jika pakai port custom:
```php
define('BASE_URL', 'http://localhost:8080/project_perpus_native');
```

---

## XAMPP/WAMP Tidak Jalan

### XAMPP Issues:

**Apache tidak start:**
1. Check port 80 tidak dipakai aplikasi lain (Skype, IIS)
2. Ganti port di `httpd.conf`: `Listen 8080`
3. Restart XAMPP

**MySQL tidak start:**
1. Check port 3306 tidak dipakai
2. Atau port conflict dengan MySQL lain

### WAMP Issues:

**Icon Kuning/Merah:**
1. Install Microsoft Visual C++ Redistributable
2. Check services: Apache & MySQL running

---

## File Permission Error

### Problem (Linux/Mac)
```
Permission denied
```

### Solution
```bash
cd /path/to/project
chmod -R 755 .
chmod -R 777 public/img/uploads
```

---

## Port Already in Use

### Problem
```
Port 80 is already in use
```

### Solution 1: Stop Other Apps
- Close Skype
- Stop IIS
- Check with: `netstat -ano | findstr :80`

### Solution 2: Change Apache Port
Edit `httpd.conf`:
```
Listen 8080
```

Akses: `http://localhost:8080/project_perpus_native/public/login.php`

---

## Database Connection Error (Untuk Production)

### Problem
```
SQLSTATE[HY000] [1045] Access denied
```

### Solution
1. Check MySQL service running
2. Check credentials di `config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');        // Your MySQL user
   define('DB_PASS', '');            // Your MySQL password
   define('DB_NAME', 'perpustakaan_db');
   ```

3. Create database:
   ```sql
   CREATE DATABASE perpustakaan_db;
   ```

4. Import schema:
   ```bash
   mysql -u root -p perpustakaan_db < database_schema.sql
   ```

---

## Slow Performance

### Solutions:
1. Enable OPcache in php.ini
2. Optimize images
3. Enable gzip compression
4. Use CDN for Font Awesome

---

## Browser Compatibility

### Supported Browsers:
- ✅ Chrome 90+
- ✅ Firefox 88+
- ✅ Edge 90+
- ✅ Safari 14+
- ❌ IE 11 (not supported)

### If using old browser:
Update to latest version or use modern browser.

---

## Testing Checklist

### ✅ Pre-launch Checklist:
- [ ] Extract ke folder yang benar
- [ ] XAMPP/WAMP services running
- [ ] File `core/` ada dan bisa diakses
- [ ] File `public/css/style.css` ada
- [ ] File `public/js/main.js` ada
- [ ] Bisa akses `login.php`
- [ ] CSS tampil dengan benar
- [ ] Bisa login
- [ ] Dashboard tampil
- [ ] Menu navigasi bekerja

---

## Getting Help

### Self-Debug Steps:
1. Enable error display
2. Check browser console (F12)
3. Check Apache error log
4. Check PHP error log
5. Verify file permissions
6. Clear all cache

### Common Error Messages:

**"Headers already sent"**
→ Ada output sebelum header(), hapus whitespace di awal file

**"Class not found"**
→ File class tidak di-include, check path require_once

**"Call to undefined function"**
→ Helper functions tidak di-load, include helpers.php

**"Session not started"**
→ Tambahkan Session::start() di awal file

---

## Quick Fixes

### Reset Everything:
```bash
# Stop XAMPP
# Delete folder
# Extract fresh ZIP
# Start XAMPP
# Try again
```

### Manual Path Fix:
Jika auto-detect base URL tidak bekerja, edit `config/config.php`:
```php
define('BASE_URL', 'http://localhost/project_perpus_native');
define('PUBLIC_URL', BASE_URL . '/public');
```

---

## Still Having Issues?

### Information to Provide:
1. Error message lengkap
2. PHP version: `php -v`
3. Web server: XAMPP/WAMP/LAMP
4. Browser & version
5. File yang error
6. Screenshot error (jika ada)

### Check These Files:
1. Apache error log: `xampp/apache/logs/error.log`
2. PHP error log: `php_error.log`
3. Browser console: F12 → Console tab

---

**Last Updated**: January 28, 2026
**Status**: All major issues fixed in latest version
