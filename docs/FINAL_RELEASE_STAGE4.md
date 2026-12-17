# TiketWar — Final Release Tahap 4

Tanggal pengujian: 17 Desember 2026. Kelompok 1 (Kelompok Dylan).

**Kesimpulan teknis: perbaikan keamanan dependency dan overflow tablet lulus verifikasi.**
Belum ada commit, push, merge atau deployment. Final push tetap memerlukan review
kelompok dan otorisasi terpisah. Rekonsiliasi insiden demo Tahap 3 tetap menjadi urusan
pemilik demo; Tahap 4 tidak mengakses, membatalkan atau menghapus pesanan demo tersebut.

## 1. Dependency dan advisory

Audit awal lockfile menemukan **54 entri advisory pada 12 paket**: 10 high, 34 medium,
10 low. Angka ini bukan jumlah exploit yang direproduksi atau jumlah CVE unik.
Targeted update dilakukan dengan Composer, `--with-all-dependencies` dan
`--minimal-changes`; constraints major dipertahankan. Symfony tetap di seri 8.1.
Tidak ada audit-ignore, penonaktifan audit/security blocking, upgrade major,
penambahan/penghapusan paket, atau pembaruan seluruh dependency.

Kolom perbaikan menunjukkan versi yang diadopsi dan diverifikasi audit, bukan klaim
bahwa setiap versi tersebut merupakan rilis minimum pertama yang memperbaiki advisory.

| Paket | Sebelum | Perbaikan terverifikasi | Severity awal | Entri | Penggunaan aplikasi |
| --- | --- | --- | --- | ---: | --- |
| guzzlehttp/guzzle | 8.5.5 | 8.8.1 | high, low | 3 | Transitif Laravel HTTP client; tidak ditemukan pemanggilan langsung Http::/Guzzle pada alur aplikasi. |
| laravel/framework | 13.43.0 | 13.48.0 | high, medium, low | 12 | Runtime utama: routing, auth, session, validasi, Eloquent, transaksi, Blade dan API. |
| laravel/pint | 1.32.1 | 1.33.0 | medium | 1 | Tool development formatter; bukan runtime HTTP. |
| league/commonmark | 2.10.7 | 2.10.13 | medium, low | 3 | Transitif Markdown/mail Laravel; tidak ditemukan fitur Markdown aplikasi yang aktif. |
| nesbot/carbon | 3.15.1 | 3.15.2 | medium | 2 | Runtime aktif: waktu, filter WIB/laporan, expiry token. |
| symfony/error-handler | 8.1.10 | 8.1.15 | medium | 1 | Penanganan error/exception Laravel. |
| symfony/http-foundation | 8.1.11 | 8.1.15 | high, medium, low | 8 | Request/Response, session dan cookie melalui Laravel. |
| symfony/http-kernel | 8.1.11 | 8.1.15 | high, medium | 8 | HTTP kernel dan exception lifecycle melalui Laravel. |
| symfony/mailer | 8.1.10 | 8.1.15 | medium, low | 4 | Transitif mail transport Laravel; tidak ditemukan alur pengiriman email aplikasi. |
| symfony/mime | 8.1.10 | 8.1.15 | high, medium, low | 5 | Transitif MIME/mail Laravel; tidak ditemukan alur pengiriman email aplikasi. |
| symfony/routing | 8.1.11 | 8.1.15 | medium, low | 5 | Runtime routing dan URL Laravel. |
| vlucas/phpdotenv | 5.8.0 | 5.8.1 | low | 2 | Bootstrap environment .env. |

Satu pembaruan transitif tambahan diperlukan: **guzzlehttp/psr7 3.6.0 → 3.7.0**.
Guzzle baru membutuhkan `^3.6.2`, yang tidak dipenuhi versi lama 3.6.0. Total perubahan:
13 paket diperbarui; 104 paket lain dipertahankan; tidak ada major yang berubah.
`composer.json` tidak perlu diubah karena constraints existing kompatibel.

`composer audit --locked --format=json` setelah update: **0 advisory, 0 abandoned**.
Tidak ada advisory tersisa pada hasil tersebut; tidak ada pengecualian yang menyembunyikan
temuan. Paket transitif tetap diperbarui meskipun fitur tertentu tidak digunakan langsung;
ketiadaan pemanggilan langsung bukan alasan mengabaikan keamanan dependency.

PHP >=8.4.1 diperlukan oleh Symfony dalam lockfile ini. Persyaratan tersebut sudah ada
di lockfile lama, meskipun manifest aplikasi menyatakan `^8.3`. Pengujian aktual memakai
PHP 8.5.4; README dikoreksi agar kebutuhan instalasi tidak menyesatkan.

## 2. Perbaikan responsive

