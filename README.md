<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/rak-boim-horizontal-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="public/images/brand/rak-boim-horizontal-light.svg">
    <img src="public/images/brand/rak-boim-horizontal-light.svg" alt="Rak Boim — SIM-Gudang Laundry" width="300">
  </picture>
</p>

<h1 align="center">Rak Boim &mdash; SIM-Gudang Laundry</h1>

<p align="center">
  <strong>Aplikasi manajemen rak gudang laundry &amp; pelacakan cucian pelanggan berbasis kode lacak (<code>RB-*</code> / <code>TRK-*</code>).</strong><br>
  <sub>Mr. Boim Laundry &middot; True Monochrome Apple Liquid Glass UI &middot; S1 Sistem Informasi Telkom University Jakarta</sub>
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
  <a href="#ringkasan-proyek">Ringkasan</a> &middot;
  <a href="#live-demo--status-modul">Live Demo</a> &middot;
  <a href="#arsitektur--file-utama">Arsitektur</a> &middot;
  <a href="#quick-start">Quick Start</a> &middot;
  <a href="#variabel-environment">Environment</a> &middot;
  <a href="#akun-demo--keamanan">Akun Demo</a> &middot;
  <a href="#troubleshooting--catatan-penting">Troubleshooting</a> &middot;
  <a href="#tim-pengembang--alur-git">Tim &amp; Git</a>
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

**Rak Boim** menggantikan pencatatan buku fisik **Mr. Boim Laundry** yang rentan terhadap nota terselip, penumpukan rak melebihi kapasitas (`Kg`), dan penghapusan transaksi tanpa jejak audit. Sistem ini memisahkan hak akses **Kasir**, **Manajemen Gudang**, dan **Pemilik** secara ketat sekaligus memberi pelanggan pelacakan mandiri tanpa login lewat **Nomor Nota (`RB-*`)** maupun **Kode Lacak (`TRK-*`)**.

- **Konteks Proyek:** Tugas Besar Pengembangan Aplikasi Website (PAW) — S1 Sistem Informasi, Telkom University Kampus Jakarta (2026).
- **Desain & Bahasa:** Antarmuka web dibangun **100% berbahasa Inggris** mengikuti [Figma Prototype V2 — True Monochrome Apple Liquid Glass](https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474), dengan Tailwind CSS v4 + Vite 8 + CSS/JS vanilla ringan (tanpa React/Chart.js; menghormati `prefers-reduced-motion`). Dokumentasi proyek ditulis dalam bahasa Indonesia.

---

## Live Demo & Status Modul

Branch `main` dideploy otomatis ke **Railway** menggunakan multi-stage **Docker** ([`Dockerfile`](Dockerfile) + [`railway.toml`](railway.toml)) dan **Managed MySQL**:

| Lingkungan / Akses | URL Publik | Status | Keterangan |
| :--- | :--- | :---: | :--- |
| **Portal Staf (Login)** | https://rak-boim-app-production.up.railway.app/login | **Live** | Login Pemilik, Manajemen Gudang, atau Kasir ([Akun Demo](#akun-demo--keamanan)) |
| **Lacak Cucian Publik** | https://rak-boim-app-production.up.railway.app/cek-cucian | **Live (UI)** | Halaman publik tanpa login; pencarian nota aktif setelah tabel `cucian` digabung |
| **Healthcheck & Root** | https://rak-boim-app-production.up.railway.app | **Live** | Redirect sesuai sesi login (`/`), healthcheck container di `/up` |

### Fitur Tersedia di `main` vs Tahap Integrasi Berikutnya

| Modul | Status di `main` | Ringkasan Kemampuan |
| :--- | :---: | :--- |
| **Auth, RBAC & Guard Peran** | **Live** | Login Bcrypt + cek `is_active`, throttle `6x/menit` (`HTTP 429`), middleware `role:*` (`HTTP 403`), *Self-Protection Guard* pada `/users` |
| **Dashboard Bento & Rak Monitor** | **Live** | Query defensif berbasis `Schema::hasTable`, 4 KPI, monitor 6 batang rak CSS murni (`RAK-01..06`, total `100 Kg`), switcher `List \| Board`, Command Palette (`Ctrl+K`) |
| **Manajemen Akun (`/users`)** | **Live** | Tambah, ubah peran, dan nonaktifkan/aktifkan staf (khusus Pemilik) |
| **Master Rak (`/racks`) & `/cek-cucian`** | **Live** | CRUD/filter/toggle rak dengan guard beban aktif + UI pelacakan publik |
| **Transaksi, Pindah Rak, Approval Hapus, Layanan & Laporan** | **In Progress** | Menunggu penggabungan PR cabang Dyandra, Jefri, dan Adhwa |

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
        AUTH["Auth Bcrypt + is_active"]
        RC{"Middleware RoleCheck"}
    end

    subgraph Modul["Modul Aplikasi"]
        DASH["Dashboard & Monitor Rak [Live]"]
        WH["Master Rak (/racks) [Live]"]
        OWN_USERS["Manajemen Akun (/users) [Live]"]
        TRX["Transaksi Cucian & Ajuan Hapus [In Progress]"]
        ADV["Pindah Rak, Layanan, Approval & Laporan [In Progress]"]
    end

    W --> PUB
    K & G & P --> AUTH --> RC
    RC -- "HTTP 403" --> DENY["Halaman Akses Ditolak"]
    RC --> DASH
    RC --> TRX
    RC -- "manajemen_gudang / pemilik" --> WH
    RC -- "manajemen_gudang / pemilik" --> ADV
    RC -- "pemilik" --> OWN_USERS
