# TiketWar - Final QA Checklist

Pembaruan penutupan: 15 Desember 2026 (Phase 5). Hasil otomatis di bawah berasal dari fase sebelumnya dan tidak dijalankan ulang untuk penutupan ini. A/I/G/J implemented;J tidak deferred. PASS otomatis hanya menunjukkan pemeriksaan yang disebutkan. Baris browser/Postman/PDF yang belum dijalankan tetap **NOT VERIFIED**,bukan PASS dari build. Isi actual/evidence setelah eksekusi pada **copy dan schema disposable** dari DEMO_GUIDE.md;tidak melakukan mutasi development untuk QA.

Status:PASS,PARTIAL,FAIL,NOT VERIFIED,NOT APPLICABLE,DEFERRED. Bobot rubric bukan nilai yang diberikan. Evidence harus sanitized,tanpa password/token/kode/customer nyata. Source fixture/action IDs boleh lokal tetapi tidak perlu dipublikasikan.

## Automated dan pemeriksaan statis aktual

| Test ID | Requirement | Preconditions | Test steps | Expected result | Actual result | Status | Evidence |
| --- | --- | --- | --- | --- | --- | --- | --- |
|AUTO01|Regression A/I/G/J|SQLite memory guard|php vendor/bin/phpunit --do-not-cache-result|Business/security/UI kernel regressions pass|131 pass,8 DB-specific skip,882 assertions|PASS|Fase4 terminal/PHPUnit output|
|AUTO02|MariaDB regression/concurrency|Runner CREATE/DROP,uncached config|php tests/run-mysql.php|All139 incl8 races;cleanup|139 pass,942 assertions;MariaDB10.4.32|PASS|Fase4 runner output;not Oracle MySQL8|
|AUTO03|React policy/retry/config|Node24,deps installed|npm --prefix react test|10 helper/config tests pass|10 pass|PASS|Node test output;not DOM/browser|
|AUTO04|Customer build|React lock/deps|npm --prefix react run build|Production bundle compiles|32 modules,CSS49.03kB,JS292.23kB|PASS|Vite8.4.1 output|
|AUTO05|Blade syntax|Laravel installed|php artisan view:cache|Templates compile|PASS|PASS|Artisan output;not visual inspection|
|AUTO06|HTTP integration|Ports18000/15173/14173 available|node tests/http-smoke.mjs|Laravel/dev/preview catalogue;CSRF/guest security|HTTP smoke pass|PASS|Network script output;not browser|
|AUTO07|Postman contracts|Collection/env,route JSON|php artisan route:list --json --path=api piped to node tests/validate-postman.mjs|Requests match routes,scripts parse,no committed secrets|33 requests,37 scripts statically valid|PASS|Validator output;no Postman execution|
|AUTO08|Syntax/platform|Installed PHP/Node|PHP lint,JS --check,composer check-platform-reqs|No syntax/platform failures|100PHP,9JS/MJS valid;platform success|PASS|Terminal validation output|
|AUTO09|Migration/seed/upgrade|Safe disposable guard|Full suite,migrate:status|14 migrations,fresh seed,upgrade rows preserved|PASS;development14 applied|PASS|ActivityMigrationTest,MigrationUpgradeTest,IntegrationSecurityTest|
|AUTO10|Privacy/authorization/read-only J|Synthetic fixture tests|ActivityLogTest+ApiAuthorizationTest|All scopes,escaping,atomicity,secrets excluded|Pass within full suites|PASS|Not a DBA tamper-proof guarantee|
|AUTO11|Development preservation|Before/after8-table metadata|Read-only row hashes/.env/migration/source hashes|No changes,data/history preserved|MATCH;7 orders,0 activity rows,14 migrations|PASS|Fase4 preservation check|
|AUTO12|Dependency advisory React|Audit service available|npm --prefix react audit --json|Record actual findings|0 vulnerabilities reported|PASS|Advisory response,this ecosystem only|
|AUTO13|Composer advisory|Packagist/proxy availability|composer audit --format=json --no-interaction|Advisory response|curl7,proxy/Packagist unreachable|NOT VERIFIED|No zero-vulnerability claim|
|AUTO14|Root npm toolchain|No root lockfile,active Blade no @vite|Inspect routes/layout/manifests|Determine necessity without adding lock|Root scaffold optional for active flows;retained|PASS|Static source review;root advisory NOT VERIFIED|
|AUTO15|PDF structure|Synthetic90 rows on disposable|Fixture PDF export test/page-object check|Valid multi-page PDF|4 page objects,899763bytes|PASS|Temporary synthetic PDF;visual not verified|

