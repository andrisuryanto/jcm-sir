# Rencana Implementasi — Sistem Persetujuan Memo (Phase 4)

**Status:** Draft rencana eksekusi — dibuat 2026-11-24; diperbarui 2026-12-09 (PK-08 selesai: QR PNG terpasang dan teruji).  
**Acuan utama:** `docs/PHASE-4/consup-phase4-approval.md`  
**Prasyarat:** Phase 1 SIR, Phase 2 Memo, Phase 3 onboarding/personel, dan master pekerjaan selesai.  
**Di luar cakupan:** aturan kelompok & hak kelola (`consup-access-and-ownership-rules.md` ditunda), persetujuan bertingkat, notifikasi push, tanda tangan digital, dokumen selain memo, integrasi HRIS penuh.

> Dokumen ini adalah rencana teknis eksekusi. Keputusan produk sudah dikunci di dokumen acuan; detail yang masih berdampak ke dependency atau data lama ditandai eksplisit.

---

## Riwayat Perubahan

| Tanggal | Butir | Perubahan | Alasan |
|---|---|---|---|
| 2026-12-08 | PK-08 | QR verifikasi pada PDF final ditegaskan sebagai **gambar PNG yang dapat dipindai** (data URI) memakai `endroid/qr-code` `^6.0` (PHP 8.3 memilih 6.0.9). URL teks tetap dicetak sebagai fallback. QR hanya dibuat untuk memo `approved` final. Tanda tangan basah penerbit bukan bukti persetujuan dan tidak disimpan sistem. | Keputusan pemilik produk 2026-12-08; BA-17 menuntut QR, implementasi lama baru mencetak URL teks. |
| 2026-12-09 | PK-08 | Implementasi: `endroid/qr-code` 6.0.9 terpasang; `GenerateMemoPdfAction` membuat QR PNG data URI; `memo-report.blade.php` menampilkan QR + URL fallback; `MemoPdfTest` diperluas dan memverifikasi signature biner PNG. Seluruh test suite (220 test) lulus. | Menjalankan keputusan 2026-12-08. |

> **Catatan:** Bagian 1 adalah snapshot kondisi saat draft 2026-11-24. Sebagian butir sudah berubah atau terimplementasi; jangan pakai sebagai status terkini. Status PK-08 terkini ada di Riwayat Perubahan dan Tahap F.

---

## 1. Baseline Saat Ini

### Sudah ada
| Area | Bukti | Catatan |
|---|---|---|
| Lifecycle memo Phase 2 | `app/Actions/CreateMemoAction.php`, `app/Services/MemoService.php` | Memo langsung di-`issue()`: nomor, `issued_at`, dan status `Open` ketika disimpan. |
| Kolom `document_number` nullable | `database/migrations/2026_11_23_172052_create_memos_table.php:16` | Sudah menyiapkan Phase 4, tetapi `issued_at` masih wajib dan `status` belum nullable. |
| Pemisahan nomor SIR/memo | `app/Services/DocumentNumberService.php` | `MemoService::issue()` sudah menjadi satu titik penerbitan; tidak perlu mengubah service penomoran. |
| Status Open/Closed | `app/Enums/MemoStatus.php`, `MemoService::recordStatus()` | Status operasional sudah terpisah dari konsep approval yang akan ditambahkan. |
| Peran proyek | `app/Enums/ProjectRole.php:7` | Baru `project_admin`, `coordinator`, `inspector`, `viewer`. Belum ada `project_head`. |
| Level jabatan | `app/Models/User.php`, `resources/js/config/job-titles.ts:29` | Level 3 tersedia, tetapi belum ada `leadership_role`; frontend masih memetakan level 3 ke `coordinator`. |
| Halaman Pengaturan proyek | `app/Http/Controllers/Setup/ProjectSetupController.php:30`, `resources/js/pages/setup/settings.tsx:14` | Tab saat ini: Master Pekerjaan, Personel, Kategori & Aspek, Format Nomor. |
| Otorisasi memo | `app/Policies/MemoPolicy.php` | `create`/`manage` memakai `canCreateInspection()`; belum ada `submit`, `approve`, `reject`. |
| Navigasi | `resources/js/config/navigation.ts:89`, `app/Http/Middleware/HandleInertiaRequests.php:22` | Belum ada menu “Persetujuan” atau `pending_approvals_count`. |
| PDF | `barryvdh/laravel-dompdf v3.1.2` | Library PDF sudah terpasang; belum ada service/template memo PDF. |
| QR | Tidak ditemukan di `composer.json` / `package.json` | **Perlu persetujuan dependency baru** sebelum implementasi QR. |

