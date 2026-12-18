<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/rak-boim-horizontal-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="public/images/brand/rak-boim-horizontal-light.svg">
    <img src="public/images/brand/rak-boim-horizontal-light.svg" alt="Rak Boim — SIM-Gudang Laundry" width="300">
  </picture>
</p>

<p align="center">
  <strong>Sistem Informasi Manajemen Penyimpanan Rak &amp; Pelacakan Cucian Berbasis Kode Lacak</strong><br>
  <sub>Mr. Boim Laundry &middot; True Monochrome Apple Liquid Glass UI &middot; S1 Sistem Informasi Telkom University Jakarta</sub>
</p>

<p align="center">
  <a href="https://rak-boim-app-production.up.railway.app"><img src="https://img.shields.io/badge/Live_Demo-Railway_Docker-15803D?style=flat-square&logo=railway&logoColor=white" alt="Live Demo Railway"></a>
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13.x-1D1D1F?style=flat-square&logo=laravel&logoColor=FF2D20" alt="Laravel 13"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.3+-1D1D1F?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+"></a>
  <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/Tailwind_v4-Vite_8-1D1D1F?style=flat-square&logo=tailwindcss&logoColor=38BDF8" alt="Tailwind CSS v4 + Vite 8"></a>
  <a href="tests/Feature/AuthAndUserManagementTest.php"><img src="https://img.shields.io/badge/PHPUnit-17_passed_(315_assertions)-15803D?style=flat-square&logo=phpunit&logoColor=white" alt="PHPUnit 17 passed"></a>
  <a href="https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474"><img src="https://img.shields.io/badge/Figma-Prototype_V2-1D1D1F?style=flat-square&logo=figma&logoColor=white" alt="Figma Prototype V2"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-1D1D1F?style=flat-square" alt="License: MIT"></a>
</p>

<p align="center">
  <a href="#live-demo--deploy-docker">Live Demo</a> &middot;
  <a href="#tentang-proyek">Tentang</a> &middot;
  <a href="#arsitektur--alur-akses">Arsitektur</a> &middot;
  <a href="#fitur-utama">Fitur</a> &middot;
  <a href="#instalasi-lokal">Quick Start</a> &middot;
  <a href="#akun-demo">Akun Demo</a> &middot;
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

## Tentang Proyek

**Rak Boim** adalah aplikasi web **SIM-Gudang Laundry** untuk **Mr. Boim Laundry** yang menggantikan pencatatan buku fisik dengan pengelolaan slot rak real-time, kontrol akses multi-peran (`RoleCheck`), dan pelacakan publik berbasis **Nomor Nota (`RB-*`)** serta **Kode Lacak (`TRK-*`)**.

> [!NOTE]
> **Tugas Besar Pengembangan Aplikasi Website (PAW)** — Program Studi S1 Sistem Informasi, Telkom University Kampus Jakarta (2026).  
> Desain antarmuka mengikuti [Figma Prototype V2 — True Monochrome Apple Liquid Glass](https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474) dengan **100% English UI** pada antarmuka web (dokumentasi proyek berbahasa Indonesia sesuai laporan PAW).

---

## Live Demo & Deploy Docker

Aplikasi versi preview dari branch `main` di-deploy otomatis ke **Railway** menggunakan **Docker** (`Dockerfile` + `railway.toml`) dan **Managed MySQL**:

| Akses | URL Publik | Keterangan |
| :--- | :--- | :--- |
| **Portal Staf (Login)** | https://rak-boim-app-production.up.railway.app/login | Masuk sebagai Pemilik, Manajemen Gudang, atau Kasir ([Akun Demo](#akun-demo)) |
| **Lacak Cucian Publik** | https://rak-boim-app-production.up.railway.app/cek-cucian | Pelacakan status nota/kode lacak untuk pelanggan tanpa perlu login |
| **Base URL & Healthcheck** | https://rak-boim-app-production.up.railway.app | Redirect sesuai status login (`/`), healthcheck di `/up` |

> [!IMPORTANT]
> Tautan **View deployment** pada tab *GitHub Deployments* mengarah ke dashboard proyek internal Railway yang bersifat privat. Untuk mencoba aplikasi langsung bersama tim atau dosen penguji, cukup buka tautan publik `*.up.railway.app` pada tabel di atas.  
> **Cakupan Preview Saat Ini (`main`):** Autentikasi & Role Guard (`RoleCheck`), Dashboard Operasional, Manajemen Akun (`/users`), Master Rak (`/racks`), serta Pelacakan Publik (`/cek-cucian`). Modul transaksi lanjutan sedang digabungkan bertahap melalui PR tiap anggota.

---

## Arsitektur & Alur Akses

