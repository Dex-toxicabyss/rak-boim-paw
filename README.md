<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/rak-boim-horizontal-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="public/images/brand/rak-boim-horizontal-light.svg">
    <img src="public/images/brand/rak-boim-horizontal-light.svg" alt="Rak Boim — SIM-Gudang Laundry" width="320">
  </picture>
</p>

<p align="center">
  <strong>Sistem Informasi Manajemen Penyimpanan Rak &amp; Pelacakan Cucian Berbasis Kode Lacak</strong><br>
  <sub>Mr. Boim Laundry &middot; Apple Titanium Monochrome Glass UI</sub>
</p>

<p align="center">
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+"></a>
  <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/Tailwind_CSS-v4_%2B_Vite_8-1D1D1F?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4"></a>
  <a href="https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474"><img src="https://img.shields.io/badge/Figma-Prototype_V2-1D1D1F?style=flat-square&logo=figma&logoColor=white" alt="Figma Prototype V2"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-1D1D1F?style=flat-square" alt="License: MIT"></a>
</p>

---

## Tentang Rak Boim (SIM-Gudang Laundry)

**Rak Boim** adalah aplikasi web **SIM-Gudang Laundry** untuk **Mr. Boim Laundry** yang menggantikan pencatatan buku fisik menjadi sistem terintegrasi berbasis slot rak, pemantauan kapasitas gudang secara *real-time*, kontrol akses multi-peran (*RBAC*), serta penelusuran publik menggunakan **Nomor Nota (`RB-*`)** dan **Kode Lacak (`TRK-*`)**.

> **Tugas Besar Pengembangan Aplikasi Website (PAW)**  
> Program Studi S1 Sistem Informasi — Telkom University Kampus Jakarta (2026)

---

## Aktor & Hak Akses (`RoleCheck`)

| Aktor / Peran | Login? | Hak Akses Utama |
| :--- | :---: | :--- |
| **Warga (Publik)** | Tidak | Melacak status cucian dan posisi rak melalui halaman publik `/cek-cucian` menggunakan Nomor Nota atau Kode Lacak (`TRK-*`). |
| **Kasir (`kasir`)** | Ya | Dashboard ringkas & operasional harian gudang (input cucian, perbarui status ambil), serta mengajukan permintaan hapus (*tidak dapat menghapus langsung*). |
| **Manajemen Gudang (`manajemen_gudang`)** | Ya | Operasional gudang penuh, pemindahan rak, manajemen slot Master Rak, histori penyimpanan, serta menyetujui/menolak pengajuan hapus dari Kasir. |
| **Pemilik (`pemilik`)** | Ya | Seluruh hak akses Manajemen Gudang ditambah pengelolaan Layanan & Tarif, Manajemen Akun & Peran (`/users`), serta kontrol penuh penghapusan data. |

---

## Fitur Utama

- **Otentikasi Sesi & Guard `RoleCheck`:** Login/logout terenkripsi Bcrypt dengan validasi status akun aktif (`is_active`), proteksi middleware `role:*` di [bootstrap/app.php](bootstrap/app.php), dan halaman `HTTP 403` khusus saat peran tidak berwenang.
- **Dashboard Bento Grid Sesuai Peran (`/dashboard`):** Query defensif berbasis `Schema::hasTable` / `Schema::hasColumn`, 4 kartu KPI (`1` Smoked Obsidian + `3` Glass Cards), **Monitor Beban Rak** batang vertikal CSS murni (tanpa Chart.js; slot `0%` tampil kosong bersih), progress kapasitas gudang, dan tabel **Daftar Cucian Aktif di Gudang**.
- **Manajemen Akun & Peran (`/users` — Eksklusif Pemilik):** CRUD akun staf (`kasir` dan `manajemen_gudang`), toggle aktif/nonaktif akun, serta **Self-Protection Guard** (Pemilik dicegah menonaktifkan akun sendiri atau menurunkan peran sendiri dengan tombol `Akun Anda` berstatus *disabled*).
- **Manajemen Kapasitas Rak (`racks`):** Pemantauan beban simpan (`current_load_kg` vs `max_capacity_kg`) dan sinkronisasi status otomatis (`tersedia` ↔ `penuh` serta status `perbaikan`).
- **Transaksi Gudang & Alur Persetujuan Hapus:** Pencatatan cucian berbasis Nomor Nota & Kode Lacak, pengajuan hapus dari Kasir, verifikasi persetujuan hapus oleh Manajemen/Pemilik, log pergerakan rak, serta ekspor laporan.