### Belum ada
- Tabel `approval_settings`, `approvals`, dan kolom `verification_token`.
- Kolom `memos.approval_status`; `issued_at` nullable; `status` nullable untuk draft.
- Peran `project_head` dan kolom `users.leadership_role`.
- Alur `Draft → Pending → Approved/Rejected → terbit`.
- Update memo untuk revisi draft/rejected.
- Kotak masuk approver, halaman keputusan, dan halaman verifikasi QR.
- Label PDF draft/menunggu + blok persetujuan + QR.
- Filter daftar/dashboard hanya memo terbit dan badge jumlah menunggu.

---

## 2. Keputusan Final yang Dipakai

| ID | Keputusan | Sumber |
|---|---|---|
| PK-01 | Alur memo: `Draft → Pending → Approved → terbit`; `Rejected` bisa direvisi dan diajukan ulang | BA-04/BA-05 |
| PK-02 | Default approval per proyek **wajib**; proyek lama tanpa approver boleh tetap `not_required` setelah backfill | BA-03 |
| PK-03 | Approver = anggota proyek `project_head`, level jabatan 3, `leadership_role` `project_head`/`project_deputy` | BA-01/BA-14/BA-15 |
| PK-04 | Deputy ditunjuk manual sebagai `project_head`; tidak ada fallback otomatis | BA-15 |
| PK-05 | Nomor resmi dan `issued_at` dibuat saat approval, dalam transaksi yang sama | BA-05/BA-11 |
| PK-06 | Memo approved terkunci; koreksi lewat memo susulan | BA-09/BM-02 |
| PK-07 | Pembuat/pengubah tidak boleh menyetujui dokumennya sendiri | BA-07/AK-12 |
| PK-08 | Bukti PDF approved = blok teks approver + QR PNG yang dapat dipindai + URL verifikasi teks; bukan tanda tangan gambar | BA-17 |
| PK-09 | Memo belum terbit tidak menghalangi penutupan SIR | BA-16 |
| PK-10 | Pengaju memo: Inspector, Koordinator, Admin Proyek; Project head dan Viewer tidak mengajukan | BA-18 |
| PK-11 | Aturan kelompok/hak kelola tidak dikerjakan di Phase 4 | Keputusan sesi |

---

## 3. Strategi Implementasi

### Prinsip
- **Thin controller, validation in FormRequest, logic in Action/Service, authorization in Policy/Gate.**
- **Pusatkan penerbitan di `MemoService::issue()`**; jangan menyebar pemanggilan `DocumentNumberService`.
- Pisahkan dua dimensi status: `approval_status` (draft/pending/approved/rejected/not_required) dan `status` (open/closed, hanya untuk memo terbit).
- Semua transisi approval berada dalam transaksi DB + `lockForUpdate()` pada memo.
- UI Bahasa Indonesia, mobile-first, target sentuh ≥44 px.
- Jangan merombak daftar/dashboard Phase 2 lebih dari perlu: cukup filter memo terbit dan tambah ringkasan pending.

### Urutan kerja
1. Migration + enum + model + backfill data existing.
2. Peran `project_head`, `leadership_role`, dan validasi approver.
3. Service/Action approval dan perubahan lifecycle `CreateMemoAction`.
4. Policy + FormRequest + Controller + routes.
5. Setup tab Persetujuan + checklist/aktivasi.
6. UI daftar/buat/detail/inbox/keputusan + navigasi badge.
7. PDF draft/final + QR + halaman verifikasi.
8. Filter dashboard + test + Pint/Ziggy/TS/build.