Diagram berikut dapat di-*zoom* dan digeser langsung di GitHub untuk melihat alur permintaan HTTP, gerbang otorisasi `RoleCheck`, hingga lapisan data.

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
        DASH["Dashboard Bento & Monitor Rak"]
        TRX["Transaksi Cucian & Ajuan Hapus"]
        WH["Master Rak, Pindah Rak & Approval Hapus"]
        OWN["Kelola Layanan, Laporan & /users"]
    end

    W --> PUB
    K & G & P --> AUTH --> RC
    RC -- "HTTP 403" --> DENY["Halaman Akses Ditolak"]
    RC --> DASH
    RC --> TRX
    RC -- "gudang / pemilik" --> WH
    RC -- "pemilik" --> OWN
```

### Matriks Aktor & Hak Akses (`RoleCheck`)

| Peran | Login | Akses Utama | Batasan Penting |
| :--- | :---: | :--- | :--- |
| **Warga (Publik)** | Tidak | Pelacakan status & lokasi rak di `/cek-cucian` via `RB-*` / `TRK-*` | Hanya menampilkan nota aktif (bukan yang dihapus) |
| **Kasir (`kasir`)** | Ya | Dashboard ringkas, input/kelola cucian, update ambil, ajukan hapus | Tidak bisa hapus langsung; akses `/users` ditolak `403` |
| **Manajemen Gudang (`manajemen_gudang`)** | Ya | Operasional gudang, Master Rak, pindah rak, histori, approval hapus | Akses `/users`, Layanan, dan Laporan ditolak `403` |
| **Pemilik (`pemilik`)** | Ya | Seluruh akses Gudang + Layanan & Tarif, Laporan, & `/users` | Dilindungi *Self-Protection Guard* pada akun sendiri |

---

## Fitur Utama

<table>
  <tr>
    <td width="50%" valign="top">
      <strong>Auth, RBAC &amp; Self-Protection</strong><br>
      Login Bcrypt dengan validasi <code>is_active</code>, pembatasan percobaan login (<code>throttle:6,1</code> &rarr; <code>HTTP 429</code>), proteksi <code>role:*</code> di <a href="bootstrap/app.php">bootstrap/app.php</a>, halaman khusus <code>HTTP 403</code>, <em>Self-Protection Guard</em> (<code>Your Account</code> <em>disabled</em>), serta modal konfirmasi kaca (<code>#confirm-status-modal</code>).
    </td>
    <td width="50%" valign="top">
      <strong>Dashboard Bento, Fluid Workspace &amp; Monitor Rak</strong><br>
      Query defensif berbasis <code>Schema::hasTable</code> / <code>Schema::hasColumn</code> (mendukung skema ERD Final 7 tabel maupun kompatibilitas legacy), 4 kartu KPI Liquid Glass seragam (<code>data-countup</code>), <strong>6 batang horizontal Monitor Beban Rak</strong> CSS murni tanpa Chart.js (slot <code>0%</code> tampil kosong bersih), switcher <strong><code>List | Board</code></strong>, dan traveling dark hover tooltip.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <strong>Sidebar Interaktif, Command Palette &amp; Gudang</strong><br>
      Single-panel collapsible sidebar (<code>72px &harr; 252px</code>) dengan <em>Dock Magnification Wave</em>, Top Bar Account Dropdown, <strong>Global Command Palette (<code>Ctrl+K</code>)</strong> sesuai peran, pemantauan kapasitas rak (<code>RAK-01..06</code>), nota <code>RB-*</code> &amp; <code>TRK-*</code>, serta alur persetujuan hapus.
    </td>
    <td width="50%" valign="top">
      <strong>True Monochrome Apple Liquid Glass UI</strong><br>
      Tailwind CSS v4 + Vite 8 + Pure CSS &amp; Vanilla JS ringan (tanpa React/Framer Motion/Chart.js; menghormati <code>prefers-reduced-motion</code>). Disiplin 95% monokrom Obsidian <code>#1D1D1F</code> pada studio chrome wave backdrop (<code>#DCE2EA &rarr; #F4F7FA &rarr; #CFD7E2</code>) + micro dot-grid <code>24px</code>, Fresnel rim, cursor specular glint, logo SVG bermata pil vertikal (<code>| |</code>), dan font lokal <code>Plus Jakarta Sans</code> + <code>JetBrains Mono</code> (100% English UI).
    </td>
  </tr>
</table>

<details>
<summary><strong>Lihat Skema Database Inti &amp; Struktur Zona</strong></summary>

#### Skema Database Inti (ERD Final 7 Tabel &amp; Kompatibilitas)

| Tabel | Kategori | Fungsi Utama |
| :--- | :--- | :--- |
| `users` | Master | Akun pengguna aktif repo (`role`: `pemilik`, `manajemen_gudang`, `kasir`) &amp; status `is_active` |
| `rak` / `racks` | Master | Slot rak gudang (`RAK-01..06`), nama rak, kapasitas maksimal (Kg), beban aktif, dan status |
| `layanan` / `service_categories` | Master | Katalog layanan &amp; tarif (kiloan, *express*, dan satuan) |
| `cucian` &amp; `detail_cucian` *(atau `laundry_items`)* | Transaksi | Nota cucian (`RB-*`), pelanggan, kode lacak (`TRK-*`), status bayar, soft delete (`dihapus_pada`), &amp; rincian layanan |
| `penempatan_rak` &amp; `permintaan_hapus` *(atau `delete_requests` / `storage_logs`)* | Gudang &amp; Audit | Penempatan rak aktif (`keluar_rak_pada IS NULL`), riwayat perpindahan rak, &amp; antrean verifikasi hapus |

#### Zona Routing &amp; Slot View
- Pembagian 5 blok zona di [`routes/web.php`](routes/web.php): **Zona Raffata** (`/`, `/login`, `/logout`, `/dashboard`, `/users`), **Zona Syahdan**, **Zona Dyandra**, **Zona Adhwa**, dan **Zona Jefri** (mendukung `public.tracking`, `racks.*`, `services.*`, `laundries.*`/`cucian.*`, `storages.*`/`storage-logs.*`, `deletions.*`/`persetujuan-hapus.*`, dan `reports.*`).
- Slot view siap merge: `auth/`, `layouts/`, `users/`, `racks/`, `laundry-storages/`, `deletion-requests/`, `service-categories/`, `storage-logs/`, `reports/`, dan `public/`.

#### Aset Identitas Visual
- Komponen logo Blade: [`resources/views/components/brand-logo.blade.php`](resources/views/components/brand-logo.blade.php)
- Favicon vektor *evenodd*: [`public/favicon.svg`](public/favicon.svg)
- Prototype UI: [Figma — True Monochrome Apple Liquid Glass](https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474)

</details>

---

## Instalasi Lokal

### Prasyarat
- **PHP `>= 8.3`** & **Composer**
- **Node.js & NPM** *(Tailwind CSS v4 + Vite 8)*
- **SQLite** *(default di `.env.example`, langsung jalan)* atau **MySQL `>= 8.0`** *(opsional)*

### Quick Start

```bash
# 1. Clone repositori
git clone https://github.com/Dex-toxicabyss/rak-boim-paw.git
cd rak-boim-paw