---

## Arsitektur & Desain UI (*Apple Titanium Monochrome Glass*)

Antarmuka dibangun dengan **Tailwind CSS v4 + Pure CSS Keyframes + Vanilla JS ringan** tanpa library chart/ikon eksternal berat:

- **Backdrop & Material Kaca:** Kanvas Titanium `#D6D8DC` dengan 4 orb studio netral (`blur-[100px]`), shell `.glass-outer-frame`, permukaan kartu refraktif `.glass-surface`, dan kartu KPI utama `.glass-kpi-obsidian`.
- **Disiplin 92% Monokrom:** Aksen utama, tombol aksi primer, dan angka KPI memakai Obsidian `#1D1D1F`; badge status memakai pill kaca netral dengan titik semantik `6px` (`#D97706`, `#15803D`, `#D70015`).
- **Identitas Visual *Boim Unit v3*:** Komponen Blade [`<x-brand-logo />`](resources/views/components/brand-logo.blade.php) dan [`public/favicon.svg`](public/favicon.svg) berbasis path SVG *evenodd* agar tajam di ukuran `16px` maupun `44px`.
- **Tipografi Lokal Offline-Ready:** Font `Plus Jakarta Sans` (UI) dan `JetBrains Mono` (Nomor Nota, Kode Lacak, Kode Rak, Berat/Qty) di-bundle lokal melalui Vite.
- **Prototype Desain:** [Figma — Glassy Dashboard V2 (Apple Titanium Monochrome)](https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474).

---

## Skema Database Inti

| Tabel | Kategori | Fungsi Utama |
| :--- | :--- | :--- |
| `users` | Master | Akun pengguna (`role`: `pemilik`, `manajemen_gudang`, `kasir`) & status `is_active` |
| `racks` | Master | Slot rak gudang (`RAK-01..06`), kapasitas maksimal (Kg), beban aktif, dan status |
| `service_categories` / `services` | Master | Katalog layanan & tarif (kiloan, *express*, dan satuan) |
| `laundry_items` / `laundry_storages` | Transaksi Inti | Nota cucian, pelanggan, kode lacak (`TRK-*`), relasi rak & layanan, total biaya, dan status |
| `delete_requests` / `storage_logs` | Audit & Log | Pengajuan hapus dari Kasir, persetujuan Manajemen/Pemilik, dan riwayat perpindahan rak |

---

## Instalasi Lokal (Quick Start)

### Prasyarat
- **PHP** `>= 8.3`
- **Composer**
- **SQLite** *(default di `.env.example`)* atau **MySQL `>= 8.0`** *(opsional untuk server produksi)*
- **Node.js & NPM** *(untuk kompilasi aset Tailwind CSS v4 + Vite 8)*

### Langkah Setup

```bash
# 1. Clone repositori
git clone https://github.com/Dex-toxicabyss/rak-boim-paw.git
cd rak-boim-paw

# 2. Install dependensi PHP & frontend, lalu build aset lokal
composer install
npm install && npm run build

# 3. Salin konfigurasi environment & generate application key
cp .env.example .env
php artisan key:generate

# 4. Jalankan migrasi & seeder demo (default SQLite langsung berjalan tanpa setup database manual)
php artisan migrate:fresh --seed

# 5. Jalankan server pengembangan lokal
php artisan serve
```

> Catatan: Jika ingin memakai MySQL, ubah konfigurasi `DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env` sebelum langkah `php artisan migrate:fresh --seed`.

Buka aplikasi di browser melalui **`http://127.0.0.1:8000`**.

