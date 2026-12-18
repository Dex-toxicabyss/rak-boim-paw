<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/rak-boim-horizontal-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="public/images/brand/rak-boim-horizontal-light.svg">
    <img src="public/images/brand/rak-boim-horizontal-light.svg" alt="Rak Boim — SIM-Gudang Laundry" width="300">
  </picture>
</p>

<h1 align="center">Rak Boim &mdash; SIM-Gudang Laundry</h1>

<p align="center">
  <strong>Sistem Informasi Manajemen Penyimpanan Rak &amp; Pelacakan Cucian Berbasis Kode Lacak</strong><br>
  <sub>Mr. Boim Laundry &middot; True Monochrome Apple Liquid Glass UI &middot; S1 Sistem Informasi Telkom University Jakarta</sub>
</p>

<p align="center">
  <a href="https://rak-boim-app-production.up.railway.app"><img src="https://img.shields.io/badge/Live_Demo-Railway_Docker-15803D?style=flat-square&logo=railway&logoColor=white" alt="Live Demo Railway Docker"></a>
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13.x-1D1D1F?style=flat-square&logo=laravel&logoColor=FF2D20" alt="Laravel 13"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.3+-1D1D1F?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+"></a>
  <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/Tailwind_v4-Vite_8-1D1D1F?style=flat-square&logo=tailwindcss&logoColor=38BDF8" alt="Tailwind CSS v4 + Vite 8"></a>
  <a href="tests/Feature"><img src="https://img.shields.io/badge/PHPUnit-17_passed_(315_assertions)-15803D?style=flat-square&logo=phpunit&logoColor=white" alt="PHPUnit 17 passed, 315 assertions"></a>
  <a href="https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474"><img src="https://img.shields.io/badge/Figma-Prototype_V2-1D1D1F?style=flat-square&logo=figma&logoColor=white" alt="Figma Prototype V2"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-1D1D1F?style=flat-square" alt="License: MIT"></a>
</p>

<p align="center">
  <a href="#live-demo">Live Demo</a> &middot;
  <a href="#tentang-proyek">Tentang</a> &middot;
  <a href="#arsitektur--status-modul">Arsitektur &amp; Status</a> &middot;
  <a href="#fitur-utama">Fitur</a> &middot;
  <a href="#quick-start">Quick Start</a> &middot;
  <a href="#akun-demo--keamanan">Akun Demo &amp; Keamanan</a> &middot;
  <a href="#pengujian-otomatis">Pengujian</a> &middot;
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

## Live Demo

Preview aplikasi dari branch `main` dideploy otomatis ke **Railway** via **Docker** ([`Dockerfile`](Dockerfile) + [`railway.toml`](railway.toml)) dengan database **Managed MySQL**:

| Akses | URL Publik | Keterangan |
| :--- | :--- | :--- |
| **Portal Staf (Login)** | https://rak-boim-app-production.up.railway.app/login | Login Pemilik, Manajemen Gudang, atau Kasir ([Akun Demo](#akun-demo--keamanan)) |
| **Lacak Cucian Publik** | https://rak-boim-app-production.up.railway.app/cek-cucian | Pencarian status cucian pelanggan tanpa login (`RB-*` / `TRK-*`) |
| **Base URL & Healthcheck** | https://rak-boim-app-production.up.railway.app | Redirect otomatis (`/`), healthcheck container di `/up` |

> [!NOTE]
> **Status Preview Saat Ini (`main`):** Modul yang sudah aktif penuh di server demo adalah **Login & Guard Peran (`RoleCheck`)**, **Dashboard Operasional**, **Manajemen Akun (`/users`)**, **Master Rak (`/racks`, 6 rak awal `RAK-01`..`RAK-06` total `100 Kg`)**, serta **UI Lacak Publik (`/cek-cucian`)**. Karena modul transaksi cucian (`cucian`) belum digabung ke `main`, pencarian nota di `/cek-cucian` pada server preview akan aman menampilkan pesan *not found* hingga PR transaksi digabung.

> [!IMPORTANT]
> Tautan **View deployment** pada tab *GitHub Deployments* mengarah ke dashboard internal Railway yang bersifat privat. Untuk mencoba aplikasi langsung di browser, gunakan tautan publik `*.up.railway.app` pada tabel di atas.

---

## Tentang Proyek

