# CONSUP — Phase 7: Rencana Implementasi Beranda & Dashboard

**Status:** Rencana implementasi aktif  
**Acuan:** `docs/PHASE-7/consup-phase7-dashboard.md` v0.3  
**Prasyarat:** Phase 1-6 selesai (notifikasi Phase 6 sudah aktif)  
**Tanggal:** 2026-11-30

> Dokumen ini rencana kerja. Spesifikasi target tetap di `consup-phase7-dashboard.md`. Label **[Aktual]** = kondisi kode saat ini, **[Target]** = belum diterapkan, **[Keputusan]** = perlu jawaban user.

**Log keputusan user (2026-11-30):**
- D1: disepakati — tombol Buat mengikuti policy create saat ini.
- D2: disepakati — `/dashboard` redirect permanen ke halaman `home`.
- D3: disepakati — **Keduanya**: tampilkan jumlah SIR selesai dan ketepatan waktu/overdue; tanpa skor subjektif.
- D4: disepakati untuk sementara — Koordinator/Viewer belum punya gambaran pasti; jangan buat matriks khusus dulu, ikut perlakuan minimal sesuai policy.
- D5: disepakati — **Kohort dibuat**: closing rate = SIR yang ditutup dibagi SIR yang dibuat pada periode terpilih.

---

## 1. Ringkasan Kondisi Aktual

| Area | Aktual | Gap utama |
|---|---|---|
| Route | `GET /` → `HomeController@index` → `home.tsx`; `GET /dashboard` → redirect 301 ke `/` | Tidak ada; link/bookmark lama aman |
| Beranda | Sapaan, pintasan, filter, KPI, tab analisis, “Perlu perhatian”, waktu update, dan muat ulang | Matriks penuh §7, grafik Recharts lazy-load, registry blok deklaratif |
| Perlu perhatian | Grup T-I/T-C/T-A per peran, max 5 item/grup, empty state positif; legacy 4 grup tetap ada | Penyesuaian matriks penuh bila disepakati |
| Izin tombol/FAB | Tombol Buat dan FAB memakai shared prop `can.create_inspection`/`can.create_memo` dari Gate | Pastikan tetap dipakai saat peta blok diperluas |
| Navigasi | `bottomNavItemsByRole`, tab Persetujuan untuk CM, FAB capability, `project_admin` memakai Lainnya | Selisih target §10: Pengaturan tidak langsung jadi tab; viewer masih punya Profil |
| Data/servis | `HomeController` delegasi ke `HomeService`; `attention()`, `kpis()`, `analysis()`, `tabsFor()` terpusat | Registry konfigurasi penuh belum |
| Notifikasi | Shared props `notifications`, lonceng, halaman, polling 60s, mark read/read-all, prune 90 hari | `pending` Beranda hanya untuk `project_head` |
| Approval badge | `pending_approvals_count`, KPI M-25, dan antrean CM memakai `ApprovalService` | Pastikan item antrean tetap difilter `canApprove()` |

---

## 2. Keputusan Blokir (harus sebelum implementasi penuh)

| # | Pertanyaan (§14) | Status | Keputusan / tindakan |
|---|---|---|---|
| D1 | Tombol Buat ikut policy create saat ini, atau policy diubah? | **Dikonfirmasi** | Ikut policy saat ini: `coordinator`/`inspector` + proyek aktif + grup aktif. |
| D2 | `/dashboard` di-redirect ke `/home` atau dihapus total? | **Dikonfirmasi** | Redirect permanen ke route `home` agar link/bookmark lama aman. |
| D3 | Metrik mana dipakai atasan menilai kinerja proyek? | **Dikonfirmasi** | Tampilkan dua metrik faktual: jumlah SIR selesai dan ketepatan waktu/overdue. Tidak ada skor subjektif. |
| D4 | Koordinator/viewer dipakai nyata atau cadangan? | **Dikonfirmasi sementara** | Belum ada gambaran pasti; perlakuan minimal sesuai policy, tanpa blok khusus. |
| D5 | Closing rate: kohort SIR dibuat pada periode, atau jumlah ditutup pada periode? | **Dikonfirmasi** | Denominator = SIR yang `created_at` berada pada periode terpilih; numerator = subset denominator yang berstatus `closed`. |

**Aturan kerja:** D1-D5 sudah aman dieksekusi. KPI dan label UI harus memakai definisi D3/D5 apa adanya tanpa interpretasi skor.

---

## 3. Tahapan Implementasi

### Tahap 0 — Baseline & keputusan
- [x] Konfirmasi user: D1-D5 selesai.
- [x] Tetapkan scope Phase 7: full zona A/B/C dengan KPI faktual, tanpa skor subjektif.
- [x] Snapshot test saat ini: `DB_CONNECTION=mysql DB_DATABASE=jcm_consup_test php artisan test --compact` (hijau 183 test setelah perbaikan badge approval).

