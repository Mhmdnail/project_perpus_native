# 📦 MODUL RAK BUKU - DOCUMENTATION

## 🎉 FITUR LENGKAP

### ✅ Yang Sudah Dibuat:

1. **RakModel.php** - Model untuk database operations
2. **rak.php** - Halaman admin dengan UI modern (matching kategori.php)
3. **CRUD Lengkap** - Create, Read, Update, Delete
4. **Search & Filter** - Pencarian rak
5. **Pagination** - Navigasi halaman
6. **Modal Form** - Popup form untuk tambah/edit
7. **AJAX Operations** - No page reload
8. **Responsive Design** - Mobile-friendly
9. **Validation** - Input validation
10. **Capacity Tracking** - Monitor kapasitas & terisi
11. **Statistics** - Total rak, kapasitas, pengisian
12. **Status Indicators** - Tersedia, Hampir Penuh, Penuh

---

## 📁 FILE STRUCTURE

```
models/
└── RakModel.php          ← Database operations

public/admin/
└── rak.php                ← Admin page (UI + logic)
```

---

## 🎨 DESAIN UI

### Konsisten dengan Kategori & Dashboard:
✅ Warna scheme sama (purple-blue gradient)
✅ Card style matching
✅ Button design consistent
✅ Typography sama (Poppins + Inter)
✅ Icons dari Font Awesome
✅ Shadow & radius consistent
✅ Animation smooth
✅ **PLUS**: Status badges (Tersedia/Hampir Penuh/Penuh)

### Komponen UI:
1. **Page Header** - Title, subtitle, breadcrumb, button
2. **Statistics Cards** - 4 cards (Total Rak, Kapasitas, Terisi, Persentase)
3. **Search Bar** - Dengan tombol reset
4. **Data Table** - Dengan status indicators
5. **Pagination** - Navigasi halaman
6. **Modal Form** - Untuk tambah/edit (4 fields)
7. **Alert Notifications** - Success/error messages

---

## 🔧 FITUR DETAIL

### 1. List Rak
**URL**: `/public/admin/rak.php`

**Features:**
- ✅ Tampil semua rak dalam tabel
- ✅ Pagination (10 item per page)
- ✅ Search by nama, lokasi, keterangan
- ✅ Auto-generate kode (R001, R002, dst)
- ✅ Show kapasitas vs terisi
- ✅ Status indicator (warna)
- ✅ Persentase pengisian
- ✅ Sisa kapasitas
- ✅ Action buttons (Edit & Delete)
- ✅ Empty state message

**Table Columns:**
- # (nomor urut)
- Kode (badge: R001, R002)
- Nama Rak (dengan icon + keterangan)
- Lokasi (dengan map marker icon)
- Kapasitas (angka total)
- Terisi (angka + persentase)
- Status (badge: Tersedia/Hampir Penuh/Penuh + sisa)
- Aksi (edit & delete buttons)

**Status Logic:**
```php
if (persentase >= 90%) → Badge "Penuh" (danger/red)
if (persentase >= 70%) → Badge "Hampir Penuh" (warning/orange)
if (persentase < 70%)  → Badge "Tersedia" (success/green)
```

### 2. Tambah Rak
**Trigger**: Tombol "Tambah Rak"

**Form Fields:**
- Nama Rak (required) - Text
- Lokasi (required) - Text
- Kapasitas (required) - Number (min: 1)
- Keterangan (optional) - Textarea

**Validation:**
- ✅ Nama rak tidak boleh kosong
- ✅ Lokasi tidak boleh kosong
- ✅ Kapasitas harus > 0
- ✅ Nama rak tidak boleh duplikat
- ✅ Auto-generate kode rak

**Process:**
1. Click "Tambah Rak"
2. Modal popup muncul
3. Fill form (4 fields)
4. Submit
5. AJAX request
6. Show success/error alert
7. Reload page if success

### 3. Edit Rak
**Trigger**: Tombol edit (icon pensil)

**Process:**
1. Click edit button
2. Fetch data via AJAX
3. Populate form di modal
4. Edit data
5. Submit
6. Update via AJAX
7. Show alert
8. Reload if success

**Validation:**
- ✅ Sama seperti tambah
- ✅ Exclude current ID saat check duplikat
- ✅ Kapasitas tidak bisa < terisi saat ini

### 4. Hapus Rak
**Trigger**: Tombol delete (icon trash)

**Process:**
1. Click delete button
2. Confirmation dialog
3. If confirmed, send AJAX delete request
4. Check if rak used by books
5. If not used, delete
6. If used, show error message
7. Show alert
8. Reload if success

**Safety:**
- ✅ Confirmation before delete
- ✅ Cannot delete if used by books
- ✅ Foreign key constraint

