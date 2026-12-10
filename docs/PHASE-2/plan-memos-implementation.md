# Rencana Implementasi — Memo Digital Turunan SIR (Phase 2)

**Status:** Draft rencana eksekusi — dibuat 2026-11-23 untuk sesi implementasi baru.  
**Acuan utama:** `docs/PHASE-2/consup-phase2-memo-flow-and-schema.md`  
**Prasyarat:** Phase 1 SIR CRUD selesai; Phase 3 onboarding/personel ditutup.  
**Di luar cakupan Phase 2:** persetujuan memo (Phase 4), notifikasi otomatis, master kontraktor, tanda tangan digital, integrasi HRIS.

> Dokumen ini adalah rencana teknis eksekusi. Keputusan produk yang masih bertanda **[Asumsi]** di dokumen flow/schema harus dikunci sebelum atau saat tahap terkait dikerjakan.

---

## 1. Baseline Saat Ini

### Sudah ada
| Area | Bukti | Catatan |
|---|---|---|
| Aspek memo master per proyek | `database/migrations/2026_11_22_170400_create_memo_aspects_table.php`, `app/Models/MemoAspect.php` | Tabel/config sudah dipakai wizard setup Phase 3. |
| Format nomor memo di proyek | `projects.memo_number_format`, `app/Services/DocumentNumberService::preview()` | Preview memo sudah ada; `next()` belum mendukung `document_type`. |
| Route placeholder memo | `routes/web.php` → `GET /memos` name `memos.index` | Hanya render Inertia placeholder. |
| Halaman placeholder memo | `resources/js/pages/memos/index.tsx` | “Fitur ini sedang dalam pengembangan...” |
| Pola SIR yang bisa ditiru | `InspectionController`, `StoreInspectionRequest`, `InspectionPolicy`, `InspectionPhoto`, `InspectionStatusLog`, `DocumentNumberService`, pages `findings/*` | Gunakan pola yang sama, jangan membuat arsitektur paralel baru. |
| Otorisasi proyek aktif | `ActiveProjectService`, `ProjectRole::canCreateInspection()`, `ProjectStatus::canCreateDocuments()` | Phase 3 sudah final: pembuat dokumen = `project_admin`, `coordinator`, `inspector`. |

### Belum ada
- Tabel `memos`, `memo_photos`, `memo_status_logs`.
- Perubahan `document_sequences` untuk pemisahan urutan SIR vs memo.
- Model/enum/policy/request/action/service memo.
- Controller/routes memo CRUD, terima, closing, foto, PDF.
- Relasi `Inspection::memos()` dan UI “Buat memo”/daftar memo di detail SIR.
- Halaman daftar/detail/buat/closing memo.
- Dashboard/ringkasan memo.
- Test fitur memo.

---

## 2. Keputusan yang Harus Dikunci Sebelum Implementasi

| ID | Keputusan | Dampak | Rekomendasi default |
|---|---|---|---|
| BM-01 | Memo wajib turunan satu SIR | skema FK wajib `inspection_id` | **Kunci**: ya. |
| BM-02 | Satu SIR boleh banyak memo | tidak unik `inspection_id` | **Keputusan**: ya, izinkan memo susulan. |
| BM-03 | Memo hanya dari SIR Open | validasi create/store | **Keputusan**: ya. |
| BM-04 | Nomor memo unik per proyek, terpisah dari SIR | `document_sequences.document_type` | Ya. |
| BM-05 | Tenggat dari `received_at + deadline_days`, fallback `issued_at` | accessor/query | **Keputusan**: ya. |
| BM-06 | Terlambat = turunan, bukan status DB | filter/list/dashboard | Ya. |
| BM-07 | Closing wajib foto bukti | request + storage | **Keputusan**: ya. |
| BM-08 | Closing memo menawarkan tutup SIR; SIR ditutup hanya jika semua memo closed | action/service transaksi | **Keputusan**: ya, sesuai draft; detail UX saat implementasi. |
| BM-10 | Salinan nama/jabatan penerbit | kolom `issuer_name/issuer_position` | Ya, konsisten dengan SIR. |
| Phase 3 alignment | Pembuat memo mengikuti `ProjectRole::canCreateInspection()` | policy/request/UI | **Kunci**: `project_admin`, `coordinator`, `inspector`. |
| Phase 4 readiness | Memo nanti dapat `approval_status`; nomor bisa saat terbit/approve | desain service/state | Hindari mengeras-kan “nomor selalu saat create draft” tanpa abstraction. |

