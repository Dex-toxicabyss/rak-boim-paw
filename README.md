<div align="center">

  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/rak-boim-horizontal-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="public/images/brand/rak-boim-horizontal-light.svg">
    <img src="public/images/brand/rak-boim-horizontal-light.svg" alt="Rak Boim — SIM-Gudang Laundry" width="320">
  </picture>

  <h1>Rak Boim — SIM-Gudang Laundry</h1>

  <p>
    <strong>Sistem informasi gudang laundry dan pelacakan cucian pelanggan berbasis kode lacak.</strong><br>
    Menggantikan catatan rak fisik di <strong>Mr. Boim Laundry</strong> dengan alur nota, penempatan rak,
    dan laporan yang rapi serta bisa ditelusuri.
  </p>

  <p>
    <a href="https://rak-boim-app-production.up.railway.app"><img src="https://img.shields.io/badge/Live_Demo-Railway-1D1D1F?style=for-the-badge&logo=railway&logoColor=white" alt="Live Demo di Railway"></a>
    <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13.x-1D1D1F?style=for-the-badge&logo=laravel&logoColor=FF2D20" alt="Laravel 13"></a>
    <a href="https://laravel.com/docs/sanctum"><img src="https://img.shields.io/badge/Sanctum-4.x_API-1D1D1F?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel Sanctum 4"></a>
    <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.3+-1D1D1F?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+"></a>
    <a href="tests/Feature"><img src="https://img.shields.io/badge/PHPUnit-81_passed_(931_assertions)-15803D?style=for-the-badge&logo=phpunit&logoColor=white" alt="PHPUnit: 81 passed, 931 assertions"></a>
    <a href="https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474"><img src="https://img.shields.io/badge/Figma-Prototype_V2-1D1D1F?style=for-the-badge&logo=figma&logoColor=white" alt="Figma Prototype V2"></a>
    <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-1D1D1F?style=for-the-badge" alt="License: MIT"></a>
  </p>

  <p>
    <a href="#quick-start"><strong>Quick Start</strong></a> ·
    <a href="#fitur"><strong>Fitur</strong></a> ·
    <a href="#live-demo"><strong>Live Demo</strong></a> ·
    <a href="#akun-demo"><strong>Akun Demo</strong></a> ·
    <a href="#arsitektur"><strong>Arsitektur</strong></a> ·
    <a href="#rest-json-api"><strong>REST API</strong></a> ·
    <a href="#pengujian"><strong>Pengujian</strong></a> ·
    <a href="#tim-pengembang-dan-alur-git"><strong>Tim</strong></a>
  </p>

  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/brand/readme-hero-3d-dark.svg">
    <source media="(prefers-color-scheme: light)" srcset="public/images/brand/readme-hero-3d-light.svg">
    <img src="public/images/brand/readme-hero-3d-light.svg" alt="Rak Boim — True Monochrome Apple Liquid Glass 3D Preview" width="100%">
  </picture>

</div>

---

## Daftar Isi