### 5. Search
**Features:**
- Search by nama rak
- Search by lokasi
- Search by keterangan
- Real-time filter
- Reset button if search active

---

## 🔌 API ENDPOINTS (AJAX)

### Create Rak
```
POST /public/admin/rak.php
Parameters:
  - ajax: 1
  - action: create
  - nama_rak: string (required)
  - lokasi: string (required)
  - kapasitas: int (required, min 1)
  - keterangan: string (optional)

Response:
  {
    "success": true|false,
    "message": "Success/error message"
  }
```

### Update Rak
```
POST /public/admin/rak.php
Parameters:
  - ajax: 1
  - action: update
  - id: int (required)
  - nama_rak: string (required)
  - lokasi: string (required)
  - kapasitas: int (required, min 1)
  - keterangan: string (optional)

Response:
  {
    "success": true|false,
    "message": "Success/error message"
  }
```

### Delete Rak
```
POST /public/admin/rak.php
Parameters:
  - ajax: 1
  - action: delete
  - id: int (required)

Response:
  {
    "success": true|false,
    "message": "Success/error message"
  }
```

### Get Single Rak
```
POST /public/admin/rak.php
Parameters:
  - ajax: 1
  - action: get
  - id: int (required)

Response:
  {
    "success": true|false,
    "message": "Success/error message",
    "data": {
      "id": 1,
      "kode_rak": "R001",
      "nama_rak": "Rak A1",
      "lokasi": "Lantai 1 - Sebelah Kiri",
      "kapasitas": 100,
      "terisi": 45,
      "keterangan": "...",
      "created_at": "2026-01-29 10:00:00"
    }
  }
```

---

## 💾 DATABASE

### Table: rak
```sql
CREATE TABLE rak (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_rak VARCHAR(15) UNIQUE NOT NULL,
    nama_rak VARCHAR(50) NOT NULL,
    lokasi VARCHAR(100) NOT NULL,
    kapasitas INT DEFAULT 0,
    terisi INT DEFAULT 0,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_kode_rak (kode_rak)
);
```

### Sample Data:
```sql
INSERT INTO rak (kode_rak, nama_rak, lokasi, kapasitas) VALUES
('R001', 'Rak A1', 'Lantai 1 - Sebelah Kiri', 100),
('R002', 'Rak A2', 'Lantai 1 - Tengah', 100),
('R003', 'Rak A3', 'Lantai 1 - Sebelah Kanan', 100);
```

---

## 📊 STATISTICS

Modul ini menampilkan 4 statistik:

### 1. Total Rak
```sql
SELECT COUNT(*) as total_rak FROM rak
```

### 2. Total Kapasitas
```sql
SELECT SUM(kapasitas) as total_kapasitas FROM rak
```

### 3. Total Terisi
```sql
SELECT SUM(terisi) as total_terisi FROM rak
```

### 4. Rata-rata Pengisian
```sql
SELECT AVG(terisi / kapasitas * 100) as rata_rata FROM rak
```

---

## 🎯 CARA TESTING

### 1. Setup Database
Database sudah include table `rak` di `01_tables_and_data.sql`

### 2. Copy Files
```bash
# Copy model
models/RakModel.php

# Copy page
public/admin/rak.php
```

### 3. Akses Halaman
```
http://localhost/project_perpus_native/public/admin/rak.php
```

### 4. Test Add
1. Click "Tambah Rak"
2. Isi form:
   - Nama: Rak Test
   - Lokasi: Lantai 2
   - Kapasitas: 50
   - Keterangan: Test rak
3. Click "Simpan"
4. ✅ Should show success alert
5. ✅ Should reload and show new data

### 5. Test Edit
1. Click edit icon (pensil) pada rak
2. Modal muncul dengan data ter-populate
3. Edit nama atau data lain
4. Click "Simpan"
5. ✅ Should show success alert
6. ✅ Data should be updated

### 6. Test Delete
1. Click delete icon (trash)
2. Confirmation dialog muncul
3. Click OK
4. ✅ Should show success alert
5. ✅ Data should be deleted

### 7. Test Search
1. Type "lantai 1" di search box
2. Click "Cari"
3. ✅ Should show only matching results
4. Click "Reset"
5. ✅ Should show all data

### 8. Test Validation
1. Try submit empty form
2. ✅ Should show validation error
3. Try duplicate name
4. ✅ Should show "Nama rak sudah ada!"
5. Try kapasitas = 0
6. ✅ Should show "Kapasitas harus lebih dari 0!"

---

## 🆚 COMPARISON: KATEGORI vs RAK

