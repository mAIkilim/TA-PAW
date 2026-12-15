# TiketWar - Tugas Akhir Pemrograman Aplikasi Web

Universitas Atma Jaya Yogyakarta, **Kelompok 1 (Kelompok Dylan)**. TiketWar menjual tiket konser:
pelanggan memakai React atau halaman guest Blade, administrator memakai Blade, keduanya berbagi
Laravel REST API/service dan MariaDB/InnoDB. Tampilan memakai Midnight Violet, terinspirasi pola
navigasi m.tix tanpa menyalin branding/paletnya.

## Anggota dan pembagian fitur

Pembagian **sementara**, dikonfirmasi pengguna pada fase4; bukan klaim kontribusi Git historis.

| Nama | NPM | Fitur |
| --- | --- | --- |
| Dylan Arya Immanuel Suhadi | 240712776 | A (Kategori Tiket), I (Pembatasan Pembelian) |
| Michael Lim | 230712366 | G (Riwayat Pesanan), J (Log Aktivitas Admin) |

[ISI JIKA ADA ANGGOTA LAIN / PERUBAHAN PEMBAGIAN YANG SUDAH DIKONFIRMASI]. Jangan mengarang commit,
branch,PR atau kontribusi. Repository asal: https://github.com/DylanAwikAwoka/TA_PAW_Kelompok1.
Workspace ZIP ini belum memiliki `.git`;panduan integrasi ada di docs/GITHUB_INTEGRATION_GUIDE.md.

## Arsitektur dan persyaratan

| Bagian | Implementasi |
| --- | --- |
| Backend | Laravel13.43.0,PHP >=8.3 sesuai composer.lock,Sanctum4.5.0,DomPDF3.1.2 |
| Customer | React19,Vite8.4.1,React Router,folder react/ |
| Administrator | Blade,Bootstrap/classes Midnight Violet,CSS publik |
| Database | MySQL-compatible InnoDB;terverifikasi **MariaDB10.4.32**,bukan Oracle MySQL8 |
| Tooling | Composer2;Node24 direkomendasikan (terverifikasi24.14.1);npm;PDO MySQL dan SQLite untuk tests |
| Platform terverifikasi | PHP8.5.4;cek seluruh extensions dengan composer check-platform-reqs |

Vite engine mendukung Node20.19+ atau22.12+;tes bawaan memakai opsi Node modern,gunakan24 untuk
mereproduksi hasil. PHP minimum bukan jaminan semua kombinasi OS/extension sudah diuji.
Bootstrap/icon CDN dan foto contoh eksternal membutuhkan internet;offline visual perlu dicek.

```
app/                  controllers,resources,services,models
config/               policy5,URLs,CORS,auth
database/             14 additive migrations,seeder sintetis
resources/views/      Blade admin/guest
public/css/style.css  stylesheet Blade (berbeda dari React)
react/src/styles.css  stylesheet customer React
routes/               web.php dan api.php
tests/                safe regressions,workers,HTTP/Postman validators
docs/                 demo,defense,QA,Postman,Git integration
```

Root package.json/vite.config.js adalah scaffolding asset Laravel opsional;halaman aktif memakai
public/css dan public/js tanpa @vite. React memakai manifest/lock sendiri di react/. Root build tidak
diperlukan untuk flow aktif;files dipertahankan untuk review repo,tidak dibuat lockfile baru demi audit.
Jangan memakai composer setup pada instalasi existing:script scaffolding tersebut generate APP_KEY
serta membangun root assets. Gunakan langkah eksplisit di bawah agar key/data tidak tertimpa.

## Instalasi baru yang kosong

1. Aktifkan MariaDB/MySQL InnoDB;buat database **baru kosong** untuk instalasi ini.
2. Jalankan composer install dan composer check-platform-reqs. Gunakan lockfile,tidak composer update.
3. Hanya bila .env belum ada,salin .env.example. Jangan menimpa .env existing. Isi DB_* lokal,APP_URL,
   ADMIN_NAME,ADMIN_EMAIL,ADMIN_PASSWORD sendiri. Contoh tidak berisi credential nyata.
