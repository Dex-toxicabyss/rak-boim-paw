<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/rak-boim-horizontal-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="public/images/brand/rak-boim-horizontal-light.svg">
    <img src="public/images/brand/rak-boim-horizontal-light.svg" alt="Rak Boim — SIM-Gudang Laundry" width="300">
  </picture>
</p>

<h1 align="center">Rak Boim — SIM-Gudang Laundry</h1>

<p align="center">
  <strong>Aplikasi manajemen rak gudang laundry dan pelacakan cucian pelanggan berbasis kode lacak.</strong><br>
  <sub>Mr. Boim Laundry · True Monochrome Apple Liquid Glass UI · S1 Sistem Informasi Telkom University Jakarta</sub>
</p>

<p align="center">
  <a href="https://rak-boim-app-production.up.railway.app"><img src="https://img.shields.io/badge/Live_Demo-Railway_Docker-15803D?style=flat-square&logo=railway&logoColor=white" alt="Live Demo Railway Docker"></a>
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13.x-1D1D1F?style=flat-square&logo=laravel&logoColor=FF2D20" alt="Laravel 13"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.3+-1D1D1F?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+"></a>
  <a href="tests/Feature"><img src="https://img.shields.io/badge/PHPUnit-17_passed_(315_assertions)-15803D?style=flat-square&logo=phpunit&logoColor=white" alt="PHPUnit 17 passed, 315 assertions"></a>
  <a href="https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474"><img src="https://img.shields.io/badge/Figma-Prototype_V2-1D1D1F?style=flat-square&logo=figma&logoColor=white" alt="Figma Prototype V2"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-1D1D1F?style=flat-square" alt="License: MIT"></a>
</p>

<p align="center">
  <a href="#ringkasan-proyek">Ringkasan</a> ·
  <a href="#live-demo--status-modul">Live Demo</a> ·
  <a href="#arsitektur--file-utama">Arsitektur</a> ·
  <a href="#quick-start">Quick Start</a> ·
  <a href="#variabel-environment">Environment</a> ·
  <a href="#akun-demo--keamanan">Akun Demo</a> ·
  <a href="#troubleshooting--catatan-penting">Troubleshooting</a> ·
  <a href="#tim-pengembang--alur-git">Tim & Git</a>
</p>

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/readme-hero-3d-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="public/images/brand/readme-hero-3d-light.svg">
    <img src="public/images/brand/readme-hero-3d-light.svg" alt="Rak Boim — True Monochrome Apple Liquid Glass 3D Preview" width="100%">
  </picture>
</p>

---

## Ringkasan Proyek

**Rak Boim** menggantikan pencatatan buku fisik di **Mr. Boim Laundry** yang rentan terhadap nota terselip, penumpukan rak melebihi kapasitas, dan penghapusan data tanpa riwayat yang jelas. Aplikasi ini membagi hak akses untuk **Kasir**, **Manajemen Gudang**, dan **Pemilik**, sekaligus menyediakan halaman pelacakan mandiri bagi pelanggan tanpa perlu login menggunakan nomor nota maupun kode lacak.

- **Konteks Proyek:** Tugas Besar Pengembangan Aplikasi Website (PAW) — S1 Sistem Informasi, Telkom University Kampus Jakarta (2026).
- **Desain & Bahasa:** Antarmuka web dibuat berbahasa Inggris mengikuti [Figma Prototype V2 — True Monochrome Apple Liquid Glass](https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474), dengan Tailwind CSS v4, Vite 8, serta CSS dan JavaScript vanilla ringan. Dokumentasi proyek ditulis dalam bahasa Indonesia agar selaras dengan laporan PAW.

---

## Live Demo & Status Modul

Branch `main` dideploy otomatis ke **Railway** menggunakan **Docker** ([`Dockerfile`](Dockerfile) dan [`railway.toml`](railway.toml)) dengan database **MySQL**:

| Akses | URL Publik | Status | Keterangan |
| :--- | :--- | :---: | :--- |
| **Portal Staf (Login)** | https://rak-boim-app-production.up.railway.app/login | **Live** | Halaman masuk untuk Pemilik, Manajemen Gudang, atau Kasir ([Akun Demo](#akun-demo--keamanan)) |
| **Lacak Cucian Publik** | https://rak-boim-app-production.up.railway.app/cek-cucian | **Live (UI)** | Pelacakan status cucian pelanggan tanpa login; hasil nota aktif setelah tabel transaksi digabung |
| **Healthcheck & Halaman Utama** | https://rak-boim-app-production.up.railway.app | **Live** | Mengarahkan otomatis sesuai status login dan menyediakan healthcheck di `/up` |

### Status Modul Saat Ini

| Modul | Status di `main` | Ringkasan Fitur |
| :--- | :---: | :--- |
| **Autentikasi & Hak Akses** | **Live** | Login dengan verifikasi kata sandi dan status aktif akun, pembatasan percobaan login (maksimal 6 kali per menit), pembatasan peran per rute, serta perlindungan agar Pemilik tidak menonaktifkan akunnya sendiri |
| **Dashboard & Monitor Rak** | **Live** | Ringkasan 4 indikator utama, grafik batang horizontal beban 6 rak awal (`RAK-01` sampai `RAK-06`, total kapasitas 100 kg), pilihan tampilan daftar atau papan (`List` / `Board`), dan pencarian cepat (`Ctrl+K`) |
| **Manajemen Akun (`/users`)** | **Live** | Tambah akun staf, ubah peran, dan aktifkan atau nonaktifkan akun khusus oleh Pemilik |
| **Master Rak (`/racks`) & `/cek-cucian`** | **Live** | Tambah, ubah, cari, filter, dan aktif/nonaktifkan rak dengan proteksi beban aktif, serta halaman pelacakan publik |
| **Transaksi, Pindah Rak, Approval Hapus, Layanan & Laporan** | **In Progress** | Sedang dikerjakan pada branch masing-masing anggota tim sebelum digabungkan ke `main` |

---

## Arsitektur & File Utama

```mermaid
flowchart LR
    subgraph Aktor
        W["Warga / Publik"]
        K["Kasir"]
        G["Manajemen Gudang"]
        P["Pemilik"]
    end

    subgraph Guard["Laravel 13 · Routing & RBAC"]
        PUB["/cek-cucian (Publik)"]
        AUTH["Auth & Status Aktif"]
        RC{"Middleware RoleCheck"}
    end

    subgraph Modul["Modul Aplikasi"]
        DASH["Dashboard & Monitor Rak (Live)"]
        WH["Master Rak /racks (Live)"]
        OWN_USERS["Manajemen Akun /users (Live)"]
        TRX["Transaksi & Ajuan Hapus (In Progress)"]
        ADV["Pindah Rak, Layanan, Approval & Laporan (In Progress)"]
    end

    W --> PUB
    K & G & P --> AUTH --> RC
    RC -- "HTTP 403" --> DENY["Halaman Akses Ditolak"]
    RC --> DASH
    RC --> TRX
    RC -- "Gudang / Pemilik" --> WH
    RC -- "Gudang / Pemilik" --> ADV
    RC -- "Pemilik" --> OWN_USERS
```

### Matriks Hak Akses per Peran

| Peran | Perlu Login | Halaman Aktif Saat Ini | Batasan Akses |
| :--- | :---: | :--- | :--- |
| **Warga (Publik)** | Tidak | `/cek-cucian` | Tidak dapat membuka halaman staf; nota yang dihapus tidak ditampilkan |
| **Kasir (`kasir`)** | Ya | `/dashboard` | Tidak dapat menghapus data cucian secara langsung; akses ke `/racks` dan `/users` ditolak (`HTTP 403`) |
| **Manajemen Gudang (`manajemen_gudang`)** | Ya | `/dashboard`, `/racks` | Akses ke halaman manajemen akun (`/users`) ditolak (`HTTP 403`) |
| **Pemilik (`pemilik`)** | Ya | `/dashboard`, `/racks`, `/users` | Tidak dapat menonaktifkan atau menurunkan peran akunnya sendiri |

<details>
<summary><strong>Daftar File Inti & Pemetaan Folder Proyek</strong></summary>

