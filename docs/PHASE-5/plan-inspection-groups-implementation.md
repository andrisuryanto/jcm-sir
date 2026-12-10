# Rencana Implementasi — Tim Inspeksi & Hak Kelola (Phase 5)

**Status:** Draft rencana eksekusi — dibuat 2026-11-24.  
**Acuan utama:** `docs/PHASE-4/consup-access-and-ownership-rules.md`  
**Prasyarat:** Phase 4 selesai seluruhnya, termasuk PDF final dan QR verifikasi.  
**Di luar cakupan:** tim bertingkat, akses kontraktor, kerahasiaan antar tim, notifikasi push, integrasi HRIS penuh, berbagi dokumen lintas tim secara khusus.

> Dokumen ini adalah rencana teknis. Keputusan produk tetap berada di `docs/PHASE-4/consup-access-and-ownership-rules.md`. Penomoran "Phase 5" mengikuti urutan dokumen; dapat disesuaikan saat dimulai.

---

## 1. Ringkasan

Fitur ini menjawab kebutuhan Admin Proyek untuk **membentuk tim personel per site/bidang** dan membatasi **hak kelola** SIR/memo berdasarkan tim tersebut.

Poin penting yang sering tertukar:

| Konsep | Fungsi | Status saat ini |
|---|---|---|
| `work_areas` | Master lokasi fisik pekerjaan yang dipilih saat membuat SIR | Sudah ada |
| `inspection_groups` | Tim keanggotaan/akses, mis. "Site A - Struktur" | Belum ada |
| `project_user.role` | Peran proyek: admin, head, coordinator, inspector, viewer | Sudah ada |

**Tim tidak menggantikan `work_areas`.** `work_areas` tetap dipakai sebagai lokasi pekerjaan pada SIR; tim dipakai untuk keanggotaan dan hak kelola.

Aturan inti:

- Semua anggota proyek boleh **melihat** seluruh SIR dan memo proyek.
- Yang boleh **mengelola** SIR/memo adalah pembuat atau anggota tim SIR tersebut; koordinator menjadi cadangan.
- CM/`project_head` hanya melihat dan menyetujui memo, bukan membuat/mengelola.
- Memo tidak punya kolom tim; tim diwarisi dari SIR asal.
- Setiap proyek otomatis memiliki tim default **"Umum"**.

---

## 2. Baseline Saat Ini

| Area | Bukti | Kondisi |
|---|---|---|
| Hak lihat SIR | `app/Policies/InspectionPolicy.php:16` | Cukup menjadi anggota proyek. |
| Hak buat SIR | `app/Policies/InspectionPolicy.php:22` | Hanya cek `canCreateInspection()`; belum cek tim. |
| Hak kelola memo | `app/Policies/MemoPolicy.php:177` | Masih berbasis peran proyek, bukan tim. |
| Hak ajukan memo | `app/Policies/MemoPolicy.php:118` | Masih berbasis peran proyek. |
| Daftar SIR | `app/Http/Controllers/InspectionController.php:31` | Belum ada filter tim. |
| Form SIR | `app/Http/Controllers/InspectionController.php:134` | Belum ada input tim. |
| Pengaturan proyek | `app/Http/Controllers/Setup/ProjectSetupController.php:33` | Tab: personnel, categories, format, work, approval. Belum ada `groups`. |
| Schema DB | Hasil inspeksi schema | Belum ada `inspection_groups`, `inspection_group_user`, `activity_logs`, `inspections.group_id`. |
| Master area | `app/Models/WorkArea.php:25` | Relasi hanya ke `project()` dan `inspections()`. Tidak ada relasi ke user. |

---

## 3. Keputusan Desain yang Dipakai