### Dependency gate
- Disetujui: `endroid/qr-code` `^6.0`; PHP 8.3 memilih 6.0.9. Output QR berupa PNG data URI untuk DOMPDF.
- URL teks verifikasi tetap dicetak sebagai fallback.
- `PngWriter` membutuhkan ekstensi GD. Pastikan `ext-gd` aktif di server produksi.
- Jika dependency atau QR belum terpasang, tahap PDF final belum selesai.

---

## 4. Rencana Perubahan Teknis

## Tahap A — Skema, Enum, dan Backfill

### A1. Migration baru
| File tujuan | Isi | Catatan |
|---|---|---|
| `database/migrations/2026_11_24_120000_create_approval_settings_table.php` | `id`, `project_id`, `document_type`, `is_required`, `approver_role`, timestamps | Unik `(project_id, document_type)`. Baris dibuat saat proyek dibuat/backfill. |
| `database/migrations/2026_11_24_120001_create_approvals_table.php` | `id`, `project_id`, `approvable_type`, `approvable_id`, `round`, `status`, `submitted_by`, `submitted_at`, `decided_by`, `decided_at`, `decision_note`, `verification_token`, snapshot approver, timestamps | Unik `(approvable_type, approvable_id, round)`; unik `verification_token` saat tidak null; indeks `(project_id, status)`. |
| `database/migrations/2026_11_24_120002_add_phase4_approval_to_memos_table.php` | Tambah `approval_status` varchar(20) default `draft`; ubah `issued_at` nullable; ubah `status` nullable | `document_number` sudah nullable. `down()` wajib mengembalikan struktur lama. |
| `database/migrations/2026_11_24_120003_add_leadership_role_to_users_table.php` | Tambah `users.leadership_role` varchar(30) nullable | Nilai: `project_head`, `project_deputy`. Tanpa HRIS integration, diisi lewat admin/seed. |

### A2. Backfill data
| Data | Aksi |
|---|---|
| Memo existing dengan `document_number !== null` | `approval_status = not_required`; `issued_at` dan `status` dipertahankan; tanpa baris `approvals`, tanpa QR. |
| Memo existing tanpa nomor | `approval_status = draft`; `status = null`; `issued_at = null`. |
| Proyek existing | Buat `approval_settings`. `is_required = true` hanya bila sudah ada anggota `project_head` eligible; jika tidak, `false` agar memo lama tidak macet. |
| Proyek baru | Default `is_required = true` sesuai BA-03. |
| `project_user.role` | Tidak ada perubahan schema; nilai baru `project_head` ditulis lewat action setup. |

### A3. Enum & model
| File | Aksi |
|---|---|
| `app/Enums/ApprovalStatus.php` | Baru: `Draft`, `Pending`, `Approved`, `Rejected`, `NotRequired`; `label()`. |
| `app/Enums/ApprovalDecision.php` | Baru: `Pending`, `Approved`, `Rejected`, `Cancelled`; `label()`. |
| `app/Enums/LeadershipRole.php` | Baru: `ProjectHead`, `ProjectDeputy`; `label()`, `values()`. |
| `app/Enums/ProjectRole.php` | Tambah `ProjectHead = 'project_head'`; `label()`; helper `isProjectHead()`, `canApproveMemo()`. `canCreateInspection()` tetap tidak memasukkan `ProjectHead` (AK-03). |
| `app/Models/ApprovalSetting.php` | Baru; relasi `project()`. |
| `app/Models/Approval.php` | Baru; `approvable()` morphTo, `project()`, `submitter()`, `decider()`; casts enum/datetime. |
| `app/Models/User.php` | Tambah `leadership_role` ke fillable/casts; helper `isEligibleMemoApprover(Project $project)`. |
| `app/Models/Memo.php` | Cast `approval_status`; relasi `approvals()` morphMany; helper `isPublished()` delegasi ke service. |
| `app/Models/Project.php` | Tambah `approvalSettings()` dan `approvals()`. |
| `app/Models/ProjectUser.php` | Pastikan pivot role mendukung `project_head`. |