- [Kenapa Rak Boim?](#kenapa-rak-boim)
- [Fitur](#fitur)
- [Live Demo](#live-demo)
- [Quick Start](#quick-start)
- [Akun Demo](#akun-demo)
- [Variabel Environment](#variabel-environment)
- [Arsitektur](#arsitektur)
- [REST JSON API](#rest-json-api)
- [Pengujian](#pengujian)
- [Tim Pengembang dan Alur Git](#tim-pengembang-dan-alur-git)
- [Troubleshooting](#troubleshooting)
- [Keamanan](#keamanan)
- [Lisensi](#lisensi)

---

## Kenapa Rak Boim?

Proyek Tugas Besar Pengembangan Aplikasi Website (PAW) — S1 Sistem Informasi, Telkom University Kampus Jakarta (2026).
Antarmuka dibuat berbahasa Inggris mengikuti [Figma Prototype V2 — True Monochrome Apple Liquid Glass](https://www.figma.com/design/JE5BLmGxgXD7EqrSCgLtCJ?node-id=114-474).

- **Peran yang jelas:** Kasir, Manajemen Gudang, dan Pemilik dibatasi lewat middleware `role`.
- **Rak terkendali:** kapasitas dicek di dalam transaksi dan dikunci; rak tidak bisa dinonaktifkan atau dikecilkan saat masih ada cucian aktif.
- **Riwayat tidak hilang:** pindah rak menutup baris penempatan lama (`keluar_rak_pada`) dan membuat baris baru, sehingga pergerakan bisa diaudit.
- **Pelanggan mandiri:** cukup buka `/cek-cucian`, lalu masukkan nomor nota atau kode lacak tanpa login.
- **Tampilan konsisten:** True Monochrome Apple Liquid Glass dengan Blade, Tailwind CSS v4, Vite 8, dan JavaScript vanilla.
- **Dual-channel (Web + API):** 42 route Web MVC berdampingan dengan 35 endpoint REST JSON API berbasis Laravel Sanctum (`Bearer` token) yang berbagi model, transaksi, dan aturan peran yang sama.
- **Data uji lengkap:** satu perintah `migrate:fresh --seed` mengisi akun, 6 rak, 36 layanan, 6 nota demo, dan 4 penempatan rak secara idempotent.

---

## Fitur

Semua modul berikut sudah tergabung di `main`:

| Modul | Rute | Ringkasan |
| :--- | :--- | :--- |
| **Autentikasi & Hak Akses** | `/login`, `/logout` | Login dengan verifikasi kata sandi dan status aktif akun, pembatasan percobaan login (6 kali/menit), pembatasan peran per rute, dan proteksi agar Pemilik tidak menonaktifkan atau menurunkan peran akunnya sendiri |
| **Dashboard & Monitor Rak** | `/dashboard` | 4 indikator utama (Active Laundry, Unclaimed, Picked Up, Pending Deletes), tampilan daftar atau papan, pencarian cepat (`Ctrl+K`), serta grafik beban dan kapasitas seluruh rak |
| **Manajemen Akun** | `/users` | Tambah akun staf, ubah peran, ubah data, dan aktifkan/nonaktifkan akun khusus oleh Pemilik |
| **Master Rak** | `/racks` | Tambah, ubah, cari, filter, dan aktif/nonaktifkan rak; kapasitas 1–500 kg per rak dengan proteksi beban aktif |
| **Transaksi Cucian** | `/laundries` | Nota multi-layanan dengan snapshot tarif, validasi jumlah minimum, bayar sekarang atau nanti, verifikasi pembayaran, serah terima, dan pengajuan hapus oleh Kasir |
| **Master Layanan & Tarif** | `/services` | Tambah, ubah, cari, filter, dan toggle aktif untuk 36 paket layanan (kiloan, express, satuan) |
| **Verifikasi Penghapusan** | `/deletions` | Antrean persetujuan/penolakan pengajuan hapus dari Kasir serta hapus langsung oleh Pemilik dan Manajemen Gudang; melepaskan penempatan rak aktif dan menyembunyikan nota dari tracking |
| **Penempatan & Histori Rak** | `/storages` | Tempatkan nota ke rak aktif dengan validasi kapasitas transaksional; pindah rak menyimpan riwayat; status nota otomatis menjadi `siap_diambil` |
| **Laporan Operasional** | `/reports`, `/reports/export/csv` | Filter rentang tanggal tervalidasi (default bulan berjalan), ringkasan penempatan/berat/beban aktif, utilisasi rak, histori pergerakan, dan ekspor CSV |
| **Lacak Cucian Publik** | `/cek-cucian` | Pelacakan tanpa login via nomor nota atau kode lacak: status, rak aktif, layanan, status pembayaran, dan waktu pengambilan; nota terhapus disembunyikan |

---

## Live Demo

Branch `main` dideploy ke [Railway](https://rak-boim-app-production.up.railway.app) memakai [Dockerfile](Dockerfile) dan [railway.toml](railway.toml) dengan database MySQL.

| Akses | URL | Keterangan |
| :--- | :--- | :--- |
| **Portal Staf** | https://rak-boim-app-production.up.railway.app/login | Halaman masuk Pemilik, Manajemen Gudang, dan Kasir dengan kredensial yang dikelola pemilik |
| **Lacak Cucian Publik** | https://rak-boim-app-production.up.railway.app/cek-cucian | Pelacakan pelanggan tanpa login |
| **Healthcheck** | https://rak-boim-app-production.up.railway.app/up | Status kesehatan aplikasi |

---

## Quick Start

### Prasyarat

- **PHP 8.3+** dengan ekstensi `pdo_sqlite`/`pdo_mysql`, `mbstring`, `intl`, `bcmath`, `gd`, dan `zip`
- **Composer 2**
- **Node.js 20+** (disarankan 22) dan **NPM**
- **SQLite** (default) atau **MySQL 8.0+**

### 1. Jalankan di Lokal

**Linux / macOS / Git Bash**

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

**Windows PowerShell**

```powershell
git clone https://github.com/Dex-toxicabyss/rak-boim-paw.git
cd rak-boim-paw

composer install
npm install
npm run build

Copy-Item .env.example .env
php artisan key:generate

New-Item -ItemType File -Force database/database.sqlite
php artisan migrate:fresh --seed

php artisan serve
```

Buka **`http://127.0.0.1:8000`**. Alamat utama `/` akan mengarah ke `/login` (atau `/dashboard` jika sudah masuk), sedangkan `/up` dan `/cek-cucian` langsung aktif.

Seeder akan mengisi:

- 5 akun demo (4 aktif + 1 nonaktif untuk pengujian blokir)
- 6 rak (`RAK-01` s.d. `RAK-06`, total kapasitas 100 kg)
- 36 paket layanan dan tarif
- 6 nota demo (`RB-DEMO-0001` s.d. `RB-DEMO-0006`)
- 4 penempatan aktif di `RAK-01` s.d. `RAK-04` dengan beban 50%, 85%, 100%, dan 40% untuk menguji monitor rak

### 2. Jalankan via Docker

[Dockerfile](Dockerfile) memaketkan aset frontend dan runtime PHP 8.4-FPM + Nginx pada port `8080`. Saat boot, [docker/entrypoint.sh](docker/entrypoint.sh) menjalankan migrasi dan otomatis melakukan seeding jika tabel `users` masih kosong atau `APP_FORCE_SEED=true`, serta menjalankan pemeriksaan akun demo: kredensial demo hanya dibuat di local/testing; akun demo lama yang masih memakai password publik dinonaktifkan di production. Akun yang passwordnya sudah dirotasi tidak diubah.

```bash
docker build -t rak-boim-app .
docker run --rm -p 8080:8080 -e DB_CONNECTION=sqlite rak-boim-app
```

Buka **`http://127.0.0.1:8080`**. Untuk MySQL atau produksi, sertakan `APP_KEY` tetap dan kredensial database melalui variabel environment di bawah.

---

## Akun Demo

**Akun demo utama** (hanya lingkungan local/testing):

| Peran | Email | Kata Sandi | Keterangan |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `demo@boimlaundry.test` | `demo12345` | Akun untuk mencoba seluruh fitur web |

Akun seeding lainnya (lokal & pengujian saja):

| Peran | Email | Kata Sandi | Skenario Pengujian |
| :--- | :--- | :--- | :--- |
| **Pemilik** | `pemilik@boimlaundry.test` | `password123` | Akses penuh: Dashboard, `/racks`, `/services`, `/storages`, `/reports`, dan `/users` |
| **Manajemen Gudang** | `gudang@boimlaundry.test` | `password123` | Dashboard, `/racks`, `/storages`, dan melihat `/laundries`; `/users`, `/services`, `/reports` ditolak `403` |
| **Kasir** | `kasir@boimlaundry.test` | `password123` | Dashboard dan transaksi `/laundries` (termasuk ajukan hapus); `/racks`, `/storages`, `/services`, `/reports`, `/users` ditolak `403` |
| **Nonaktif** | `nonaktif@boimlaundry.test` | `password123` | Akun kasir nonaktif untuk menguji penolakan saat login |

> Di production, kredensial publik di atas tidak dibuat. Saat startup, akun demo lama yang masih memakai password demo publik dinonaktifkan beserta remember token-nya. Akun dengan password yang telah dirotasi dipertahankan. Gunakan akun Owner dengan kredensial privat yang dikelola pemilik; jangan mengubah APP_ENV menjadi local/testing pada deployment production.

---

## Variabel Environment

Konfigurasi utama yang dipakai sesuai [`.env.example`](.env.example), [`AppServiceProvider.php`](app/Providers/AppServiceProvider.php), dan [`docker/entrypoint.sh`](docker/entrypoint.sh):

| Variabel | Wajib | Default / Contoh | Fungsi |
| :--- | :---: | :--- | :--- |
| `APP_KEY` | Ya (Produksi) | Hasil `php artisan key:generate` | Kunci enkripsi sesi dan cookie (Docker membuat kunci sementara bila kosong) |
| `APP_URL` | Ya (Produksi) | `https://rak-boim-app-production.up.railway.app` | URL utama aplikasi; jika diawali `https://`, redirect dan aset dipaksa HTTPS |
| `DB_CONNECTION` | Ya | `sqlite` (lokal) atau `mysql` (produksi) | Driver database |
| `DB_HOST` | Jika MySQL | `127.0.0.1` | Host server MySQL |
| `DB_PORT` | Jika MySQL | `3306` | Port MySQL |
| `DB_DATABASE` | Jika MySQL | `rak_boim` | Nama database |
| `DB_USERNAME` | Jika MySQL | `root` | Pengguna MySQL |
| `DB_PASSWORD` | Jika MySQL | *(kosong di lokal)* | Kata sandi MySQL |
| `PORT` | Opsional | `8080` | Port Nginx di dalam container Docker |
| `APP_FORCE_SEED` | Opsional | `false` | Jika `true`, seeder dijalankan ulang saat container boot meski akun sudah ada |

---

## Arsitektur

Rak Boim adalah aplikasi Laravel 13 dua kanal — **Web MVC** (42 route Blade, Tailwind CSS v4, Vite 8, JavaScript vanilla tanpa SPA) dan **REST JSON API** (35 route berbasis Laravel Sanctum `^4.0`). Keduanya berbagi model, validasi, transaksi `lockForUpdate()`, dan middleware `RoleCheck`; pada [`bootstrap/app.php`](bootstrap/app.php), seluruh request ke `api/*` otomatis merender respons JSON.

```mermaid
flowchart LR
    PUB["Pelanggan Publik"] --> TRACK["/cek-cucian · /api/tracking/{kode}"]
    K["Kasir"] --> AUTH["Session Web / Sanctum API + RoleCheck"]
    G["Manajemen Gudang"] --> AUTH
    P["Pemilik"] --> AUTH

    AUTH -- "Semua peran" --> DASH["/dashboard · /api/dashboard"]
    AUTH -- "Semua peran" --> TRX["/laundries · /api/laundries"]
    AUTH -- "Pemilik & Gudang" --> RACK["/racks · /api/racks"]
    AUTH -- "Pemilik & Gudang" --> STOR["/storages · /api/storages"]
    AUTH -- "Pemilik & Gudang" --> DEL["/deletions · /api/deletions"]
    AUTH -- "Pemilik" --> SVC["/services · /api/services"]
    AUTH -- "Pemilik" --> USR["/users · /api/users"]
    AUTH -- "Pemilik" --> REP["/reports (+ CSV) · /api/reports"]
```

### Matriks Hak Akses

| Modul | Pemilik | Manajemen Gudang | Kasir | Publik |
| :--- | :---: | :---: | :---: | :---: |
| Dashboard `/dashboard` | Ya | Ya | Ya | Tidak |
| Lihat & detail nota `/laundries` | Ya | Ya | Ya | Tidak |
| Buat/ubah/bayar/serah terima `/laundries` | Ya | 403 | Ya | Tidak |
| Ajukan hapus nota | 403 | 403 | Ya | Tidak |
| Verifikasi / hapus langsung `/deletions` | Ya | Ya | 403 | Tidak |
| Master Rak `/racks` | Ya | Ya | 403 | Tidak |
| Master Layanan `/services` | Ya | 403 | 403 | Tidak |
| Penempatan & Histori `/storages` | Ya | Ya | 403 | Tidak |
| Laporan & CSV `/reports` | Ya | 403 | 403 | Tidak |
| Manajemen Akun `/users` | Ya | 403 | 403 | Tidak |
| Lacak Cucian `/cek-cucian` & `/api/tracking/{kode}` | Ya | Ya | Ya | Ya (tanpa login) |

Pengguna Web yang belum login diarahkan ke `/login`; request API tanpa token Sanctum valid mengembalikan `HTTP 401`. Pengguna dengan peran yang tidak sesuai mendapat `HTTP 403`.

### Tabel Inti

| Tabel | Peran |
| :--- | :--- |
| `users` | Akun staf dengan peran `pemilik`, `manajemen_gudang`, atau `kasir`, plus status aktif |
| `rak` | Master rak: kode, nama, kapasitas kg, status aktif |
| `layanan` | Master paket layanan: kategori, satuan, tarif aktif, minimal jumlah, durasi, status aktif |
| `cucian` | Nota cucian: nomor nota, kode lacak, pelanggan, status cucian/pembayaran, waktu ambil, soft delete |
| `detail_cucian` | Rincian layanan per nota dengan snapshot `tarif_saat_transaksi` |
| `permintaan_hapus` | Pengajuan penghapusan nota oleh Kasir beserta status verifikasi |
| `penempatan_rak` | Riwayat penempatan & perpindahan rak: berat, pencatat, `masuk_rak_pada`, `keluar_rak_pada` |
| `personal_access_tokens` | Token akses Sanctum (`Bearer`) dengan relasi polimorfik ke `users` |

<details>
<summary><strong>Struktur folder utama</strong></summary>

| Path | Isi |
| :--- | :--- |
| [`routes/web.php`](routes/web.php) | 42 rute Web publik dan staf per zona modul |
| [`routes/api.php`](routes/api.php) | 35 rute REST JSON API Sanctum per zona modul |
| [`bootstrap/app.php`](bootstrap/app.php) | Registrasi `web`/`api`, alias middleware `role`, trust proxy Railway, dan rendering JSON untuk `api/*` |
| [`app/Http/Middleware/RoleCheck.php`](app/Http/Middleware/RoleCheck.php) | Pengecekan peran dan status aktif pengguna |
| [`app/Http/Controllers/`](app/Http/Controllers) | 10 controller Web: Auth, Dashboard, User, Rack, LaundryStorage, PublicTracking, ServiceCategory, DeletionRequest, StorageLog, Report |
| [`app/Http/Controllers/Api/`](app/Http/Controllers/Api) | 10 controller REST API pendamping untuk seluruh modul di atas |
| [`app/Models/`](app/Models) | Model User, Rak, Layanan, Cucian, DetailCucian, PermintaanHapus, PenempatanRak |
| [`database/migrations/`](database/migrations) | 11 migrasi: 7 tabel domain, `personal_access_tokens`, dan tabel framework |
| [`database/seeders/`](database/seeders) | DatabaseSeeder, DemoAccountSeeder, RakSeeder, LayananSeeder, CucianDemoSeeder, PenempatanRakSeeder |
| [`resources/views/`](resources/views) | Tampilan Blade per modul (`auth`, `layouts`, `dashboard`, `users`, `racks`, `laundry-storages`, `service-categories`, `deletion-requests`, `storage-logs`, `reports`, `public`) |
| [`resources/css/app.css`](resources/css/app.css) | Design system True Monochrome Apple Liquid Glass |
| [`tests/Feature/`](tests/Feature) | Test fitur Web dan 5 berkas test REST API di [`tests/Feature/Api/`](tests/Feature/Api) |

</details>

---

## REST JSON API

Seluruh endpoint berada di bawah prefix `/api` ([`routes/api.php`](routes/api.php)) dengan autentikasi **Laravel Sanctum** (`Authorization: Bearer <token>`), kecuali `POST /api/login` (`throttle:6,1`) dan `GET /api/tracking/{kode}` (`throttle:30,1`). Kirim header `Accept: application/json`.

```bash
# 1. Login untuk mendapatkan Bearer token
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"pemilik@boimlaundry.test","password":"password123"}'

# 2. Akses endpoint terlindungi
curl http://127.0.0.1:8000/api/dashboard \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <TOKEN>"
```

| Zona / Anggota | Jml | Endpoint | Akses |
| :--- | :---: | :--- | :--- |
| **Raffata** (PR `#12`) | 9 | `POST /api/login` (`throttle:6,1`), `POST /api/logout`, `GET /api/me`, `GET /api/dashboard`, `GET /api/users`, `POST /api/users`, `GET /api/users/{user}`, `PUT /api/users/{user}`, `PATCH /api/users/{user}/toggle-status` | Publik (`login`), token (`logout`), semua peran (`me`/`dashboard`), `pemilik` (`users`) |
| **Syahdan** (PR `#13`) | 6 | `GET /api/tracking/{kode}` (`throttle:30,1`), `GET /api/racks`, `POST /api/racks`, `GET /api/racks/{rack}`, `PUT /api/racks/{rack}`, `PATCH /api/racks/{rack}/toggle` | Publik (`tracking`), `pemilik`/`manajemen_gudang` (`racks`) |
| **Dyandra** (PR `#14`) | 7 | `GET /api/laundries`, `GET /api/laundries/{cucian}`, `POST /api/laundries`, `PUT /api/laundries/{cucian}`, `PATCH /api/laundries/{cucian}/pay`, `PATCH /api/laundries/{cucian}/pickup`, `POST /api/laundries/{cucian}/request-delete` | Semua peran (lihat), `pemilik`/`kasir` (tulis/bayar/ambil), `kasir` (`request-delete`) |
| **Adhwa** (PR `#15`) | 9 | `GET /api/services`, `POST /api/services`, `GET /api/services/{service}`, `PUT /api/services/{service}`, `PATCH /api/services/{service}/toggle`, `GET /api/deletions`, `POST /api/deletions/{permintaan}/reject`, `POST /api/deletions/{permintaan}/approve`, `DELETE /api/deletions/direct/{cucian}` | `pemilik` (`services`), `pemilik`/`manajemen_gudang` (`deletions`) |
| **Jefri** (PR `#16`) | 4 | `GET /api/storages`, `POST /api/storages`, `POST /api/storages/{penempatan}/move`, `GET /api/reports` | `pemilik`/`manajemen_gudang` (`storages`), `pemilik` (`reports`) |

> Menjadikan akun nonaktif lewat Web (`/users/{user}/toggle-status`) maupun API (`/api/users/{user}/toggle-status`) otomatis mencabut seluruh token Sanctum aktif milik akun tersebut.

---

## Pengujian

```bash
php artisan test
```

Test berjalan di SQLite `:memory:` sesuai [`phpunit.xml`](phpunit.xml). Cek format kode dengan `vendor/bin/pint --test`.

| Berkas Test | Jumlah | Cakupan Utama |
| :--- | :---: | :--- |
| [`AuthAndUserManagementTest.php`](tests/Feature/AuthAndUserManagementTest.php) | 14 | Seeder idempotent, login dan redirect peran, rate limit, penolakan akun nonaktif, CRUD akun oleh Pemilik, proteksi akun sendiri, Dashboard, route alias, dan elemen UI |
| [`LaundryTransactionTest.php`](tests/Feature/LaundryTransactionTest.php) | 10 | Nota multi-layanan + snapshot tarif, minimal jumlah, alur bayar dan ambil, pengajuan hapus khusus Kasir, pembayaran belakangan, edge case query, dan soft delete `404` |
| [`RackAndTrackingTest.php`](tests/Feature/RackAndTrackingTest.php) | 5 | Kasir `403` di `/racks`, CRUD/filter/toggle rak oleh Manajemen Gudang, proteksi beban aktif, dan pelacakan publik yang menyembunyikan nota terhapus |
| [`ServiceCategoryTest.php`](tests/Feature/ServiceCategoryTest.php) | 2 | Kasir dan Gudang `403`, seeder 36 layanan idempotent, serta CRUD dan toggle oleh Pemilik |
| [`StorageAndReportFeatureTest.php`](tests/Feature/StorageAndReportFeatureTest.php) | 10 | Hak akses `/storages` dan `/reports`, ekspor CSV, seeder penempatan, penempatan/pindah rak dengan riwayat, guard rak nonaktif/duplikat/kapasitas/nota diambil atau terhapus, validasi tanggal laporan, dan filter rak |
| [`DeletionRequestTest.php`](tests/Feature/DeletionRequestTest.php) | 5 | Pencarian nota lama & paginasi antrean hapus, Kasir `403` pada approval, approve soft-delete + lepas rak aktif, dan reject mempertahankan nota |
| [`AuditHardeningTest.php`](tests/Feature/AuditHardeningTest.php) | 9 | Filter/input array defensif, batas layanan, overflow total nota, re-check nota/rak stale (`lockForUpdate`), dan proteksi akun demo produksi |
| [`DecimalAndFormRecoveryTest.php`](tests/Feature/DecimalAndFormRecoveryTest.php) | 5 | Presisi tarif desimal, pembulatan total akhir, bayar pas, dan pemulihan form create/edit saat input array tidak valid |
| [`Api/AuthDashboardUserApiTest.php`](tests/Feature/Api/AuthDashboardUserApiTest.php) | 8 | Login/me/logout Sanctum, tolak `401`/akun nonaktif, Dashboard JSON, CRUD user khusus Pemilik, pencabutan token saat nonaktif (API & Web), dan proteksi akun sendiri |
| [`Api/RackAndTrackingApiTest.php`](tests/Feature/Api/RackAndTrackingApiTest.php) | 3 | Tracking publik JSON (sembunyikan nota terhapus), RBAC `/api/racks`, CRUD dan guard beban aktif |
| [`Api/LaundryApiTest.php`](tests/Feature/Api/LaundryApiTest.php) | 2 | Create/update/pay/pickup + lepas rak via API, serta RBAC dan pengajuan hapus khusus Kasir |
| [`Api/ServiceAndDeletionApiTest.php`](tests/Feature/Api/ServiceAndDeletionApiTest.php) | 2 | CRUD/toggle `/api/services` khusus Pemilik, serta approve/reject/direct delete & RBAC `/api/deletions` |
| [`Api/StorageAndReportApiTest.php`](tests/Feature/Api/StorageAndReportApiTest.php) | 2 | Penempatan/pindah rak dengan guard kapasitas via API, serta `/api/reports` khusus Pemilik & validasi tanggal |
| `ExampleTest.php` (Feature + Unit) | 2 | Verifikasi dasar respons aplikasi dan unit test dasar |
| **Total** | **81** | **931 assertions (termasuk 17 pengujian REST API)** |

---

## Tim Pengembang dan Alur Git

| Anggota | Branch (Web MVC & REST API) | Tanggung Jawab | Status |
| :--- | :--- | :--- | :--- |
| **Raffata** | `feature/raffata-auth-dashboard`, `fix/ui-polish-and-pay-later`, `feature/raffata-api-auth-users` (PR `#12`) | Design system Liquid Glass, logo SVG, layout, seeder, Auth, RBAC, Dashboard, `/users`, UI polish, & 9 route REST API (Auth/Dashboard/Users) | Merged ke `main` |
| **Syahdan** | `feature/syahdan-racks`, `feature/syahdan-api-racks` (PR `#13`) | Master Rak `/racks`, halaman lacak publik `/cek-cucian`, & 6 route REST API (Tracking/Racks) | Merged ke `main` |
| **Dyandra** | `feature/dyandra-storages`, `feature/dyandra-api-laundries` (PR `#14`) | Transaksi cucian `/laundries`, pembayaran, serah terima, pengajuan hapus, & 7 route REST API (Laundries) | Merged ke `main` |
| **Adhwa** | `feature/adhwa-services`, `feature/adhwa-deletions`, `feature/adhwa-api-services-deletions` (PR `#15`) | Master layanan & tarif `/services`, verifikasi/eksekusi hapus `/deletions`, & 9 route REST API (Services/Deletions) | Merged ke `main` |
| **Jefri** | `feature/jefri-reports`, `fix/jefri-storages-reports`, `feature/jefri-api-storages-reports` (PR `#16`) | Penempatan & histori rak `/storages`, laporan operasional `/reports`, ekspor CSV, & 4 route REST API (Storages/Reports) | Merged ke `main` |

**Alur kerja singkat:**

1. Buat branch fitur dari `main`, pecah perubahan menjadi commit kecil dengan format *Conventional Commits*, lalu buka PR ke `main`.
2. Sebelum PR, pastikan `php artisan test`, `vendor/bin/pint --test`, dan `npm run build` lulus.
3. Batalkan commit lokal dengan `git reset --soft HEAD~1`; untuk commit yang sudah ter-push gunakan `git revert <hash>`.

---

## Troubleshooting

| Gejala | Penyebab | Solusi |
| :--- | :--- | :--- |
| Tautan *View deployment* di GitHub Deployments menampilkan halaman "Lost" | GitHub App Railway mengarah ke dashboard internal yang butuh akun pemilik proyek | Buka langsung URL publik https://rak-boim-app-production.up.railway.app |
| `/cek-cucian` menampilkan *"Tracking code not found"* | Data nota demo belum ada di database | Jalankan `php artisan migrate:fresh --seed` atau `php artisan db:seed`, lalu coba `RB-DEMO-0001` atau `TRK-DM0001` |
| `403 Forbidden` di `/users`, `/racks`, `/reports`, atau `/services` | Peran akun tidak berwenang | Cek [Matriks Hak Akses](#matriks-hak-akses) dan login dengan akun yang sesuai |
| Sesi Docker selalu logout setelah container restart | `APP_KEY` kosong sehingga entrypoint membuat kunci sementara baru setiap boot | Set `APP_KEY` permanen di environment produksi |

---

## Keamanan

- Akun demo di README hanya untuk keperluan akademik. Ganti `APP_KEY`, `DB_PASSWORD`, dan ubah atau nonaktifkan akun seeder sebelum operasional toko.
- Jangan pernah meng-commit `.env`, `auth.json`, `*.key`, file SQLite berisi data asli, atau token Railway/GitHub. Pastikan [`.gitignore`](.gitignore) dan [`.dockerignore`](.dockerignore) tetap menjaga file sensitif di luar Git dan image container.
- Akun nonaktif otomatis di-logout oleh `RoleCheck` dan seluruh token Sanctum miliknya dicabut; `/login` dan `/api/login` dibatasi 6 percobaan per menit (`throttle:6,1`), sedangkan `/api/tracking/{kode}` dibatasi `throttle:30,1`; Pemilik tidak bisa menonaktifkan atau menurunkan perannya sendiri.

---

## Lisensi

Dirilis di bawah [MIT License](LICENSE).

<sub>Terakhir ditinjau: 30 Desember 2026 · main @ 2585426</sub>