| ID | Keputusan | Sumber |
|---|---|---|
| G-01 | Tim adalah label per proyek; satu inspector boleh masuk banyak tim | AK-09, bagian 2 |
| G-02 | Tim "Umum" dibuat otomatis per proyek dan tidak bisa dihapus | AK-10 |
| G-03 | Anggota baru otomatis masuk "Umum" selama belum ada tim lain; setelah ada tim lain, penugasan manual | Bagian 2 |
| G-04 | Satu SIR memiliki satu tim; default dari tim pembuat | Bagian 2 |
| G-05 | Memo mewarisi tim dari SIR; tidak ada kolom `memos.group_id` | AK-05 |
| G-06 | Lihat seluruh dokumen proyek; kelola dibatasi pembuat/tim yang sama; koordinator cadangan | AK-01, AK-02 |
| G-07 | CM/`project_head` tidak membuat/mengelola SIR/memo; hanya menyetujui memo | AK-03 |
| G-08 | Admin Proyek hanya mengatur tim dan keanggotaannya; tidak membuat atau mengelola SIR/memo | Validasi pemilik produk 2026-11-24 |
| G-09 | Koordinator dapat memindahkan tim SIR; Admin Proyek tidak ikut memindahkan karena tidak mengelola dokumen | Validasi pemilik produk 2026-11-24, menggantikan AK-08 **[Asumsi]** |
| G-10 | Pembuka kembali SIR/memo hanya koordinator, dengan alasan wajib | AK-07 **[Rekomendasi]** |
| G-11 | Setiap perubahan isi dan pemindahan tim dicatat di `activity_logs` | AK-11, AK-14 |
| G-12 | Koordinator boleh membuat SIR/memo dan tetap menjadi cadangan pengelola lintas tim | Validasi pemilik produk 2026-11-24 |
| G-13 | CM tidak mendapat tombol "minta buka kembali" di Phase 5; koordinator dihubungi secara manual | Validasi pemilik produk 2026-11-24 |

### Hasil validasi pemilik produk

Tanggal 2026-11-24:

1. **Koordinator boleh membuat SIR/memo.** Perilaku Phase 3 dipertahankan untuk koordinator.
2. **Admin Proyek hanya konfigurasi.** Admin Proyek tidak boleh membuat SIR/memo, tidak mengelola SIR/memo orang lain, dan tidak memindahkan tim SIR.
3. **CM tidak perlu tombol "minta buka kembali".** CM menghubungi koordinator secara manual; fitur ini tidak masuk Phase 5.

Konsekuensi teknis:

- `ProjectRole::canCreateInspection()` saat ini masih memasukkan `ProjectAdmin`, `Coordinator`, dan `Inspector` (`app/Enums/ProjectRole.php:29`). Jangan pakai method itu langsung untuk hak buat dokumen setelah Phase 5.
- Tambah `ProjectRole::canCreateDocument()` yang hanya mengembalikan `true` untuk `Coordinator` dan `Inspector`.
- Pakai `canCreateDocument()` di `InspectionPolicy::create()`, `MemoPolicy::create()`, `MemoPolicy::canSubmit()`, `StoreWorkAreaRequest`, dan `StoreWorkPackageRequest`.
- Audit test/regresi Phase 3 yang masih mengasumsikan Admin Proyek bisa membuat SIR; sesuaikan menjadi koordinator atau inspector.

---

## 4. Perubahan Schema

### 4.1 Migration baru

| File | Isi |
|---|---|
| `database/migrations/2026_11_24_130000_create_inspection_groups_table.php` | `id`, `project_id` FK `cascadeOnDelete`, `name` varchar(100), `description` nullable, `is_default` bool default `false`, `is_active` bool default `true`, timestamps. Unik `(project_id, name)`. |
| `database/migrations/2026_11_24_130001_create_inspection_group_user_table.php` | `group_id` FK `cascadeOnDelete`, `user_id` FK `cascadeOnDelete`, timestamps. Primary key gabungan `(group_id, user_id)`, index `user_id`. |
| `database/migrations/2026_11_24_130002_create_activity_logs_table.php` | `id`, `project_id` FK, `subject_type` varchar(60), `subject_id` bigint, `actor_id` FK nullable `nullOnDelete`, `action` varchar(40), `changes` JSON nullable, timestamps. Indeks `(subject_type, subject_id)` dan `(project_id, created_at)`. |
| `database/migrations/2026_11_24_130003_add_group_fields_to_inspections_table.php` | Tambah `group_id` nullable FK ke `inspection_groups`, `updated_by` nullable FK ke `users`, indeks `(project_id, group_id)`. |
| `database/migrations/2026_11_24_130004_add_filled_by_to_memos_table.php` | Tambah `updated_by` nullable FK ke `users`. Tidak menambah `group_id`. |
| `database/migrations/2026_11_24_130005_backfill_inspection_groups.php` | Buat "Umum" per proyek, isi `inspection_group_user`, isi `inspections.group_id`, lalu ubah `group_id` menjadi `NOT NULL`. |