**Rak Boim** membantu operasional gudang **Mr. Boim Laundry** meninggalkan pencatatan buku fisik yang rawan nota terselip, kapasitas rak penuh tanpa peringatan, dan penghapusan transaksi tanpa jejak audit. Aplikasi memisahkan hak akses antarperan secara ketat sekaligus memberi pelanggan kanal pelacakan mandiri melalui **Nomor Nota (`RB-*`)** dan **Kode Lacak (`TRK-*`)**.

- **Konteks Akademik:** Tugas Besar Pengembangan Aplikasi Website (PAW) — S1 Sistem Informasi, Telkom University Kampus Jakarta (2026).
- **Bahasa Antarmuka & Dokumentasi:** Antarmuka web dibangun **100% dalam bahasa Inggris** mengikuti [Figma Prototype V2 — True Monochrome Apple Liquid Glass](https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474), sementara README dan dokumentasi teknis mengikuti standar laporan PAW berbahasa Indonesia.

---

## Arsitektur & Status Modul

Diagram alur akses permintaan HTTP melalui middleware otorisasi `RoleCheck` hingga modul aplikasi:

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

### Matriks Aktor & Hak Akses

| Peran | Login | Akses Sudah Aktif di `main` | Akses Direncanakan (Tahap Lanjutan) | Batasan Keamanan |
| :--- | :---: | :--- | :--- | :--- |
| **Warga (Publik)** | Tidak | Halaman lacak `/cek-cucian` (`RB-*` / `TRK-*`) | Menampilkan detail nota aktif + rak | Tidak dapat mengakses rute staf; nota terhapus disembunyikan |
| **Kasir (`kasir`)** | Ya | Dashboard ringkas & sidebar terfilter | CRUD transaksi cucian, bayar, serah terima, ajukan hapus | Tidak punya aksi hapus langsung; `/racks` & `/users` ditolak `403` |
| **Manajemen Gudang (`manajemen_gudang`)** | Ya | Dashboard gudang & Master Rak (`/racks*`) | Penempatan/pindah rak, histori rak, verifikasi hapus | Akses `/users*` (serta Layanan/Laporan saat rilis) ditolak `403` |
| **Pemilik (`pemilik`)** | Ya | Seluruh akses Gudang + Manajemen Akun (`/users*`) | Master Layanan & Tarif, Ekspor Laporan CSV/PDF | Dilindungi *Self-Protection Guard* pada akun sendiri |

---

## Fitur Utama

<table>
  <tr>
    <td width="50%" valign="top">
      <strong>Autentikasi, RBAC &amp; Self-Protection (Live)</strong><br>
      Login Bcrypt dengan pemeriksaan status aktif (<code>is_active</code>), batas percobaan login (<code>throttle:6,1</code> &rarr; <code>HTTP 429</code>), middleware <code>role:*</code> di <a href="bootstrap/app.php">bootstrap/app.php</a>, halaman khusus <code>HTTP 403</code>, serta <em>Self-Protection Guard</em> yang mencegah Pemilik menonaktifkan atau menurunkan peran akunnya sendiri.
    </td>
    <td width="50%" valign="top">
      <strong>Dashboard Bento &amp; Monitor Kapasitas Rak (Live)</strong><br>
      Query defensif berbasis <code>Schema::hasTable</code> / <code>Schema::hasColumn</code> agar aman sebelum semua tabel transaksi digabung, 4 kartu KPI, monitor 6 batang horizontal beban rak CSS murni tanpa Chart.js (rak kosong <code>0%</code> tetap bersih), switcher tampilan <code>List | Board</code>, serta tooltip detail nota.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <strong>Master Rak &amp; Pelacakan Publik (Live)</strong><br>
      Pengelolaan <code>RAK-01..06</code> (tambah, ubah, cari/filter, aktivasi) dengan blokir pengurangan kapasitas atau penonaktifan rak yang masih menampung cucian aktif, plus halaman publik <code>/cek-cucian</code> yang aman terhadap nota berstatus soft delete.
    </td>
    <td width="50%" valign="top">
      <strong>True Monochrome Apple Liquid Glass UI (Live)</strong><br>
      Dibangun dengan Tailwind CSS v4 + Vite 8 + CSS/JS vanilla ringan tanpa library berat (menghormati <code>prefers-reduced-motion</code>), single-panel collapsible sidebar (<code>72px &harr; 252px</code>), Global Command Palette (<code>Ctrl+K</code>), serta komponen logo SVG bermata pil vertikal (<code>| |</code>).
    </td>
  </tr>
</table>

<details>
<summary><strong>Referensi Teknis: Skema Database, Rute &amp; Slot Modul Tim</strong></summary>