## Bukti manual Phase 5 dan batas verifikasi

Hasil manual berasal dari laporan pengguna saat penutupan Phase 5, bukan eksekusi browser ulang oleh agen. Browser/version, screenshot dan ekspor assertion lengkap tidak disediakan untuk review independen. PASS hanya mencakup hasil yang disebutkan; baris gabungan tetap PARTIAL jika langkah lain belum dikonfirmasi. Laporan lengkap: [TIKETWAR_PHASE5_REPORT.md](../TIKETWAR_PHASE5_REPORT.md).

Terverifikasi: harga/stok kategori React dan Blade cocok; Dewa 19 VIP Rp675.000 dan Reguler Rp450.000; pembelian 2 VIP Rp1.350.000 mengurangi VIP 5 menjadi 3, sementara Reguler tetap 109. Batas 5 berlaku di React dan validasi API. Tracking publik, pembayaran/status paid, pengembalian stok kategori saat cancel, serta kelima event wajib J melalui Blade dan REST API dikonfirmasi pengguna. Record aktivitas memuat identitas admin, timestamp, subject dan description. Tidak ada endpoint REST API pembacaan activity log yang diklaim.

## Customer browser - semua mutasi di copy demo

| Test ID | Requirement | Preconditions | Test steps | Expected result | Actual result | Status | Evidence |
| --- | --- | --- | --- | --- | --- | --- | --- |
|C01|UI/catalogue|Demo5174/8001|Open home,wait loading|Banners/posters/list render,no console error|Homepage React diinspeksi visual pada 440 x 956; console/loading dan seluruh elemen belum dikonfirmasi|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|C02|Search/city|Seeded cities|Search Dewa,choose Yogyakarta,reset|Correct results/filter resets|Not executed|NOT VERIFIED|Pending screenshot/recording|
|C03|Empty/error/loading|Fixture network control|No-match search,offline list,reconnect|Clear feedback/recovery|Not executed|NOT VERIFIED|Pending|
|C04|Navigation/details|Available concert|Open poster,detail,back/home|Correct selected detail/browser history|Not executed|NOT VERIFIED|Pending|
|C05|A category prices|Reguler/VIP differing stock/price|Switch category|Correct price/stock shown|Harga/stok React dan Blade cocok; Dewa VIP Rp675.000, Reguler Rp450.000|PASS|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|C06|A sold-out|Sold-out fixture|Try selecting/book|Cannot book unavailable category|Not executed|NOT VERIFIED|Pending|
|C07|I cap5|Category stock>=6|Quantity1,5,6;stock<5 category|min(cap5,stock),clear validation|Maksimum 5 tiket ditegakkan React dan validasi API; seluruh kombinasi stok rendah belum dirinci|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|C08|A/G normal checkout|Synthetic buyer|Submit quantity2 once|One order,server total,code,correct stock|2 VIP Dewa berhasil Rp1.350.000; VIP 5 ke 3; Reguler tetap 109|PASS|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|C09|I double submission|Valid pending checkout|Double click/repeat same request|One order/deduction,same receipt|Not executed|NOT VERIFIED|Pending|
|C10|I lost response|DevTools network control|Drop response then retry same action|Same key/body,one order|Not executed|NOT VERIFIED|Pending|
|C11|I reload recovery|Pending key saved|Reload,restore same form data|Key reused,recover outcome|Not executed|NOT VERIFIED|Pending|
|C12|I conflict/new purchase|Existing successful action|Change payload same key;explicit new purchase|409 conflict vs intentional new order|Negative scenario Postman menghasilkan 409 sesuai harapan; intentional new purchase belum dikonfirmasi|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|C13|A fresh catalogue|Successful booking|Back catalogue/detail|Refetched stock,no double deduction|Stok sesudah transaksi dikonfirmasi VIP 3 dan Reguler 109; jalur back/refetch belum dirinci|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|C14|G tracking|Fixture code|React lookup/native lookup|Current minimal order status|Public order tracking bekerja; cakupan React dan native Blade secara terpisah belum dirinci|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|C15|G status sync|Admin fixture can mutate|Pay/cancel then customer refresh|Latest paid/cancelled status|Konfirmasi pembayaran admin mengubah status customer menjadi paid; refresh status cancellation belum dirinci|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|C16|G invalid/limit|Fixture code only|Empty/short/unknown lookup,429 then wait|Generic404 and recoverable429|Negative scenario Postman 404 sesuai harapan; empty/short/429/recovery belum dikonfirmasi|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|C17|Cross-app link|Demo URL env configured|Click header/footer login link|Blade8001 opens,not dev8000|Not executed|NOT VERIFIED|Pending|