### 4.2 Backfill

| Data | Aksi |
|---|---|
| Semua proyek | Buat tim `Umum` dengan `is_default=true`. |
| Semua anggota proyek aktif | Masukkan ke tim `Umum` agar tidak ada yang terkunci. |
| Semua SIR existing | Set `group_id` ke `Umum` proyeknya. |
| SIR tanpa proyek aktif | Tidak ditemukan secara normal; tetap gagal migration bila ada agar tidak menyembunyikan data rusak. |
| `memos.extra_data['last_updated_by']` | Salin ke `memos.updated_by` bila ada. |
| `inspections.extra_data['last_updated_by']` | Salin ke `inspections.updated_by` bila ada. |

### 4.3 Constraint penting

- Nama tim unik per proyek, case-sensitive diserap dari input trim.
- Tim default "Umum" tidak bisa dihapus sama sekali, termasuk ketika menjadi satu-satunya tim, dan tidak bisa dinonaktifkan.
- Tim yang masih memiliki SIR tidak bisa dihapus; SIR harus dipindah dulu.
- User yang dimasukkan ke tim harus sudah menjadi anggota `project_user` proyek yang sama.
- `down()` migration menghapus kolom/table baru; untuk data, `down()` tidak mencoba menebak tim lama selain menghapus relasinya.

---

## 5. Model dan Relasi

| File | Aksi |
|---|---|
| `app/Models/InspectionGroup.php` | Baru; fillable `project_id`, `name`, `description`, `is_default`, `is_active`; casts boolean; relasi `project()`, `users()` belongsToMany, `inspections()`. |
| `app/Models/User.php` | Tambah `inspectionGroups()` belongsToMany melalui `inspection_group_user`. |
| `app/Models/Project.php` | Tambah `inspectionGroups()`; di `booted()::created()` buat tim "Umum" otomatis. |
| `app/Models/Inspection.php` | Tambah `group()`, `updatedBy()`; `group_id` dan `updated_by` masuk fillable/casts bila perlu. |
| `app/Models/Memo.php` | Tambah `updatedBy()`; helper `group()` atau `inspectionGroup()` yang meneruskan ke `$memo->inspection->group`. |
| `app/Models/ActivityLog.php` | Baru; relasi `project()`, `actor()`, `subject()` morphTo. |
| `app/Models/InspectionGroupUser.php` | Opsional jika ingin model pivot eksplisit; tidak wajib bila memakai `belongsToMany()->withTimestamps()`. |

---

## 6. Service dan Action

### 6.1 Service baru

`app/Services/InspectionGroupService.php`

| Method | Fungsi |
|---|---|
| `ensureDefaultGroup(Project $project): InspectionGroup` | Buat/ambil "Umum". |
| `syncMembers(InspectionGroup $group, array $userIds): void` | Validasi semua user adalah anggota proyek, lalu sync pivot. |
| `groupsFor(User $user, Project $project)` | Tim aktif milik user di proyek tersebut. |
| `defaultGroupFor(User $user, Project $project): ?InspectionGroup` | Putuskan tim awal saat membuat SIR. |
| `canManage(User $user, Inspection $inspection): bool` | Pembuat, anggota tim SIR, atau coordinator. |
| `assertCanManage(User $user, Inspection $inspection): void` | Versi throw untuk Action/Controller. |
| `moveInspection(Inspection $inspection, InspectionGroup $group, User $actor): void` | Pindahkan tim SIR + catat log. |

`app/Services/ActivityLogService.php`

| Method | Fungsi |
|---|---|
| `record(Project $project, object $subject, User $actor, string $action, array $changes = []): void` | Catat `activity_logs`. Dipanggil eksplisit dari Action/Controller. |

### 6.2 Action baru

| Action | Fungsi |
|---|---|
| `CreateInspectionGroupAction` | Buat tim; nama duplikat dicek FormRequest. |
| `UpdateInspectionGroupAction` | Ubah nama/deskripsi/status aktif; blokir perubahan nama "Umum". |
| `DeleteInspectionGroupAction` | Tolak hapus tim default secara absolut (termasuk saat menjadi satu-satunya tim) atau tim yang masih dipakai SIR. |
| `SyncInspectionGroupMembersAction` | Terapkan keanggotaan tim. |
| `AddInspectionToGroupAction` | Dipakai saat create SIR. |
| `MoveInspectionGroupAction` | Memanggil service + log. |
| `ReopenInspectionAction` | Buka kembali SIR/memo dengan alasan wajib; hanya coordinator. |