**Pertanyaan terbuka dari flow/schema yang sebaiknya dijawab di awal sesi:**
1. Format nomor memo final (`{seq}/{code}/JC/{month_roman}/{year}` atau token perusahaan configurable?).
2. Satu SIR boleh berapa memo aktif; apakah memo susulan boleh saat memo sebelumnya masih open?
3. Siapa yang boleh closing memo: pembuat saja, atau semua pembuat dokumen di proyek?
4. Apakah `received_at` wajib sebelum closing? (default asumsi: tidak wajib, tapi memengaruhi tenggat).
5. Kontraktor/tembusan: teks bebas dulu (sesuai draft) atau master data?

---

## 3. Strategi Implementasi

### Prinsip
- **Thin controller, validation in FormRequest, logic in Action/Service, authorization in Policy/Gate**.
- **Ikuti pola SIR** untuk mengurangi kejutan dan memudahkan review.
- **Mobile-first**: target sentuh ≥44 px, UI Bahasa Indonesia.
- **Siap Phase 4**: pisahkan konsep “draft memo” vs “memo terbit” di service boundary, walau Phase 2 belum punya approval.

### Urutan kerja yang disarankan
1. Kunci keputusan BM yang masih terbuka.
2. Migration + model + enum + factory/seeder.
3. Perluasan `DocumentNumberService` untuk `document_type`.
4. Policy + FormRequest + Action/Service.
5. Routes + Controller.
6. Frontend pages/components.
7. PDF + closing flow.
8. Dashboard ringkasan memo.
9. Test, Pint, TS, build, checklist manual.

---

## 4. Rencana Perubahan Teknis

## Tahap A — Skema & Model

### A1. Migration baru
| File tujuan | Isi | Catatan |
|---|---|---|
| `database/migrations/*_add_document_type_to_document_sequences_table.php` | tambah `document_type` varchar(30) default `inspection`/`sir` sesuai konvensi final; ubah unique ke `(project_id, document_type, year)` | Data existing harus dimigrasi aman. Tentukan nama canonical: `inspection` vs `sir`; selaraskan dengan `DocumentNumberService`. |
| `database/migrations/*_create_memos_table.php` | tabel `memos` sesuai schema doc | `document_number` nullable? Phase 2 draft menyimpan nomor saat simpan; Phase 4 memberi nomor saat approve. Pilih strategi: simpan nomor saat terbit/draft-final dengan service abstraction, atau tetap saat create Phase 2 lalu ubah di Phase 4. **Keputusan perlu eksplisit.** |
| `database/migrations/*_create_memo_photos_table.php` | foto memo, termasuk `source_photo_id` nullable FK `inspection_photos` | jangan duplikasi file fisik saat ambil dari SIR. |
| `database/migrations/*_create_memo_status_logs_table.php` | log status memo | pola `inspection_status_logs`. |

> Semua migration wajib punya `down()`.

### A2. Enum/Model
| File | Aksi |
|---|---|
| `app/Enums/MemoStatus.php` | Baru: `Open`, `Closed` (Phase 2). Siapkan catatan Phase 4 untuk `approval_status` terpisah, jangan campur dengan open/closed. |
| `app/Models/Memo.php` | Baru: relasi `project`, `inspection`, `aspect`, `creator`, `closer`, `photos`, `statusLogs`; casts `issued_at`, `received_at`, `closed_at`, `cc`, `extra_data`; scope `forProject`, `open`, `overdue` bila praktis. |
| `app/Models/MemoPhoto.php` | Baru: relasi `memo`, `sourcePhoto`, `uploader`; cast `type` bila pakai PhotoType. |
| `app/Models/MemoStatusLog.php` | Baru: relasi `memo`, `changedBy`. |
| `app/Models/Inspection.php` | Tambah `memos()` HasMany. |
| `app/Models/Project.php` | Tambah `memos()` HasMany jika diperlukan. |
| `app/Models/MemoAspect.php` | Tambah `memos()` HasMany opsional. |

### A3. Document sequence/numbering
| File | Aksi |
|---|---|
| `app/Services/DocumentNumberService.php` | Ubah `next()` menerima tipe dokumen (`inspection`/`memo`) atau argumen setara; gunakan pattern sesuai tipe; kunci sequence berdasarkan `(project_id, document_type, year)`. |
| `app/Models/DocumentSequence.php` | Pastikan fillable/casts mendukung `document_type`. |
| Pemanggil existing | Update `InspectionController::store()` dan request/preview terkait agar tetap lolos. |

**Risiko:** perubahan sequence bisa memengaruhi SIR existing. Butuh test regresi nomor SIR.

---

## Tahap B — Otorisasi, Validasi, Aksi Bisnis

