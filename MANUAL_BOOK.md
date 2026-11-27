# Manual Book — RokuONE Laravel

Sistem Dashboard Pelaporan Anggaran Biro Keuangan & BMN  
Domain: https://laravel.omrasend.my.id  
Port: 8001 (container)  
Database: SQLite (file `database/database.sqlite`)  
Teknologi: Laravel 13, Bootstrap 5.3, SQLite, Docker

---

## 1. Alur Sistem (Flow)

```
User -> Login (NIP) -> Dashboard -> Pilih Tanggal Snapshot -> Lihat Data
                                              |
                         [Admin/Operator] -> Input/Import Data Baru
```

### Tahapan:

1. **Login** — user masuk menggunakan NIP 18 digit (tanpa password). Sistem mencocokkan NIP di tabel `users`.
2. **Dashboard** — setelah login, user diarahkan ke halaman dashboard utama yang menampilkan ringkasan data snapshot.
3. **Filter Tanggal** — user bisa memilih tanggal snapshot dari dropdown untuk melihat data periode tertentu.
4. **Navigasi Halaman** — dashboard memiliki navigasi sidebar untuk melihat berbagai aspek data:
   - Ikhtisar (ringkasan umum)
   - Indikator Pelaksanaan Anggaran (IPA) tingkat KL & Eselon 1
   - Realisasi Belanja per Eselon 1, Satker, Sumber Dana, Kegiatan, Kewenangan
   - Deviasi RPD
   - Peringkat KL
5. **Input Data** (khusus admin/operator) — user bisa mengunggah file Excel (.xlsx) atau JSON untuk menambah snapshot baru.
6. **Logout** — user bisa keluar sistem kapan saja.

---

## 2. Struktur Database

### Tabel: `users`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | bigint (PK) | Auto increment |
| nip | string (18) | NIP 18 digit, unique |
| name | string | Nama user |
| email | string (nullable) | Email |
| password | string (hashed) | Hash password |
| role | string | admin / operator / viewer |
| created_at | timestamp | |
| updated_at | timestamp | |

### Tabel: `report_snapshots`
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | bigint (PK) | Auto increment |
| snapshot_date | string (unique) | Tanggal data (YYYY-MM-DD) |
| period | string (nullable) | Periode bulan (e.g. September) |
| peringkat_kl | string (nullable) | Peringkat KL |
| summary_pagu | decimal(20,2) | Total pagu anggaran |
| summary_realisasi | decimal(20,2) | Total realisasi |
| summary_sisa | decimal(20,2) | Sisa anggaran |
| summary_persentase | decimal(8,2) | Persentase serapan |
| meta_info | json | Metadata sumber data |
| created_by | bigint (FK -> users) | User yang mengimpor |
| created_at / updated_at | timestamp | |

### Tabel: `budget_realizations`
Data realisasi belanja per kategori (eselon1, satker, sumber_dana, jenis_kegiatan, jenis_kewenangan, bagian_anggaran).

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | bigint (PK) | |
| report_snapshot_id | bigint (FK) | Relasi ke snapshot |
| category | string | Kategori (eselon1, satker, dll) |
| kode | string (nullable) | Kode unit |
| nama | string | Nama unit |
| pagu | decimal(20,2) | Pagu |
| realisasi | decimal(20,2) | Realisasi |
| sisa | decimal(20,2) | Sisa |
| persentase | decimal(8,2) | Persentase |
| details | json (nullable) | Detail per jenis belanja |

### Tabel: `deviasi_rpds`
Data deviasi RPD per unit (total, pegawai, barang, modal).

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | bigint (PK) | |
| report_snapshot_id | bigint (FK) | |
| type | string | total / pegawai / barang / modal |
| kode | string (nullable) | |
| nama | string | Nama unit eselon 1 |
| months_data | json | Data bulanan (Jan-Des, Total, RPD, Deviasi) |

### Tabel: `ikpa_scores`
Skor Indikator Pelaksanaan Anggaran (IPA) tingkat KL dan Eselon 1.

| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | bigint (PK) | |
| report_snapshot_id | bigint (FK) | |
| scope | string | kl / eselon1 |
| kode | string (nullable) | |
| nama | string | Nama entitas |
| periode | string (nullable) | Periode penilaian |
| revisi_dipa | decimal(8,2) | |
| deviasi_hal_iii | decimal(8,2) | |
| nilai_perencanaan | decimal(8,2) | |
| penyerapan | decimal(8,2) | |
| belanja_kontraktual | decimal(8,2) | |
| penyelesaian_tagihan | decimal(8,2) | |
| pengelolaan_up_tup | decimal(8,2) | |
| nilai_pelaksanaan | decimal(8,2) | |
| capaian_output | decimal(8,2) | |
| nilai_hasil | decimal(8,2) | |
| nilai_total | decimal(8,2) | |
| nilai_akhir | decimal(8,2) | |
| raw_data | json | Data mentah asli |