### 6.3 Perubahan Action yang sudah ada

| File | Aksi |
|---|---|
| `app/Actions/AddProjectMemberAction.php` | Jika proyek hanya punya tim "Umum", otomatis masukkan inspector baru ke "Umum". |
| `app/Actions/CreateMemoAction.php` | Tidak menyimpan tim; pastikan SIR asal sudah punya `group_id`. |
| `app/Actions/UpdateMemoAction.php` | Isi `memos.updated_by` dan catat activity log. |
| `app/Actions/CloseInspectionAction.php` / sejenisnya | Isi `inspections.updated_by`. |
| `app/Services/ApprovalService.php` | Saat approve, perbarui `updated_by` bila diperlukan; baca `updated_by` dengan fallback ke `extra_data` untuk self-approval. |

---

## 7. Otorisasi dan Query

### 7.1 Policy

`app/Policies/InspectionPolicy.php`

| Method | Perubahan |
|---|---|
| `view()` | Tetap anggota proyek boleh melihat. |
| `create()` | Cek status proyek + `canCreateDocument()` (Coordinator/Inspector). Admin Proyek ditolak. Pastikan user punya tim aktif; koordinator boleh memakai tim Umum bila belum ada tim lain. |
| `update()` | Baru: `GroupAccessService::canManage()`. |
| `close()` | Baru: `canManage()` + status Open + aturan foto bukti yang berlaku. |
| `reopen()` | Baru: coordinator saja + alasan wajib. |
| `moveGroup()` | Baru: coordinator saja, sesuai keputusan Admin Proyek hanya konfigurasi. |

`app/Policies/MemoPolicy.php`

| Method | Perubahan |
|---|---|
| `view()` | Tetap anggota proyek boleh melihat. |
| `create()` | Cek `canCreateDocument()`; Admin Proyek ditolak. Tim diwarisi dari SIR. |
| `update()` | Tambahkan `GroupAccessService::canManage($user, $memo->inspection)` sebelum status draft/rejected dicek. |
| `submit()` | Cek `canCreateDocument()` dan tim yang sama dengan `update()`. |
| `cancelSubmission()` | Tetap submitter saja. |
| `approve()` / `reject()` | Tidak berubah, kecuali self-approval memakai `updated_by`. |
| `close()` | Tambahkan cek tim SIR asal. |

Urutan pemeriksaan selalu: **hak (siapa) → status (kapan)**, sesuai AK-14.

### 7.2 Query/Scope

| File | Aksi |
|---|---|
| `app/Models/Inspection.php` | Tambah scope `inGroups(array $groupIds)`, `forGroup(?int $groupId)`, `withGroupSummary()`. |
| `app/Models/Memo.php` | Tambah scope `inInspectionGroups(array $groupIds)` via `whereHas('inspection')`. |
| `app/Http/Controllers/InspectionController.php` | `index()` menerima `group` dan `scope=my|all`; default `my` untuk inspector, `all` untuk coordinator/CM/admin/viewer **[Asumsi]**. |
| `app/Http/Controllers/MemoController.php` | Terapkan pola filter yang sama untuk memo terbit dan draft/pending. |
| `app/Http/Middleware/HandleInertiaRequests.php` | Opsional: share daftar tim user untuk filter cepat. Hindari shared prop besar; cukup di controller bila jumlah tim kecil. |

---

## 8. Routes dan Controller

### 8.1 Setup tim

| Method | Path | Name | Fungsi |
|---|---|---|---|
| `GET` | `/projects/{project}/setup?tab=groups` | `projects.setup.edit` | Tab Tim Inspeksi (memakai route existing). |
| `POST` | `/setup/projects/{project}/groups` | `setup.groups.store` | Buat tim. |
| `PUT` | `/setup/groups/{group}` | `setup.groups.update` | Ubah tim. |
| `DELETE` | `/setup/groups/{group}` | `setup.groups.destroy` | Hapus tim. |
| `PUT` | `/setup/groups/{group}/members` | `setup.groups.members` | Sync anggota. |