| Path | Peran |
| :--- | :--- |
| [`routes/web.php`](routes/web.php) | Pengaturan rute publik dan pembagian zona tiap anggota tim |
| [`bootstrap/app.php`](bootstrap/app.php) | Pendaftaran middleware `role` dan konfigurasi proxy Railway |
| [`app/Http/Middleware/RoleCheck.php`](app/Http/Middleware/RoleCheck.php) | Pengecekan peran dan status aktif pengguna di setiap halaman terproteksi |
| [`app/Http/Controllers/DashboardController.php`](app/Http/Controllers/DashboardController.php) | Pengolahan statistik dashboard dan kapasitas rak secara defensif terhadap tabel yang belum tersedia |
| [`app/Http/Controllers/PublicTrackingController.php`](app/Http/Controllers/PublicTrackingController.php) | Pencarian status cucian pelanggan berdasarkan kode lacak atau nomor nota |
| [`database/migrations/`](database/migrations) | Struktur tabel `users`, `cache`, `jobs`, dan `rak` |
| [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php) | Pengisian 4 akun demo dan pemanggilan [`RakSeeder.php`](database/seeders/RakSeeder.php) untuk 6 rak awal |
| [`resources/views/`](resources/views) | Tampilan Blade aktif (`auth/`, `layouts/`, `users/`, `racks/`, `public/`, `errors/403.blade.php`, `dashboard.blade.php`) dan 5 folder persiapan modul lanjutan (`laundry-storages/`, `deletion-requests/`, `service-categories/`, `storage-logs/`, `reports/`) |
| [`resources/views/components/brand-logo.blade.php`](resources/views/components/brand-logo.blade.php) | Komponen ikon mesin cuci minimalis serta ikon tab browser [`public/favicon.svg`](public/favicon.svg) |

</details>

---

## Quick Start

### Prasyarat
- **PHP minimal versi 8.3** (dengan ekstensi PDO SQLite/MySQL, mbstring, intl, bcmath, gd, dan zip) serta **Composer**
- **Node.js minimal versi 20 LTS** (disarankan versi 22 LTS seperti di konfigurasi Docker) serta **NPM**
- **SQLite** (bawaan default) atau **MySQL minimal versi 8.0** (opsional)

### 1. Menjalankan Secara Lokal

**Linux / macOS / Git Bash:**
```bash
git clone https://github.com/Dex-toxicabyss/rak-boim-paw.git
cd rak-boim-paw

composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate:fresh --seed

php artisan serve
```

**Windows PowerShell (ganti langkah persiapan `.env` dan SQLite):**
```powershell
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Force database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

**Hasil yang diharapkan:** Server aktif di **`http://127.0.0.1:8000`**. Membuka alamat utama otomatis mengarahkan ke halaman login (`/login`), sementara `/up` dan `/cek-cucian` langsung aktif.

### 2. Menjalankan via Docker

[`Dockerfile`](Dockerfile) memaketkan build aset frontend dan runtime PHP 8.4-FPM + Nginx pada port `8080`. Saat dijalankan, [`docker/entrypoint.sh`](docker/entrypoint.sh) otomatis melakukan migrasi database dan mengisi data demo jika tabel `users` masih kosong:

```bash
# 1. Build image Docker
docker build -t rak-boim-app .

# 2. Jalankan memakai SQLite bawaan container untuk uji coba cepat
docker run --rm -p 8080:8080 -e DB_CONNECTION=sqlite rak-boim-app
```

Setelah container berjalan, buka **`http://127.0.0.1:8080`**. Untuk penggunaan produksi, sertakan variabel `APP_KEY` yang tetap dan kredensial MySQL sesuai tabel di bawah.

---

## Variabel Environment

Daftar variabel konfigurasi utama sesuai [`.env.example`](.env.example), [`AppServiceProvider.php`](app/Providers/AppServiceProvider.php), dan [`docker/entrypoint.sh`](docker/entrypoint.sh):