Perubahan hanya delapan baris di shared stylesheet `public/css/discovery.css`, pada
breakpoint existing `max-width:1100px`:

```css
.header-second-row .compact-search { flex: 1 1 0; }
.header-second-row .header-shortcuts { flex: 0 0 auto; }
```

Form pencarian mengambil sisa ruang setelah gap dan kebutuhan lebar shortcuts, sehingga
anchor Cara pesan tidak terdorong keluar viewport. Tidak memakai overflow hidden untuk
menutupi masalah, menghapus navigasi, atau mengganti desain Midnight Violet. Aturan
desktop di atas breakpoint tidak berubah.

Pemeriksaan pertama pada batas 801px menemukan overflow di luar perbaikan awal 800px;
aturan lalu dipindahkan ke breakpoint tablet 1100px dan diuji ulang. Hasil final pada
detail konser dan cek pesanan: **28/28 PASS**, `scrollWidth == clientWidth`, untuk lebar
360, 390, 600, 601, 700, 768, 800, 801, 950, 1024, 1100, 1101, 1280, 1920 piksel.
Shortcut Cara pesan terlihat dan dapat diklik pada 601, 768 dan 800px. Screenshot final
kedua halaman pada 768px diperiksa visual; tidak terlihat clipping header.

## 3. Instalasi dan isolasi

- Copy baru dibuat dari working tree termasuk perubahan belum dicommit. Tidak menyalin
  .env, vendor, node_modules aplikasi, database, token atau credential existing.
- Composer install dari lockfile baru pada vendor kosong berhasil: 117 paket dan package
  discovery. `composer validate --strict` serta `check-platform-reqs` lulus.
- Environment, APP_KEY, session cookie, credential admin dan database dibuat baru.
  Schema kosong dikonfirmasi sebelum `migrate:fresh --seed`; 14 migration, 1 admin,
  3 promotor, 5 konser, 10 kategori, 6 pesanan sintetis dan 0 log awal terverifikasi.
- Backend memakai port 18441 dan React 15441, diperiksa kosong dengan akses yang dapat
  melihat listener host. Port kosong tidak digunakan sebagai satu-satunya bukti isolasi.
- Sebelum Postman dan setiap harness browser melakukan mutasi, marker instance unik,
  nama database efektif dan identitas melalui proxy API frontend dibandingkan dengan
  marker privat pengujian. Ketidakcocokan menghentikan harness sebelum mutasi.
- Runtime identity helper dan file privat hanya ada di copy temporary; tidak ditambahkan
  ke source repository atau API produk.
- PHPUnit default memakai SQLite in-memory. Runner MariaDB membuat schema acak tambahan,
  memverifikasi marker/connection identity, lalu menghapus hanya schema buatannya.
- Tidak ada akses ke database development/demo atau perubahan direktori demo Tahap 4.
  Peralatan Newman/Playwright temporary Tahap 3 dipakai sebagai tooling eksternal;
  dependency aplikasi tetap diinstal baru dari lockfile.

Vendor lokal repository juga diselaraskan dari lockfile dengan `composer install --no-scripts`;
scripts tidak dijalankan pada instalasi utama agar tidak melakukan bootstrap/operasi database.
Clean install dengan scripts normal telah diuji pada copy disposable.

## 4. Hasil regression aktual

| Pengujian | Hasil final |
| --- | --- |
| PHPUnit SQLite in-memory | 138 passed, 8 skipped, 904 assertions |
| PHPUnit MariaDB 10.4.32 disposable | 146 passed, 964 assertions, termasuk 8 concurrency cases |
| React tests | 10/10 passed |
| React production build | PASS, Vite 8.4.1; build diulang setelah perubahan CSS final |
| Validasi statis Postman terhadap route | PASS, 33 request dan 37 script |
| Newman full collection | 33 request, 70 assertions passed, 0 failed/pending/skipped |
| Newman test/prerequest scripts | 33/36 executed, 0 failed |
| Browser customer Chromium 160 | 23/23 passed |
| Browser admin Chromium 160 | 38/38 passed |
| Responsive tambahan setelah CSS final | 28/28 passed |
| Composer audit lockfile baru | 0 advisory, 0 abandoned |
| React npm audit | 0 vulnerabilities, termasuk dev dependencies |
| Git diff --check | PASS |

Delapan test SQLite dilewati karena memerlukan MySQL/MariaDB; semuanya dijalankan dan
lulus pada suite MariaDB. Hasil awal tidak disembunyikan: run pertama tiap suite gagal
pada tiga test origin karena .env disposable memakai allowlist/host port isolasi.
Ketiga test kini menetapkan konfigurasi fixture yang memang diuji secara lokal:
trusted origin localhost untuk session/CSRF serta daftar origin eksplisit untuk CORS.
Assertion keamanan tetap sama; konfigurasi CORS/Sanctum runtime aplikasi tidak diubah.
Full suites kemudian dijalankan ulang dan menghasilkan angka lulus di atas.

