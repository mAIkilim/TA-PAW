# TiketWar

TiketWar adalah aplikasi pemesanan tiket konser berbasis Laravel dan React.
Pelanggan melihat konser, memilih kategori tiket,
memesan tanpa login, dan melacak status pesanan. Administrator mengelola promotor,
konser, kategori, pembayaran, pembatalan, laporan PDF, dan riwayat aktivitas.

## Demonstrasi dan navigasi

[Video demonstrasi TiketWar](https://youtu.be/7Qhl-6louF8)

- [Teknologi dan struktur](#arsitektur-dan-kebutuhan-software)
- [Instalasi lokal](#instalasi-lokal) dan [environment](#environment-dan-akun-admin)
- [Menjalankan aplikasi](#menjalankan-aplikasi)
- [Fitur dan kebijakan](#fitur-dan-aturan-pemesanan), [API](#rest-api-dan-postman), dan [testing](#pengujian-dan-bukti-aktual)
- [Anggota](#anggota-dan-pembagian-fitur), [dokumentasi teknis](#dokumentasi-teknis-dan-laporan-qa), dan [atribusi](#atribusi-dan-status-lisensi)

Fitur utama mencakup katalog dan pemesanan tanpa login, kategori harga/stok,
pembatasan pembelian, pelacakan pesanan, pengelolaan konser dan promotor,
konfirmasi pembayaran, pembatalan, laporan PDF, serta log aktivitas administrator.

## Riwayat sumber kode

Project ini dikembangkan sebagai tugas akhir Pemrograman Aplikasi Web oleh
**Kelompok 1 (Kelompok Dylan)**, Universitas Atma Jaya Yogyakarta.

Project ini berasal dari repository kelompok
[DylanAwikAwoka/TA_PAW_Kelompok1](https://github.com/DylanAwikAwoka/TA_PAW_Kelompok1).
Hasil finalisasi dan konfigurasi deployment disimpan di repository pribadi
[mAIkilim/TA-PAW](https://github.com/mAIkilim/TA-PAW).
Riwayat commit dan laporan QA menjadi rujukan perubahan serta verifikasi pada setiap tahap.

## Anggota dan pembagian fitur

Pembagian berikut mencatat tanggung jawab fitur yang telah dikonfirmasi.
Kepengarangan perubahan kode tetap merujuk pada riwayat Git dan bukti kontribusi.

| Nama | NPM | Tanggung jawab fitur |
| --- | --- | --- |
| Dylan Arya Immanuel Suhadi | 240712776 | A — Kategori Tiket; I — Pembatasan Pembelian |
| Michael Lim | 230712366 | G — Riwayat Pesanan; J — Log Aktivitas Admin |

Kelengkapan daftar anggota dan pembagian akhir untuk pengumpulan masih memerlukan
konfirmasi kelompok; daftar ini hanya memuat anggota yang telah dikonfirmasi.

## Arsitektur dan kebutuhan software

| Komponen | Implementasi / kebutuhan |
| --- | --- |
| Backend | Laravel 13, Composer 2, Sanctum, DomPDF; **PHP >= 8.4.1 untuk memasang lockfile ini** (constraint aplikasi `^8.3`) |
| Customer | React 19, React Router, Vite 8; aplikasi dan lockfile terpisah di `react/` |
| Administrator dan guest alternatif | Laravel Blade, CSS/JS publik |
| Database | MariaDB/MySQL dengan InnoDB; pengujian aktual memakai MariaDB 10.4.32 |
| Node.js | Node 24 direkomendasikan untuk Vite dan opsi test runner; teruji 24.14.1 |
| PHP pengujian | Teruji PHP 8.5.4; PDO MySQL dan PDO SQLite diperlukan untuk kedua suite |

Dependency Symfony dalam lockfile membutuhkan PHP >= 8.4.1; kebutuhan ini sudah ada
sebelum pembaruan keamanan Tahap 4. Jalankan `composer check-platform-reqs` untuk memeriksa
versi PHP dan extension. Dukungan Oracle
MySQL 8 dan semua kombinasi PHP/OS belum diverifikasi. Bootstrap/icon CDN dan sebagian
foto contoh memerlukan internet.

```text
app/                  Controller, request, resource, model, dan service Laravel
config/               Autentikasi, database, CORS, URL aplikasi, kebijakan tiket
database/             14 migration dan seeder data sintetis
resources/views/      Blade administrator dan guest
public/css, public/js Asset Blade aktif
react/                Aplikasi customer, test, dan konfigurasi Vite
routes/               Route web dan REST API
tests/                Regression, keamanan database, dan concurrency workers
docs/                 Demo, QA, pertahanan teknis, dan koleksi Postman
```

Halaman Blade aktif memakai asset publik; root Vite build tidak diperlukan untuk alur
aktif. Scaffolding root tetap dipertahankan. Perintah React memakai `--prefix react`.

## Instalasi lokal

Siapkan database **baru dan kosong** pada MariaDB yang berjalan. Setiap pengguna memakai
database dan konfigurasi lokal sendiri; repository tidak membawa database atau akun admin.

Clone repository yang digunakan untuk project ini ke folder lokal pilihan sendiri.
Ganti `<URL_REPOSITORY>` dengan URL clone repository tersebut:

```sh
git clone <URL_REPOSITORY> tiketwar
cd tiketwar
composer install
composer check-platform-reqs
```

Salin `.env.example` ke `.env` hanya jika `.env` belum ada. Pada PowerShell:

```powershell
if (!(Test-Path .env)) { Copy-Item .env.example .env }
```

Pada shell Linux/macOS:

```sh
test -f .env || cp .env.example .env
```

Isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan target
database baru tersebut. Atur `APP_URL=http://127.0.0.1:8000` serta credential admin lokal
sesuai bagian environment. Kemudian jalankan:

```sh
php artisan key:generate
php artisan migrate
npm --prefix react ci
npm --prefix react run build
```

`key:generate` hanya untuk instalasi baru. Opsional, isi data konser dan pesanan sintetis
dengan `php artisan db:seed` **sekali pada database baru kosong**. Seeder juga memanggil
`AdminSeeder` jika credential admin dikonfigurasi. Untuk instalasi tanpa data contoh,
buat admin secara terpisah dengan perintah di bawah.

Jangan memakai `composer setup` pada instalasi existing: script scaffolding tersebut
menghasilkan APP_KEY dan membangun asset root. Jangan menimpa `.env`, merotasi APP_KEY,
atau menjalankan `migrate:fresh`, `db:wipe`, reset/reseed pada database berdata penting.
Upgrade memakai backup privat, pemeriksaan target dan `php artisan migrate:status`,
uji disposable, kemudian `php artisan migrate`. Jangan mengubah migration lama.
Preflight migration menolak referensi kategori historis yang NULL, orphan, atau berbeda
konser; pulihkan referensi berdasarkan backup terverifikasi, bukan menghapus pesanan.

## Environment dan akun admin

| Variable | Penggunaan |
| --- | --- |
| `APP_ENV`, `APP_DEBUG`, `APP_KEY` | Lokal: `local`, `true`, dan key hasil `key:generate`; production: `production`, `false`, dan key privat yang stabil |
| `DB_CONNECTION` | `mysql` untuk MySQL/MariaDB; pastikan database target baru dan kosong saat instalasi awal |
| `APP_URL`, `DB_*` | URL backend dan koneksi database lokal |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Nama dan credential lokal untuk `AdminSeeder` |
| `TIKETWAR_CUSTOMER_URL` | Link customer dari Blade; default `http://localhost:5173` |
| `TIKETWAR_ALLOWED_ORIGINS` | Allowlist CORS; localhost/127.0.0.1 port 5173 dan 4173 secara default |
| `SANCTUM_STATEFUL_DOMAINS` | Host first-party untuk cookie admin; berbeda dari allowlist CORS |
| `SESSION_DRIVER` | Contoh memakai `database`; tabel sessions disediakan migration |
| `VITE_LARAVEL_URL` | Link login Laravel pada React; default `http://127.0.0.1:8000` |
| `VITE_API_BASE` | Base API React; default `/api`, mendukung URL HTTP(S) |
| `LARAVEL_API_PROXY_TARGET` | Target proxy Vite dev/preview; default `http://127.0.0.1:8000` |

Konfigurasi React tersedia di [react/.env.example](react/.env.example); bila perlu salin
ke `react/.env.local`. Restart Vite atau rebuild setelah variable React berubah.
Semua `VITE_*` masuk bundle publik dan tidak boleh mengandung secret.

Setelah mengisi `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` di `.env`:

```sh
php artisan db:seed --class=AdminSeeder
```

Seeder membuat atau memperbarui akun dengan email yang sama dan menyimpan password
melalui hashing model. Menjalankannya ulang dapat menimpa password akun tersebut.
Tidak ada password admin bawaan atau endpoint registrasi publik. Ganti password melalui
menu akun admin; perubahan mencabut token dan menginvalidasi sesi lama.

## Menjalankan aplikasi

Terminal pertama dari root repository:

```sh
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal kedua:

```sh
npm --prefix react run dev
```

Customer React: `http://localhost:5173`. Blade/API: `http://127.0.0.1:8000`.
Login administrator: `/login`. Tracking Blade tanpa React: `/cek-pesanan`.
Untuk memeriksa hasil build, jalankan `npm --prefix react run preview` (port 4173).
Vite dev dan preview meneruskan `/api` ke backend; backend harus tetap berjalan.
Preview lokal bukan konfigurasi hosting production.

## Fitur dan aturan pemesanan

Gunakan data sintetis pada instalasi pengujian disposable untuk skenario mutasi berikut.

| Fitur | Aturan dan cara menggunakan / menguji |
| --- | --- |
| **A — Kategori Tiket** | Admin mengelola kategori dari konser. Setiap kategori memiliki harga/stok sendiri; agregat stok konser mengikuti jumlah stok kategori. Pesan satu kategori dan periksa hanya stok kategori itu berkurang. Pembatalan pending memulihkan stok sekali. Kategori/konser dengan pesanan tidak dapat dihapus; harga pesanan historis tetap. |
| **I — Pembatasan Pembelian** | Maksimal **lima tiket per pesanan**, juga dibatasi stok kategori; bukan batas kumulatif per pelanggan. Coba jumlah 1, 5, dan 6. Retry memakai key/payload sama harus mengembalikan receipt awal tanpa pesanan/potongan stok tambahan. Payload berbeda dengan key sama mendapat 409. Pembelian baru memakai key baru. |
| **G — Riwayat Pesanan** | Simpan kode pesanan 12 karakter dari checkout, lalu cari melalui React atau Blade `/cek-pesanan`. Setelah admin membayar/membatalkan, lookup menampilkan status terbaru. Kode salah menghasilkan pesan generik. Response publik tidak memuat nama/email atau ID internal. |
| **J — Log Aktivitas Admin** | Buka `/admin/activity-logs` setelah login. Buat/ubah/hapus konser tanpa pesanan, bayar dan batalkan pesanan pending berbeda; periksa actor, subject, action, dan waktu. Coba filter tanggal, action, pencarian, reset dan pagination. Riwayat hanya dapat dibaca. |

Booking memakai transaksi dan penguncian stok. `action_key` UUIDv4 dikirim melalui body
atau header `Idempotency-Key`; jika keduanya ada harus sama. Key disimpan sebagai hash
dengan fingerprint payload dan snapshot response. React mempertahankan key/receipt per
tab tanpa PII di sessionStorage; pemulihan pending setelah reload meminta input ulang
data yang sama. Server menentukan harga, total dan status.

Event wajib J: `concert.created`, `concert.updated`, `concert.deleted`, `order.paid`,
`order.cancelled`; event kategori dan promotor juga dicatat. Mutasi dan log berada dalam
transaksi yang sama. No-op atau operasi ditolak tidak membuat log sukses. Snapshot actor
dan subject bertahan sesudah rename/delete; tidak ada backfill aktivitas fiktif.
Log tidak menyimpan credential, token, kode pesanan, action key, atau PII pelanggan.

**Waktu Activity Log:** penyimpanan dan timezone aplikasi tetap UTC. Tampilan memakai
`Asia/Jakarta` dengan label WIB. Filter tanggal mencakup awal hari WIB sampai sebelum
awal hari berikutnya, dikonversi ke UTC. Contoh tanggal 15 Desember 2026 memakai rentang
`2026-12-14 17:00:00 <= created_at < 2026-12-15 17:00:00` UTC. Sorting tetap
`created_at DESC, id DESC`, 20 record per halaman; pencarian dan pagination mempertahankan
filter. Perbaikan ini tidak menulis ulang log tersimpan dan tidak mengubah filter laporan.

CRUD promotor/konser/kategori tersedia di Blade. Pesanan pending dapat dibayar atau
dibatalkan; pesanan lunas tidak dapat dibatalkan. Laporan `/laporan` dan PDF `/laporan/pdf`
berbagi filter/summary, memakai total historis dan pendapatan pesanan lunas saja.
Periksa kecocokan daftar, total dan filter PDF pada fixture semua status.

## REST API dan Postman

Semua path berikut relatif terhadap `/api`. Gunakan `Accept: application/json` dan body
JSON untuk writes. Login mengeluarkan token admin berumur satu jam.

| Method dan path | Akses / ability |
| --- | --- |
| `GET /konser`, `GET /konser/{id}` | Publik |
| `POST /konser/{id}/pesanan` | Publik; `action_key`, `ticket_type_id`, `nama_pemesan`, `email`, `jumlah` |
| `GET /pesanan/cek/{kode?}` | Publik; kode pesanan diperlakukan sebagai secret |
| `POST /login` | Email/password admin |
| `GET /user`, `POST /logout` | Authenticated |
| `GET /admin/pesanan` | `pesanan:baca` |
| `GET /admin/laporan` | `laporan:baca` |
| `POST /konser`, `PUT /konser/{id}`, `DELETE /konser/{id}` | `konser:buat`, `konser:ubah`, `konser:hapus` |
| `PATCH /pesanan/{id}/bayar`, `PATCH /pesanan/{id}/batal` | `pesanan:bayar`, `pesanan:batal` |

Response publik pesanan berisi tepat `kode_pesanan`, `konser`, `jenis_tiket`, `jumlah`,
`harga_satuan`, `total`, `status`, `dibuat`. Booking replay adalah snapshot awal;
tracking membaca status terkini. Tidak ada API CRUD promotor/kategori atau API history J.
Bearer token dibatasi abilities dan tidak mewarisi privilege cookie browser. Cookie
first-party menggunakan CSRF. Status penting: 401 auth, 403 ability, 404 lookup tidak
ditemukan, 409 konflik bisnis, 422 validasi, dan 429 rate limit dengan `Retry-After`.

Import [koleksi Postman](docs/postman/TiketWar.postman_collection.json) dan
[environment disposable](docs/postman/TiketWar-Local.postman_environment.json).
Ikuti [panduan demo dan fixture](docs/DEMO_GUIDE.md), sesuaikan `base_url`, isi credential,
ID fixture dan read-only token secara lokal, lalu jalankan 33 request berurutan.
Read-only token kosong dapat menyebabkan skenario opsional dilewati; bukan bukti 403 lulus.
Jangan mengekspor environment runtime yang berisi token/password/kode pesanan.

## Pengujian dan bukti aktual

Suite default hanya mengizinkan SQLite `:memory:`. `tests/run-mysql.php` membuat schema
baru bernama acak, memverifikasi marker/identitas koneksi, dan menghapus hanya schema
buatannya setelah selesai. Akun database lokal membutuhkan hak CREATE/DROP DATABASE.
Jangan melewati `DatabaseSafety` atau memakai database development/demo existing untuk reset.

```sh
php vendor/bin/phpunit --do-not-cache-result
php tests/run-mysql.php
npm --prefix react test
npm --prefix react run build
php artisan route:list --json --path=api | node tests/validate-postman.mjs
git diff --check
```

Hasil aktual final release Tahap 4, **17 Desember 2026**, setelah pembaruan keamanan
dependency dan perbaikan header tablet. Angka berikut merupakan hasil pengujian yang
tercatat pada tahap tersebut, bukan hasil pengujian ulang saat penyuntingan dokumentasi:

| Pengujian | Hasil |
| --- | --- |
| PHPUnit SQLite in-memory | 138 passed, 8 skipped, 904 assertions |
| PHPUnit MariaDB disposable | 146 passed, 964 assertions; termasuk 8 concurrency cases |
| React tests | 10 passed |
| React production build | PASS, Vite 8.4.1 |
| Validasi statis Postman terhadap route API | PASS, 33 request dan 37 script |
| Newman: seluruh koleksi Postman | 33 request, 70 assertions lulus, 0 gagal/dilewati |
| Browser acceptance Chromium | 61 pemeriksaan lulus: 23 React dan 38 Blade |
| Pemeriksaan tambahan responsive detail/tracking | 28/28 lulus pada 14 lebar viewport, 360–1920 px |
| Composer audit lockfile | 0 advisory, turun dari 54 pada 12 paket |
| React npm audit | 0 vulnerabilities |
| Clean installation dari lockfile baru | PASS, 117 paket Composer, migrate/seed dan build pada disposable |

Tujuh kasus baru mencakup konversi UTC ke WIB tanpa perubahan data/timezone global,
awal/akhir hari WIB, rentang kosong, serta gabungan tanggal, action, pencarian, sorting
dan pagination. Delapan test SQLite dilewati karena membutuhkan MySQL/MariaDB dan
semuanya lulus pada suite MariaDB. Database disposable telah dihapus runner.

Static Postman validation memeriksa route, body, placeholder, secret default dan kompilasi
script; hasil HTTP/assertions di atas berasal dari Newman yang dijalankan terpisah.
Acceptance mencakup retry/reload checkout, status pesanan, CRUD admin, filter WIB,
pagination, dua sesi database, pencabutan sesi setelah ganti password dan unduh PDF.
Viewport wajib 360, 390, 768, 1280, 1920 lulus; batas breakpoint tambahan juga diperiksa.
Pengujian ini tidak mencakup seluruh browser, keyboard path atau kondisi jaringan.
Visual PDF multipage diperiksa pada Tahap 3; Tahap 4 menguji ulang generation dan download.

Verifikasi memakai copy working tree terbaru dan database baru, bukan database development/demo.
Port kosong saja tidak membuktikan isolasi: periksa marker instance, database efektif dan
proxy API sebelum mutasi; hentikan bila salah satu identitas tidak cocok. Detail versi,
severity, cakupan paket dan hasil regresi ada di [laporan Tahap 4](docs/FINAL_RELEASE_STAGE4.md).

## Dokumentasi teknis dan laporan QA

- [Checklist QA](docs/FINAL_QA_CHECKLIST.md): bukti historis per skenario dan pemeriksaan manual tersisa.
- [Final Release Tahap 4](docs/FINAL_RELEASE_STAGE4.md): hasil terbaru security update, responsive dan regression.
- [Panduan demo](docs/DEMO_GUIDE.md): persiapan fixture disposable dan urutan demonstrasi.
- [Pertahanan teknis](docs/TECHNICAL_DEFENSE.md): arsitektur dan bahan tanya jawab.
- [Panduan integrasi Git](docs/GITHUB_INTEGRATION_GUIDE.md): catatan historis persiapan integrasi ke repository kelompok saat sumber kerja masih berupa ZIP; kondisi workspace dan status publikasi di dalamnya berlaku pada tahap tersebut.
- [Laporan Phase 5](TIKETWAR_PHASE5_REPORT.md): hasil manual historis yang disampaikan pengguna; uraian UTC di sana menggambarkan kondisi sebelum perbaikan Tahap 2.
- [Panduan container Railway](deploy/README.md): konfigurasi build, port, environment dan prosedur inisialisasi manual.
- [Validasi konfigurasi deployment](deploy/VALIDATION.md): pemeriksaan yang sudah dilakukan dan pengujian container yang belum dijalankan.
- [Catatan praktikum](docs/catatan-praktikum.md): arsip latihan awal; struktur folder, versi dan hasil pengujian di dalamnya bersifat historis.
- [Review repository](docs/REPOSITORY_REVIEW.md): cakupan polish dokumentasi, pemeriksaan keamanan file dan perbandingan dengan `origin/main`.

Laporan historis dipertahankan sebagai bukti tiap tahap. Pernyataan mengenai status
commit, push, workspace dan pengujian di dalamnya menggambarkan kondisi saat laporan
dibuat; status project saat ini dijelaskan di bawah.

## Pengelolaan konfigurasi

`.gitignore` melindungi `.env` dan variannya, dependency, build, log, dump database,
backup, serta file akses demo. Yang dipublikasikan hanya contoh environment tanpa
credential nyata. Jangan menambahkan secret, export Postman runtime, atau data pelanggan.
Kode lookup ada pada URI API; konfigurasi access-log redaction perlu diperiksa pada
lingkungan hosting. Dokumentasi historis tidak menjadi bukti pengujian ulang.

## Atribusi dan status lisensi

Riwayat sumber kode kelompok dan repository finalisasi tercantum pada
[riwayat sumber kode](#riwayat-sumber-kode); tanggung jawab anggota tercantum pada
[pembagian fitur](#anggota-dan-pembagian-fitur). Aplikasi menggunakan Laravel,
Laravel Sanctum, React, React Router, Vite dan integrasi DomPDF. Dependency tetap
mengikuti lisensi masing-masing; detail paket ada di `composer.lock` dan
`react/package-lock.json`.

Antarmuka juga menggunakan Bootstrap/icon CDN dan foto contoh dari Unsplash.
Hak penggunaan aset pihak ketiga perlu diperiksa sesuai sumbernya sebelum redistribusi.
Belum ada lisensi yang ditetapkan untuk keseluruhan kode project karena izin
kepemilikan kode belum dikonfirmasi. Metadata `MIT` yang sudah ada di scaffolding
`composer.json` tidak digunakan sebagai konfirmasi izin tersebut. Tidak ada file
LICENSE baru yang ditambahkan pada tahap ini.

## Status hosting

**Hosting belum tersedia dan belum dilakukan deployment.** Belum ada URL aplikasi
publik yang dapat digunakan. Konfigurasi Docker untuk Railway telah disiapkan pada
branch `deploy/railway` dengan basis commit `293ebe2` dan disertakan
dalam finalisasi `main`. Persiapan konfigurasi dan push
repository tidak berarti aplikasi sudah di-deploy. Build image dan pengujian runtime
container belum dilakukan karena Docker daemon lokal belum aktif pada saat validasi.
Migration dan seeder Railway belum dijalankan.
