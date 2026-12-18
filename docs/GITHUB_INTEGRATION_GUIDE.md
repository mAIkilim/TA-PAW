# TiketWar - Integrasi ke Repository Asli

> **Arsip persiapan integrasi.** Pernyataan tentang workspace ZIP tanpa `.git`,
> remote yang belum diperiksa, dan belum adanya commit/push berlaku saat dokumen
> ini dibuat. Workspace saat ini sudah berupa repository Git. Gunakan
> [README](../README.md) untuk instalasi dan status terkini serta
> [laporan Tahap 4](FINAL_RELEASE_STAGE4.md) untuk hasil pengujian release.
> Angka pengujian dan versi pada panduan historis ini tidak menggantikan laporan tersebut.

Repository yang diberikan pengguna:https://github.com/DylanAwikAwoka/TA_PAW_Kelompok1.
Workspace saat ini ZIP tanpa .git. **Tidak membuat repository pengganti,tidak commit/push/merge/force-push.** Panduan ini untuk pekerjaan review berikutnya;remote branches/commits/PR aktual belum diperiksa dan tidak direka. J sudah selesai,bukan deferred.

## Backup dan clone terpisah

1. Tutup transaksi aktif;backup database/config privat ke lokasi aman,terpisah dari source publik. Jangan membuat dump di repo. Backup source completed secara read-only,tanpa credential/vendor/node_modules/log/cache. Verifikasi hasil/hash laporan sebelum integrasi;backup bukan alasan menimpa source concurrent.
2. Buka terminal di parent folder **lain**,pilih destination yang belum ada:

```text
git clone https://github.com/DylanAwikAwoka/TA_PAW_Kelompok1.git TiketWar-original-review
cd TiketWar-original-review
git status --short
git remote -v
git branch -a
git log --all --oneline --decorate --graph -30
```

Jika akses private/auth/network gagal,berhenti dan minta akses repository asli. Jangan git init workspace ZIP. Inspect owner/repo sebelum memasukkan credential;gunakan credential manager,tidak token dalam URL.

## Review keadaan asli sebelum menyalin

```text
git fetch --all --prune
git status --short
git branch -r
git log --all --format=fuller -15
```

Fetch hanya memperbarui refs remote,bukan merge source. Periksa PR terbuka/merged melalui halaman GitHub repository atau `gh pr list --state all` jika gh sudah terautentikasi. Catat default branch aktual,review requirements,anggota yang sedang bekerja dan migration terbaru. Jangan berasumsi branch bernama main atau semua PR sudah masuk. Perintah ini **belum dijalankan oleh fase4**,tidak ada klaim remote state terkini.

## Bandingkan dan buat cabang review

Di clone bersih,pilih base yang disepakati kelompok lalu buat branch review lokal,misalnya `git switch -c review/tiketwar-finalization`. Jangan copy .git dari lokasi lain. Pakai editor Compare Folders atau diff selektif app/config/routes/tests/resources/react/src/database migrations/docs/manifests. Pisahkan catatan:

| Scope | File yang diperiksa | Keterkaitan |
| --- | --- | --- |
|A/I|TicketType,TicketInventoryService,PesananService,booking helper/category UI,migrations phase2|Locks/idempotency/shared stock;tidak cherry-pick parsial yang merusak invariant|
|G|PublicOrderController/resources/confirmation/tracking/routes|Minimal resources/guest/session lookup|
|J|ActivityLog/ActivityLogService/AdminCatalogService/controllers/new migration/history view/tests|Atomik dengan domain service;bergantung A/I|
|Security/integration|Auth rules/abilities,middleware,report service,CORS/URL config|Jangan overwrite scope/session fixes|
|Release docs|README,docs,Postman,validator,.gitignore|Member assignments sementara dari pengguna;tidak menggantikan Git provenance|

Jangan menyalin seluruh ZIP di atas clone secara blind,apalagi dengan mirror/delete. Source completed dan upstream mungkin sama-sama berubah. Gunakan daftar file laporan phase2/3/3.5/4 sebagai inventory,**bukan bukti setiap file berasal dari satu anggota**. Fitur-fitur saling bergantung;branch terpisah boleh berdasarkan cohesive changes yang benar-benar ditinjau,bukan memalsukan urutan pengerjaan masa lalu.

Untuk file yang sudah ada di upstream,baca kedua versi,port perubahan yang perlu dan pertahankan perubahan anggota lain. Jika ragu,catat conflict dan minta pemilik perubahan meninjau. Jangan `reset --hard`,`checkout -- .`,overwrite .env,force-push atau auto-resolve semua konflik memakai ours/theirs. Jangan menggunakan git author/commit-date flags untuk membuat kontribusi fiktif.

## Migration history

Bandingkan semua14 migrations dengan upstream dan daftar migration target. Jangan rename/rewrite applied migrations untuk menyesuaikan branch. Jika upstream sudah memiliki nomor/file berbeda,review isi dan dependency schema;buat additive reconciliation migration **hanya bila perlu dan sesudah review**,ujikan upgrade fixture dari schema upstream. Tidak menjalankan migrate:fresh terhadap development/server anggota.

Pertahankan DatabaseSafety dan runner,unique booking hash,response snapshot,FK category RESTRICT,history preflight serta activity table indexes. Jangan menambahkan dummy historical logs demi demo. Terapkan migration hanya setelah backup,target validation dan disposable upgrade test.

## Hygiene sebelum publikasi

Di clone,periksa perubahan tanpa staging massal:

```text
git status --short --untracked-files=all
git diff --stat
git diff --check
git diff --name-status
git ls-files
```

Review isi `git diff` secara privat karena perubahan accidental bisa berisi secrets. `git check-ignore -v <path>` menjelaskan ignore rule. Ignore tidak menghapus secret yang sudah tracked;periksa `git ls-files` dan histori upstream sebelum publikasi,jangan menganggap .gitignore menyelesaikan kebocoran historis. Tangani credential yang ternyata pernah terbit dengan pemilik repo dan rotasi terkontrol,bukan menyembunyikan melalui rewrite history sepihak.

Exclude .env/local env,exports Postman Current Values,auth.json,DB dumps/SQLite,backup .bak/.enc,logs/HAR,temp PDFs/screenshots ber-PII,vendor,node_modules,react/dist,public/build,caches dan editor folders. Safe .env.example dan react/.env.example tetap disertakan;composer.lock dan react/package-lock.json dipertahankan. Root npm lock belum ada dan root pipeline opsional;tidak membuat lock acak saat integrasi.

File yang perlu review khusus:`react/package-lock.json.bak` (backup dipertahankan lokal,telah di-ignore),storage/logs/laravel.log (bisa memuat data/request),`.env` (secret),laporan historis/dokumentasi anggota (academic personal data,review consent),foto/CDN eksternal (availability/attribution review). Tidak menghapusnya otomatis dari completed workspace.

## Gate sebelum PR/release

Jalankan seluruh README tests termasuk139 MariaDB/8 worker races,build/Blade,HTTP smoke,static Postman validator;verifikasi row hashes pada DB penting tetap sama. Jalankan browser/PDF/Postman manual di disposable copy dan simpan bukti yang disanitasi. Review grouped diff dengan anggota;dokumentasikan actual test commands dan blockers pada calon PR.

Dokumen ini berhenti pada **persiapan review**. Tidak ada commit,push,merge,PR publikasi atau deployment otomatis. Memberi attribution hanya untuk perubahan yang benar-benar dapat dibuktikan/dikonfirmasi. Hosting tetap di luar scope fase4.