---

## Tahap B — Otorisasi, Validasi, dan Logika Bisnis

### B1. Policy & Gate
| File | Aksi |
|---|---|
| `app/Policies/MemoPolicy.php` | Tambah `submit`, `cancelSubmission`, `approve`, `reject`, `update` (draft/rejected saja). `approve`/`reject` hanya `project_head` eligible dan bukan submitter/creator/pengubah terakhir. |
| `app/Providers/AppServiceProvider.php` | Pastikan policy terdaftar; `Approval` tidak perlu policy terpisah bila semua akses lewat memo. |
| `app/Actions/ChangeProjectMemberRoleAction.php` | Tolak demosi `project_head` terakhir saat approval wajib. |
| `app/Actions/RemoveProjectMemberAction.php` | Tolak hapus `project_head` terakhir saat approval wajib. |
| `app/Actions/AddProjectMemberAction.php` | Validasi `ProjectHead` hanya untuk level 3 + `leadership_role` yang diizinkan. |

### B2. FormRequest
| File | Aksi |
|---|---|
| `StoreMemoRequest.php` | Tetap validasi data SIR; `issued_at` tidak lagi dipakai untuk memo draft. |
| `UpdateMemoRequest.php` | Baru; hanya untuk draft/rejected; validasi milik proyek aktif. |
| `SubmitMemoRequest.php` | Baru; opsional catatan pengajuan; cek approval settings dan kelengkapan data. |
| `RejectMemoRequest.php` | Baru; `decision_note` wajib. |
| `UpdateApprovalSettingRequest.php` | Baru; `is_required`, `approver_role`; validasi minimal satu `project_head` bila diaktifkan. |

### B3. Action & Service
| File | Aksi |
|---|---|
| `app/Actions/CreateMemoAction.php` | Jangan langsung `issue()` saat approval wajib. Simpan draft: `approval_status=draft`, `document_number=null`, `issued_at=null`, `status=null`. Jika tidak wajib, tetap `issue()` + `not_required`. |
| `app/Actions/UpdateMemoAction.php` | Baru; update field draft/rejected; catat revisi bila tersedia `activity_logs` kelak. |
| `app/Services/ApprovalService.php` | Baru: `submit()`, `cancel()`, `approve()`, `reject()`, `canApprove()`, `pendingCount()`, `latestRound()`. Semua transisi dalam transaksi + lock. |
| `app/Services/MemoService.php` | `issue()` tetap menjadi satu-satunya penerbit nomor; `isPublished()` tetap berbasis `document_number`; ubah `allMemosClosed()` agar hanya menghitung memo terbit dengan status `Open`/`Closed` (BA-16). |
| `app/Services/ProjectSetupService.php` | Tambah `approvalReady()`, `eligibleApprovers()`, dan checklist `project_head` bila approval wajib. |
| `app/Services/MemoPdfService.php` | Baru; render draft/preview/final memakai DOMPDF, menyisipkan blok approval + QR saat approved. |

### B4. Aturan transisi penting
| Transisi | Aturan |
|---|---|
| `draft → pending` | Pengaju berhak (BA-18), SIR masih Open, approval wajib, belum ada pending, round bertambah. |
| `pending → draft` | Hanya submitter yang membatalkan. |
| `pending → rejected` | Approver berhak, catatan wajib, nomor belum terbit. |
| `rejected → pending` | Setelah revisi, round berikutnya. |
| `pending → approved` | Approver berhak, bukan pembuat/pengubah; nomor + `issued_at` + `status=Open` dibuat sekarang. |
| `not_required` | Langsung terbit saat create; tanpa baris approval dan tanpa QR persetujuan. |
| Approved | Isi memo tidak bisa diubah; koreksi lewat memo susulan. |

---

## Tahap C — Routes & Controller