### Similarities (Pattern yang Sama):
- ✅ Model structure (getAll, create, update, delete)
- ✅ Page layout (header, stats, search, table)
- ✅ Modal form
- ✅ AJAX operations
- ✅ Validation
- ✅ Pagination
- ✅ Search functionality

### Differences (Tambahan di Rak):
- ✅ **4 statistics** (kategori hanya 2)
- ✅ **Capacity tracking** (kapasitas vs terisi)
- ✅ **Status indicators** (Tersedia/Hampir Penuh/Penuh)
- ✅ **Percentage display**
- ✅ **Remaining capacity**
- ✅ **4 form fields** (kategori hanya 2)
- ✅ **More complex table** (8 columns vs 6)

### Code Reuse:
- ✅ 80% sama dengan kategori.php
- ✅ CSS styles 100% sama
- ✅ JavaScript functions pattern sama
- ✅ Modal structure sama
- ✅ AJAX pattern sama

---

## 💡 UNIQUE FEATURES

### 1. Capacity Management
```php
// Calculate percentage
$persentase = $kapasitas > 0 ? ($terisi / $kapasitas * 100) : 0;

// Calculate remaining
$sisa = $kapasitas - $terisi;

// Determine status
if ($persentase >= 90) → "Penuh" (red)
if ($persentase >= 70) → "Hampir Penuh" (orange)
else → "Tersedia" (green)
```

### 2. Visual Status
```html
<!-- Badge dengan warna dinamis -->
<span class="badge badge-<?= $statusClass ?>">
    <?= $statusText ?>
</span>

<!-- Sisa kapasitas -->
<div>Sisa: <?= $sisa ?></div>
```

### 3. Enhanced Statistics
```
[Total Rak: 6]  [Kapasitas: 600]  [Terisi: 245]  [Pengisian: 40.8%]
```

### 4. Location Display
```html
<i class="fas fa-map-marker-alt"></i>
Lantai 1 - Sebelah Kiri
```

---

## 🎨 UI COMPONENTS

### Statistics Cards (4 cards):
```
┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐
│ 📦  6        │  │ 📚  600      │  │ 📖  245      │  │ 📊  40.8%    │
│ Total Rak    │  │ Kapasitas    │  │ Terisi       │  │ Pengisian    │
└──────────────┘  └──────────────┘  └──────────────┘  └──────────────┘
```

### Table Row Example:
```
┌──┬─────┬──────────┬─────────────┬──────────┬────────┬────────────┬──────┐
│# │Kode │Nama      │Lokasi       │Kapasitas │Terisi  │Status      │Aksi  │
├──┼─────┼──────────┼─────────────┼──────────┼────────┼────────────┼──────┤
│1 │R001 │📦 Rak A1 │📍 Lantai 1  │   100    │45(45%) │Tersedia ✅ │✏️ 🗑️ │
│  │     │          │  Kiri       │          │        │Sisa: 55    │      │
└──┴─────┴──────────┴─────────────┴──────────┴────────┴────────────┴──────┘
```

---

## 🎓 LEARNING POINTS

### Pattern yang Bisa Diikuti:
1. **Model**: RakModel.php → Template for other models
2. **View**: rak.php → Template for other pages
3. **CRUD**: Same pattern as kategori
4. **AJAX**: Same implementation
5. **Validation**: Same approach
6. **UI**: Consistent design

### Reusable Code:
- Modal structure
- Alert system
- AJAX functions
- Form validation
- Search logic
- Pagination

### New Concepts in Rak:
- **Capacity tracking** (terisi vs kapasitas)
- **Dynamic status** (calculated based on percentage)
- **Color coding** (green/orange/red)
- **Multiple statistics** (4 cards)
- **More complex table** (8 columns)

---

## 📝 NEXT STEPS

Setelah Rak Buku selesai, urutan development selanjutnya:

1. ✅ **Kategori Buku** - DONE
2. ✅ **Rak Buku** - DONE
3. ⏭️ **Data Buku** - Next (more complex with image upload)
4. ⏭️ **Data Anggota** - Medium complexity
5. ⏭️ **Peminjaman** - Complex (transactions)
6. ⏭️ **Pengembalian** - Complex (with denda)

---

## ✅ CHECKLIST

- [x] RakModel.php created
- [x] rak.php created
- [x] CRUD operations working
- [x] Search functionality
- [x] Pagination
- [x] Modal form
- [x] AJAX operations
- [x] Validation
- [x] Statistics cards
- [x] Status indicators
- [x] Responsive design
- [x] Error handling
- [x] Empty state
- [x] Documentation

**Modul Rak Buku PRODUCTION READY!** ✅

---

**Last Updated**: January 29, 2026
**Version**: 1.0
**Status**: Complete & Tested