# 2. Pasang dependensi & kompilasi aset frontend
composer install
npm install && npm run build

# 3. Siapkan environment & application key
cp .env.example .env
php artisan key:generate

# 4. Buat berkas SQLite kosong (di PowerShell: New-Item -ItemType File -Force database/database.sqlite), lalu migrasi & seed
touch database/database.sqlite
php artisan migrate:fresh --seed

# 5. Jalankan server lokal
php artisan serve
```

Buka **`http://127.0.0.1:8000`** di browser.

> [!TIP]
> Untuk memakai **MySQL**, ubah `DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env` sebelum menjalankan `php artisan migrate:fresh --seed`.

<details>
<summary><strong>Menjalankan via Docker (<code>Dockerfile</code> &amp; <code>railway.toml</code>)</strong></summary>

Proyek menyediakan konfigurasi container multi-stage (`node:22-bookworm-slim` untuk build aset Vite + `php:8.4-fpm-bookworm` + Nginx pada port `8080`):

1. `docker/entrypoint.sh` menunggu koneksi database MySQL siap, membersihkan/membangun cache Laravel (`config`, `route`, `view`), menjalankan `php artisan migrate --force`, lalu menjalankan seeder demo secara idempotent saat tabel akun masih kosong.
2. Untuk uji build container secara lokal:
   ```bash
   docker build -t rak-boim-app .
   docker run --rm -p 8080:8080 -e APP_KEY="base64:..." -e DB_CONNECTION=mysql ... rak-boim-app
   ```

</details>

---

## Akun Demo

Seluruh akun di-seed secara *idempotent* lewat [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php) dengan kata sandi **`password123`**:

| Peran | Email | Password | Cakupan Uji Cepat |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `pemilik@boimlaundry.test` | `password123` | Akses penuh termasuk `/users`, Master Data, Approval Hapus, & Laporan |
| **Manajemen Gudang** | `gudang@boimlaundry.test` | `password123` | Dashboard, Master Rak, Pindah Rak, Histori, Approval (`/users` -> `403`) |
| **Kasir** | `kasir@boimlaundry.test` | `password123` | Dashboard, transaksi cucian harian, & ajuan hapus (`/users` -> `403`) |
| **Nonaktif (Uji Blokir)** | `nonaktif@boimlaundry.test` | `password123` | Akun kasir berstatus `is_active = false` untuk uji penolakan login |