| Route | Method | Aksi | Catatan |
|---|---|---|---|
| `/memos/{memo}` | `PUT` | `memos.update` | Revisi draft/rejected. |
| `/memos/{memo}/submit` | `POST` | `memos.submit` | Ajukan ke project_head. |
| `/memos/{memo}/cancel-submission` | `POST` | `memos.submission.cancel` | Kembali ke draft. |
| `/memos/{memo}/approve` | `POST` | `memos.approve` | Setujui + terbitkan. |
| `/memos/{memo}/reject` | `POST` | `memos.reject` | Tolak dengan catatan. |
| `/memos/{memo}/pdf` | `GET` | `memos.pdf` | `mode=draft|final`; final hanya untuk memo terbit. |
| `/approvals` | `GET` | `approvals.index` | Kotak masuk project_head, urut terlama. |
| `/approvals/{approval}` | `GET` | `approvals.show` | Halaman keputusan + pratinjau PDF. |
| `/verifikasi/{token}` | `GET` | `verification.show` | Publik, di luar group auth. |
| `/setup/projects/{project}/approval` | `PUT` | `setup.approval.update` | Simpan toggle approval. |

**Konvensi:** gunakan nama route konsisten; jalankan `php artisan ziggy:generate` setelah perubahan route.

---

## Tahap D — Setup Project & Personel

| Area | Aksi |
|---|---|
| `ProjectSetupController` | Tambah `'approval' => 6` ke `SETTINGS_TABS`; `tabForStep(6) => 'approval'`; kirim `approval_settings` dan `eligible_approvers`; method `updateApproval()`. |
| `resources/js/pages/setup/settings.tsx` | Tambah tab “Persetujuan”. |
| `resources/js/pages/setup/steps/approval-step.tsx` | Baru; toggle wajib/tidak, daftar kandidat `project_head`, penjelasan BA-14/BA-15. |
| `resources/js/pages/setup/steps/types.ts` | `SettingsTab` + `approval`; `Props` + `approval_settings`, `eligible_approvers`; `roleOptions` + `project_head`. |
| `steps` constant | Biarkan wizard 1–4 apa adanya; tab approval memakai id 6 seperti master pekerjaan memakai id 5. |
| `resources/js/pages/admin/users/index.tsx` | Tambah input `leadership_role` untuk admin/seed personel level 3. |
| `resources/js/config/job-titles.ts` | Tambah opsi leadership `project_head`/`project_deputy` untuk level 3; jangan otomatis menjadikan semua level 3 `coordinator`. |
| `ProjectSetupService::checklist()` | Tambah item `memo_approver` bila `is_required=true`; detail jumlah `project_head` eligible. |

---

## Tahap E — Frontend Inertia/React

| File | Aksi |
|---|---|
| `resources/js/pages/memos/index.tsx` | Daftar default hanya memo terbit. Tambah filter/pemisah “Draft & Pengajuan” yang tidak dihitung sebagai memo terbit. |
| `resources/js/pages/memos/create.tsx` | Tombol “Simpan draft” dan “Ajukan persetujuan” bila wajib; mode edit untuk draft/rejected. |
| `resources/js/pages/memos/show.tsx` | Lencana approval status; catatan penolakan; riwayat approval; tombol Ajukan/Batalkan/Revisi; PDF label draft/final; kunci saat approved. |
| `resources/js/pages/approvals/index.tsx` | Baru; kotak masuk project_head, lama menunggu, jumlah pending. |
| `resources/js/pages/approvals/show.tsx` | Baru; pratinjau PDF, setujui/tolak, drawer catatan wajib, konfirmasi singkat. |
| `resources/js/pages/verification/show.tsx` | Baru; hasil verifikasi QR sesuai BA-17. |
| `resources/js/types/index.ts` | Tambah tipe `ApprovalStatus`, `ApprovalDecision`, `ApprovalSetting`, `ApprovalItem`, dan perluasan `MemoDetail`. |
| `resources/js/types/navigation.ts` | Tambah `project_head` ke `ProjectRole`/`UserRole`; dukungan badge pada `NavItem`. |
| `resources/js/config/navigation.ts` | Tambah menu “Persetujuan” untuk `project_head` di sidebar/drawer, bukan bottom nav agar tidak melebihi 5 slot. |
| `resources/js/app/layouts/main-menu.tsx` | Render badge `pending_approvals_count`. |
| `app/Http/Middleware/HandleInertiaRequests.php` | Share `pending_approvals_count` untuk project_head di proyek aktif. |

