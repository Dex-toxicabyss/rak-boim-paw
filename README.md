

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/rak-boim-horizontal-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="public/images/brand/rak-boim-horizontal-light.svg">
    <img src="public/images/brand/rak-boim-horizontal-light.svg" alt="Rak Boim — SIM-Gudang Laundry" width="320">
  </picture>
</p>

<p align="center">
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-11.x-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2+"></a>
  <a href="https://www.mysql.com"><img src="https://img.shields.io/badge/MySQL-8.0+-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL"></a>
  <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/Tailwind_CSS-Offline_Ready-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-1B2A4A?style=flat-square" alt="License: MIT"></a>
</p>

---

## Tentang Rak Boim (SIM-Gudang Laundry)

**Rak Boim** adalah sistem informasi manajemen penyimpanan rak dan penelusuran cucian berbasis web untuk **Mr. Boim Laundry**. Aplikasi ini menggantikan pencatatan buku fisik dengan pelacakan lokasi rak berbasis slot, perhitungan tarif otomatis (paket kiloan, *express*, dan 23 item satuan), serta pencarian cepat menggunakan **4 digit terakhir nomor telepon pelanggan** dalam hitungan detik.

> **Tugas Besar Pengembangan Aplikasi Website (PAW)**  
> Program Studi S1 Sistem Informasi — Telkom University Kampus Jakarta (2026)

---

## Fitur Utama

- **Otentikasi & Kontrol Akses Peran (`RoleCheck`)**: Pemisahan hak akses antara **Pemilik** (akses penuh data master, manajemen akun, penghapusan transaksi, dan laporan keuangan) dan **Staf Kasir/Gudang** (operasional input, penataan rak, verifikasi setrika, dan serah terima) dengan proteksi `HTTP 403`.
- **Manajemen Kapasitas Rak Otomatis**: Pemantauan beban simpan (`current_load_kg` vs `max_capacity_kg`) dengan sinkronisasi status rak otomatis (`tersedia` $\leftrightarrow$ `penuh`, serta penguncian rak `perbaikan`).
- **Transaksi Cucian & Kalkulasi Tarif Otomatis**: Perhitungan `total_price` berbasis aturan minimum berat (`min_weight_kg`, minimal 2 Kg untuk kiloan), kuantitas satuan, dan biaya tambahan layanan antar-jemput (`+Rp 10.000`).
- **Pencarian Cepat 4 Digit Nomor HP**: Pencarian instan bundel cucian berdasarkan 4 digit akhir nomor telepon pelanggan lengkap dengan *highlight* nomor rak dan status pembayaran.
- **Log Serah Terima & Verifikasi Setrika (`storage_logs`)**: Pencatatan riwayat pergerakan bundel (`masuk`, `pindah`, `ambil`), verifikasi berat pasca-setrika, dan nama petugas setrika (`ironer_name`).
- **Laporan & Ekspor Offline**: Rekap transaksi terfilter rentang tanggal dengan dukungan **Export CSV** (`StreamedResponse`) dan **Cetak Laporan PDF** (`barryvdh/laravel-dompdf`).
- **Halaman Cek Status Publik (`/cek-cucian`)**: Pelanggan dapat memantau progres cucian dan lokasi rak tanpa login dengan perlindungan privasi *masking* nomor telepon.

---

## Skema Database & Arsitektur

Sistem dibangun di atas **5 tabel relasional MySQL** dengan integritas referensial ketat (`ON DELETE RESTRICT` pada data master dan `ON DELETE CASCADE` pada riwayat log):

| Tabel | Kategori | Fungsi Utama |
| :--- | :--- | :--- |
| `users` | Master | Akun pengguna sistem (`pemilik` dan `staf`) |
| `racks` | Master | Data lemari, kolom rak, kapasitas maksimal (Kg), dan beban aktif |
| `service_categories` | Master | Katalog tarif kiloan, *express*, dan 23 jenis item satuan |
| `laundry_storages` | Transaksi Inti | Nota penyimpanan cucian, relasi rak & layanan, total biaya, dan status |
| `storage_logs` | Audit Trail | Riwayat masuk/pindah/ambil bundel, berat terverifikasi, dan petugas setrika |

Dokumentasi teknis lengkap tersedia di root repositori:
- [`PRD.md`](PRD.md) — Spesifikasi kebutuhan produk dan kontrak skema database
- [`DESIGN.md`](DESIGN.md) — Token antarmuka Apple HIG & panduan identitas visual *Mata Boim*
- [`AGENTS.md`](AGENTS.md) — Alur kerja *checkpoint* dan pembagian modul tim
- [`EDGE-CASES-FLOWS.md`](EDGE-CASES-FLOWS.md) — Penanganan validasi dan *edge cases*

---

## Instalasi Lokal (Quick Start)

### Prasyarat
- PHP `>= 8.2`
- Composer
- MySQL `>= 8.0` / MariaDB
- Node.js & NPM (untuk kompilasi aset Tailwind CSS lokal)

### Langkah Setup

```bash
# 1. Clone repositori
git clone https://github.com/Dex-toxicabyss/rak-boim-paw.git
cd rak-boim-paw

# 2. Install dependensi PHP & frontend
composer install
npm install && npm run build

# 3. Salin konfigurasi environment & generate application key
cp .env.example .env
php artisan key:generate

# 4. Pastikan database `rak_boim` sudah dibuat di MySQL, lalu jalankan migrasi & seeder
php artisan migrate:fresh --seed

# 5. Jalankan server pengembangan lokal
php artisan serve
```

Buka aplikasi di browser melalui **`http://127.0.0.1:8000`**.

---

## Akun Demo (`DatabaseSeeder`)

| Role | Email | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `pemilik@mrboim.test` | `password` | Akses penuh (Master Data, User, Laporan CSV/PDF, Hapus Transaksi) |
| **Staf** | `staf@mrboim.test` | `password` | Operasional Gudang (Input Cucian, Pindah Rak, Verifikasi Setrika, Serah Terima) |

---

## Tim Pengembang & Pembagian Modul

| Anggota | Branch Git | Tanggung Jawab Modul |
| :--- | :--- | :--- |
| **Raffata** | `feature/raffata-auth-dashboard` | Otentikasi Session, Middleware `RoleCheck`, Dashboard KPI, & Master Users |
| **Dyandra** | `feature/dyandra-storages` | Transaksi Inti (`laundry_storages`), Kalkulasi Harga, & Pencarian 4 Digit HP |
| **Syahdan** | `feature/syahdan-racks-ui` | Master Layout (`layouts/app.blade.php`), Master Rak, & Halaman Publik `/cek-cucian` |
| **Adhwa** | `feature/adhwa-services-seeder` | Master Paket Layanan & Tarif (23 Item Satuan) serta `DatabaseSeeder` |
| **Jefri** | `feature/jefri-logs-reports` | Log Serah Terima & Setrika (`storage_logs`), Laporan, & Export CSV/PDF |

### Alur Kontribusi Git
1. Tarik pembaruan terbaru dari `main` (`git checkout main && git pull origin main`).
2. Bekerja hanya di *branch* fitur dan folder `resources/views/<modul>/` masing-masing.
3. Gunakan format *Conventional Commits* (`feat(...)`, `fix(...)`, `chore(...)`, `style(...)`).
4. Gabungkan ke `main` melalui **Pull Request** setelah lolos pengujian lokal.

---

## Lisensi

Proyek **Rak Boim (SIM-Gudang Laundry)** dirilis di bawah lisensi [MIT License](LICENSE).