| Variabel | Wajib | Default / Contoh | Fungsi |
| :--- | :---: | :--- | :--- |
| `APP_KEY` | Ya (Produksi) | Dihasilkan `php artisan key:generate` | Kunci enkripsi sesi dan cookie aplikasi (pada uji Docker lokal tanpa nilai, container membuat kunci sementara saat boot) |
| `APP_URL` | Ya (Produksi) | `https://rak-boim-app-production.up.railway.app` | Alamat utama aplikasi; jika diawali `https://`, redirect dan URL aset dipaksa memakai HTTPS |
| `DB_CONNECTION` | Ya | `sqlite` (lokal) atau `mysql` (produksi) | Jenis koneksi database yang dipakai aplikasi |
| `DB_HOST` | Jika MySQL | `127.0.0.1` | Alamat host server MySQL |
| `DB_PORT` | Jika MySQL | `3306` | Port koneksi server MySQL |
| `DB_DATABASE` | Jika MySQL | `rak_boim` | Nama database tujuan |
| `DB_USERNAME` | Jika MySQL | `root` | Nama pengguna untuk login database MySQL |
| `DB_PASSWORD` | Jika MySQL | *(kosong di lokal)* | Kata sandi database MySQL (di Railway dihubungkan langsung dari service MySQL) |
| `PORT` | Opsional | `8080` | Port server web Nginx di dalam container Docker |
| `APP_FORCE_SEED` | Opsional | `false` | Jika diset `true`, seeder demo dijalankan ulang saat boot container walaupun data akun sudah ada |

---

## Akun Demo & Keamanan

Akun uji berikut diisi otomatis secara idempotent lewat [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php) (beserta 6 rak awal lewat [`database/seeders/RakSeeder.php`](database/seeders/RakSeeder.php)):

| Peran | Email | Password | Skenario Pengujian |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `pemilik@boimlaundry.test` | `password123` | Akses penuh termasuk Manajemen Akun (`/users`) dan Master Rak (`/racks`) |
| **Manajemen Gudang** | `gudang@boimlaundry.test` | `password123` | Akses Dashboard dan Master Rak (`/racks`), tetapi `/users` ditolak (`HTTP 403`) |
| **Kasir** | `kasir@boimlaundry.test` | `password123` | Akses Dashboard ringkas; `/racks` dan `/users` ditolak (`HTTP 403`) |
| **Nonaktif (Uji Blokir)** | `nonaktif@boimlaundry.test` | `password123` | Akun kasir berstatus nonaktif untuk menguji penolakan saat login |

> [!CAUTION]
> **Keamanan Kredensial & Berkas Sensitif:**
> 1. Seluruh akun di atas hanya untuk **keperluan demo dan pengujian akademik**. Jangan menyimpan data pribadi atau transaksi pelanggan asli pada server demo ini, dan **wajib ganti `APP_KEY`, `DB_PASSWORD`, serta ubah atau nonaktifkan akun seeder** sebelum dipakai untuk operasional toko yang sebenarnya.
> 2. Jangan pernah meng-commit `.env`, file environment produksi, `*.key`, `auth.json`, berkas `.sqlite` berisi data asli, maupun token Railway/GitHub. Pastikan [`.gitignore`](.gitignore) dan [`.dockerignore`](.dockerignore) selalu menjaga berkas sensitif berada di luar Git dan image container.

---

## Troubleshooting & Catatan Penting