Semua route memakai `Gate::authorize('manageConfiguration', $project)` atau policy baru `manageGroups`, yang untuk saat ini sama dengan Admin Proyek.

### 8.2 SIR

| Method | Path | Name | Fungsi |
|---|---|---|---|
| `POST` | `/inspections/{inspection}/move-group` | `inspections.move-group` | Pindah tim SIR. |
| `POST` | `/inspections/{inspection}/reopen` | `inspections.reopen` | Buka kembali dengan alasan. |

Route create/update SIR yang sudah ada tetap dipakai, hanya tambah field `group_id`.

### 8.3 Controller baru

| File | Aksi |
|---|---|
| `app/Http/Controllers/Setup/InspectionGroupController.php` | CRUD tim + anggota. |
| `app/Http/Controllers/InspectionGroupController.php` | Pindah tim SIR dan buka kembali; atau gabung ke `InspectionController` bila mengikuti konvensi proyek lebih cocok. |

### 8.4 FormRequest baru

| File | Validasi |
|---|---|
| `StoreInspectionGroupRequest.php` | `name` required, max 100, unik per project. |
| `UpdateInspectionGroupRequest.php` | Sama + `is_active` boolean; blokir rename default di `withValidator()`. |
| `SyncInspectionGroupMembersRequest.php` | `user_ids` array, tiap id harus anggota proyek. |
| `MoveInspectionGroupRequest.php` | `group_id` wajib dan harus milik proyek SIR. |
| `ReopenInspectionRequest.php` | `reason` wajib, minimal 10 karakter. |
| `StoreInspectionRequest.php` | Tambah `group_id` required bila user punya lebih dari satu tim; opsional dengan fallback bila tepat satu. |
| `StoreMemoRequest.php` | Tidak menambah `group_id`; pastikan SIR asal valid. |

---

## 9. Frontend

### 9.1 Setup proyek

| File | Aksi |
|---|---|
| `resources/js/pages/setup/steps/types.ts` | Tambah `groups` ke `SettingsTab`, `InspectionGroup`, `GroupMember`, dan `Props.groups`. |
| `resources/js/pages/setup/settings.tsx` | Tambah tab **Tim Inspeksi** dengan deskripsi "Atur site/bidang dan anggota tim." |
| `resources/js/pages/setup/steps/groups-step.tsx` | Baru: daftar tim, form tambah/ubah, checkbox anggota, badge "Bawaan", menu "⋯" berisi ubah/nonaktifkan/hapus, konfirmasi hapus, serta petunjuk penugasan otomatis. |
| `resources/js/pages/setup/steps/index.ts` | Ekspor `GroupsStep`. |
| `app/Http/Controllers/Setup/ProjectSetupController.php` | Tambah `'groups' => 7` ke `SETTINGS_TABS`, `tabForStep(7) => 'groups'`, kirim `groups` dan `group_members`. |

Wizard tetap 1–4. Tab Tim Inspeksi hanya masuk pengaturan proyek aktif karena tim default "Umum" sudah cukup untuk memulai.

### 9.2 SIR dan memo

| File | Aksi |
|---|---|
| `resources/js/pages/findings/create.tsx` | Pemilih tim; sembunyikan bila user hanya punya satu tim. |
| `resources/js/pages/findings/index.tsx` | Filter `Tim saya` / `Semua`; tampilkan badge tim bila diizinkan. |
| `resources/js/pages/findings/show.tsx` | Badge tim, tombol **Pindah tim** untuk koordinator/admin, tombol **Buka kembali** untuk koordinator, dan riwayat aktivitas. |
| `resources/js/pages/memos/index.tsx` | Filter tim yang sama, diturunkan dari SIR. |
| `resources/js/pages/memos/show.tsx` | Badge tim dari SIR + riwayat aktivitas. |
| `resources/js/types/index.ts` | Tambah `InspectionGroup`, `ActivityLogItem`, `MemoGroupInfo`, dan perluasan `InspectionDetail`/`MemoDetail`. |

Komponen UI memakai pola yang sudah ada: `ItemGroup`, `Sheet`/`Drawer`, `Button` + `buttonVariants` untuk `Link`, dan target sentuh minimal 44 px.

---

## 10. Activity Log