---

## Akun Demo (`DatabaseSeeder`)

Semua akun demo memakai kata sandi **`password123`** (di-seed secara *idempotent* lewat [`DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php)):

| Peran | Email | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `pemilik@boimlaundry.test` | `password123` | Akses penuh (Dashboard, Manajemen Akun `/users`, Master Data, Approval Hapus, Laporan) |
| **Manajemen Gudang** | `gudang@boimlaundry.test` | `password123` | Operasional gudang, Master Rak, Pindah Rak, Histori, Persetujuan Hapus (`/users` ditolak `403`) |
| **Kasir** | `kasir@boimlaundry.test` | `password123` | Dashboard & operasional cucian harian + ajuan hapus (`/users` ditolak `403`) |

---

## Pengujian Otomatis (`PHPUnit`)

Seluruh logika zona Auth, RBAC, Dashboard defensif, dan Manajemen Akun diuji pada [`AuthAndUserManagementTest.php`](tests/Feature/AuthAndUserManagementTest.php) menggunakan SQLite `:memory:` (`RefreshDatabase`):

```bash
php artisan test
```

Cakupan pengujian saat ini (**8 tests, 107 assertions**):
1. Idempotensi `DatabaseSeeder` & login sukses untuk 3 peran aktif (`pemilik`, `manajemen_gudang`, `kasir`) -> redirect `/dashboard`.
2. Penolakan login untuk kata sandi salah, akun nonaktif (`is_active = false`), serta pemutusan sesi oleh `RoleCheck` saat akun dinonaktifkan.
3. Proteksi `HTTP 403 Forbidden` pada seluruh route `/users*` untuk `kasir` dan `manajemen_gudang`.
4. Alur penuh Pemilik menambah akun staf, mengubah peran tanpa wajib ganti sandi, lalu menonaktifkan akun staf hingga gagal login kembali.
5. **Self-Protection Guard:** penolakan menonaktifkan atau menurunkan peran akun Pemilik sendiri beserta verifikasi label tombol *disabled* `Akun Anda` di `/users`.
6. Verifikasi Dashboard mode defensif (saat tabel tim lain belum terpasang) maupun saat tabel transaksi & rak terisi (`0%` bar kosong bersih tanpa titik sisa).

---

## Tim Pengembang & Pembagian Modul

| Anggota | Branch Git | Tanggung Jawab Modul | Status |
| :--- | :--- | :--- | :--- |
| **Raffata** | `feature/raffata-auth-dashboard` | UI Design System & Logo SVG, Shared Layouts, Demo Seeder, Auth (`RoleCheck` 403), Dashboard Bento Grid, & Manajemen User | Merged ke `main` |
| **Syahdan** | `feature/syahdan-racks-ui` | Master Rak (`/racks`) & Halaman Lacak Publik (`/cek-cucian`) | Dalam pengembangan |
| **Dyandra** | `feature/dyandra-storages` | Transaksi Inti (`laundry_storages`), Pembayaran, Serah Terima, & Ajukan Hapus | Dalam pengembangan |
| **Adhwa** | `feature/adhwa-services-seeder` | Master Layanan & Tarif (`service_categories`) & Verifikasi/Eksekusi Hapus | Dalam pengembangan |
| **Jefri** | `feature/jefri-logs-reports` | Penempatan/Pindah Rak, Histori Penyimpanan (`storage_logs`), & Laporan/Ekspor | Dalam pengembangan |

### Alur Kontribusi Git
1. Tarik pembaruan terbaru dari `main` (`git checkout main && git pull origin main`).
2. Bekerja hanya di branch fitur dan folder modul masing-masing dengan guard `Route::has(...)` untuk link lintas modul.
3. Gunakan format *Conventional Commits* (*Atomic Commits*) dan pastikan `php artisan test` serta `npm run build` lulus sebelum merge/PR ke `main`.

---

## Lisensi

Proyek **Rak Boim (SIM-Gudang Laundry)** dirilis di bawah lisensi [MIT License](LICENSE).