```

### Matriks Hak Akses (`RoleCheck`)

| Peran | Login | Rute Aktif Saat Ini | Batasan Akses |
| :--- | :---: | :--- | :--- |
| **Warga (Publik)** | Tidak | `/cek-cucian` | Tidak dapat membuka rute internal; nota bertanda soft delete disembunyikan |
| **Kasir (`kasir`)** | Ya | `/dashboard` *(plus `/laundries*` saat rilis)* | `/racks*` & `/users*` ditolak (`HTTP 403`); tidak bisa menghapus nota langsung |
| **Manajemen Gudang (`manajemen_gudang`)** | Ya | `/dashboard`, `/racks*` *(plus histori & approval saat rilis)* | `/users*` ditolak (`HTTP 403`) |
| **Pemilik (`pemilik`)** | Ya | `/dashboard`, `/racks*`, `/users*` *(plus layanan & laporan saat rilis)* | Tidak bisa menonaktifkan atau menurunkan peran akunnya sendiri |

<details>
<summary><strong>Key Files &amp; Pemetaan Folder Proyek</strong></summary>

| Path | Peran |
| :--- | :--- |
| [`routes/web.php`](routes/web.php) | Pemetaan rute publik (`/cek-cucian`) dan zona terproteksi (`Zona Raffata` & `Zona Syahdan` aktif; slot komentar disiapkan untuk tim lain) |
| [`bootstrap/app.php`](bootstrap/app.php) | Registrasi alias middleware `role` (`RoleCheck`), kepercayaan proxy Railway (`trustProxies`), dan penanganan respons |
| [`app/Http/Middleware/RoleCheck.php`](app/Http/Middleware/RoleCheck.php) | Validasi peran & status `is_active` pengguna pada setiap request terproteksi |
| [`app/Http/Controllers/DashboardController.php`](app/Http/Controllers/DashboardController.php) | Aggregasi KPI dan monitor rak dengan query defensif lintas tabel ERD |
| [`app/Http/Controllers/PublicTrackingController.php`](app/Http/Controllers/PublicTrackingController.php) | Pencarian status cucian publik via `kode_lacak` atau `no_nota` |
| [`database/migrations/`](database/migrations) | Migrasi `users`, `cache`, `jobs`, dan `rak` (`2026_12_16_000001_create_rak_table.php`) |
| [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php) | Seeder idempotent 4 akun demo + pemanggilan [`RakSeeder.php`](database/seeders/RakSeeder.php) (`RAK-01..06`) |
| [`resources/views/`](resources/views) | View aktif (`auth/`, `layouts/`, `users/`, `racks/`, `public/`, `errors/403.blade.php`, `dashboard.blade.php`) & 5 folder slot `.gitkeep` (`laundry-storages/`, `deletion-requests/`, `service-categories/`, `storage-logs/`, `reports/`) |
| [`resources/views/components/brand-logo.blade.php`](resources/views/components/brand-logo.blade.php) | Komponen logo SVG mesin cuci bermata pil vertikal (`\| \|`) & [`public/favicon.svg`](public/favicon.svg) |

</details>

---

## Quick Start

### Prasyarat
- **PHP `>= 8.3`** *(dengan ekstensi `pdo_sqlite` / `pdo_mysql`, `mbstring`, `intl`, `bcmath`, `gd`, `zip`)* & **Composer**
- **Node.js `>= 20 LTS`** *(disarankan `22 LTS` sesuai `Dockerfile` untuk Tailwind CSS v4 + Vite 8)* & **NPM**
- **SQLite** *(default di [`.env.example`](.env.example))* atau **MySQL `>= 8.0`** *(opsional)*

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

**Windows PowerShell (ganti langkah persiapan `.env` & SQLite):**
```powershell
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Force database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

