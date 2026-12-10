<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/rak-boim-horizontal-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="public/images/brand/rak-boim-horizontal-light.svg">
    <img src="public/images/brand/rak-boim-horizontal-light.svg" alt="Rak Boim — SIM-Gudang Laundry" width="300">
  </picture>
</p>

<p align="center">
  <strong>Sistem Informasi Manajemen Penyimpanan Rak &amp; Pelacakan Cucian Berbasis Kode Lacak</strong><br>
  <sub>Mr. Boim Laundry &middot; Apple Titanium Monochrome Glass UI &middot; S1 Sistem Informasi Telkom University Jakarta</sub>
</p>

<p align="center">
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13.x-1D1D1F?style=flat-square&logo=laravel&logoColor=FF2D20" alt="Laravel 13"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.3+-1D1D1F?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+"></a>
  <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/Tailwind_v4-Vite_8-1D1D1F?style=flat-square&logo=tailwindcss&logoColor=38BDF8" alt="Tailwind CSS v4 + Vite 8"></a>
  <a href="tests/Feature/AuthAndUserManagementTest.php"><img src="https://img.shields.io/badge/PHPUnit-8_passed_(107_assertions)-15803D?style=flat-square&logo=phpunit&logoColor=white" alt="PHPUnit 8 passed"></a>
  <a href="https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474"><img src="https://img.shields.io/badge/Figma-Prototype_V2-1D1D1F?style=flat-square&logo=figma&logoColor=white" alt="Figma Prototype V2"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-1D1D1F?style=flat-square" alt="License: MIT"></a>
</p>

<p align="center">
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
    <img src="public/images/brand/readme-hero-3d-light.svg" alt="Rak Boim — 3D Isometric Titanium Monochrome Glass Preview" width="100%">
  </picture>
</p>

---

## Tentang Proyek

**Rak Boim** adalah aplikasi web **SIM-Gudang Laundry** untuk **Mr. Boim Laundry** yang menggantikan pencatatan buku fisik dengan pengelolaan slot rak real-time, kontrol akses multi-peran (`RoleCheck`), dan pelacakan publik berbasis **Nomor Nota (`RB-*`)** serta **Kode Lacak (`TRK-*`)**.

> [!NOTE]
> **Tugas Besar Pengembangan Aplikasi Website (PAW)** — Program Studi S1 Sistem Informasi, Telkom University Kampus Jakarta (2026).  
> Desain antarmuka mengacu pada [Figma Prototype V2 — Apple Titanium Monochrome Glass](https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474).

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
      Login Bcrypt dengan validasi <code>is_active</code>, proteksi <code>role:*</code> di <a href="bootstrap/app.php">bootstrap/app.php</a>, halaman khusus <code>HTTP 403</code>, serta <em>Self-Protection Guard</em> yang mencegah Pemilik menonaktifkan atau menurunkan peran akunnya sendiri (<code>Akun Anda</code> <em>disabled</em>).
    </td>
    <td width="50%" valign="top">
      <strong>Dashboard Bento &amp; Monitor Rak</strong><br>
      Query defensif berbasis <code>Schema::hasTable</code> / <code>Schema::hasColumn</code>, 4 kartu KPI (<code>1</code> Smoked Obsidian + <code>3</code> Glass Cards), batang vertikal <strong>Monitor Beban Rak</strong> CSS murni tanpa Chart.js (slot <code>0%</code> tampil kosong bersih), dan tabel cucian aktif.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <strong>Manajemen Rak &amp; Transaksi Gudang</strong><br>
      Pemantauan beban simpan (<code>current_load_kg</code> vs <code>max_capacity_kg</code>), sinkronisasi status <code>tersedia</code> / <code>penuh</code> / <code>perbaikan</code>, nota berbasis <code>RB-*</code> &amp; <code>TRK-*</code>, serta alur pengajuan dan verifikasi penghapusan data.
    </td>
    <td width="50%" valign="top">
      <strong>Apple Titanium Monochrome Glass UI</strong><br>
      Tailwind CSS v4 + Vite 8 + Vanilla JS ringan. Disiplin 92% monokrom Obsidian <code>#1D1D1F</code> pada kanvas Titanium <code>#D6D8DC</code>, titik status semantik <code>6px</code> (<code>#15803D</code>, <code>#D97706</code>, <code>#D70015</code>), logo SVG <em>Boim Unit v3</em>, dan font lokal <code>Plus Jakarta Sans</code> + <code>JetBrains Mono</code>.
    </td>
  </tr>
</table>

<details>
<summary><strong>Lihat Skema Database Inti &amp; Aset Desain</strong></summary>

#### Skema Database Inti