---

## 3. Alur Login

### 3.1 Halaman Login
- Route: `/login` (GET)
- Tampilan form input NIP (18 digit) + tombol submit

### 3.2 Proses Login
1. User memasukkan NIP 18 digit
2. Sistem validasi: required, string, 18 karakter
3. Sistem mencari user di tabel `users` berdasarkan NIP
4. Jika NIP ditemukan -> login langsung (tanpa password)
5. Jika NIP tidak ditemukan -> error "NIP tidak dikenal"
6. Session di-regenerate
7. Redirect ke dashboard

### 3.3 Data User (Dummy)
| NIP | Nama | Role |
|-----|------|------|
| 123456789012345678 | Rizki | admin |
| 223456789012345678 | Rasendriya | admin |
| 323456789012345678 | Indraprakoso | admin |

### 3.4 Role & Hak Akses
| Role | Akses |
|------|-------|
| admin | Full akses: lihat dashboard, input/import data, hapus snapshot |
| operator | Lihat dashboard + input/import data (via middleware `can.input`) |
| viewer | Lihat dashboard saja (tidak bisa input data) |

### 3.5 Logout
- Route: `/logout` (POST)
- Menghapus session dan redirect ke halaman login

---

## 4. Alur Dashboard

### 4.1 Tampilan Utama
Setelah login, user melihat:
- Greeting "Selamat datang, {Nama}!"
- Dropdown filter tanggal snapshot
- 4 Kartu Statistik: Pagu Anggaran, Total Realisasi, Sisa Anggaran, Persentase
- Navigasi sidebar dengan menu-menu data

### 4.2 Filter Tanggal
- Dropdown berisi daftar tanggal snapshot yang tersedia
- Pilih tanggal -> halaman reload menampilkan data tanggal tersebut
- Default: snapshot terbaru

### 4.3 Halaman Data
| Menu | Key Database | Tipe Visualisasi |
|------|-------------|-----------------|
| Ikhtisar | — | Kartu statistik + diagram pie realisasi |
| IPA KL | ikpa_scores (scope=kl) | Tabel nilai IPA |
| IPA Eselon 1 | ikpa_scores (scope=eselon1) | Tabel nilai IPA |
| Realisasi Eselon 1 | budget_realizations (category=eselon1) | Tabel pagu/realisasi |
| Realisasi Satker | budget_realizations (category=satker) | Tabel pagu/realisasi |
| Realisasi Sumber Dana | budget_realizations (category=sumber_dana) | Tabel pagu/realisasi |
| Realisasi Per Kegiatan | budget_realizations (category=jenis_kegiatan) | Tabel pagu/realisasi |
| Realisasi Per Kewenangan | budget_realizations (category=jenis_kewenangan) | Tabel pagu/realisasi |
| Deviasi | deviasi_rpds | Tabel deviasi per unit |
| Peringkat KL | report_snapshots.peringkat_kl | Tampilan peringkat |

### 4.4 Diagram Pie
Halaman Ikhtisar menampilkan diagram pie realisasi belanja per Eselon 1 (SVG interaktif: hover untuk detail).

### 4.5 Dark/Light Mode
Tombol toggle di pojok kanan atas navbar untuk mengganti tema gelap/terang (disimpan di localStorage).

---

## 5. Alur Import Data

### 5.1 Akses
Halaman import hanya bisa diakses oleh user dengan role **admin** atau **operator** (diperiksa oleh middleware `EnsureCanInput`).

### 5.2 Form Input
- Route: GET `/import`
- Form berisi:
  - Tanggal Snapshot (date picker)
  - Periode Bulan (text, default "September")
  - Upload File (.xlsx atau .json) ATAU paste JSON content
  - Peringkat KL (opsional, default 55)

### 5.3 Proses Import
1. Validasi input
2. Jika file:
   - .json: dibaca langsung
   - .xlsx: dikonversi via Python script `convert_excel.py` (jika ada)