#### 1. Tabel Aktif vs Tabel Lanjutan (Kontrak ERD 7 Tabel)
| Tabel | Status di `main` | Fungsi |
| :--- | :--- | :--- |
| `users` (+ `cache`, `jobs`) | **Migrasi Aktif** | Akun staf (`pemilik`, `manajemen_gudang`, `kasir`), status `is_active`, sesi & antrean |
| `rak` | **Migrasi Aktif** | Master rak (`id_rak`, `kode_rak`, `nama_rak`, `kapasitas_kg`, `aktif`) — ter-seed 6 rak (`100 Kg`) |
| `layanan`, `cucian`, `detail_cucian`, `penempatan_rak`, `permintaan_hapus` | **Menunggu Integrasi PR** | Katalog tarif, transaksi cucian (`RB-*`/`TRK-*`), riwayat penempatan rak, dan approval hapus |

#### 2. Peta Rute & Folder View Saat Ini
- Definisi zona di [`routes/web.php`](routes/web.php): **Zona Raffata** (`/`, `/login`, `/logout`, `/dashboard`, `/users*`) dan **Zona Syahdan** (`/cek-cucian`, `/racks*`) sudah aktif; **Zona Dyandra**, **Zona Adhwa**, dan **Zona Jefri** disiapkan untuk integrasi lanjutan.
- View yang sudah aktif di `resources/views/`: `auth/`, `layouts/`, `users/`, `racks/`, `public/`, `errors/403.blade.php`, `dashboard.blade.php`, dan [`components/brand-logo.blade.php`](resources/views/components/brand-logo.blade.php) (+ favicon [`public/favicon.svg`](public/favicon.svg)).
- Slot folder `.gitkeep` yang siap diisi oleh PR modul lanjutan: `laundry-storages/`, `deletion-requests/`, `service-categories/`, `storage-logs/`, dan `reports/`.

</details>

---

## Quick Start

### Prasyarat
- **PHP `>= 8.3`** *(dengan ekstensi PDO SQLite/MySQL)* & **Composer**
- **Node.js `>= 20 LTS`** *(disarankan `22 LTS`, sesuai `Dockerfile` untuk Tailwind CSS v4 + Vite 8)* & **NPM**
- **SQLite** *(default di [`.env.example`](.env.example))* atau **MySQL `>= 8.0`** *(opsional)*

### 1. Jalankan Secara Lokal (Linux / macOS / Git Bash)

```bash
# 1. Clone repositori
git clone https://github.com/Dex-toxicabyss/rak-boim-paw.git
cd rak-boim-paw

# 2. Pasang dependensi & build aset frontend
composer install
npm install && npm run build

# 3. Siapkan environment & application key
cp .env.example .env
php artisan key:generate

# 4. Buat berkas SQLite kosong, jalankan migrasi & seeder demo
touch database/database.sqlite
php artisan migrate:fresh --seed

# 5. Jalankan server pengembangan lokal
php artisan serve
```

> **Windows PowerShell:** Ganti baris langkah 3 & 4 dengan:
> ```powershell
> Copy-Item .env.example .env
> php artisan key:generate
> New-Item -ItemType File -Force database/database.sqlite
> php artisan migrate:fresh --seed
> ```

Buka **`http://127.0.0.1:8000`** di browser Anda.

<details>
<summary><strong>Opsi Alternatif: Menggunakan MySQL Lokal atau Container Docker</strong></summary>

#### A. Menggunakan MySQL Lokal
Ubah konfigurasi berikut di `.env` sebelum menjalankan `php artisan migrate:fresh --seed`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rak_boim
DB_USERNAME=root
DB_PASSWORD=your_local_password
```

#### B. Menjalankan Container Docker Lokal (SQLite Siap Pakai)
[`Dockerfile`](Dockerfile) menggunakan multi-stage build (`node:22-bookworm-slim` + `php:8.4-fpm-bookworm` + Nginx di port `8080`). Skrip [`docker/entrypoint.sh`](docker/entrypoint.sh) otomatis menjalankan `php artisan migrate --force` serta `db:seed --force` saat tabel `users` masih kosong:

```bash
docker build -t rak-boim-app .

# Uji langsung dengan SQLite di dalam container (Linux/macOS/Git Bash)
docker run --rm -p 8080:8080 \
  -e APP_KEY="base64:$(openssl rand -base64 32)" \
  -e DB_CONNECTION=sqlite \
  rak-boim-app