### B1. Policy/Gate
| File | Aksi |
|---|---|
| `app/Policies/MemoPolicy.php` | Baru. `viewAny/view` berdasarkan keanggotaan proyek; `create` hanya jika proyek aktif dan role `canCreateInspection()`; `update`/`close`/`markReceived` sesuai keputusan. |
| `app/Providers/AppServiceProvider.php` | Register policy jika tidak auto-discovered. |

### B2. FormRequest
| File | Aksi |
|---|---|
| `StoreMemoRequest.php` | Validasi `inspection_id` milik proyek aktif, SIR open, aspect aktif, addressee, deadline_days, issued_at, body/instruction, foto pilihan. |
| `MarkMemoReceivedRequest.php` | Validasi `received_at`. |
| `CloseMemoRequest.php` | Validasi foto bukti minimal 1, closing note, opsi tutup SIR. |
| `UpdateMemoRequest.php` | Opsional jika memo editable sebelum closing; kunci bila closed. |

### B3. Action/Service
| File | Aksi |
|---|---|
| `app/Actions/CreateMemoAction.php` | Buat memo dari SIR dalam transaksi: ambil nomor, salin field SIR, simpan foto terpilih/source, buat status log. |
| `app/Actions/MarkMemoReceivedAction.php` | Set `received_at`, log bila perlu. |
| `app/Actions/CloseMemoAction.php` | Wajib foto bukti, set closed, log, opsional close SIR jika semua memo closed. |
| `app/Services/MemoService.php` atau query object | Perhitungan tenggat/overdue, filter list, ringkasan dashboard. |

**Catatan transaksi:** nomor memo harus diambil dalam transaksi yang sama dengan insert memo, meniru `InspectionController::store()`.

---

## Tahap C — Routes & Controller

| Route | Method | Aksi | Catatan |
|---|---|---|---|
| `/memos` | GET | index | Ganti placeholder. |
| `/memos/create?inspection={id}` | GET | create | Sumber dari SIR; jangan buat memo tanpa konteks SIR. |
| `/memos` | POST | store | Buat memo. |
| `/memos/{memo}` | GET | show | Detail. |
| `/memos/{memo}/received` | POST/PATCH | markReceived | Isi tanggal diterima. |
| `/memos/{memo}/close` | GET/POST | closing form + submit | Foto bukti. |
| `/memos/photo/{photo}` | GET | photo | Stream file privat, pola `findings.photo`. |
| `/findings/{inspection}` | GET | existing show | Tambah data memo terkait + CTA Buat memo. |

**Konvensi:** gunakan nama route konsisten (`memos.*`), update Ziggy setelah route berubah.

---

## Tahap D — Frontend Inertia/React

### D1. Halaman
| File | Aksi |
|---|---|
| `resources/js/pages/memos/index.tsx` | Ganti placeholder menjadi daftar memo: filter status Open/Closed/Terlambat, aspek, search nomor/area/addressee. |
| `resources/js/pages/memos/create.tsx` | Form buat memo dari SIR: field auto-fill read-only/adjustable sesuai tabel pemetaan. |
| `resources/js/pages/memos/show.tsx` | Detail memo, status/tenggat, foto, asal SIR, aksi terima/closing/export PDF. |
| `resources/js/pages/memos/close.tsx` atau drawer/modal | Closing dengan upload foto bukti dan opsi tutup SIR. |
| `resources/js/pages/findings/show.tsx` | Tambah section “Memo terkait”, tombol “Buat memo dari SIR”, hanya saat SIR open dan user berhak. |

### D2. Komponen/type
| File | Aksi |
|---|---|
| `resources/js/types/index.ts` atau `resources/js/types/memo.ts` | Tambah tipe Memo, MemoPhoto, MemoStatusLog, paginated list. |
| Komponen shared | Reuse `PhotoUploader`, badge status, empty state, pagination, rich text bila dipakai. |

### D3. UX rules
- UI Bahasa Indonesia.
- Tombol/input target sentuh ≥44 px.
- Jangan pakai inline style untuk warna tema.
- Status tampil: Open, Closed, Terlambat (turunan).
- Tampilkan asal SIR dengan link ke detail temuan.
- PDF preview/final harus jelas labelnya; Phase 4 nanti akan menambah label draft/pending.

---

## Tahap E — PDF, Dashboard, dan Integrasi

| Area | Aksi |
|---|---|
| PDF memo | Buat template PDF memo resmi; butuh konfirmasi format kop/tanda tangan/contoh dokumen. |
| Dashboard | Tambah ringkasan memo: open, closed, terlambat, per aspek. Pastikan query efisien. |
| SIR detail | Daftar memo terkait dengan status dan tenggat. |
| Notification hooks | Tidak implementasi; cukup siapkan titik extension bila nanti dibutuhkan. |