| Tabel | Kategori | Fungsi Utama |
| :--- | :--- | :--- |
| `users` | Master | Akun pengguna (`role`: `pemilik`, `manajemen_gudang`, `kasir`) dan status `is_active` |
| `racks` | Master | Slot rak gudang (`RAK-01..06`), kapasitas maksimal (Kg), beban aktif, dan status |
| `service_categories` / `services` | Master | Katalog layanan & tarif (kiloan, *express*, dan satuan) |
| `laundry_items` / `laundry_storages` | Transaksi | Nota cucian, pelanggan, kode lacak (`TRK-*`), relasi rak & layanan, total biaya, dan status |
| `delete_requests` / `storage_logs` | Audit & Log | Pengajuan hapus dari Kasir, persetujuan Manajemen/Pemilik, dan riwayat perpindahan rak |

#### Aset Identitas Visual
- Komponen logo Blade: [`resources/views/components/brand-logo.blade.php`](resources/views/components/brand-logo.blade.php)
- Favicon vektor *evenodd*: [`public/favicon.svg`](public/favicon.svg)
- Prototype UI: [Figma — Glassy Dashboard V2](https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474)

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

# 4. Migrasi & isi data demo (SQLite default langsung siap pakai)
php artisan migrate:fresh --seed

# 5. Jalankan server lokal
php artisan serve
```

Buka **`http://127.0.0.1:8000`** di browser.

> [!TIP]
> Untuk memakai **MySQL**, ubah `DB_CONNECTION=mysql`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env` sebelum menjalankan `php artisan migrate:fresh --seed`.

---

## Akun Demo

Seluruh akun di-seed secara *idempotent* lewat [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php) dengan kata sandi **`password123`**:

| Peran | Email | Password | Cakupan Uji Cepat |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `pemilik@boimlaundry.test` | `password123` | Akses penuh termasuk `/users`, Master Data, Approval Hapus, & Laporan |
| **Manajemen Gudang** | `gudang@boimlaundry.test` | `password123` | Dashboard, Master Rak, Pindah Rak, Histori, Approval (`/users` -> `403`) |
| **Kasir** | `kasir@boimlaundry.test` | `password123` | Dashboard, transaksi cucian harian, & ajuan hapus (`/users` -> `403`) |

---

## Pengujian Otomatis

Pengujian dijalankan menggunakan `RefreshDatabase` pada SQLite `:memory:` di [`tests/Feature/AuthAndUserManagementTest.php`](tests/Feature/AuthAndUserManagementTest.php):

```bash
php artisan test
```

<details>
<summary><strong>Detail Cakupan Test Suite — 8 tests, 107 assertions (PASS)</strong></summary>

1. Idempotensi `DatabaseSeeder` & login sukses untuk 3 peran aktif (`pemilik`, `manajemen_gudang`, `kasir`) -> redirect `/dashboard`.
2. Penolakan login untuk kata sandi salah, akun nonaktif (`is_active = false`), serta pemutusan sesi otomatis oleh `RoleCheck`.
3. Proteksi `HTTP 403 Forbidden` pada seluruh route `/users*` untuk `kasir` dan `manajemen_gudang`.
4. Alur penuh Pemilik menambah akun staf, mengubah peran tanpa wajib ganti sandi, lalu menonaktifkan akun staf hingga gagal login kembali.
5. **Self-Protection Guard:** penolakan menonaktifkan/menurunkan peran akun Pemilik sendiri + verifikasi label tombol *disabled* `Akun Anda`.
6. Verifikasi Dashboard mode defensif (saat tabel modul lain belum terpasang) maupun saat tabel transaksi & rak terisi (`0%` bar kosong bersih).

</details>

---

## Tim Pengembang & Alur Git

| Anggota | Branch Git | Tanggung Jawab Modul | Status |
| :--- | :--- | :--- | :--- |
| **Raffata** | `feature/raffata-auth-dashboard` | UI Design System & Logo SVG, Shared Layouts, Demo Seeder, Auth (`RoleCheck` 403), Dashboard Bento, & `/users` | Merged ke `main` |
| **Syahdan** | `feature/syahdan-racks-ui` | Master Rak (`/racks`) & Halaman Lacak Publik (`/cek-cucian`) | Dalam pengembangan |
| **Dyandra** | `feature/dyandra-storages` | Transaksi Inti (`laundry_storages`), Pembayaran, Serah Terima, & Ajukan Hapus | Dalam pengembangan |
| **Adhwa** | `feature/adhwa-services-seeder` | Master Layanan & Tarif (`service_categories`) & Verifikasi/Eksekusi Hapus | Dalam pengembangan |
| **Jefri** | `feature/jefri-logs-reports` | Penempatan/Pindah Rak, Histori (`storage_logs`), & Laporan/Ekspor | Dalam pengembangan |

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

<sub>Terakhir ditinjau: 10 Desember 2026</sub>