**Hasil yang diharapkan:** Server aktif di **`http://127.0.0.1:8000`**. Membuka root URL otomatis mengarahkan ke `/login`, sedangkan `/up` dan `/cek-cucian` langsung merespons `HTTP 200`.

### 2. Menjalankan via Docker (Lokal / Produksi)

[`Dockerfile`](Dockerfile) menggunakan multi-stage build (`node:22-bookworm-slim` + `php:8.4-fpm-bookworm` + Nginx pada port `8080`). Saat container boot, [`docker/entrypoint.sh`](docker/entrypoint.sh) otomatis menjalankan `php artisan migrate --force` dan mengisi data demo apabila tabel `users` masih kosong:

```bash
# 1. Build image
docker build -t rak-boim-app .

# 2. Jalankan langsung memakai SQLite internal container (tanpa perlu setup DB terpisah)
docker run --rm -p 8080:8080 \
  -e APP_KEY="base64:$(openssl rand -base64 32)" \
  -e DB_CONNECTION=sqlite \
  rak-boim-app
```

Setelah container berjalan, buka **`http://127.0.0.1:8080`**.

---

## Variabel Environment

| Variabel | Wajib | Default / Contoh | Fungsi |
| :--- | :---: | :--- | :--- |
| `APP_KEY` | Ya | *(hasil `key:generate`)* | Kunci enkripsi sesi & cookie Laravel *(di Railway diset melalui Secrets/Variables; `entrypoint.sh` membuat key sementara jika kosong saat uji lokal)* |
| `APP_URL` | Ya *(Prod)* | `https://rak-boim-app-production.up.railway.app` | Base URL aplikasi; jika diawali `https://`, [`AppServiceProvider`](app/Providers/AppServiceProvider.php) memaksa skema HTTPS pada aset & redirect |
| `DB_CONNECTION` | Ya | `sqlite` / `mysql` | Driver database aktif |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Bila `mysql` | `127.0.0.1`, `3306`, `rak_boim` | Kredensial koneksi MySQL (di Railway otomatis memakai referensi variabel `${{MySQL.*}}`) |
| `PORT` | Opsional | `8080` | Port listen Nginx di dalam container Docker |
| `APP_FORCE_SEED` | Opsional | `false` | Jika `true`, memaksa `php artisan db:seed --force` saat boot container meski tabel `users` sudah terisi |

---

## Akun Demo & Keamanan

Seluruh akun uji dibuat secara *idempotent* lewat [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php) dan rak awal lewat [`database/seeders/RakSeeder.php`](database/seeders/RakSeeder.php):

| Peran | Email | Password | Skenario Pengujian |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `pemilik@boimlaundry.test` | `password123` | Akses penuh termasuk Manajemen Akun (`/users`) & Master Rak (`/racks`) |
| **Manajemen Gudang** | `gudang@boimlaundry.test` | `password123` | Dashboard & Master Rak (`/racks`), tetapi `/users` ditolak (`HTTP 403`) |
| **Kasir** | `kasir@boimlaundry.test` | `password123` | Dashboard ringkas; `/racks` & `/users` ditolak (`HTTP 403`) |
| **Nonaktif (Uji Blokir)** | `nonaktif@boimlaundry.test` | `password123` | Akun kasir dengan `is_active = false` untuk menguji penolakan login |

> [!CAUTION]
> **Keamanan Kredensial & Berkas Sensitif:**
> 1. Akun di atas hanya untuk **demo/pengujian akademik (data sandbox non-produksi)**. Jangan menyimpan data pribadi/transaksi pelanggan nyata di demo publik ini, dan **wajib rotasi `APP_KEY`, `DB_PASSWORD`, serta ubah/nonaktifkan password seeder** sebelum dipakai pada lingkungan operasional nyata.
> 2. Jangan pernah meng-commit `.env`, `.env.*` (kecuali [`.env.example`](.env.example)), `*.key`, `auth.json`, berkas `.sqlite` berisi data riil, maupun token Railway/GitHub. Pastikan [`.gitignore`](.gitignore) dan [`.dockerignore`](.dockerignore) tetap mengecualikan berkas sensitif.

---

## Troubleshooting & Catatan Penting