**Kriteria selesai:** keputusan tertulis di dokumen ini atau disepakati di percakapan.

### Tahap 1 — Quick fix izin & route (risiko rendah)
**Tujuan:** hilangkan bug izin yang terlihat user sekarang.

- [x] Tambah capability shared props di `HandleInertiaRequests`: `can.create_inspection`, `can.create_memo` (berdasarkan `Gate::allows`/policy pada proyek aktif).
- [x] `resources/js/pages/home.tsx`: tampilkan tombol Buat hanya jika `can.create_inspection`.
- [x] `resources/js/config/navigation.ts`: `createAction.roles` hapus `project_admin`.
- [x] Audit bottom nav/FAB: FAB operational memakai `can.create_inspection`, bukan role statis; `project_admin` tetap mendapat slot “Lainnya”.
- [x] Route `/dashboard`: redirect permanen ke `home` (D2).
- [x] `resources/js/pages/dashboard.tsx` tetap ada tetapi tidak dirender oleh route mana pun; penghapusan menyusul saat purga kode Phase 7.

**File kandidat:**
- `app/Http/Middleware/HandleInertiaRequests.php`
- `resources/js/types/navigation.ts` / `types/index.ts`
- `resources/js/pages/home.tsx`
- `resources/js/config/navigation.ts`
- `resources/js/app/layouts/*bottom-navigation*|*app-layout*|*app-sidebar*` (sesuai struktur nyata)
- `routes/web.php`
- `resources/js/pages/dashboard.tsx`

**Test:**
- [x] Feature: inspector/coordinator punya capability create; project_head/project_admin/viewer tidak (sesuai D1).
- [x] Feature: `GET /dashboard` redirect permanen ke `home`.

### Tahap 2 — Arsitektur data Beranda
**Tujuan:** pisahkan query dari controller, siapkan blok per peran.

- [x] `app/Services/HomeService.php` sudah memuat metode per blok/metrik.
- [x] Buat peta konfigurasi blok per peran di service, hindari `if role` tersebar di controller/view.
- [x] `HomeController@index` hanya validasi proyek aktif, panggil service, return Inertia props terstruktur.
- [x] Definisikan array shape konsisten: `attention`, `attention_groups`, `kpis`, `analysis`, `meta.generated_at`, `meta.filters`.
- [x] Pastikan query scoped ke `project_id` aktif dan hormati soft delete.

**File kandidat:**
- `app/Services/HomeService.php`
- `app/Http/Controllers/HomeController.php`
- `tests/Feature/HomeAttentionTest.php` (perluas)

**Test:**
- [x] Data scoped ke proyek aktif.
- [x] Role berbeda dapat blok berbeda / filter default berbeda.

### Tahap 3 — Zona A "Untuk Anda" per peran
**Tujuan:** perhatian relevan, actionable, tidak bising.

- [x] Petakan grup saat ini ke katalog T-I/T-C/T-A (§5).
- [x] Inspector: T-I1 draft ditolak, T-I2 draft belum diajukan, T-I3 reopened tim, T-I4 overdue tim/saya, T-I5 SIR open > 14 hari.
- [x] Project Head/CM: T-C1 pending persetujuan, T-C2 overdue proyek, T-C3 SIR open > 14 hari.
- [x] Project Admin: T-A1 checklist aktivasi, T-A2 approver tidak siap, T-A3 tim tanpa pembuat aktif, T-A4 belum pernah login, T-A5 master teks bebas perlu rapih.
- [x] Koordinator: seperti inspector dengan filter grup aktif (D4).
- [x] Viewer: seperti CM tanpa antrian persetujuan/aksi.
- [x] Notifikasi `pending` legacy hanya dikirim ke `project_head`; viewer/koordinator/inspector tidak menerima antrean persetujuan di Beranda.
- [x] Empty state positif: “Tidak ada yang perlu perhatian Anda saat ini”.
- [x] Item notif-driven tetap mark-read saat dibuka (perilaku existing).
- [x] Batasi jumlah item dan urutkan by severity/umur.

**File kandidat:**
- `app/Services/HomeService.php`
- `app/Services/NotificationViewService.php` (reuse query)
- `resources/js/pages/home.tsx`
- `resources/js/components/shared/*attention*` (jika diekstrak)

**Test:**
- Per role hanya melihat item yang boleh ditindaklanjuti.
- Pelaku sendiri tidak dapat notif self-action (sudah ada di Phase 6; regression).
- Empty state tampil.