---

## Pengujian Otomatis

Pengujian dijalankan menggunakan `RefreshDatabase` pada SQLite `:memory:` di [`tests/Feature/AuthAndUserManagementTest.php`](tests/Feature/AuthAndUserManagementTest.php) dan [`tests/Feature/RackAndTrackingTest.php`](tests/Feature/RackAndTrackingTest.php):

```bash
php artisan test
```

<details>
<summary><strong>Detail Cakupan Test Suite — 17 tests, 315 assertions (PASS)</strong></summary>

1. Idempotensi `DatabaseSeeder` (4 akun), redirect `/` sesuai status login, & login sukses 3 peran aktif ke `/dashboard`.
2. Penolakan login untuk kata sandi salah, akun nonaktif (`nonaktif@boimlaundry.test`), pemutusan sesi otomatis oleh `RoleCheck`, serta pembatasan percobaan login `HTTP 429`.
3. Proteksi `HTTP 403 Forbidden` pada seluruh route `/users*` untuk `kasir` dan `manajemen_gudang`, plus normalisasi duplikat email uppercase.
4. Alur penuh Pemilik menambah akun staf, mengubah peran tanpa wajib ganti sandi, lalu menonaktifkan akun staf hingga gagal login kembali.
5. **Self-Protection Guard:** penolakan menonaktifkan/menurunkan peran akun Pemilik sendiri + verifikasi label tombol *disabled* `Your Account`.
6. Verifikasi Dashboard mode defensif, kompatibilitas tabel legacy (`racks`, `laundry_items`) maupun **ERD Final 7 tabel** (`cucian`, `rak`, `penempatan_rak`, `permintaan_hapus` + alias `nomor_nota`, `jumlah_layanan`, `status_permintaan`, Title Case & snake_case status), serta clean `0%` horizontal rack bars.
7. Verifikasi desain Liquid Glass, collapsible sidebar tanpa duplikasi profil, route alias rekan tim (`laundries.*`, `storages.*`, `deletions.*`, `racks.*`, `services.*`, `reports.*`, `public.tracking`), serta elemen motion Tier 1 & Tier 3 (`t-icon-swap`, `t-checkbox`, `data-error-shake`, Top Bar dropdown, `#cmdk-modal`, & `#confirm-status-modal`).
8. Pengujian fitur **Master Rak (`/racks`)** dan **Lacak Cucian Publik (`/cek-cucian`)** pada `RackAndTrackingTest.php`.

</details>

---

## Tim Pengembang & Alur Git

| Anggota | Branch Git | Tanggung Jawab Modul | Status |
| :--- | :--- | :--- | :--- |
| **Raffata** | `feature/raffata-auth-dashboard` | Design System Liquid Glass & Logo SVG, Layouts, Seeder, Auth (`RoleCheck` 403), Dashboard, & `/users` | Merged ke `main` |
| **Syahdan** | `feature/syahdan-racks` | Master Rak (`/racks`) & Halaman Lacak Publik (`/cek-cucian`) | Merged ke `main` |
| **Dyandra** | `feature/dyandra-storages` | Transaksi Inti (`cucian`), Pembayaran, Serah Terima, & Ajukan Hapus | Dalam pengembangan |
| **Adhwa** | `feature/adhwa-services`, `feature/adhwa-deletions` | Master Layanan & Tarif (`layanan`) & Verifikasi/Eksekusi Hapus (`deletion-requests/`) | Dalam pengembangan |
| **Jefri** | `feature/jefri-logs-reports` (`feature/jefri-reports`) | Penempatan/Pindah Rak (`penempatan_rak`), Histori Rak, & Laporan/Ekspor | Dalam pengembangan |

<details>
<summary><strong>Panduan Singkat Kontribusi &amp; Rollback Git</strong></summary>

1. Selalu sinkronkan `main` sebelum mulai kerja: `git checkout main && git pull origin main`.
2. Bekerja hanya pada branch fitur dan folder modul masing-masing, serta gunakan guard `Route::has(...)` untuk link lintas modul.
3. Pecah pekerjaan menjadi *Atomic Commits* (format *Conventional Commits*) dan pastikan `npm run build && php artisan test` lulus sebelum membuka Pull Request ke `main`.
4. Jika perlu mundur 1 commit lokal sebelum push, gunakan `git reset --soft HEAD~1`; jika sudah terlanjur push, gunakan `git revert <hash>`.

</details>

---

## Lisensi

Dirilis di bawah [MIT License](LICENSE).

<sub>Terakhir ditinjau: 18 Desember 2026</sub>
