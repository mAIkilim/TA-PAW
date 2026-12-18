# TiketWar - Panduan Demonstrasi Penilaian

> Panduan ini disusun pada tahap persiapan demo. Keterangan tentang pengujian
> yang belum dijalankan berlaku saat penulisan; hasil pengujian selanjutnya
> tersedia di [laporan Tahap 4](FINAL_RELEASE_STAGE4.md). Instalasi umum mengikuti
> [README](../README.md). [Video demonstrasi](https://youtu.be/7Qhl-6louF8)
> tersedia sebagai referensi demonstrasi, terpisah dari laporan QA.

Kelompok1: Dylan Arya Immanuel Suhadi (240712776),sementara A/I;Michael Lim (230712366),sementara G/J. Pembagian diberikan pengguna,bukan rekonstruksi Git. A/I/G/J sudah diimplementasikan. Hosting tidak termasuk demo fase ini.

## 1. Persiapan disposable yang dapat diulang

**Jangan demo mutasi pada database development.** Buat copy aplikasi dan database baru;tidak memerlukan reset database lama. Langkah berikut disiapkan untuk PowerShell dan MySQL/MariaDB lokal. Nama/path contoh boleh diganti tetapi harus baru. Ini prosedur manual;belum diklaim dijalankan end-to-end di browser. Fresh/seed/upgrade sejenis telah diuji otomatis pada target disposable.

1. Di workspace completed,catat source dan buat directory demo **yang belum ada** di sibling workspace:

```powershell
$sourceRoot = (Get-Location).Path
$demoRoot = Join-Path (Split-Path $sourceRoot -Parent) 'TiketWar-demo-isolated'
if (Test-Path -LiteralPath $demoRoot) { throw 'Target sudah ada; pilih folder baru.' }
New-Item -ItemType Directory -Path $demoRoot
robocopy $sourceRoot $demoRoot /E /XJ /XD .git .codex .agents vendor node_modules storage cache dist /XF .env .env.* *.log *.bak *.backup *.sql *.enc *.har *.zip *.7z *.sqlite *.db
```

Robocopy exit0-7 dapat berarti copy berhasil,>=8 gagal. Tidak memakai /MIR,/PURGE,/MOVE atau menghapus folder existing. Exclusion menghindari credential/runtime/dependencies;source yang dibutuhkan tetap disalin. Periksa copy memiliki artisan,composer.lock,react/package-lock.json dan14 migrations. Jangan menganggap copy sudah benar hanya karena command selesai.

2. Buat directory runtime dan config baru **di copy**,bukan edit `.env` sumber:

```powershell
Set-Location -LiteralPath $demoRoot
if ((Get-Location).Path -eq $sourceRoot) { throw 'Masih di workspace development.' }
New-Item -ItemType Directory -Force -Path 'bootstrap/cache','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs'
Copy-Item -LiteralPath (Join-Path $sourceRoot '.env.example') -Destination '.env'
Copy-Item -LiteralPath (Join-Path $sourceRoot 'react/.env.example') -Destination 'react/.env.local'
```

Karena target baru,Copy-Item ini tidak menimpa konfigurasi existing. Pasang `composer install` dan `npm --prefix react ci`. Gunakan lockfiles,tidak update dependencies. Bila network unavailable,boleh salin vendor/node_modules dari source **hanya jika lockfiles identik**:

```powershell
robocopy (Join-Path $sourceRoot 'vendor') (Join-Path $demoRoot 'vendor') /E /XJ
robocopy (Join-Path $sourceRoot 'react/node_modules') (Join-Path $demoRoot 'react/node_modules') /E /XJ
```

Periksa hasil/exit code. Tidak perlu root npm build untuk layout aktif. Jangan jalankan composer setup karena script scaffolding dapat mengganti APP_KEY.

3. Melalui console MariaDB/MySQL yang sudah login lokal,buat schema **baru**:

```sql
CREATE DATABASE tiketwar_demo_20261214_a1b2c3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Tidak memakai IF NOT EXISTS. Jika nama sudah ada,berhenti dan pilih suffix baru;**jangan reuse/drop schema existing**. User database perlu izin sesuai instalasi sendiri;credential tidak dicantumkan pada panduan.

4. Isi `.env` **copy demo** dengan DB_HOST/PORT/USERNAME/PASSWORD lokal sendiri dan nilai berikut. Pilih password sintetis kuat8-72 byte sendiri,tidak memakai akun asli:

```dotenv
APP_NAME=TiketWarDemo
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8001
DB_CONNECTION=mysql
DB_DATABASE=tiketwar_demo_20261214_a1b2c3
SESSION_DRIVER=database
SESSION_COOKIE=tiketwar_demo_isolated
CACHE_STORE=array
ADMIN_NAME="Demo Administrator"
ADMIN_EMAIL=demo.admin@example.test
ADMIN_PASSWORD=[ISI_PASSWORD_FIXTURE_LOKAL_SENDIRI]
TIKETWAR_CUSTOMER_URL=http://127.0.0.1:5174
TIKETWAR_ALLOWED_ORIGINS=http://127.0.0.1:5174,http://localhost:5174
SANCTUM_STATEFUL_DOMAINS=127.0.0.1:8001,localhost:8001
```

Hapus DB_URL/override shell yang mengarah ke target lain;pastikan tidak ada cached config di copy. Jangan menyalin APP_KEY development. Di `react/.env.local` copy:

```dotenv
VITE_LARAVEL_URL=http://127.0.0.1:8001
VITE_API_BASE=/api
LARAVEL_API_PROXY_TARGET=http://127.0.0.1:8001
```

5. Verifikasi **target dan schema kosong** sebelum migration/seeding:

```powershell
php artisan tinker --execute="dump(config('database.connections.mysql.database')); dump(DB::selectOne('SELECT DATABASE() AS name')->name); dump(DB::select('SHOW TABLES'));"
```

Kedua nama harus tepat nama schema baru dari langkah3;SHOW TABLES harus kosong. Jika tidak,**berhenti**. Command ini hanya membaca;tidak mencetak password.

```powershell
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan migrate:status
```

Hanya copy kosong dengan target terverifikasi yang boleh diseed. Harus14 applied. Seeder menghasilkan3 promoter,5 konser,10 kategori,6 order sintetis dan akun fixture;activity history awal0. VIP/Reguler,konser sold-out dan beberapa order pending sudah tersedia. No migrate:fresh/db:wipe pada langkah ini. Seed tidak diulang pada schema sama;buat **demo baru** bila perlu clean run.

6. Startup dua terminal,masing-masing cwd **copy demo**:

```text
php artisan serve --host=127.0.0.1 --port=8001
npm --prefix react run dev -- --host=127.0.0.1 --port=5174 --strictPort
```

Customer http://127.0.0.1:5174;Blade http://127.0.0.1:8001. Gunakan browser profile terpisah. Session cookie khusus menghindari bentrok cookie development;port berbeda saja tidak memisahkan cookies. Backend/frontend cross-links harus menunjuk8001/5174. Jangan membuka8000/5173 untuk demo mutasi.

## 2. Urutan demonstrasi

Semua scenario browser/Postman di bawah **NOT VERIFIED** sampai benar-benar dijalankan. Expected bukan actual. Catat actual pada FINAL_QA_CHECKLIST.md;hindari screenshot password/token/kode nyata. Penjelasan dosen adalah saran,tidak klaim kontribusi individu.

| Tahap / syarat | Langkah tepat | Expected / requirement | Penjelasan kepada dosen |
| --- | --- | --- | --- |
|Startup;copy/schema fixture siap|Buka customer5174 dan Blade8001;cek14 migration|Keduanya memakai backend fixture;history awal kosong|React dan Blade berbagi backend/database,UI berbeda|
|Customer;catalogue fixture seeded|Cari Dewa,pilih Yogyakarta;reset;pilih kota tanpa hasil|Search/filter/empty state dapat dipulihkan|Filter discovery bukan perubahan data|
|Admin;akun fixture|Login salah lalu benar,buka sidebar;logout dan login lagi|Generic error,admin guest ditolak,nav benar|Auth session regeneration dan CSRF ada di server|
|A;konser tersedia|Buka detail,pilih Reguler lalu VIP;bandingkan harga/stok;pilih sold-out|Kategori independen,sold-out tidak dapat dibeli|Source stock ticket_types;konser.sisa SUM|
|A;order fixture baru|Pesan2 Reguler;catat stock Reguler/VIP sebelum/sesudah|Hanya Reguler berkurang2,total server|Harga/total client bukan sumber billing|
|I;stok>=6|Coba quantity6 lalu5;denganAPI kirim6|UI cap5,server422 untuk6|Limit bersama config,tidak hanya disabled button|
|I;booking sukses yang sama|Jalankan Postman04 lalu05;bandingkan detail stock dan codes secara privat|201 replay sama,satu order/satu deduction|UUID aksi+unique hash+payload fingerprint|
|I;aksi belum pasti|Gunakan DevTools offline/lost response,reconnect retry;reload pending dan masukkan data sama|Key/body dipertahankan,tanpa pembelian kedua|Network error bukan bukti transaksi gagal|
|I;payload berubah/aksi baru|Postman06 lalu07|409 same-key conflict;new-key order berbeda|Idempotency per aksi,bukan melarang intentional repeat purchase|
|G;guest booking|Catat kode fixture dari confirmation;lookup diReact dan nativeBlade /cek-pesanan|Status sama,tidak perlu login,nama/email tidak bocor|Kode bearer secret;public resource minimal8fields|
|G;invalid code|Masukkan short/unknown;kembali hasil valid|Generic404 feedback dan recovery|Tidak membocorkan order lain|
|J1;admin fixture|Buat promoter,buat konser **Demo J No Orders**,isi field valid|concert.created mencatat actor/time/subject/description|Service log dan mutasi satu transaksi|
|J2;konser baru|Edit nama/kota lalu simpan form identik lagi|concert.updated sekali;no-op tidak menambah log|Hanya meaningful changes,allowlisted metadata|
|J3;konser tanpa order|Hapus Demo J No Orders,lalu history search nama|concert.deleted;nama/ID tetap terbaca|Subject FK tidak cascade-delete history|
|J4;order pending fixture1|Bayar order lalu ulang bayar/coba cancel paid|order.paid sekali,repeat/rejected bukan success log|Pending transition diperiksa dalam row lock|
|J5;order pending fixture2|Cancel lalu ulang;bandingkan stock|order.cancelled sekali,stock restore sekali|Parent-first transaction menjaga A dan J bersama|
|J6;related deletion|Coba hapus konser/kategori dengan order,promoter berkonser|Ditolak;tidak ada successful deletion event|Audit tidak mengarang keberhasilan gagal|
|J7;supplementary|Create/update/delete kategori unused dan promoter unused|6 tambahan event tercatat|Tidak mencatat setiap request/browsing|
|J8;history telah berisi|Filter dari/sampai hari ini,action order.paid,cari nama/ID;reset|Newest first,filter benar,empty jelas,read-only|No route/edit/delete/clear-history API|
|J9;>20 fixture activities|Buat23 meaningful updates nama konserunused via Postman PUT manual;next/prev filter aktif|20/page,filter retained,tie higher ID first|Deterministic chronological pagination|
|API;Postman fixture env|Jalankan collection urut33 requests;optional readonly token|Status/schema assertions;full ability rejection|API admin bukan public;J diperiksa via Blade,bukan endpoint fiktif|
|Auth;fixture token+admin|Wrong bearer/guest API;optional read-only;logout lalu reuse|401/403;revoked token401|Sanctum authentication berbeda dari ability authorization|
|Report;paid/cancel/pending ada|Filter paid,date,same-day,empty/invalid;unduh PDF dengan filter|Cards/table/API/PDF sama scope,paid historical totals|Harga kategori berubah tidak merevisi pendapatan historis|
|Responsive;browser tersedia|360,390,768,1280,1920px;tab keyboard pada nav/forms/history|No overlap/body overflow,table scroll,focus/contrast terbaca|Build tidak menggantikan browser QA|
|Automated;DB service aktif|Jalankan seluruh command README|139 MariaDB pass,131 SQLite+8skip,10Node;8 races|SQLite cepat;MariaDB membuktikan real lock/process scenarios|

Untuk contoh report multi-page tanpa data nyata,di workspace terverifikasi jalankan:

```powershell
$env:TIKETWAR_PDF_QA_OUTPUT = Join-Path $env:TEMP 'tiketwar-demo-synthetic.pdf'
php vendor/bin/phpunit --do-not-cache-result --filter test_synthetic_multi_page_pdf_export
Remove-Item Env:TIKETWAR_PDF_QA_OUTPUT
```

File berisi90 synthetic rows pada disposable DB,sekitar4 halaman. Buka viewer lokal;cek headers berulang,baris/kolom,margin,clipping,last-page total,category labels,filter. Tetap NOT VERIFIED visual sampai seseorang melihatnya. Jangan screenshot order development untuk contoh PDF.

## 3. Postman secara aman

Import docs/postman/TiketWar.postman_collection.json dan TiketWar-Local.postman_environment.json. Pilih environment,base_url tetap `http://127.0.0.1:8001/api`. Isi password **fixture** hanya Current Value/local vault;isi promotor_id dari option form admin fixture (ID dapat dilihat pada form/fixture DB),bukan asumsi ID development. Collection membatasi port8001 tetapi Anda tetap wajib memverifikasi database copy.

Run folders1→4. Request01 memilih kategori stok>=12 dan scarce category<5 dari fixture. Booking04 membuat key sekali,05 replay tidak regenerasi,06 conflict,07 key baru. Protected order listing21 resolve internal IDs untuk payment/cancel;kode tidak tersedia di public internal-ID field karena public resource memang minimal. Create/update/delete API concert menggunakan konser terpisah tanpa order. J mandatory events sesudah API terlihat di `/admin/activity-logs` pada Blade8001;tidak ada API activity-log.

Optional readonly test29:di Tinker **copy fixture**,ambil user fixture dan buat token scope pesanan:baca dengan expiry1h,lalu salin secara privat ke readonly_token:

```php
$u = App\Models\User::where('email', 'demo.admin@example.test')->firstOrFail();
$u->createToken('fixture-readonly', ['pesanan:baca'], now()->addHour())->plainTextToken;
```

Jangan mencetak token ke laporan. Jika blank,request29 **SKIPPED**,bukan PASS. Collection login mengeluarkan all7 abilities;tidak ada scope-selection endpoint. Matrix lengkap juga diuji PHPUnit. Logout32+profile33 membuktikan revoke;31 lookup cancellation berbeda dari replay awal. 429:ikuti Retry-After,jangan mengganti action key untuk mengatasi unknown booking result.

Jangan export environment Current Values,console/HAR/responses yang memuat token/password/kode. Collection repo/environment contoh tetap kosong untuk secret. Catat assertion failures,tidak menandai collection executed hanya karena validator statis lulus.

## 4. Penutupan demo

Logout,tutup kedua server fixture,bersihkan token/env Postman lokal. Simpan bukti yang disanitasi. Jangan memakai clear-history karena fitur itu memang tidak ada. Jika ingin membuang schema demo,verifikasi nama absolut di console benar-benar schema **yang dibuat pada langkah3**,bandingkan database development,baru lakukan cleanup manual schema demo oleh pemilik. Tidak ada perintah drop otomatis/fresh terhadap target dari konfigurasi existing. Source completed dan data development tetap terjaga.