4. Hanya untuk instalasi baru:php artisan key:generate. Jangan rotasi APP_KEY instalasi berdata penting.
5. Jalankan php artisan migrate. Opsional php artisan db:seed **sekali pada database baru kosong**.
   Seeder demo bukan upsert seluruh data;AdminSeeder dapat menimpa password akun bernama email sama.
6. Pasang customer dependencies dengan npm --prefix react ci (lockfile React tersedia).

## Upgrade instalasi existing

Backup database/source/config secara privat;verifikasi effective target dan migration status,jadwalkan
saat tidak ada penulisan,ujikan pada disposable dahulu,lalu jalankan php artisan migrate.
**Jangan migrate:fresh,db:wipe,reset/reseed development,atau regenerate APP_KEY.**
Preflight FK historis berhenti jika kategori NULL/orphan/berbeda konser;pulihkan referensi dari backup
terverifikasi,jangan hapus order untuk meloloskan migration. Seluruh14 migration lama dipertahankan.
J tidak membuat backfill aktivitas sebelum implementasinya. Workspace ini sudah14 applied.

## Startup Laravel dan React

Dari root (terminal1):

```
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal2:

```
npm --prefix react run dev
```

Blade/API: http://127.0.0.1:8000;customer: http://localhost:5173.
Native Blade tracking: /cek-pesanan (tidak membutuhkan React). Login admin: /login.
Preview customer: npm --prefix react run build lalu npm --prefix react run preview (default4173).
Vite dev **dan preview** meneruskan /api ke backend8000. Tidak ada hosting dikonfigurasi.

## Environment dan admin

| Key/contoh | Tujuan |
| --- | --- |
| APP_URL dalam .env.example | Alamat Laravel |
| TIKETWAR_CUSTOMER_URL | Link sidebar Blade,default http://localhost:5173 |
| TIKETWAR_ALLOWED_ORIGINS | Origin CORS eksplisit,default localhost/127.0.0.1 port5173/4173 |
| SANCTUM_STATEFUL_DOMAINS | Host first-party cookie admin;berbeda dari allowlist CORS |
| ADMIN_NAME,ADMIN_EMAIL,ADMIN_PASSWORD | Konfigurasi lokal AdminSeeder;tidak dipublikasi |
| react/.env.example:VITE_LARAVEL_URL | Login link,default http://127.0.0.1:8000 |
| VITE_API_BASE | Default /api;boleh absolute http(s),trailing slash dinormalisasi |
| LARAVEL_API_PROXY_TARGET | Vite server-side target dev/preview,default http://127.0.0.1:8000 |

Opsional salin contoh React ke react/.env.local pada instalasi sendiri;restart Vite/rebuild setelah
VITE_* berubah. **VITE_* masuk bundle publik:tidak boleh secret.** .env yang sudah ada tidak perlu
diubah untuk menjalankan test default. Variable runtime demo hanya untuk copy/instance disposable.

Buat admin melalui php artisan db:seed --class=AdminSeeder setelah isi konfigurasi lokal sendiri.
Ini operasi yang sengaja membuat/memperbarui akun;dapat mengembalikan password ke konfigurasi.
Ganti password via UI menyimpan hash baru,mencabut semua token,menghapus database sessions lain,
memutar sesi/CSRF saat ini;auth.session menolak hash sesi lama pada akses admin berikutnya.
Tidak ada public registration/admin provisioning API atau customer login.

## Fitur A - Kategori tiket dan inventory

Harga/stok independen per ticket_types. Konser.sisa adalah SUM kategori,tidak sumber stok baru.
Transaksi memakai lock **konser -> kategori -> pesanan** jika diperlukan;parent lock menserialkan
kategori berbeda pada konser sama. Edit stok berarti stok absolut dan re-read locked record,bukan
delta dari instance basi. Server menghitung harga/jumlah/status;kiriman harga/total/status diabaikan.
Cancel pending mengembalikan kategori yang sama sekali;order paid tidak dapat dibatalkan.
Kategori berorder ditolak service+FK RESTRICT. Teaser harga minimum kategori available,lalu minimum
seluruh kategori jika habis,lalu null jika belum ada kategori. Harga/total historis order tidak berubah
saat kategori diedit. Seeder VIP/Reguler:VIP1.5 kali harga dasar,stok min(5,floor(total/5));ini policy kelompok.

## Fitur I - Maksimum5 dan durable idempotency

config/tiketwar.php menetapkan maksimal **5 tiket per order**;API mengirim batas_pembelian,React
memakai min(cap,stok). Satu intentional checkout memakai UUIDv4 baru;retry memakai key/body yang sama.
Body action_key atau header Idempotency-Key;kalau keduanya ada harus sama. Missing/invalid key422.
DB menyimpan SHA-256 key unik,HMAC fingerprint payload kanonis dan snapshot response publik.
Payload:versi,concert/category ID,nama trim,email lowercase/trim,jumlah integer. Raw key tidak disimpan.

- Same key/equivalent payload:201 replay snapshot awal,tanpa order/potongan tambahan.
- Same key/different payload:409;tidak membocorkan kode order awal.
- Different key:intentional order baru,bukan customer deduplication global.
- Order,key,snapshot,stock commit satu transaksi;unique race dibaca ulang setelah rollback,retry terbatas.

React mempertahankan immutable pending body,key/receipt per-tab tanpa PII pada sessionStorage.
Reload pending memerlukan memasukkan kembali data yang sama;storage disabled membatasi reload recovery.
Success/replay invalidate catalogue dan refetch detail,tanpa optimistic deduction ganda.
Order historis key NULL tidak diberi identitas aksi retroaktif.

## Fitur G - Kode dan guest tracking

Model otomatis membuat kode12 karakter acak uppercase/alphanumeric,dijaga unique index,seeder memakai
mekanisme sama. Kode diperlakukan bearer secret,tidak dibagikan atau dicatat di log aktivitas.
Blade sukses menuju session-specific /pesanan/konfirmasi;native /cek-pesanan memakai POST+CSRF.
React /cek-pesanan memakai API lookup;lookup memberi status terkini,pending/lunas/batal.
Booking replay tetap snapshot awal,bukan status lookup terkini.

Public data persis8 fields:kode_pesanan,konser,jenis_tiket,jumlah,harga_satuan,total,status,dibuat.
Tidak ada nama/email/internal ID. Invalid/missing/unknown code404 generik. Order responses no-store,
no-referrer. Lookup API tetap memuat kode di URI sesuai kontrak;review access-log redaction pada
lingkungan target diperlukan,jangan menganggap no-store menghapus log server.

## Fitur J - Log Aktivitas Administrator (selesai)

| Wajib | Tambahan |
| --- | --- |
| concert.created | ticket_type.created,promoter.created |
| concert.updated | ticket_type.updated,promoter.updated |
| concert.deleted | ticket_type.deleted,promoter.deleted |
| order.paid | - |
| order.cancelled | - |

ActivityLogService dipanggil dari AdminCatalogService,TicketInventoryService,PesananService dalam
transaksi yang sama. Log gagal membatalkan mutasi;rollback/retry tidak menyisakan log sukses ganda.
Blade/API berbagi services. Identity dari Auth,bukan client user_id;no-op/rejected operations tidak
menjadi event sukses. Guest booking,seeder,migration dan raw SQL di luar service tidak diaudit sebagai admin.

Activity_logs:id,user_id nullable FK SET NULL,actor_name snapshot,action,subject_type/internal ID,
description,JSON allowlist,created_at;tanpa updated_at atau subject FK. Actor/subject history tetap
terbaca sesudah rename/delete. Index tanggal+ID,user+tanggal,action+tanggal,subject type+ID.
Tidak menyimpan credentials,password/hash,tokens,session/CSRF/APP_KEY,DB secret,idempotency key,
lookup code,nama/email pelanggan,raw request atau model dump. Free-text deskripsi/kontak hanya
nama kolom yang berubah;safe fields punya before/after. Tampilan escaped.

Menu **Log Aktivitas** di /admin/activity-logs,auth+auth.session,read-only. Filter dari/sampai YYYY-MM-DD
(akhir>=awal),action,q safe description/type/internal ID;20/page,created_at DESC lalu id DESC,
pagination mempertahankan filter. Invalid JSON422 atau clean redirect+error. Tidak ada API history,
edit/delete/clear-history/export. Model rejects update/delete;**bukan tamper-proof terhadap DBA**.
Child cascade bukan explicit category-management event. Tidak ada aktivitas sebelum implementasi yang dibuat-buat.

## REST API dan abilities

Semua path di bawah relatif terhadap /api. Accept:application/json;JSON body untuk writes.

| Method/path | Access |
| --- | --- |
| GET /konser (optional kota),GET /konser/{id} | Public |
| POST /konser/{id}/pesanan | Public:action_key,ticket_type_id,nama_pemesan,email,jumlah |
| GET /pesanan/cek/{kode?} | Public,minimal response |
| POST /login | email/password;token1 jam |
| GET /user,POST /logout | Auth,own profile/token/session |
| GET /admin/pesanan | pesanan:baca |
| GET /admin/laporan (status,dari,sampai) | laporan:baca |
| POST /konser | konser:buat |
| PUT /konser/{id} | konser:ubah |
| DELETE /konser/{id} | konser:hapus |
| PATCH /pesanan/{id}/bayar | pesanan:bayar |
| PATCH /pesanan/{id}/batal | pesanan:batal |

Concert body:promotor_id,nama,kota,harga,tanggal;deskripsi optional. No category/promoter CRUD API;
use Blade. Login issues all7 abilities;read-only tokens cannot mutate. Bearer cannot inherit cookie
privilege. Trusted first-party session API uses CSRF;anonymous customer API remains stateless guest.
Token logout revokes current token;expired/revoked401. Authorization403,validation422,business conflict409.
No client IDs are taken from public response;protected order listing contains internal IDs.

Laporan Blade /laporan dan PDF /laporan/pdf memakai shared filtered summary:status allowed3,
strict dates/end>=start,paid historical revenue only. All cards/list/API/PDF same scope;PDF preserves
validated filter. Invalid filter422 JSON or clean report redirect. No unrelated chart/Excel feature.

Limits:login5/min/normalized identity+IP dan15/min/IP;lookup30/min/IP;booking20 new/min/IP,
60 verified replay/min/IP. Identical replay can use replay bucket even when new-action bucket full;
changed payload cannot. Respect429 Retry-After. These are practical app limits,not distributed DDoS protection.

## Database,migrations dan pengujian

14 migrations:core users/cache/jobs/promotor/concert/order,description,tokens,categories,category FK,
order codes;phase2 adds durable booking key/fingerprint/snapshot and category RESTRICT;phase3.5 adds
activity_logs. Relationships:promoter has concerts,concert has categories/orders,order belongs category;
no backfill fictional activities. Never rewrite applied migrations.

Tests/TestCase calls DatabaseSafety **before** reset traits. Only SQLite :memory: or new random schema
with verified marker/token/connection identity is allowed. tests/run-mysql.php creates new schema,passes
credentials via child env,and removes only its own schema in finally. Requires CREATE/DROP DATABASE.
Do not disable guard or reuse a valuable existing test database. Tests include safe fresh/seed and upgrade.

```
php vendor/bin/phpunit --do-not-cache-result
php tests/run-mysql.php
npm --prefix react test
npm --prefix react run build
php artisan view:cache
node tests/http-smoke.mjs
php artisan route:list --json --path=api | node tests/validate-postman.mjs
```

Latest phase4 verification (14 December2026):SQLite131 passed/8 skipped,882 assertions;
MariaDB139 passed/942 assertions;8 real worker concurrency tests;Node10 passed;100 application/test
PHP files syntax valid. React build,Blade compilation,real HTTP dev/preview integration PASS.
Postman33 requests/37 scripts statically validated against routes. Phase 5 manual results confirmed selected requests; independent review of all33 assertion results remains **PARTIAL**.
Run Feature J subset:php vendor/bin/phpunit --do-not-cache-result --filter Activity.

## QA,release documents dan known limitations

- docs/DEMO_GUIDE.md:safe disposable copy/database preparation and lecturer demonstration sequence.
- docs/TECHNICAL_DEFENSE.md:architecture and30 source-grounded questions/answers.
- docs/FINAL_QA_CHECKLIST.md:actual executed evidence vs NOT VERIFIED manual steps.
- docs/postman/:collection/environment,fixture values only;never export runtime tokens/passwords/order codes.
- docs/GITHUB_INTEGRATION_GUIDE.md:separate genuine clone,review branches/diff/conflicts/hygiene.
- TIKETWAR_PHASE4_REPORT.md:historical automated evidence and traceability.
- [TIKETWAR_PHASE5_REPORT.md](TIKETWAR_PHASE5_REPORT.md):manual QA closure, token cleanup and remaining checks.

Phase 5 manual testing (user-reported; closure recorded 15 December 2026): React/Blade category prices
and stocks match. Dewa 19 VIP Rp675.000, Reguler Rp450.000; two VIP tickets cost Rp1.350.000,
VIP stock changed5 to3 and Reguler stayed109. React/API enforce maximum5. Public tracking,
admin payment reflected as paid, category-specific cancellation stock restoration, and all5 mandatory
Feature J events through Blade and REST API were verified. Records contain admin identity, timestamp,
subject and description. Paid PDF export succeeded with revenue Rp8.400.000.

Postman negative scenarios returned expected401/403/404/409/422. Requests18/19/20 passed after missing
environment variables were corrected; request29 passed with a valid read-only token returning403.
This does not establish all33 assertion results were independently reviewed. React homepage and admin
activity filters were visually inspected at440 x956; full responsive coverage and activity filter behavior
remain partially verified. Synthetic90-order PDF generation previously produced4 pages; multi-page visual
readability/header/clipping remains NOT VERIFIED. Other unconfirmed checklist scenarios remain open.

Closure verified the isolated demo target and revoked all3 remaining fixture administrator API tokens
(0 remaining). Read-only development table hashes and `.env` matched before/after; source matches the
prepared demo reference except the authorized documentation updates. Demo runtime/Blade uses UTC;
Asia/Jakarta is7 hours ahead. Confirm intended display timezone and local-date filter boundaries before
calling timezone QA complete; no timezone configuration was changed. React npm advisory check0 findings;Composer audit unreachable via local proxy;
root npm audit unavailable without lockfile and root build not needed for active flows. Do not claim
unqueried ecosystems have zero vulnerabilities. Oracle MySQL8,two-browser DB sessions and target access
logs need environment-specific review. External poster/CDN availability also needs demo-time check.

## Git,hosting dan dokumen historis

Do not publish .env,logs,DB dumps,backups,node_modules,vendor,dist/build,caches,HARs or exported secret
Postman environments. react/package-lock.json.bak is retained but ignored for publication review.
Member names/NPM above are user-supplied assessment data;review publication consent with group.
Do not initialize a substitute repository or fabricate authorship;use genuine original clone and review.

Hosting:**belum tersedia,di luar scope saat ini**. [ISI ALAMAT SETELAH DEPLOY YANG DIOTORISASI].
No deployment is claimed. Historical audit/phase2/phase3/phase3.5 reports remain unchanged and may describe
past conditional status/bugs;current implementation status is A/I/G/J completed. Historical practical
notes in docs/catatan-praktikum.md are not active destructive setup instructions.