## Blade/admin/J/report browser

| Test ID | Requirement | Preconditions | Test steps | Expected result | Actual result | Status | Evidence |
| --- | --- | --- | --- | --- | --- | --- | --- |
|B01|Guest Blade booking|Demo Blade,categories|Catalogue/detail/form/submit|No login;session-specific confirmation/code|Not executed|NOT VERIFIED|Kernel regression PASS separately|
|B02|Guest confirmation isolation|Two browser profiles|Book inone,open confirmation inother|No cross-session code/order leak|Not executed|NOT VERIFIED|Pending|
|B03|Native tracking|React stopped|POST code at Blade /cek-pesanan|Works without SPA|Not executed|NOT VERIFIED|Pending|
|B04|Admin access|Guest browser|Open /pesanan and /admin/activity-logs|Redirect login,no private data|Not executed browser|NOT VERIFIED|HTTP/kernel PASS separately|
|A01|Authentication|Fixture admin|Wrong/right login,logout,back|Generic error,session renewal,invalidation|Not executed|NOT VERIFIED|Pending|
|A02|Navigation|Logged-in fixture|Every sidebar/link/collapse/return customer|Correct route/active/target|Not executed|NOT VERIFIED|Pending|
|A03|CRUD|Unused fixture promoter/concert|Create/edit/delete,invalid fields|Saved valid,errors retained,related delete rejected|Create/update/delete konser dikonfirmasi melalui event J; semua validasi/promoter CRUD belum dikonfirmasi|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|A04|Category forms|Two categories|Create/update invalid form/reopen/delete|Correct stock/price,old input right form only|Not executed|NOT VERIFIED|Pending|
|A05|Historical deletion|Category/concert with order|Try deletes|Blocked,history/stocks intact|Not executed|NOT VERIFIED|Pending|
|A06|Payment|Pending order1|Pay,repeat,try cancel paid|One paid transition;invalid blocked|Pembayaran admin berhasil dan status customer paid; repeat payment/cancel paid belum dikonfirmasi|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|A07|Cancellation|Pending order2|Cancel twice|One restore,correct totals|Cancellation mengembalikan stok kategori terpilih; repeat cancel belum dikonfirmasi|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|A08|Report filters|All3 statuses|Unfiltered/status/date/combined/empty/invalid|Cards/list scope match;paid historical revenue|Paid PDF berhasil dengan revenue Rp8.400.000; matrix filter/empty/invalid belum dikonfirmasi|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|A09|Historical price|Paid fixture then price edit|Compare report/PDF before/after|Order unit/total unchanged|Not executed browser|NOT VERIFIED|Automated snapshot tests PASS separately|
|A10|Password/sessions|Two browser sessions+fixture token|Change password/wrong current/short/mismatch|Validation;current session valid;other session/token revoked|Not executed|NOT VERIFIED|Pending database-session browser check|
|J01|All mandatory events|Admin fixture|Create/update/delete unused concert;pay/cancel pending orders|5event types,correct actor/time/subject/description|Kelima event wajib diverifikasi melalui mutasi Blade dan REST API; record berisi admin/timestamp/subject/description|PASS|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|J02|Supplementary6|Unused category/promoter|Create/update/delete both|6 events,private contact not copied|Not executed browser|NOT VERIFIED|Pending|
|J03|No misleading events|Existing action/error cases|No-op save,invalid create,delete blocked,repeat transitions|No extra success logs|Not executed browser|NOT VERIFIED|Automated rollback/noop tests PASS|
|J04|History ordering/filters|Several dates/types|Dari/sampai/action/search/reset/same timestamp|Inclusive boundaries,newest/id tie correct|Filter activity admin diinspeksi visual 440 x 956; perilaku filter/order/batas tanggal masih perlu konfirmasi|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|J05|History pagination|>20 fixture activities|Apply filter,next/prev|20/page,query preserved,count correct|Not executed browser|NOT VERIFIED|Automated23-row pagination PASS|
|J06|History privacy/read-only|Fixture logs|Inspect UI/API/routes,script-like fixture name|Escaped text,no edit/delete/clear/public API|Not executed browser|NOT VERIFIED|Route/model tests PASS separately|
|J07|History survival|Fixture subject/admin|Delete subject/rename or remove fixture actor|Readable historical snapshot,user_id nullable|Not executed browser|NOT VERIFIED|Automated survival tests PASS|
|J08|History empty/error|No matching filter/invalid dates|Search no match,reversed dates|Clear empty/errors,no500|Not executed browser|NOT VERIFIED|Pending|