---

## 5. Dampak ke Phase 4 (Harus Dipertimbangkan Sekarang)

Phase 4 akan menambah approval memo. Agar tidak rombak besar:
- **Pisahkan status operasional dan approval**. Phase 2 memakai Open/Closed; Phase 4 menambah `approval_status` terpisah.
- **Jangan mengasumsikan nomor memo selalu ada saat draft dibuat**. Jika BM-04/Phase 2 saat ini memberi nomor saat create, bungkus dalam service agar Phase 4 bisa memindahkannya ke saat approve/publish.
- **PDF service harus bisa render mode draft/final**.
- **Policy/service memo harus punya titik cek “sudah terbit/approved?”** walau Phase 2 awalnya selalu terbit.
- **Log/audit**: pertahankan pola log status; Phase 4 akan tambah approval log.

Keputusan implementasi yang aman: Phase 2 dapat tetap sederhana, tetapi hindari hardcode asumsi di banyak tempat; pusatkan di `MemoService`/action/policy.

---

## 6. Rencana Test

Gunakan PHPUnit feature tests, MySQL test DB:

```bash
DB_CONNECTION=mysql DB_DATABASE=jcm_consup_test php artisan test --compact
```

### Test minimal
| Test | Cakupan |
|---|---|
| Membuat memo dari SIR open | data auto-fill, nomor memo, status log, foto terpilih. |
| Tolak buat memo dari SIR closed | BM-03. |
| Otorisasi pembuat memo | `project_admin/coordinator/inspector` boleh; `viewer` tidak; lintas proyek tidak. |
| Nomor memo terpisah dari SIR | `document_sequences` per type/year. |
| Daftar memo filter overdue | turunan dari deadline, bukan status DB. |
| Tandai diterima | set `received_at`, tenggat berubah. |
| Closing memo wajib foto bukti | validasi gagal tanpa foto. |
| Opsi tutup SIR saat semua memo closed | BM-08. |
| Akses foto privat | user luar proyek ditolak. |
| Regresi SIR | create/list/show SIR tetap lolos setelah perubahan sequence service. |

---

## 7. Checklist Verifikasi

```bash
vendor/bin/pint --format agent
php artisan ziggy:generate   # jika route berubah
npx tsc --noEmit
npm run build
DB_CONNECTION=mysql DB_DATABASE=jcm_consup_test php artisan test --compact
```

Manual smoke test:
- Admin proyek/koordinator/inspector bisa membuat memo dari SIR open.
- Viewer tidak melihat aksi buat/close memo.
- Memo tampil di detail SIR dan di daftar memo.
- Status Terlambat muncul otomatis saat lewat tenggat.
- Foto SIR yang dipilih tampil di memo tanpa duplikasi file yang tidak perlu.
- Closing memo menyimpan foto bukti dan log.
- PDF memo dapat diunduh/dibagikan.

---

## 8. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Perubahan `document_sequences` merusak nomor SIR | regresi data/nomor | migration hati-hati, test regresi SIR, lock + transaksi tetap sama. |
| Keputusan BM belum final | rework schema/UI | kunci BM-01..08 di awal sesi implementasi. |
| Phase 4 approval mengubah lifecycle memo | refactor besar | pusatkan lifecycle di service/action; pisahkan status operasional vs approval. |
| Duplikasi file foto SIR/memo | storage membengkak | pakai `source_photo_id` dan aturan hapus file hanya saat tidak direferensikan. |
| Query overdue berat | dashboard lambat | hitung dengan expression/index tanggal yang sesuai; paginate/filter di DB. |
| PDF memo butuh format resmi | output tidak sesuai lapangan | minta contoh PDF/kop sebelum finalisasi template. |

---

## 9. Definisi Selesai Phase 2

Phase 2 dianggap selesai bila:
- Memo dapat dibuat dari SIR Open oleh peran yang berhak.
- Data SIR terisi otomatis dan dapat disesuaikan sesuai aturan.
- Nomor memo unik per proyek dan terpisah dari SIR.
- Daftar/detail memo, status Open/Closed/Terlambat, tanggal diterima, dan tenggat berfungsi.
- Closing memo menyimpan foto bukti dan log; perilaku BM-08 sesuai keputusan final.
- PDF memo tersedia.
- Test regresi SIR + fitur memo lulus, Pint/TS/build bersih.
- Dokumen Phase 2 diperbarui dari draft ke status final/keputusan yang diambil.