### 1. Tautan *View deployment* di GitHub Deployments menampilkan halaman "Lost" di Railway
- **Penyebab:** GitHub App Railway mengarahkan tautan *deployment* ke dashboard proyek internal Railway yang memerlukan hak akses owner proyek.
- **Solusi:** Gunakan URL publik aplikasi (**https://rak-boim-app-production.up.railway.app**) untuk mengakses dan menguji web tanpa login ke Railway.

### 2. Pencarian di `/cek-cucian` pada server demo mengembalikan *"Tracking code not found"*
- **Penyebab:** Tabel transaksi `cucian` belum digabung ke branch `main` (menunggu PR modul transaksi), sehingga `PublicTrackingController` berjalan dalam mode defensif.
- **Solusi:** Perilaku tersebut normal pada tahap preview `main` saat ini. Pengujian end-to-end dengan data nota dapat dilakukan lewat suite automated test (`php artisan test`).

### 3. Mengakses `/users` atau `/racks` mengembalikan `403 Forbidden`
- **Penyebab:** Middleware `RoleCheck` memblokir peran yang tidak berwenang (`kasir` pada `/racks` & `/users`; `manajemen_gudang` pada `/users`).
- **Solusi:** Masuk dengan akun `pemilik@boimlaundry.test` untuk mengakses seluruh halaman administrasi, atau gunakan `gudang@boimlaundry.test` khusus untuk `/racks`.

---

## Pengujian Otomatis

```bash
php artisan test
```

<details>
<summary><strong>Detail Cakupan Test Suite &mdash; 17 tests, 315 assertions (SQLite :memory:)</strong></summary>

1. **[`tests/Feature/AuthAndUserManagementTest.php`](tests/Feature/AuthAndUserManagementTest.php) (11 tests):** idempotensi seeder (4 akun), login/redirect 3 peran aktif, penolakan password salah & akun nonaktif + pemutusan sesi `RoleCheck`, rate limiting `HTTP 429`, proteksi `HTTP 403` pada `/users*`, CRUD staf Pemilik + validasi duplikat email, *Self-Protection Guard*, Dashboard mode defensif (kompatibilitas legacy maupun kontrak ERD 7 tabel), dan elemen layout/motion UI.
2. **[`tests/Feature/RackAndTrackingTest.php`](tests/Feature/RackAndTrackingTest.php) (4 tests):** proteksi `HTTP 403` kasir di `/racks*`, CRUD/filter/toggle rak kosong oleh Manajemen Gudang, blokir penonaktifan & penurunan kapasitas rak saat ada beban aktif di `penempatan_rak`, serta `/cek-cucian` publik yang menyembunyikan nota bertanda `dihapus_pada`.
3. **[`tests/Feature/ExampleTest.php`](tests/Feature/ExampleTest.php) & [`tests/Unit/ExampleTest.php`](tests/Unit/ExampleTest.php) (2 tests):** verifikasi dasar respons aplikasi & unit dasar.

</details>

---

## Tim Pengembang & Alur Git

| Anggota | Branch Git | Tanggung Jawab Modul | Status di Repo |
| :--- | :--- | :--- | :--- |
| **Raffata** | `feature/raffata-auth-dashboard` | Design System Liquid Glass, Logo SVG, Layouts, Seeder, Auth (`RoleCheck` 403), Dashboard, & `/users` | Merged ke `main` |
| **Syahdan** | `feature/syahdan-racks` | Master Rak (`/racks`) & Halaman Lacak Publik (`/cek-cucian`) | Merged ke `main` |
| **Dyandra** | `feature/dyandra-storages` | Transaksi Inti (`cucian`), Pembayaran, Serah Terima, & Ajukan Hapus | Branch aktif di `origin`, dalam pengembangan |
| **Jefri** | `feature/jefri-logs-reports` | Penempatan/Pindah Rak (`penempatan_rak`), Histori Rak, & Laporan/Ekspor | Branch aktif di `origin`, dalam pengembangan |
| **Adhwa** | `feature/adhwa-services`, `feature/adhwa-deletions` *(target branch)* | Master Layanan & Tarif (`layanan`) & Verifikasi/Eksekusi Hapus (`deletion-requests/`) | Belum di-push ke `origin` |

<details>
<summary><strong>Panduan Kontribusi &amp; Rollback Git</strong></summary>

1. Sinkronkan `main` sebelum mulai bekerja: `git checkout main && git pull origin main`.
2. Bekerja hanya pada branch fitur & folder modul masing-masing, serta lindungi tautan lintas modul dengan `Route::has(...)`.
3. Buat *Atomic Commits* (*Conventional Commits*) dan pastikan `npm run build`, `vendor/bin/pint --test`, serta `php artisan test` lulus sebelum membuka PR ke `main`.
4. Untuk membatalkan 1 commit lokal sebelum push: `git reset --soft HEAD~1`; bila sudah terlanjur push: `git revert <hash>`.

</details>

---

## Lisensi

Dirilis di bawah [MIT License](LICENSE).

<sub>Terakhir ditinjau: 18 Desember 2026</sub>