## Postman/PDF/visual/release manual

| Test ID | Requirement | Preconditions | Test steps | Expected result | Actual result | Status | Evidence |
| --- | --- | --- | --- | --- | --- | --- | --- |
|P01|Collection run|Disposable env8001,fixture password/promoter ID|Import and run33 requests in order|Assertions for contracts/transitions/replay|Negative 401/403/404/409/422 sesuai harapan; request 18/19/20 lulus setelah variable environment dilengkapi; belum review independen seluruh 33 assertions|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|P02|Auth rejection|Optional local read-only token|Run29,invalid bearer/guest/logout reuse|403/401;blank readonly explicitly skip|Request 29 lulus: read-only token valid mendapat 403 Forbidden; negative 401/403 terkonfirmasi; logout reuse belum dirinci|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|P03|API→J|Five mandatory API mutations|Open Blade history after API run|Correct5 mandatory events,actor,not public API|Kelima event wajib dari mutasi REST API diverifikasi pada history Blade beserta actor dan detail|PASS|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|PDF01|PDF visual|Synthetic90-row fixture exported|Open4 pages,zoom/print-preview|Readable,repeated headers,margins,no clipping|Generation4 pages only;no renderer|NOT VERIFIED|Local temporary fixture PDF|
|PDF02|Filter/revenue visual|Filtered paid report|Compare UI/export filters,total,category,date|Same scope/paid historical amounts|Paid report PDF berhasil diekspor; revenue Rp8.400.000 benar; seluruh kombinasi filter/date/category belum dirinci|PARTIAL|Laporan manual pengguna, Phase 5; tidak dieksekusi ulang agen|
|V440|Responsive 440 x 956|Demo mobile viewport|Inspeksi homepage React dan filter activity admin|Layout dapat diinspeksi pada viewport ini|Kedua area diinspeksi visual; bukan seluruh halaman/interaksi|PARTIAL|Laporan manual pengguna, Phase 5|
|V360|Responsive360|Demo browser devtools|Home/detail/checkout/tracking/admin/history360px|Bottom nav/sidebar/filters/table/no body overflow|Not viewed|NOT VERIFIED|Pending screenshot|
|V390|Responsive390|Same|Repeat390px|Same,clear errors and controls|Not viewed|NOT VERIFIED|Pending screenshot|
|V768|Responsive768|Same|Repeat768px|Tablet breakpoint/filter/sidebar usable|Not viewed|NOT VERIFIED|Pending screenshot|
|V1280|Desktop1280|Same|Repeat1280px|Nav/grid/tables/content widths correct|Not viewed|NOT VERIFIED|Pending screenshot|
|V1920|Desktop1920|Same|Repeat1920px|Readable width/poster sizing|Not viewed|NOT VERIFIED|Pending screenshot|
|VKEY|Accessibility|Browser keyboard|Tab/ShiftTab/Enter on forms/nav/sidebar/history|Visible focus,labels/order,readable status/contrast|Not executed|NOT VERIFIED|Pending|
|VNET|External assets|Internet/offline control|Load CDN/photo assets then offline|Availability/fallback acceptable for demo|Not inspected browser|NOT VERIFIED|No new artwork replaced|
|REL01|Members|User confirmation|Check README names/NPM/assignments|Dylan A/I,Michael G/J marked provisional|User supplied during phase4|PASS|Chat steering;not Git authorship|
|REL02|Git collaboration|Original clone/access required|Inspect branches/commits/PRs,compare/review|Preserve genuine history,no blind overwrite|Guide prepared,not executed|NOT VERIFIED|GITHUB_INTEGRATION_GUIDE.md|
|REL03|Publication hygiene|Original clone diff|Review .env/logs/backups/dumps/exports/tracked secrets|No secrets/deps/generated assets published|Local inventory/ignore review done;publishing not done|PARTIAL|Phase4 report;no deletion|
|REL04|Hosting|Outside current scope|Do not deploy|No false hosting claim|Not deployed|NOT APPLICABLE|Pending future authorized scope|