### Tahap 4 — Zona B KPI
**Tujuan:** parity metrik utama prototipe.

- [x] KPI SIR: M-01 total, M-02 open, M-03 closed, M-04 closing rate (definisi D5).
- [x] KPI Memo: M-22 overdue, M-25 pending approval, M-29 receipt belum konfirmasi (sesuai peran).
- [x] KPI Proyek/Admin: M-30 personel aktif, M-32 ringkasan tim, M-33 kelengkapan setup; M-31 belum login tampil di tab Proyek.
- [x] M-25 hanya untuk `project_head` dan memakai `ApprovalService::pendingCount()` agar sama dengan badge/menu Persetujuan.
- [x] Kartu KPI bisa diklik ke daftar terfilter (DB-05).
- [x] Pembagi nol tampil `-` (DB-10).

**File kandidat:**
- `app/Services/DashboardService.php` atau metode di `HomeService`
- `resources/js/components/*kpi-card*`
- `resources/js/pages/home.tsx`

**Test:**
- Angka agregat benar pada fixture kecil.
- Drill-down URL/filter cocok.

### Tahap 5 — Zona C Analisis
**Tujuan:** grafik/tab sesuai matriks peran.

- [x] Tab SIR: distribusi kategori, closing performance per kategori, tren mingguan, aging, per tim, per area/paket, SIR terbaru.
- [x] Laporan inspector di tab SIR: tabel Monitoring, Distribusi Inspeksi, dan Closing Performance hanya untuk `inspector`.
- [x] Ekspor PDF laporan inspector via `home.inspector-report.pdf`; tombol di kanan atas blok laporan; filter aktif ikut terkirim; akses hanya `inspector`.
- [x] Tab Memo: memo saya per status, ringkasan, per aspek, per kontraktor sensitif (hanya project_head), antrian/waktu tunggu persetujuan.
- [x] Blok antrean persetujuan di tab Memo hanya dirender untuk `project_head` dan itemnya difilter oleh `ApprovalService::canApprove()`.
- [x] Tab Proyek: checklist setup, ringkasan personel/tim.
- [x] Chart library: tidak ada dependency baru; grafik memakai bar CSS.
- [x] Lazy-load chart: tidak diperlukan karena tanpa library chart berat.
- [x] Filter bar: periode, tim, kategori, umur; status lewat drill-down KPI. Default grup = tim saya untuk inspector.

**File kandidat:**
- `resources/js/pages/home.tsx` (pecah komponen)
- `resources/js/components/dashboard/*` atau `components/home/*`
- `app/Http/Controllers/InspectionController.php`, `MemoController.php` (drill-down filter)

**Test:**
- Filter diterapkan dan validasi input.
- Role tidak melihat metrik sensitif yang dilarang.

### Tahap 6 — Drill-down, indeks, performa
- [x] Tambah filter daftar SIR/memo: `period`, `category`, `aging` sesuai kebutuhan drill-down; `contractor` tidak dipakai karena kartu kontraktor bukan tautan.
- [x] Pastikan jumlah klik KPI = jumlah daftar terfilter.
- [ ] Tambah indeks bila perlu: `inspections(project_id, group_id, status)`, `inspections(project_id, closed_at)`, `memos(project_id, approval_status, status)`, `project_user(project_id, role)`.
- [x] Hindari N+1 pada query utama; agregat ringan dilakukan sekali per permintaan.
- [x] `meta.generated_at` dan tombol muat ulang; polling tidak ditambahkan.

**Test:**
- Query count/assertion pada filter drill-down.
- Migration/index test bila pola repo ada.

### Tahap 7 — Navigasi per peran & UX final
- [x] Bottom nav per peran sesuai matriks.
- [x] FAB hanya untuk capability create yang diizinkan policy.
- [x] Tab Persetujuan untuk CM di mobile.
- [x] Empty state; loading/error mengikuti perilaku Inertia existing.
- [x] Aksesibilitas: label, kontras, tidak hanya warna (DB-12).

### Tahap 8 — Seeder demo & verifikasi
- [ ] Perluas `ConsupDemoSeeder`/`FindingDemoSeeder` atau tambah seeder Phase 7: memo draft/ditolak/pending/approved/terlambat, approval pending, grup kosong, kontraktor paket kerja, akun belum login.
- [x] Feature tests: home per peran, capability props, redirect dashboard, drill-down, filter, empty state.
- [x] Jalankan: `vendor/bin/pint --format agent`, test terdampak, `npx tsc --noEmit`, `npm run build`, full test sebelum selesai.

---

## 4. Peta File/Area yang Terpengaruh