### UX approval
- Tombol **Setujui/Tolak** menempel di bawah pada layar approver.
- **Tolak** membuka drawer dengan catatan wajib; **Setujui** meminta konfirmasi singkat.
- Pratinjau PDF harus bisa dibaca di HP (per halaman, zoom).
- Tanpa push notification; mengandalkan badge navigasi + pemberitahuan manual.

---

## Tahap F — PDF, QR, dan Dashboard

| Area | Aksi |
|---|---|
| `resources/views/memo-report.blade.php` | Ada; kop dari `projects.settings.report_title/logo`, label status, tabel data SIR, isi memo, foto terpilih, blok approval + QR. |
| `app/Actions/GenerateMemoPdfAction.php` | Ada; render mode `draft`/`final`; QR hanya disisipkan pada final `approved`. |
| QR verifikasi | Token unik `approvals.verification_token`; render QR PNG data URI via `endroid/qr-code`; URL teks tetap dicetak sebagai fallback. |
| Halaman verifikasi | Tampilkan hanya nomor memo, proyek, status approved, nama/jabatan approver, tanggal; jangan tampilkan isi memo. |
| Dashboard/ringkasan | Hitung hanya memo `approved`/`not_required`; tambah ringkasan `pending_approvals_count` untuk project_head. |
| SIR detail | Daftar memo tetap menampilkan draft/pending dengan label jelas, tetapi tidak mengubah aturan tutup SIR (BA-16). |

> Catatan PK-08: QR adalah gambar PNG yang dapat dipindai. URL teks tetap dicetak sebagai fallback. Tanda tangan basah penerbit bukan bukti persetujuan dan tidak disimpan sistem; dokumen resmi adalah PDF sistem + QR. Pengaturan `APP_URL` produksi harus benar karena QR memakai URL absolut dari `route('verification.show', $token)`.

---

## 5. Rencana Test

Gunakan PHPUnit feature tests dengan MySQL:

```bash
DB_CONNECTION=mysql DB_DATABASE=jcm_consup_test php artisan test --compact
```

### Test baru minimal
| Test | Cakupan |
|---|---|
| `ApprovalWorkflowTest` | Draft → submit → approve; nomor dan `issued_at` muncul saat approve; status Open. |
| `ApprovalWorkflowTest` | Submit memakai round 1, reject, revisi, submit lagi menjadi round 2. |
| `ApprovalWorkflowTest` | Tolak tanpa catatan ditolak; setujui tanpa catatan boleh. |
| `ApprovalWorkflowTest` | Pembuat tidak dapat approve; project_head tidak dapat membuat SIR/memo. |
| `ApprovalWorkflowTest` | Level 4 atau level 3 tanpa `leadership_role` tidak dapat menjadi approver. |
| `ApprovalWorkflowTest` | Submit saat pending ditolak; edit saat pending ditolak; cancel oleh submitter mengembalikan draft. |
| `ApprovalWorkflowTest` | Memo approved terkunci; update ditolak. |
| `ApprovalWorkflowTest` | Draft/rejected tidak memakai nomor; rejected tidak membuat celah sequence. |
| `ApprovalWorkflowTest` | BA-16: SIR dapat ditutup walau masih ada memo draft/pending. |
| `ApprovalSettingsTest` | Default wajib untuk proyek baru; proyek lama tanpa approver backfill `not_required`. |
| `ApprovalSettingsTest` | Tidak bisa mengaktifkan approval tanpa `project_head` eligible; tidak bisa menghapus/demote project_head terakhir. |
| `MemoPdfVerificationTest` | PDF draft/pending berlabel; PDF approved memuat blok teks + QR PNG data URI + URL fallback; token unik; halaman verifikasi menampilkan data sesuai BA-17. |
| `MemoWorkflowTest` regresi | Alur Phase 2 `not_required` tetap bekerja. |
| `DocumentNumberingTest` regresi | Penomoran SIR dan memo terpisah tetap benar. |

