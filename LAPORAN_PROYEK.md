# DOKUMENTASI & LAPORAN PORTING ROKUONE LARAVEL

Proyek ini adalah hasil migrasi sistem pelaporan dashboard keuangan **RokuONE** (Biro Keuangan dan Pengelolaan BMN) dari sistem native PHP (flat JSON/Excel) ke arsitektur modern berbasis **Laravel** dan database **SQLite**.

---

## 1. KREDENSIAL AKUN TESTING

Sistem menggunakan role-based access control (RBAC). Telah disediakan 3 akun bawaan untuk pengujian:

| Role | Nama Pengguna | Alamat Email | Kata Sandi | Hak Akses |
|---|---|---|---|---|
| **Admin** | Administrator Keuangan | `admin@rokuone.local` | `admin123!` | Lihat dashboard, unggah/input data baru, hapus snapshot data. |
| **Operator** | Operator Input Data | `operator@rokuone.local` | `operator123!` | Lihat dashboard, unggah/input data baru (Excel / JSON). |
| **Viewer** | Tamu / Pimpinan | `viewer@rokuone.local` | `viewer123!` | Hanya melihat dashboard laporan. Ditolak (403 Forbidden) jika akses form input. |

> **Catatan Kemudahan:** Pada halaman login (`/login`), terdapat tombol **Quick Login** sekali-klik untuk otomatis mengisi form login dengan masing-masing role di atas.

---

## 2. CARA MENJALANKAN SECARA LOKAL

### Menjalankan Server Aplikasi
Masuk ke direktori proyek dan jalankan PHP development server:
```bash
cd /home/omrasend/File_lokal/Project_Laravel/rokuone_laravel
php artisan serve
```
Akses aplikasi melalui browser:
- **Dashboard Utama (Publik):** `http://127.0.0.1:8000`
- **Halaman Login:** `http://127.0.0.1:8000/login`
- **Menu Input / Kelola Data:** `http://127.0.0.1:8000/import` (Wajib login Admin atau Operator)

### Reset & Seed Ulang Database (Jika Diperlukan)
Jika database ingin di-reset kembali ke kondisi awal dengan data snapshot riil yang sudah ter-seeding:
```bash
php artisan migrate:fresh --seed
```

### Menjalankan Automated Test (Pest)
Untuk memastikan seluruh proteksi route dan role berjalan dengan benar:
```bash
php artisan test
```

---

## 3. STRUKTUR DATABASE (SQLITE)

File database terletak di: `database/database.sqlite`

### Tabel Utama:
1. **`users`**
   - Menyimpan akun pengguna beserta atribut `role` (`admin`, `operator`, `viewer`).
2. **`report_snapshots`**
   - Menyimpan metadata laporan per tanggal (`snapshot_date`), periode (misal: September), peringkat KL, serta total agregat pagu, realisasi, sisa, dan persentase serapan.
3. **`budget_realizations`**
   - Menyimpan breakdown realisasi anggaran dengan kolom: `category` (`bagian_anggaran`, `eselon1`, `satker`, `jenis_kewenangan`, `sumber_dana`, `jenis_kegiatan`), `kode`, `nama`, `pagu`, `realisasi`, `sisa`, `persentase`, dan breakdown rincian jenis belanja dalam format JSON.
4. **`deviasi_rpds`**
   - Menyimpan rincian target & deviasi bulanan RPD (Januari s.d. Desember) per unit kerja untuk kategori: `total`, `pegawai`, `barang`, dan `modal`.
5. **`ikpa_scores`**
   - Menyimpan seluruh indikator kinerja pelaksanaan anggaran: Revisi DIPA, Deviasi Halaman III DIPA, Penyerapan Anggaran, Belanja Kontraktual, Penyelesaian Tagihan, Pengelolaan UP/TUP, Capaian Output, serta Nilai Akhir IKPA tingkat Kementerian maupun Eselon 1.

---

## 4. DAFTAR ROUTING & AKSES PERMISSION

| Method | URI | Nama Route | Middleware / Proteksi | Deskripsi |
|---|---|---|---|---|
| `GET` | `/` | `dashboard` | Publik (Guest / Viewer) | Menampilkan dashboard utama dengan filter tanggal & kategori laporan. |
| `GET` | `/login` | `login` | `guest` | Formulir masuk sistem dengan preset quick login. |
| `POST` | `/login` | `login.post` | `guest` | Memproses autentikasi pengguna. |
| `POST` | `/logout` | `logout` | `auth` | Keluar dari sesi login. |
| `GET` | `/import` | `import.index` | `auth`, `can.input` | Halaman form input data dan riwayat snapshot database. |
| `POST` | `/import` | `import.store` | `auth`, `can.input` | Memproses unggahan file Excel (.xlsx) / JSON ke database SQLite. |
| `DELETE` | `/import/{snapshot}` | `import.destroy` | `auth`, `can.input` (Admin) | Menghapus arsip snapshot tertentu dari database. |

---

## 5. FITUR FRONTEND & UI

- **Mode Tampilan:** Mendukung Dark Mode dan Light Mode (tersimpan otomatis di browser).
- **Snapshot Switcher:** Dropdown interaktif di bagian atas untuk berpindah antar tanggal laporan yang tersimpan di database SQLite tanpa reload berulang.
- **KPI Real-Time:** 4 Card ringkasan anggaran (Pagu, Realisasi, Sisa, Persentase Serapan) dengan warna status serapan otomatis.
- **Visualisasi Komposisi:** Tabel persentase proporsi serapan anggaran per unit Eselon 1 pada menu Ikhtisar.
- **Peringkat KL:** Halaman piala khusus menampilkan posisi peringkat nasional Kementerian Desa dan PDT (#55).