### 1. Tautan *View deployment* di GitHub Deployments menampilkan halaman "Lost" di Railway
- **Penyebab:** GitHub App Railway mengarahkan tautan *deployment* ke dashboard proyek internal Railway yang memerlukan akun pemilik proyek.
- **Solusi:** Gunakan URL publik aplikasi (**https://rak-boim-app-production.up.railway.app**) untuk mengakses web secara langsung tanpa perlu login ke Railway.

### 2. Pencarian di `/cek-cucian` pada server demo menampilkan *"Tracking code not found"*
- **Penyebab:** Tabel transaksi `cucian` belum digabung ke branch `main` (menunggu PR modul transaksi), sehingga controller pelacakan berjalan dalam mode aman.
- **Solusi:** Perilaku tersebut normal pada kondisi `main` saat ini. Pengujian fitur pelacakan dengan data simulasi nota sudah terverifikasi lewat `php artisan test`.

### 3. Mengakses `/users` atau `/racks` mengembalikan `403 Forbidden`
- **Penyebab:** Middleware pembatas hak akses memblokir peran yang tidak berwenang (Kasir diblokir dari `/racks` dan `/users`; Manajemen Gudang diblokir dari `/users`).
- **Solusi:** Login menggunakan akun `pemilik@boimlaundry.test` untuk mengakses seluruh halaman administrasi, atau gunakan `gudang@boimlaundry.test` khusus untuk pengelolaan rak.

---

## Pengujian Otomatis

```bash
php artisan test
```

<details>
<summary><strong>Detail Cakupan Test Suite — 17 tests, 315 assertions (SQLite :memory:)</strong></summary>

1. **[`tests/Feature/AuthAndUserManagementTest.php`](tests/Feature/AuthAndUserManagementTest.php) (11 tests):** idempotensi seeder (4 akun), login dan redirect 3 peran aktif, penolakan kata sandi salah dan akun nonaktif, pembatasan percobaan login (`HTTP 429`), proteksi `HTTP 403` pada `/users`, CRUD akun staf oleh Pemilik, pencegahan menonaktifkan akun sendiri, Dashboard mode defensif, serta verifikasi elemen antarmuka.
2. **[`tests/Feature/RackAndTrackingTest.php`](tests/Feature/RackAndTrackingTest.php) (4 tests):** proteksi `HTTP 403` kasir di `/racks`, CRUD, filter, dan toggle rak kosong oleh Manajemen Gudang, pencegahan penonaktifan dan penurunan kapasitas rak saat ada beban aktif, serta pelacakan publik `/cek-cucian` yang menyembunyikan nota terhapus.
3. **[`tests/Feature/ExampleTest.php`](tests/Feature/ExampleTest.php) & [`tests/Unit/ExampleTest.php`](tests/Unit/ExampleTest.php) (2 tests):** verifikasi dasar respons aplikasi dan unit test dasar.

</details>

---

## Tim Pengembang & Alur Git

| Anggota | Branch Git | Tanggung Jawab Modul | Status di Repo |
| :--- | :--- | :--- | :--- |
| **Raffata** | `feature/raffata-auth-dashboard` | Design System Liquid Glass, Logo SVG, Layouts, Seeder, Auth, Dashboard, dan `/users` | Merged ke `main` |
| **Syahdan** | `feature/syahdan-racks` | Master Rak (`/racks`) dan Halaman Lacak Publik (`/cek-cucian`) | Merged ke `main` |
| **Dyandra** | `feature/dyandra-storages` | Transaksi Cucian (`cucian`), Pembayaran, Serah Terima, dan Ajukan Hapus | Branch aktif di `origin`, dalam pengembangan |
| **Jefri** | `feature/jefri-logs-reports` | Penempatan/Pindah Rak (`penempatan_rak`), Histori Rak, dan Laporan/Ekspor | Branch aktif di `origin`, dalam pengembangan |
| **Adhwa** | `feature/adhwa-services`, `feature/adhwa-deletions` (target branch) | Master Layanan & Tarif (`layanan`) serta Verifikasi/Eksekusi Hapus | Belum di-push ke `origin` |

<details>
<summary><strong>Panduan Kontribusi & Rollback Git</strong></summary>

1. Sinkronkan `main` sebelum mulai bekerja: `git checkout main && git pull origin main`.
2. Bekerja hanya pada branch fitur dan folder modul masing-masing, serta lindungi tautan lintas modul dengan `Route::has(...)`.
3. Pecah perubahan menjadi commit kecil dengan format *Conventional Commits*, lalu pastikan `npm run build`, `vendor/bin/pint --test`, dan `php artisan test` lulus sebelum membuka PR ke `main`.
4. Untuk membatalkan 1 commit lokal sebelum push: `git reset --soft HEAD~1`; jika sudah terlanjur push: `git revert <hash>`.

</details>

---

## Lisensi

Dirilis di bawah [MIT License](LICENSE).

<sub>Terakhir ditinjau: 18 Desember 2026</sub>