| Event | `action` | `changes` |
|---|---|---|
| Perubahan isi SIR | `updated` | `{ field: { from, to } }` untuk field yang diizinkan. |
| Perubahan isi memo draft/rejected | `updated` | Sama. |
| Pindah tim SIR | `group_changed` | `{ group_id: { from, to }, group_name: { from, to } }`. |
| Buka kembali | `reopened` | `{ reason }`. |
| Tutup | `closed` | Kosong atau ringkasan status. |
| Keanggotaan tim diubah | `members_changed` | `{ added: [], removed: [] }` pada subject tim. |

Status log lama (`inspection_status_logs`, `memo_status_logs`) tetap dipertahankan untuk transisi status. `activity_logs` melengkapi perubahan isi dan kepemilikan.

---

## 11. Rencana Test

Gunakan MySQL:

```bash
DB_CONNECTION=mysql DB_DATABASE=jcm_consup_test php artisan test --compact
```

| Test | Cakupan |
|---|---|
| `InspectionGroupSchemaTest` | Migration, tim Umum otomatis, backfill SIR dan keanggotaan. |
| `InspectionGroupManagementTest` | Admin Proyek buat/ubah/hapus tim; default tidak bisa dihapus; tim terpakai tidak bisa dihapus. |
| `InspectionGroupMembershipTest` | User bukan anggota proyek ditolak; inspector boleh di banyak tim; auto-membership Umum. |
| `InspectionGroupAccessTest` | Inspector pembuat boleh mengelola; inspector tim sama boleh; inspector tim lain tidak boleh. |
| `InspectionGroupAccessTest` | Coordinator boleh buat dan menjadi cadangan; Admin Proyek tidak bisa buat/ubah; CM tidak bisa buat/ubah; viewer hanya lihat. |
| `InspectionGroupAccessTest` | Peran ganda inspector + project_head tetap tunduk BA-07/AK-12. |
| `CreateInspectionGroupFlowTest` | Default group terpilih otomatis; multi-group mengharuskan pilihan; `group_id` tersimpan. |
| `InspectionListFilterTest` | Default `my` untuk inspector; filter `all` tetap tersedia. |
| `MemoGroupInheritanceTest` | Memo mewarisi tim SIR; filter memo mengikuti tim SIR. |
| `MemoGroupAccessTest` | Update/submit memo diblokir bila user bukan tim SIR. |
| `ApprovalRegressionTest` | CM tetap bisa approve; self-approval tetap diblokir setelah `updated_by` diperkenalkan. |
| `MoveInspectionGroupTest` | Pindah tim SIR dicatat; memo turutan ikut berpindah secara logis. |
| `ReopenInspectionTest` | Hanya coordinator; alasan wajib; activity log tercatat. |
| `ActivityLogTest` | Perubahan isi dan group change tercatat dengan actor yang benar. |
| Regresi | `ApprovalWorkflowTest`, `MemoWorkflowTest`, `DocumentNumberingTest`, `Phase3OnboardingTest` tetap lolos. |

---

## 12. Urutan Pengerjaan

1. Validasi 3 asumsi di bagian 3 bersama pemilik produk. (selesai)
2. Migration + backfill + model/relasi + auto-create "Umum". (selesai)
3. `InspectionGroupService`, `ActivityLogService`, dan Action terkait. (selesai)
4. Policy `InspectionPolicy`/`MemoPolicy` + FormRequest + routes/controller. (selesai)
5. Tab Tim Inspeksi di setup proyek. (selesai)
6. Pemilih tim di form SIR, filter daftar SIR/memo, badge tim.
7. Pindah tim, buka kembali, dan tampilan riwayat aktivitas.
8. Test feature matriks hak + kasus tepi.
9. Pint, Ziggy, TypeScript, build, full test, lalu migrasi ke DB pengembangan setelah backup.

---