---

## 6. Checklist Verifikasi

```bash
vendor/bin/pint --format agent
php artisan ziggy:generate
npx tsc --noEmit
npm run build
DB_CONNECTION=mysql DB_DATABASE=jcm_consup_test php artisan test --compact
php artisan migrate --force   # hanya setelah backup DB pengembangan
```

Smoke test manual:
- Project admin mengaktifkan tab Persetujuan dan memilih project_head.
- Inspector membuat memo: muncul draft, bukan nomor resmi.
- Inspector mengajukan; project_head melihat badge dan inbox.
- Project_head menolak dengan catatan; inspector revisi dan ajukan ulang.
- Project_head menyetujui; nomor muncul, memo terkunci, PDF final + QR tampil.
- QR dibuka tanpa login dan menampilkan data verifikasi yang benar.
- Viewer tidak melihat aksi kelola/approval.
- SIR dengan memo draft masih bisa ditutup selama memo terbit lain sudah Closed.

---

## 7. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Status `status` diubah nullable | Query lama bisa menganggap draft sebagai Open | Audit semua query `MemoStatus`, gunakan `approval_status` + `document_number` sebagai gerbang publish. |
| Backfill salah menganggap memo approved | QR/approver palsu | Backfill lama memakai `not_required`, bukan `approved`. |
| Approver tidak ada | Semua memo mandek di draft | Checklist setup + backfill proyek lama ke `not_required` + pesan jelas di UI. |
| Self-approval | Benturan kepentingan | Cek BA-07/AK-12 di Policy **dan** Service. |
| Race condition submit/approve | Dua approval aktif atau nomor ganda | `lockForUpdate()` + unique round + transaksi + `DocumentNumberService` tetap satu titik. |
| Dependency QR belum disetujui | PDF final tidak lengkap | Selesai: `endroid/qr-code` `^6.0` disetujui 2026-12-08; pastikan `ext-gd` aktif di server. |
| PDF kop belum sesuai lapangan | Revisi template | Pakai `projects.settings`; minta contoh dokumen final sebelum smoke test terakhir. |
| Aturan kelompok ikut terlibat | Scope membengkak | Tegaskan di luar cakupan; jika muncul kebutuhan hak kelola, catat untuk fase terpisah. |

---

## 8. Definisi Selesai Phase 4

Phase 4 dianggap selesai bila:
- Memo baru dibuat sebagai draft ketika approval wajib, dan langsung terbit bila tidak wajib.
- Nomor resmi, `issued_at`, dan status Open hanya muncul saat approved/diterbitkan.
- Alur tolak → revisi → ajukan ulang berfungsi dengan round yang benar.
- Pembuat/pengubah tidak dapat menyetujui; hanya `project_head` eligible yang dapat memutuskan.
- Memo approved terkunci dan koreksi lewat memo susulan.
- Kotak masuk approver, halaman keputusan, badge navigasi, dan riwayat approval berfungsi.
- PDF draft/pending/final benar; PDF approved memuat teks approver + QR PNG yang dapat dipindai + URL fallback; QR terverifikasi.
- Daftar/dashboard hanya menghitung memo terbit; memo draft/pending tidak menghalangi penutupan SIR.
- Test BA-03, BA-05, BA-07, BA-08, BA-09, BA-10, BA-13, BA-14, BA-15, BA-16, BA-17, BA-18 lulus.
- Pint, Ziggy, TypeScript, build, dan seluruh test suite bersih.
- Dokumen acuan Phase 4 tetap menjadi sumber kebenaran; penyimpangan implementasi dicatat di dokumen ini.