Browser menguji catalogue/search/filter/empty state, sold-out, kategori, cap lima,
checkout normal, double submission, lost-response retry, reload recovery dan tracking.
Admin mencakup login/logout, validasi, CRUD, kategori, penghapusan terkait, bayar/batal,
status tracking, lima event wajib, filter WIB/action/search/pagination, laporan/PDF,
sidebar mobile dan dua sesi. Ganti password mempertahankan sesi aktif dan menolak sesi
kedua. Tidak ada uncaught page error. Viewport wajib seluruhnya diuji.

Postman memakai koleksi asli dengan penyesuaian allowlist port hanya di harness memory,
dari 8001 ke 18441. Tidak mengubah body, kontrak, assertion atau collection repository.
Read-only token tersedia sehingga skenario 403 benar-benar dieksekusi. Semua mutasi
terarah ke database baru; tidak ada run salah target pada tahap ini.

## 5. File yang berubah pada Tahap 4

1. `composer.lock`: 12 paket advisory dan 1 dependency transitif.
2. `public/css/discovery.css`: pembagian flex header tablet.
3. `tests/Feature/ApiAuthorizationTest.php`: fixture trusted origin mandiri.
4. `tests/Feature/AuthenticationSecurityTest.php`: fixture origin test CSRF mandiri.
5. `tests/Feature/IntegrationSecurityTest.php`: fixture allowlist CORS mandiri.
6. `README.md`: kebutuhan PHP sebenarnya dan bukti pengujian terbaru.
7. `docs/FINAL_RELEASE_STAGE4.md`: laporan ini.

Perubahan Tahap 2 yang sudah ada dan penghapusan komentar milik pengguna dipertahankan.
Tidak mengubah migration lama, timezone global, aturan bisnis, API, React logic,
composer.json, lockfile React atau data existing.

## 6. Batas bukti dan keputusan final push

Tidak ada blocker teknis yang ditemukan pada scope Tahap 4 setelah perbaikan dan
regression. Audit nol adalah snapshot pada tanggal pengujian, bukan jaminan bebas
vulnerability selamanya. Pengujian aktual memakai PHP 8.5.4, MariaDB 10.4.32 dan
Chromium headless 160, bukan seluruh kombinasi PHP/OS/browser atau Oracle MySQL 8.
Tidak ada klaim deployment atau hosting.

Sebelum final push:

1. Konfirmasi kelengkapan anggota/pembagian tugas dan review kelompok atas diff final.
2. Pemilik demo merekonsiliasi insiden Tahap 3 secara terpisah. Dua booking yang mungkin
   tercatat tidak dihapus atau diubah pada Tahap 4; tidak ada klaim database demo identik.
3. Periksa hygiene/status remote sekali lagi saat akan commit, kemudian lakukan
   commit/push hanya setelah otorisasi. Tahap ini tidak melakukan keduanya.

Hasil teknis siap diajukan untuk persetujuan final push setelah langkah administratif
tersebut diselesaikan. Bukti raw tersanitasi disimpan di direktori temporary pengujian,
terpisah dari repository; environment, token dan credential runtime tidak dipublikasikan.

## 7. Pemeriksaan akhir dan penutupan

Audit paket yang benar-benar terpasang pada vendor utama juga menghasilkan **0 advisory**;
seluruh 117 versi terpasang cocok dengan lockfile yang diuji. Diff SHA-256 terhadap
snapshot awal hanya menunjukkan enam file tracked yang memang diubah Tahap 4, ditambah
laporan baru ini. Lima file perubahan lama selain README tetap sama dengan snapshot;
perubahan README dilakukan dalam scope finalisasi dokumentasi.

Pemeriksaan tracked files dan laporan baru tidak menemukan path privat/dependency/dump
yang dilarang atau pola secret berkeyakinan tinggi. Link lokal README tersedia;
`git diff --check` lulus. Ini bukan klaim pemindaian seluruh jenis secret atau seluruh
riwayat Git. Migration, config timezone global, composer.json dan lockfile React tidak berubah.

Server 18441/15441 dihentikan dan tidak ada listener tersisa pada kedua port tersebut.
Schema aplikasi disposable Tahap 4 dan schema suite MariaDB buatannya telah dihapus
melalui guard identitas masing-masing. Enam file environment/token/credential runtime
temporary telah dibersihkan. Bukti tersanitasi dan source copy dipertahankan di temporary.
Database/server/direktori demo dan database development tidak diakses pada Tahap 4.