## 13. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Backfill tim salah | Inspector tidak bisa mengelola SIR lama | Masukkan semua anggota proyek aktif ke "Umum" saat backfill. |
| User tidak punya tim setelah tim dibuat | Tidak bisa membuat SIR | Validasi di FormRequest dengan pesan jelas; Admin Proyek melihat checklist anggota tim. |
| Filter default terlalu ketat | User mengira data hilang | Selalu sediakan filter "Semua"; koordinator/CM/default admin melihat semua **[Asumsi]**. |
| `updated_by` bentrok dengan `extra_data` | Self-approval lolos | Baca `updated_by` lebih dulu dengan fallback `extra_data`; migrasi salin nilai lama; test regresi. |
| Tim dihapus saat masih dipakai | SIR kehilangan tim | Sembunyikan hapus; tawarkan Nonaktifkan bila masih ada SIR dan minta pindah ke tim lain dulu. |
| N+1 query | Daftar lambat | Eager load `group` pada daftar SIR/memo. |
| Activity log tumbuh cepat | Storage bertambah | Indeks yang tepat; batasi payload `changes`; tidak log field sensitif. |
| Bentrok dengan Phase 4 | Approval mandek | Terapkan cek tim hanya pada create/update/submit/close; jangan ubah aturan approve CM. |

---

## 14. Definisi Selesai

Fitur ini selesai bila:

- Setiap proyek memiliki tim "Umum" otomatis.
- Admin Proyek dapat membuat, mengubah, menonaktifkan, dan menghapus tim non-default.
- Admin Proyek dapat menetapkan satu inspector ke beberapa tim.
- Inspector baru otomatis masuk "Umum" selama belum ada tim lain.
- SIR saat dibuat memiliki tim; filter default dan filter "Semua" berfungsi.
- Hak kelola SIR/memo mengikuti pembuat, tim yang sama, dan koordinator cadangan.
- Admin Proyek hanya mengatur tim/personel; tidak membuat atau mengelola SIR/memo.
- CM hanya melihat dan menyetujui memo.
- Memo mewarisi tim dari SIR tanpa kolom duplikat.
- Pindah tim SIR dan perubahan isi tercatat di `activity_logs`.
- Buka kembali hanya koordinator dengan alasan wajib.
- Seluruh test baru dan regresi Phase 1–4 lolos.
- Pint, Ziggy, TypeScript, build, dan test suite bersih.

---

## 15. Pertanyaan Terbuka

Sudah divalidasi 2026-11-24: koordinator boleh membuat SIR/memo, Admin Proyek hanya konfigurasi, dan CM tidak mendapat tombol "minta buka kembali" di Phase 5.

Pertanyaan tersisa:

1. Apakah tim perlu dipetakan ke kategori SIR agar filter bidang dan tim konsisten?
2. Apakah coordinator dan CM harus selalu melihat semua tim, atau tetap bisa difilter?

---

## 16. Lampiran — Master Pekerjaan, Kontraktor & Fallback Memo

### 16.1 Perubahan skema (selesai)

- `work_packages`: tambah `contractor` nullable, label UI "Kontraktor / Kepada Yth".
- `work_packages`: tambah `attention_to` nullable, label UI "Up / Perhatian".
- `memos`: tambah `work_package_id` nullable FK ke `work_packages`.
- `memos.work_name` tetap disimpan sebagai snapshot teks.
- `memos`: tambah `work_name_needs_review` boolean default `false`.

### 16.2 Perilaku form memo (selesai)

- Saat memilih paket pekerjaan, auto-isi `addressee`, `attention_to`, dan `work_name`.
- `work_area` sudah terisi dari SIR dan tetap bisa diubah.
- User boleh mengubah penerima/area; `work_name` mengikuti paket terpilih.
- Nilai akhir yang disimpan di memo adalah snapshot, bukan lookup live.

### 16.3 Fallback (selesai)

- Pilihan "Lainnya" menghasilkan `work_package_id = null`.
- `work_name` tetap teks bebas wajib diisi.
- `work_name_needs_review = true` agar admin bisa merapikan master kemudian.

### 16.4 Input massal area (selesai)

- Textarea: satu baris = satu area.
- Generator pola: `Lantai 1-10 × Zona A-C` → 30 baris.
- Ada preview, dedupe, lalu simpan sebagai `work_areas` datar. Tanpa hierarki dulu.

### 16.5 Personel vs Tim (selesai)

- Kartu personel hanya menampilkan badge tim read-only.
- Input keanggotaan tetap hanya di tab Tim Inspeksi.

### 16.6 Acceptance (selesai)

- Memo lama tidak berubah walau kontraktor master diedit.
- Memo dengan "Lainnya" tersedia untuk filter/rapikan via flag `work_name_needs_review`.
- Area hasil generator bisa dipilih di form SIR.