3. Jika JSON content: decode langsung
4. Data diproses dalam transaksi database:
   - Buat/update `report_snapshots`
   - Insert/update `budget_realizations` (per kategori)
   - Insert/update `deviasi_rpds`
   - Insert/update `ikpa_scores` (kl dan eselon1)
5. Commit transaksi
6. Redirect ke dashboard dengan data baru

### 5.4 Hapus Snapshot
- Khusus admin: tombol hapus di daftar snapshot
- Route: DELETE `/import/{snapshot}`
- Menghapus snapshot beserta seluruh data relasi (cascade)

---

## 6. Deployment & Infrastruktur

### 6.1 Server
- **Host:** TrueNAS SCALE (Lenovo ThinkServer)
- **Path:** `/mnt/OMRASEND_DATA/AKU_WEB/rokuone_laravel`
- **Container:** `rokuone_laravel` (port 8001 -> 8000)
- **Docker:** Build dari Dockerfile di repo

### 6.2 Database
- SQLite: `database/database.sqlite` (di dalam container)
- File tidak ikut git (terdaftar di `.gitignore`)

### 6.3 Update Manual
```bash
# Di NAS
cd /mnt/OMRASEND_DATA/AKU_WEB/rokuone_laravel
git pull

# Masuk ke container
docker exec -it rokuone_laravel php artisan migrate --force
docker exec -it rokuone_laravel php artisan db:seed --class=DatabaseSeeder --force
docker exec -it rokuone_laravel php artisan optimize:clear
```

### 6.4 Development Lokal (PC)
```bash
cd "D:/File Lokal/Project_Laravel/rokuone_laravel"
composer install
php artisan migrate
php artisan db:seed
php artisan serve
```

---

## 7. Struktur File Penting

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php       # Login/logout logic
│   │   ├── DashboardController.php   # Dashboard data logic
│   │   ├── ImportController.php      # Import data logic
│   │   └── PageController.php
│   └── Middleware/
│       └── EnsureCanInput.php        # Cek role admin/operator
├── Models/
│   ├── User.php                      # Model user + role check
│   ├── ReportSnapshot.php            # Model snapshot
│   ├── BudgetRealization.php         # Model realisasi
│   ├── DeviasiRpd.php                # Model deviasi
│   └── IkpaScore.php                 # Model IPA
└── helpers.php                       # Fungsi formatRp(), formatPct()
database/
├── migrations/
│   ├── 0001_01_01_000000_create_users_table.php
│   ├── 2026_10_30_020101_create_rokuone_tables.php
│   └── 2026_11_23_000001_add_nip_to_users_table.php
├── seeders/
│   ├── DatabaseSeeder.php            # Seeder utama (3 user dummy)
│   └── RokuoneDataSeeder.php         # Seeder data snapshot
└── database.sqlite                   # Database (tidak di-git)
resources/views/
├── auth/login.blade.php              # Halaman login
├── layouts/app.blade.php             # Layout utama (navbar, sidebar, footer, theme toggle)
├── dashboard/index.blade.php         # Dashboard utama
├── dashboard.blade.php               # Legacy dashboard (PHP native, tidak dipakai)
├── import/index.blade.php            # Halaman import data
├── home.blade.php                    # Halaman home
├── welcome.blade.php                 # Halaman welcome
├── devices/index.blade.php           # (Tidak aktif)
└── devices/show.blade.php            # (Tidak aktif)
routes/
└── web.php                           # Route definitions
Dockerfile                             # Build image container
docker-compose.yml                     # (Di NAS, tidak di repo)
```

---

## 8. Catatan Penting

1. **Tidak ada password** — login hanya menggunakan NIP 18 digit. Keamanan bergantung pada kerahasiaan NIP.
2. **SQLite** — database file-based, backup dengan menyalin `database/database.sqlite`.
3. **Data snapshot** — setiap import menambah baris baru di `report_snapshots`. Data lama tetap tersimpan.
4. **User dummy** — hanya 3 user admin. Untuk menambah user baru, buat seeder baru atau insert manual via tinker: `php artisan tinker --execute="\App\Models\User::create(['nip'=>'...','name'=>'...','role'=>'admin'])"`.
5. **Dark/Light theme** — disimpan di `localStorage` per browser.
6. **Repo GitHub:** `https://github.com/omrasend/rokuone_laravel` — file database, vendor, dan .env tidak ikut push.

---

*Dokumentasi disusun untuk keperluan mata kuliah Pemrograman Web — Front, Back, End*
*Politeknik Negeri Jakarta, Semester 3 TIK TMJ*