```

Untuk menghubungkan container ke database **MySQL**, ganti `DB_CONNECTION=sqlite` dengan `-e DB_CONNECTION=mysql -e DB_HOST=... -e DB_PORT=3306 -e DB_DATABASE=... -e DB_USERNAME=... -e DB_PASSWORD=...` (lihat [`railway.toml`](railway.toml) untuk konfigurasi healthcheck `/up`).

</details>

---

## Akun Demo & Keamanan

Akun uji di-seed secara *idempotent* lewat [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php) *(dengan 6 rak awal lewat [`database/seeders/RakSeeder.php`](database/seeders/RakSeeder.php))*:

| Peran | Email | Password | Skenario Pengujian |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `pemilik@boimlaundry.test` | `password123` | Akses penuh termasuk Manajemen Akun (`/users`) & Master Rak (`/racks`) |
| **Manajemen Gudang** | `gudang@boimlaundry.test` | `password123` | Dashboard & Master Rak (`/racks`), tetapi `/users` ditolak (`403`) |
| **Kasir** | `kasir@boimlaundry.test` | `password123` | Dashboard ringkas; akses `/racks` & `/users` ditolak (`403`) |
| **Nonaktif (Uji Blokir)** | `nonaktif@boimlaundry.test` | `password123` | Akun kasir berstatus `is_active = false` untuk menguji penolakan login |

> [!CAUTION]
> **Batasan Keamanan & Rahasia Environment:**
> 1. Seluruh akun di atas hanyalah **kredensial sandbox akademik/demo**. Jangan pernah memasukkan data pelanggan atau transaksi nyata ke server demo publik ini, dan **wajib ubah password seeder, `APP_KEY`, serta kredensial database** sebelum deployment operasional nyata.
> 2. Jangan pernah meng-commit `.env`, `.env.*` (selain `.env.example`), `*.key`, `auth.json`, berkas `.sqlite` berisi data nyata, maupun token deployment Railway/GitHub. Pastikan `.gitignore` dan [`.dockerignore`](.dockerignore) selalu menjaga berkas sensitif tetap berada di luar Git dan image container.

---

## Pengujian Otomatis

Seluruh feature test memakai `RefreshDatabase` dengan database terisolasi (`SQLite :memory:`):

```bash
php artisan test
```

<details>
<summary><strong>Detail Cakupan Test Suite &mdash; 17 tests, 315 assertions (PASS)</strong></summary>

1. **[`tests/Feature/AuthAndUserManagementTest.php`](tests/Feature/AuthAndUserManagementTest.php) (11 tests):** idempotensi `DatabaseSeeder` (4 akun), redirect `/` & login 3 peran aktif, penolakan password salah & akun nonaktif + pemutusan sesi `RoleCheck`, rate limiting `HTTP 429`, blokir `HTTP 403` pada `/users*`, CRUD staf Pemilik + normalisasi duplikat email, *Self-Protection Guard*, Dashboard mode defensif (kompatibilitas legacy maupun kontrak ERD 7 tabel), serta elemen layout/motion UI.
2. **[`tests/Feature/RackAndTrackingTest.php`](tests/Feature/RackAndTrackingTest.php) (4 tests):** proteksi `HTTP 403` kasir di `/racks*`, CRUD/filter/toggle rak kosong oleh Manajemen Gudang, blokir penonaktifan & penurunan kapasitas rak saat ada beban aktif di `penempatan_rak`, serta pelacakan publik `/cek-cucian` tanpa login yang menyembunyikan nota berstatus soft delete (`dihapus_pada`).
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
<summary><strong>Panduan Singkat Kontribusi &amp; Rollback Git</strong></summary>

1. Selalu sinkronkan `main` sebelum mulai kerja: `git checkout main && git pull origin main`.
2. Bekerja hanya pada branch fitur dan folder modul masing-masing, serta gunakan guard `Route::has(...)` untuk tautan lintas modul.
3. Pecah perubahan menjadi *Atomic Commits* (*Conventional Commits*) dan pastikan `npm run build`, `./vendor/bin/pint --test`, dan `php artisan test` lulus sebelum membuka Pull Request ke `main`.
4. Jika perlu mundur 1 commit lokal sebelum push, gunakan `git reset --soft HEAD~1`; jika sudah terlanjur push, gunakan `git revert <hash>`.

</details>

---

## Lisensi

Dirilis di bawah [MIT License](LICENSE).

<sub>Terakhir ditinjau: 18 Desember 2026</sub>