| Area | File/dir |
|---|---|
| Route | `routes/web.php` |
| Backend home | `app/Http/Controllers/HomeController.php`, `app/Services/HomeService.php` |
| Shared props/capability | `app/Http/Middleware/HandleInertiaRequests.php` |
| Policy | `app/Policies/InspectionPolicy.php`, `MemoPolicy.php`, `ApprovalPolicy.php` (cek saja) |
| Frontend home | `resources/js/pages/home.tsx`, komponen `resources/js/components/home/*` atau `dashboard/*` |
| Nav | `resources/js/config/navigation.ts`, layout bottom/sidebar/topbar |
| Daftar drill-down | `InspectionController`, `MemoController`, halaman index findings/memos |
| Notifikasi | `NotificationViewService`, `notifications/index.tsx` (reuse) |
| DB | migration indeks baru bila perlu |
| Seed/test | `database/seeders/*`, `tests/Feature/*Home*`, `*Dashboard*` |

---

## 5. Risiko & Mitigasi

| Risiko | Mitigasi |
|---|---|
| Query agregat berat di home | Agregasi SQL terbatasi project, indeks, hindari load relasi besar, ukur sebelum cache |
| Perubahan definisi closing rate merusak ekspektasi | Kunci D5 dulu; tulis definisi di tooltip/label UI |
| Kebocoran data lintas peran/tim | Semua query scope project + role/group; test per role |
| FAB/tombol buat masih bocor | Capability dari policy/Gate, bukan hardcode role di banyak tempat |
| Chart dependency baru | Minta persetujuan sebelum tambah npm/composer dependency |
| `/dashboard` link lama rusak | Redirect, bukan hapus keras, kecuali D2 memutuskan hapus |

---

## 6. Strategi Verifikasi

```bash
# Format PHP
vendor/bin/pint --format agent

# Test terdampak Phase 7
DB_CONNECTION=mysql DB_DATABASE=jcm_consup_test php artisan test --compact tests/Feature/HomeAttentionTest.php

# Setelah ada test baru
DB_CONNECTION=mysql DB_DATABASE=jcm_consup_test php artisan test --compact tests/Feature/*Home* tests/Feature/*Dashboard* tests/Feature/NotificationControllerTest.php

# Frontend
npx tsc --noEmit
npm run build

# Sebelum selesai besar
DB_CONNECTION=mysql DB_DATABASE=jcm_consup_test php artisan test --compact
```

**Cek manual minimum:**
- Inspector: lihat T-I, tombol Buat tampil, tidak lihat antrian persetujuan CM.
- CM/project_head eligible: lihat T-C, tidak lihat tombol Buat (sesuai policy).
- Project Admin: lihat T-A/setup, tidak lihat tombol Buat (sesuai policy).
- Viewer: read-only, tidak ada aksi create, tidak ada KPI M-25, tidak ada notifikasi/antrean persetujuan.
- `/dashboard` mengikuti keputusan D2.
- KPI klik → daftar terfilter jumlahnya cocok.

---

## 7. Deliverable yang Diharapkan

1. Keputusan D1-D5 tercatat.
2. Izin Buat/FAB berbasis capability aktif dan tetap dijaga.
3. `/dashboard` dirapikan.
4. Home punya arsitektur service + peta blok per peran.
5. Zona A/B/C bertahap sesuai prioritas.
6. Drill-down, indeks, seeder demo, dan test lulus.
7. Pint, tsc, build, test hijau.

---

## 8. Catatan Perbaikan Bug (2026-12-09)

Audit alur approval, notifikasi, dan filter laporan menemukan:

1. **Filter drill-down hilang saat paginasi.** `findings/index.tsx` dan `memos/index.tsx` membangun ulang URL halaman hanya dari `status`, `search`, `group_scope`, dan `group_id`. Akibatnya `period`, `category`, dan `aging` yang dikirim dari KPI/dashboard terbuang saat pindah ke halaman 2, sehingga jumlah daftar tidak lagi cocok dengan angka KPI. Perbaikan: perluas tipe `Filters` dan `pageUrl` agar mempertahankan `period`, `category`, `aging` (dan `receipt` untuk memo).
2. **KPI M-29 "Tanda terima" tidak bisa ditelusuri.** Angka dihitung dari memo open tanpa `received_at`, tetapi tautan hanya mengirim `scope=published`; daftar tujuan menampilkan semua memo terbit. Perbaikan: tambah filter `receipt=pending` di `MemoController@index` dan kirim dari KPI M-29.
3. **Dua definisi `canDecide` berbeda.** `ApprovalService::canDecide()` memakai `updated_by ?? extra_data.last_updated_by`, sedangkan `MemoPolicy::canDecide()` memeriksa keduanya. Disatukan agar approver tidak dapat memutus memo yang ia sunting sendiri pada data lama.