## Rubric traceability - tanpa prediksi nilai

Bobot hanya untuk menelusuri penilaian,**bukan nilai prediksi**.

| Komponen | Bobot | Implementation / automated | Actual manual | Outstanding | Demonstration readiness |
| --- | --- | --- | --- | --- | --- |
|Basic functionality|15|CRUD/order/report services,regression PASS|Booking/payment/cancel dan paid PDF dikonfirmasi|Remaining C/B/A steps|PARTIAL|
|Authentication|10|Login/hash/session/CSRF/scopes/revoke PASS|Two-browser NOT VERIFIED|A01/A10/P02|PARTIAL|
|API dan React|10|API/resource contracts,Node/build/proxy PASS|Cap5,booking,tracking,negative statuses dan request18/19/20/29 dikonfirmasi|Review semua33 assertions;remaining C/P flows|PARTIAL|
|Development features|40|A/I/G/J and8 races PASS|Core A/I/G dan5 mandatory J events dikonfirmasi|Retry/recovery,filter/pagination dan remaining rows|PARTIAL:implementation complete|
|UI|10|Midnight Violet source preserved,Blade/build PASS|Homepage React/filter activity diinspeksi440 x956|Full responsive/keyboard dan multi-page PDF|PARTIAL|
|Git/collaboration|10|User facts documented,guide ready,ZIP lacks.git|Remote history review NOT VERIFIED|Original clone/PR/group review|PARTIAL:preparation only|
|Hosting|5|Not configured,explicitly outside phase|Not performed|Future authorized deployment|NOT APPLICABLE in this phase;assessment criterion still pending|

## Cara mengisi bukti

Catat tanggal,engine/browser/version,viewport,fixture-only reference dan actual assertion/screenshot. Ubah status hanya setelah dijalankan;FAIL harus tetap terlihat sampai fix dan rerun. Jangan screenshot secret input atau menyebut real customer codes. Simpan evidence privat terpisah dari repo;publikasi hanya bukti tersanitasi. Build tidak mengubah status browser dan static collection validator tidak mengubah status Postman execution.

## Penutupan teknis dan outstanding Phase 5

- Database target isolated dikonfirmasi sebelum token revoke; 3 API tokens milik fixture admin dicabut, tersisa 0. Tidak mencabut sesi browser atau mengklaim uji reuse token lama dilakukan.
- Seluruh hash tabel database development dan hash `.env` cocok sebelum/sesudah penutupan. Count core tetap users1/promotors3/konsers5/ticket_types10/pesanans7/activity_logs0/migrations14; development API tokens0. Semua 163 file source/test/manifests yang dibandingkan cocok dengan copy persiapan demo. Hanya tiga dokumen penutupan ini diubah; tidak ada `.git` pada workspace ini.
- Runtime aplikasi/PHP demo UTC; Blade memformat timestamp tanpa konversi Asia/Jakarta. Satu sampel 14 Desember 2026 23:48:10 UTC adalah 15 Desember 2026 06:48:10 Asia/Jakarta (+07:00). Database session/global memakai SYSTEM, system Asia/Bangkok. Ini menjelaskan selisih tampilan 7 jam, bukan bukti korupsi data. Perilaku filter tanggal di sekitar pergantian hari lokal perlu konfirmasi; konfigurasi tidak diubah.
- Outstanding: review independen seluruh33 Postman assertions; responsive lengkap; perilaku filter activity (termasuk tanggal lokal); visual PDF multi-page. Skenario lain yang tetap NOT VERIFIED/PARTIAL di atas tidak dianggap lulus.
- Sebelum GitHub integration: gunakan clone asli dan review upstream/history/conflict/migrations serta hygiene secret sesuai GITHUB_INTEGRATION_GUIDE.md. Composer advisory belum terverifikasi (hasil fase sebelumnya). Tidak ada commit/push/merge/deploy/reset database pada penutupan ini.
