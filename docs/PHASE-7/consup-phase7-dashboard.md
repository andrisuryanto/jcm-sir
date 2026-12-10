# CONSUP — Phase 7: Beranda & Dashboard (Konten per Peran)

**Versi:** 0.6 — revisi berdasarkan kode aktual setelah audit implementasi, penambahan laporan inspector, dan ekspor PDF.
**Status:** Dokumen kerja implementasi. Bagian **Aktual** menggambarkan kode saat ini; bagian **Target** menggambarkan desain yang belum diterapkan.
**Prasyarat:** Phase 1-6, termasuk notifikasi Phase 6.
**Di luar cakupan:** dashboard lintas proyek (portofolio), laporan harian/mingguan/bulanan, ekspor Excel, target/SLA yang dapat dikonfigurasi, prediksi, dan notifikasi ambang batas.

> Label **[Aktual]** = sesuai kode saat ini. Label **[Target]** = belum diterapkan. Label **[Prototipe]** = berasal dari dashboard Sheets. Label **[Asumsi]** = perlu keputusan. Label **[Usulan]** = usulan desain.

---

## 1. Tujuan & Keputusan

Satu halaman melayani dua kebutuhan: **apa yang harus saya lakukan sekarang** dan **bagaimana kondisi proyek**. Isi utama sudah berbeda per peran lewat grup T-I/T-C/T-A, KPI, dan tab analisis; matriks penuh §7 masih menjadi target penyempurnaan.

| # | Keputusan | Status |
|---|---|---|
| 1 | **Beranda = Dashboard**: targetnya satu halaman dan satu route `home` | **[Aktual]** `/` memakai `HomeController`; `/dashboard` redirect 301 ke `/` |
| 2 | Peran utama: **Admin Proyek, CM/Kepala Proyek, Inspector**; Koordinator dan Viewer mengikuti aturan turunan | **[Aktual sebagian]** kode memakai `project_admin`, `project_head`, `coordinator`, `inspector`, `viewer`, plus legacy `user`; konten peran utama sudah dibedakan |
| 3 | **CM = `project_head`**. Persetujuan memo hanya untuk `project_head` yang memenuhi syarat | **[Aktual]** sesuai `ApprovalService` dan `ApprovalPolicy`; KPI/antrean Beranda mengikuti `pendingCount()` |
| 4 | Semua anggota proyek dapat melihat data proyek; yang berbeda adalah blok dan filter | **[Aktual sebagian]** policy `viewAny` membolehkan anggota proyek; blok utama sudah per peran, sebagian analisis SIR masih ringkas lintas peran |
| 5 | Parity prototipe: total, open, closed, closing rate, distribusi kategori, dan closing performance per kategori | **[Aktual sebagian]** KPI dan ringkasan/tabel analisis sudah ada; grafik memakai bar CSS, pie/line Recharts belum |
| 6 | Setiap angka dapat diketuk menuju daftar yang terfilter sama | **[Aktual sebagian]** KPI dan item "Perlu perhatian" sudah punya tautan terfilter; label teks bebas belum semuanya diketuk |
| 7 | Hanya pintasan yang melakukan aksi; data di Beranda bersifat baca saja | **[Aktual sebagian]** halaman hanya menautkan ke halaman lain; membuka notifikasi menandainya dibaca |
| 8 | Blok per peran dikelola sebagai konfigurasi, bukan percabangan UI tersebar | **[Aktual sebagian]** `HomeService`, `attention()`, `kpis()`, dan `tabsFor()` memusatkan sebagian peta; registry konfigurasi penuh belum |
| 9 | Notifikasi Phase 6 menjadi sumber sebagian konten "Perlu perhatian" | **[Aktual]** `pending` dan `reopened` berasal dari notifikasi yang belum dibaca; `pending` hanya untuk `project_head` |

---

## 2. Referensi Prototipe **[Target]**

Dashboard Google Sheets memuat tiga blok:

| Blok | Isi | Contoh angka |
|---|---|---|
| Monitoring | Total SIR, Closed, Open, Closing Rate | 58 / 5 / 53 / sekitar 8,6% |
| Distribusi Inspeksi | Jumlah dan persentase per kategori, pie chart | Struktur 12, Arsitektur 32, MEP 11, HSE 3 |
| Closing Performance | Total, Closed, Open, Closing Rate per kategori | Struktur 0%, Arsitektur 6,25%, MEP 18,18%, HSE 33,33% |

Angka di atas adalah acuan visual, bukan angka seeder saat ini.

---

## 3. Kondisi Kode Aktual

### 3.1 Route dan halaman

| Route | Kondisi aktual |
|---|---|
| `GET /` → `home` | `HomeController@index` merender `home.tsx` dengan prop `attention` |
| `GET /dashboard` → `dashboard` | **[Aktual]** redirect 301 ke `/`; `dashboard.tsx` tidak dirender oleh route ini |
| `GET /approvals` → `approvals.index` | Kotak persetujuan untuk `project_head` yang memenuhi syarat |
| `GET /notifications` → `notifications.index` | Halaman notifikasi dengan filter Belum dibaca/Semua |
| `POST /notifications/{notification}/read` | Menandai satu notifikasi dibaca |
| `POST /notifications/read-all` | Menandai semua notifikasi dibaca |

### 3.2 Beranda saat ini

`resources/js/pages/home.tsx` saat ini memiliki:

1. Kartu sapaan: nama, NRP, jabatan, peran, kode proyek, dan waktu data diperbarui.
2. Tombol **Lanjutkan setup**, hanya bila proyek aktif berstatus `setup` dan `project_role === "project_admin"`.
3. Tombol **Buat SIR** dan **Buat memo**, mengikuti `can.create_inspection` dan `can.create_memo` dari shared prop Gate.
4. Bar filter: periode, lingkup tim, tim, kategori, umur SIR, serta tombol **Muat ulang**.
5. Kartu KPI per peran dan kartu **Perlu perhatian** dengan grup T-I/T-C/T-A.
6. Tab analisis: SIR, Memo, dan Proyek untuk `project_admin`.

Masalah yang tersisa:

| Masalah | Penjelasan |
|---|---|
| Grafik visual belum penuh | Grafik memakai bar CSS; pie/line Recharts dan lazy-load belum ada |
| Beberapa blok analisis belum benar-benar per peran | Matriks penuh §7 masih target; implementasi menyederhanakan sebagian blok SIR lintas peran |
| Seeder demo belum lengkap | Belum ada memo draft/ditolak/pending/terlambat, approver kosong, grup kosong, kontraktor, dan akun belum login di seeder khusus Phase 7 |

### 3.3 Isi "Perlu perhatian" saat ini

`HomeService::attention()` mengirim grup T-I/T-C/T-A per peran, masing-masing maksimal 5 item. Grup lama tetap tersedia untuk kompatibilitas:

| Grup lama | Sumber aktual | Filter/aturan |
|---|---|---|
| `overdue` | `Memo::forProject()->overdue()` | Memo `open` dengan tenggat terlewat; dihitung dari `coalesce(received_at, issued_at) + deadline_days` |
| `receipt` | `Memo::forProject()->open()` | `received_at` kosong, `issued_at <= Kemarin`, atau `issued_at` kosong dengan `created_at <= Kemarin`; tidak termasuk memo `overdue` |
| `pending` | Notifikasi `memo.submitted` belum dibaca | Hanya dikirim ke `project_head`; ditutup otomatis saat memo disetujui, ditolak, atau pengajuan dibatalkan |
| `reopened` | Notifikasi `inspection.reopened` belum dibaca | Diterima pembuat SIR dan anggota grup terkait, kecuali pelaku pembukaan kembali |

Grup peran:

| Peran | Grup | Catatan |
|---|---|---|
| Inspector/Koordinator | T-I1..T-I5 | Draft ditolak, draft belum diajukan, SIR dibuka kembali, memo terlambat, SIR open > 14 hari |
| CM/`project_head` | T-C1..T-C3 | Pengajuan pending, memo terlambat, SIR open > 14 hari |
| Admin Proyek | T-A1..T-A7 | Checklist, approver siap, tim, personel login, teks bebas, memo terlambat, SIR aging |
| Viewer | T-C1..T-C3 | T-C1 sengaja kosong; viewer tidak menerima antrean persetujuan |

Item berbasis notifikasi tetap menandai notifikasi dibaca saat dibuka; item dokumen langsung membuka detail memo/SIR. Empty state positif tampil bila tidak ada grup berisi item.

### 3.4 Notifikasi Phase 6 yang sudah dipakai

Notifikasi sudah diimplementasikan sebagai database notification:

- Event: `memo.submitted`, `memo.approved`, `memo.rejected`, `inspection.reopened`, `document.closed`, `memo.updated`, `memo.created`, `inspection.group_moved`.
- Pemicu dikirim setelah commit pada submit/approve/reject memo, buat/ubah/tutup memo, buka kembali SIR, tutup SIR, dan pindah grup SIR.
- Penerima untuk `memo.submitted` adalah user aktif yang benar-benar dapat menyetujui memo.
- Penerima lain: pembuat dokumen, pengirim pengajuan, `updated_by` yang tercatat saat keputusan, atau anggota grup SIR sesuai event.
- Pengirim sendiri, user nonaktif, dan bukan anggota proyek dikecualikan.
- Duplikat event/subjek/aktor dalam jendela 10 menit digabung dengan memperbarui notifikasi yang ada.
- Lonceng: popover desktop berisi 5 notifikasi terbaru, tautan halaman penuh di mobile, badge jumlah belum dibaca, "Tandai semua dibaca", dan polling 60 detik.
- Halaman notifikasi: filter Belum dibaca/Semua dan paginasi 10.
- `notifications.unread_count` dan `notifications.recent` tersedia sebagai shared prop Inertia.
- `pending_approvals_count` dihitung per pengajuan yang benar-benar dapat diputus pengguna (hasil `ApprovalService::canDecide()`); dipakai badge menu **Persetujuan**.
- Perintah `notifications:prune --days=90` dijadwalkan harian pukul 02:00 Asia/Jakarta; produksi perlu cron `schedule:run`.

Catatan migrasi: migration `2026_11_28_200731_create_notifications_table.php` ada di kode, tetapi tabel `notifications` belum tampak pada skema database yang diperiksa. Jalankan migrasi pada lingkungan yang belum menerapkannya sebelum menguji fitur notifikasi.

### 3.5 Navigasi saat ini

Menu utama:

| Item | Role |
|---|---|
| Beranda, Temuan, Memo | semua peran operasional |
| Persetujuan + badge | `project_head` |
| Ganti proyek, Profil | semua peran operasional |
| Pengaturan proyek | `project_admin` |
| Beranda/Proyek/Akun personel/Hak akses | `admin` sistem |

Bottom navigation sudah sebagian per peran:

- Inspector/Koordinator/Viewer: Beranda · Temuan · **[FAB Buat SIR bila diizinkan]** · Memo · Profil; FAB tidak tampil untuk viewer.
- `project_head`: Beranda · Temuan · **Persetujuan** · Memo · Profil; tidak ada FAB.
- `project_admin`: Beranda · Temuan · Memo · Profil · **Lainnya**; **Pengaturan proyek** tetap tersedia lewat menu utama/drawer.
- Admin sistem: Beranda · Proyek · **[FAB Tambah Proyek]** · User baru · Profil.
- FAB memakai `canCreateInspection` dari shared prop, bukan role statis.

---

## 4. Struktur Halaman

### Aktual

```mermaid
flowchart TD
    A(["Buka /"]) --> B["Ambil proyek aktif"]
    B --> C["HomeController -> HomeService: attention + KPI + analysis + meta"]
    C --> D["home.tsx: sapaan + filter + zona A/B/C"]
    D --> E["Ketuk item: buka daftar terfilter/detail atau tandai notifikasi dibaca"]
```

### Target

Tiga zona, berurutan dari atas:

| Zona | Nama | Fungsi |
|---|---|---|
| **A** | Untuk Anda | Aksi cepat dan daftar perhatian sesuai peran |
| **B** | Kondisi proyek | Kartu KPI, set berbeda per peran |
| **C** | Analisis | Tab grafik dan daftar rinci, berbeda per peran |

Di bagian atas: salam singkat, nama proyek, bar filter, dan teks "Diperbarui pukul HH:MM" dengan tombol muat ulang. Lonceng notifikasi tetap di topbar.

---

## 5. Konten per Peran

Bagian ini adalah **target**. Sub-bagian "Aktual" mencatat apa yang sudah tersedia.

### 5.1 Inspector

**Fokus target:** bertindak cepat dan menyelesaikan pekerjaan sendiri.
**Filter default target:** Tim saya.
**Aktual:** Beranda dan daftar SIR/memo memakai `group_scope=mine` sebagai default untuk Inspector; filter tim/kategori/umur tersedia di Beranda.

**Zona A target**

| ID | Item | Aktual |
|---|---|---|
| T-I1 | Memo saya ditolak CM, perlu revisi | **[Aktual]** grup T-I1 dari memo `created_by` dengan `approval_status=rejected` |
| T-I2 | Memo draft saya belum diajukan | **[Aktual]** grup T-I2 dari memo `created_by` dengan `approval_status=draft` |
| T-I3 | SIR dibuka kembali di tim saya | **[Aktual]** grup T-I3 dari notifikasi `inspection.reopened` yang belum dibaca |
| T-I4 | Memo (saya atau tim) terlambat | **[Aktual]** grup T-I4 dari `Memo::overdue()` mengikuti filter Beranda |
| T-I5 | SIR Open tim saya lebih dari 14 hari **[Keputusan: 14 hari]** | **[Aktual]** grup T-I5 dari SIR open dengan `inspected_at < 14 hari lalu` |

**Zona B:** SIR Open, SIR Closed, Closing rate tim, Memo terlambat, dan tanda terima. **[Aktual]**

**Zona C:** laporan inspector berupa tabel Monitoring (Total SIR, SIR Closed, SIR Open, Closing Rate), Distribusi Inspeksi (Kategori, Jumlah, Persentase), dan Closing Performance (Kategori, Total, Closed, Open, Closing Rate); ditambah distribusi kategori, aging SIR Open, tren mingguan, tim, area, paket, SIR terbaru; tab Memo per status dan "Memo saya"; tombol **Unduh PDF** di kanan atas blok laporan mengekspor ketiga tabel dengan filter aktif. **[Aktual]**

### 5.2 CM / Kepala Proyek (`project_head`)

**Fokus target:** keputusan dan penilaian kinerja. CM tidak membuat atau mengelola SIR/memo.
**Filter default target:** Semua tim.
**Aktual:** menu **Persetujuan**, badge, KPI M-25, dan tab bottom-nav Persetujuan sudah ada dan mengikuti pengajuan yang benar-benar dapat diputus; tombol Buat tidak tampil untuk role ini.

**Zona A target**

| ID | Item | Aktual |
|---|---|---|
| T-C1 | Pengajuan memo menunggu keputusan | **[Aktual]** notifikasi `pending`, KPI antrian, dan halaman `approvals.index` |
| T-C2 | Memo terlambat di proyek | **[Aktual]** grup T-C2 dan KPI M-22 |
| T-C3 | SIR Open lebih dari 14 hari | **[Aktual]** grup T-C3 dan ringkasan aging |

**Zona B:** Closing rate, SIR Open, Memo terlambat, dan Menunggu persetujuan tersedia sebagai KPI. **[Aktual]**

**Zona C:** closing performance per kategori, tren mingguan, aging, per tim, per area, per paket; ringkasan memo, aspek, kontraktor, antrian, dan waktu tunggu persetujuan tersedia sebagai tabel/bar CSS. **[Aktual sebagian: grafik visual Recharts belum ada]**

Catatan: metrik waktu tunggu persetujuan menampilkan kecepatan CM sendiri; ini disengaja untuk transparansi bila disetujui.

### 5.3 Admin Proyek (`project_admin`)

**Fokus target:** menyiapkan dan menjaga kesehatan proyek.
**Filter default target:** Semua tim.
**Aktual:** tombol **Lanjutkan setup**, grup T-A, KPI personel/tim/setup, dan tab Proyek tersedia; tombol Buat tidak tampil.

**Zona A target**

| ID | Item | Sumber data aktual |
|---|---|---|
| T-A1 | Checklist aktivasi belum lengkap | **[Aktual]** `ProjectSetupService::checklist()` ditampilkan di grup T-A1 dan tab Proyek |
| T-A2 | Belum ada approver memo yang memenuhi syarat | **[Aktual]** `approvalReady()` dan `eligibleApprovers()` di grup T-A2 |
| T-A3 | Tim tanpa anggota atau tanpa inspector aktif | **[Aktual]** agregat grup/`canCreateDocument()` di grup T-A3 |
| T-A4 | Personel belum pernah login | **[Aktual]** `users.last_login_at` di grup T-A4 |
| T-A5 | Master teks bebas perlu dirapikan | **[Aktual]** `work_name_needs_review` di grup T-A5 |
| T-A6 | Memo terlambat | **[Aktual]** turunan grup `overdue` |
| T-A7 | SIR open lebih dari 14 hari | **[Aktual]** turunan SIR aging |

**Zona B:** Personel aktif, Tim Inspeksi, SIR Open, Closing rate, Setup lengkap. **[Aktual]**

**Zona C:** tab Proyek berisi checklist, personel per peran, belum login, tim; tab SIR/Memo ringkas juga tersedia. **[Aktual]**

---

## 6. Peran Lain

| Peran | Perlakuan target | Keterangan aktual |
|---|---|---|
| **Koordinator** | Seperti Inspector, tetapi default Semua tim; boleh membuat SIR/memo; melihat data per kontraktor bila diizinkan | `coordinator` termasuk `canCreateDocument()`, FAB, dan grup T-I; kontraktor belum ditampilkan |
| **Viewer** | Seperti CM tanpa antrian persetujuan dan tanpa aksi | `viewer` tidak boleh membuat dokumen; KPI M-25, notifikasi `pending`, dan antrean persetujuan tidak ditampilkan |
| **Legacy `user`** | Tidak dipakai sebagai peran proyek baru | Masih ada di `operationalRoles` dan menjadi fallback peran; KPI mengikuti perlakuan viewer tanpa M-25 |
| **Peran ganda** | Gabungkan blok tanpa duplikasi; urutan: perhatian, lalu pintasan | Belum didukung; shared prop hanya mengirim satu `project_role` aktif |
| **Admin sistem** | Memakai `admin.dashboard` terpisah | Sudah ada ringkasan sistem lintas proyek |

---

## 7. Matriks Blok × Peran **[Target]**

`✓` = tampil, `–` = tidak, `(t)` = menyesuaikan Tim saya.

Matriks ini tetap menjadi target desain. Implementasi saat ini menyederhanakan sebagian blok analisis SIR: banyak ringkasan tampil lintas peran; pembatasan penuh perlu keputusan lanjutan. Pengecualian yang sudah dijaga: laporan inspector hanya untuk `inspector`, kontraktor hanya untuk `project_head`, dan antrean persetujuan hanya untuk `project_head` yang dapat memutus.

| Blok | Inspector | CM | Admin Proyek |
|---|:-:|:-:|:-:|
| Aksi cepat: Buat SIR | ✓ | – | – |
| Aksi cepat: Tambah personel, Atur proyek | – | – | ✓ |
| Perlu tindakan (katalog sesuai peran) | ✓ (T-I) | ✓ (T-C) | ✓ (T-A) |
| KPI proyek | ✓ (t) | ✓ | ✓ ringkas |
| KPI personel dan tim | – | – | ✓ |
| KPI menunggu persetujuan | – | ✓ | – |
| Tab Proyek | – | – | ✓ |
| Tab SIR: distribusi kategori | ✓ (t) | ✓ | ✓ |
| Tab SIR: laporan inspector (3 tabel) | ✓ (t) | – | – |
| Tab SIR: ekspor PDF laporan inspector | ✓ (t) | – | – |
| Tab SIR: closing performance per kategori | ✓ (t) | ✓ | ✓ |
| Tab SIR: tren mingguan | ✓ (t) | ✓ | – |
| Tab SIR: aging | ✓ (t) | ✓ | – |
| Tab SIR: per tim | – | ✓ | – |
| Tab SIR: per area dan paket | – | ✓ | – |
| Tab SIR: SIR terbaru | ✓ (t) | – | – |
| Tab Memo: memo saya per status | ✓ | – | – |
| Tab Memo: ringkasan memo | – | ✓ | ✓ |
| Tab Memo: per aspek | – | ✓ | – |
| Tab Memo: per kontraktor | – | ✓ | – |
| Tab Memo: antrian dan waktu tunggu persetujuan | – | ✓ | – |

---

## 8. Katalog Metrik

### 8.1 SIR

| ID | Metrik | Status | Catatan |
|---|---|---|---|
| M-01 | Total SIR | **[Aktual]** | KPI Beranda dan tabel Monitoring inspector; mengikuti filter periode/tim/kategori/umur |
| M-02 | SIR Open | **[Aktual]** | KPI Beranda dan tabel Monitoring inspector; drill-down `status=open` |
| M-03 | SIR Closed | **[Aktual]** | KPI Beranda dan tabel Monitoring inspector; drill-down `status=closed` |
| M-04 | Closing rate | **[Aktual]** | D5 dipakai: SIR closed dibagi kohort SIR yang dibuat pada periode terpilih; tampil juga di tabel Monitoring inspector |
| M-06 | Distribusi kategori | **[Aktual]** | Bar CSS dan tabel Distribusi Inspeksi inspector; klik menuju daftar terfilter |
| M-07 | Closing performance per kategori | **[Aktual]** | Bar CSS dan tabel Closing Performance inspector; tidak ada skor subjektif |
| M-08 | Tren mingguan | **[Aktual]** | Bar CSS berisi total/open/closed per minggu |
| M-09 | Waktu closing rata-rata | **[Target]** | `inspected_at` dan `closed_at` tersedia, belum ditampilkan di Beranda |
| M-10 | Aging SIR Open | **[Aktual]** | Batas 14 hari dipakai untuk T-I5/T-C3/T-A7 dan filter umur |
| M-11 | Per tim | **[Aktual]** | Ringkasan SIR per grup inspeksi |
| M-12 | Per area | **[Aktual]** | Ringkasan dari `work_area`/`work_area_id` |
| M-13 | Per paket pekerjaan | **[Aktual]** | Ringkasan dari `work_package_id` |
| M-14 | SIR terbaru | **[Aktual]** | 5 SIR terbaru di tab SIR |

### 8.2 Memo

| ID | Metrik | Status | Catatan |
|---|---|---|---|
| M-20 | Memo terbit | **[Aktual]** | Dihitung dari `document_number` tidak kosong |
| M-21 | Memo Open / Closed | **[Aktual]** | Ringkasan status tersedia |
| M-22 | Memo terlambat | **[Aktual]** | Item `overdue` dan KPI tersedia |
| M-23 | Per aspek | **[Aktual]** | Ringkasan per aspek tersedia |
| M-24 | Per kontraktor | **[Aktual, sensitif]** | Hanya untuk `project_head`; fallback `addressee` bila kontraktor kosong |
| M-25 | Antrian persetujuan | **[Aktual]** | Hanya untuk `project_head`; KPI memakai `ApprovalService::pendingCount()` |
| M-26 | Waktu tunggu persetujuan | **[Aktual sebagian]** | Rata-rata hingga 5 pengajuan teratas yang dapat diputus; analitik historis belum |
| M-27 | Memo saya per status | **[Aktual]** | Ringkasan `mine` per `approval_status` tersedia |
| M-28 | SIR dibuka kembali belum dibaca | **[Aktual]** | Notifikasi `inspection.reopened` dipakai di T-I3/Beranda |
| M-29 | Tanda terima belum dikonfirmasi | **[Aktual]** | Grup `receipt` dan KPI tersedia untuk Inspector/Koordinator |

### 8.3 Proyek

| ID | Metrik | Status | Catatan |
|---|---|---|---|
| M-30 | Personel aktif per peran | **[Aktual]** | KPI Admin Proyek dan tab Proyek |
| M-31 | Akun belum pernah login | **[Aktual]** | T-A4 dan tab Proyek |
| M-32 | Ringkasan tim | **[Aktual]** | KPI Admin Proyek, T-A3, dan tab Proyek |
| M-33 | Kelengkapan setup | **[Aktual]** | T-A1, KPI Admin Proyek, dan tab Proyek |

---

## 9. Filter & Drill-down

### Filter yang sudah ada

| Halaman | Parameter aktual |
|---|---|
| Daftar SIR | `status`, `search`, `group_scope=mine\|all`, `group_id`, `period`, `category`, `aging` |
| Daftar Memo | `scope=published\|draft`, `status=open\|closed\|draft\|pending\|rejected\|overdue`, `search`, `aspect`, `group_scope`, `group_id`, `period`, `category`, `aging` |
| Persetujuan | Hanya `pending`, urut tertua, tanpa filter tambahan |
| Notifikasi | `filter=unread\|all` |
| Beranda | `period`, `group_scope`, `group_id`, `category_id`, `aging` |

Default `group_scope` adalah `mine` untuk Inspector, `all` untuk peran lain.

### Target

| Filter | Pilihan | Default |
|---|---|---|
| Periode | 7 hari, 30 hari, Bulan ini, Semua | Semua **[Keputusan: D5 memakai periode kohort]** |
| Tim | Semua tim atau satu tim | Inspector: tim saya; CM dan Admin Proyek: semua |
| Kategori | Semua atau satu kategori | Semua |
| Umur/Status | Sesuai metrik | Sesuai blok |

Filter `period`, `category`, dan `aging` sudah didukung daftar SIR/memo. `contractor` masih **[Target]** dan sengaja tidak dipakai sebagai tautan.

### Target drill-down

| Elemen | Tujuan |
|---|---|
| SIR Open | Daftar SIR dengan status Open |
| Batang kategori | Daftar SIR dengan kategori tersebut |
| Baris tim/aging | Daftar SIR dengan tim atau rentang umur tersebut |
| Memo terlambat | Daftar memo dengan status `overdue` |
| Menunggu persetujuan | `approvals.index` |
| Item T-A | Langkah terkait di Pengaturan Proyek |
| Item T-I1 sampai T-I3 | Detail dokumen terkait |

KPI, bar kategori, baris tim, dan item "Perlu perhatian" sudah menautkan ke daftar terfilter/setara. Label area, paket, dan sebagian ringkasan memo masih target untuk drill-down yang sepadan.

---

## 10. Navigasi Bawah

### Aktual

Belum ada tab Dashboard karena menu Beranda sudah menuju `home`. Tombol Buat dan FAB memakai shared prop `can.create_inspection` dari Gate, sehingga mengikuti policy create SIR. Daftar tab sudah berbeda per peran dengan catatan: `project_head` mendapat tab Persetujuan, `project_admin` memakai tab **Lainnya** (Pengaturan tetap di menu utama), dan viewer tetap melihat Profil.

### Target

| Peran | Tab | Tombol tengah |
|---|---|---|
| Inspector | Beranda, Temuan, Memo, Profil | Buat SIR |
| Koordinator | Beranda, Temuan, Memo, Profil | Buat SIR |
| CM | Beranda, **Persetujuan**, Temuan, Memo | Tidak ada; Profil melalui menu |
| Admin Proyek | Beranda, Temuan, Memo, **Pengaturan** | Tidak ada |
| Viewer | Beranda, Temuan, Memo | Tidak ada |
| Admin sistem | Beranda, Proyek, User baru, Profil | Tambah Proyek |

Daftar tab per peran sebagian besar sudah diterapkan; selisih utama terhadap target adalah `project_admin` memakai **Lainnya** dan viewer masih memiliki tab Profil. Hak Buat tetap memakai hasil `Gate::allows('create', Inspection::class)` lewat shared prop `can.create_inspection`.

---

## 11. Aturan Bisnis

| ID | Aturan | Status |
|---|---|---|
| DB-01 | Halaman menampilkan data proyek aktif saja | **[Aktual]** `HomeController` 404 bila tidak ada proyek aktif |
| DB-02 | Anggota dapat melihat halaman; blok dan filter ditentukan peran | **[Aktual sebagian]** blok utama dan filter default sudah per peran; matriks penuh masih target |
| DB-03 | SIR terhapus lunak tidak dihitung; metrik memo memakai memo terbit kecuali pengecualian tertentu | **[Aktual sebagian]** model SIR dan Memo memakai soft delete; daftar memo membedakan published/draft |
| DB-04 | Closing rate = Closed dibagi total kohort SIR yang dibuat pada periode | **[Aktual]** D5 dipakai dan dinyatakan di UI |
| DB-05 | Setiap angka menuju daftar dengan jumlah sama | **[Aktual sebagian]** KPI utama dan item perhatian sudah; label ringkasan tertentu belum |
| DB-06 | Periode dan batas hari memakai Asia/Jakarta | **[Aktual]** timezone aplikasi sudah `Asia/Jakarta` |
| DB-07 | Umur SIR dihitung dari `inspected_at` sampai sekarang untuk SIR Open | **[Aktual]** bucket `<7`, `7–13`, `≥14` hari |
| DB-08 | Memo terlambat = Open dan melewati `coalesce(received_at, issued_at) + deadline_days` | **[Aktual]** `Memo::scopeOverdue()` |
| DB-09 | Waktu closing = `closed_at - inspected_at`, satu desimal, dengan jumlah sampel | **[Target]** belum ditampilkan di Beranda |
| DB-10 | Pembagi nol ditampilkan "-" dan data kosong punya pesan informatif | **[Aktual]** `rate()` mengembalikan `null` untuk pembagi nol |
| DB-11 | Angka dihitung saat halaman dibuka/dimuat ulang; tanpa cache di awal | **[Aktual]** ada "Diperbarui", tombol muat ulang, dan tanpa cache |
| DB-12 | Informasi tidak hanya bergantung pada warna | **[Aktual]** meter punya `aria-label`, legenda teks, dan badge status |
| DB-13 | Kategori, tim, dan aspek nonaktif tetap tampil pada data historis | **[Target]** |
| DB-14 | Halaman tidak mengubah data; aksi hanya pintasan | **[Aktual sebagian]** kecuali menandai notifikasi dibaca |
| DB-15 | `dashboard` dialihkan ke `home` atau dihapus | **[Aktual]** redirect 301 ke route `home` sudah ada |
| DB-16 | Peran ganda melihat gabungan blok tanpa duplikasi | **[Target]** |
| DB-17 | Perhatian hanya memuat item yang dapat ditindaklanjuti peran; kosong menampilkan pesan positif | **[Aktual]** grup T-I/T-C/T-A dan empty state positif |
| DB-18 | Tombol aksi mengikuti policy | **[Aktual sebagian]** Buat SIR/memo dan FAB mengikuti Gate; aksi admin lain belum dipetakan penuh |
| DB-19 | Peta blok per peran disimpan sebagai konfigurasi | **[Aktual sebagian]** terpusat di `HomeService`, bukan registry deklaratif penuh |
| DB-20 | M-24 hanya untuk CM dan Koordinator bila diizinkan | **[Aktual terbatas]** saat ini hanya `project_head`; koordinator belum diizinkan |
| DB-21 | `pending` dan `reopened` Beranda berasal dari notifikasi Phase 6 yang belum dibaca | **[Aktual]** `pending` hanya untuk `project_head` |
| DB-22 | Approver memo adalah `project_head` yang memenuhi `isEligibleMemoApprover()` | **[Aktual]** KPI/antrean memakai `ApprovalService::pendingCount()` |

---

## 12. Dampak Teknis

### 12.1 Backend

| Area | Kondisi aktual / target |
|---|---|
| Route | `/` memakai `HomeController`; `/dashboard` redirect 301 ke `/`; `/home/inspector-report/pdf` mengekspor laporan inspector |
| Sumber data Beranda | `HomeController` delegasi ke `HomeService`; query attention, KPI, analisis, dan filter terpusat di service |
| Ekspor PDF | `GenerateInspectorReportPdfAction`, `ExportInspectorReportRequest`, dan view `inspector-report` memakai `barryvdh/laravel-dompdf` yang sudah terpasang; hanya `inspector` |
| Notification | `NotificationResolver`, `NotificationRecipientResolver`, `NotificationViewService`, dan 8 event sudah ada |
| Blok per peran | **[Aktual sebagian]** `attention()`, `kpis()`, `memoAnalysis()`, `projectAnalysis()`, dan `tabsFor($role)` memusatkan peta; registry deklaratif penuh belum |
| Agregasi | **[Aktual]** `kpis()`, `sirAnalysis()`, `memoAnalysis()`, dan `projectAnalysis()` |
| Filter | **[Aktual sebagian]** `period`, `group`, `category`, `aging` divalidasi dan diterima daftar; `contractor` belum |
| Shared props | `notifications`, `pending_approvals_count`, `pending_temporary_passwords`, `can.create_inspection`, `can.create_memo`, dan `auth` sudah tersedia |
| Cache | Tidak dipakai; tambahkan hanya bila agregat mulai lambat |

Indeks yang sudah ada:

| Tabel | Indeks relevan yang sudah ada |
|---|---|
| `inspections` | `(project_id, status)`, `(project_id, category_id)`, `(project_id, group_id)`, `(project_id, inspected_at)`, `(project_id, work_area_id)`, `(project_id, work_package_id)` |
| `memos` | `(project_id, status)`, `(project_id, issued_at)`, `(inspection_id)` |
| `approvals` | `(project_id, status)` |
| `project_user` | primary `(project_id, user_id)` dan `(user_id)` |
| `notifications` (migration) | `(notifiable_id, read_at)`, `(subject_type, subject_id)`, `(project_id, created_at)` |

Indeks yang masih perlu ditambahkan bila implementasi Phase 7 memakai filter/agregat berat:

| Tabel | Indeks |
|---|---|
| `inspections` | `(project_id, group_id, status)`, `(project_id, closed_at)` |
| `memos` | `(project_id, approval_status, status)` |
| `project_user` | `(project_id, role)` |

Tidak ada tabel baru khusus Phase 7. Tabel `notifications` sudah menjadi bagian Phase 6.

### 12.2 Frontend

| Area | Kondisi aktual / target |
|---|---|
| Halaman | `home.tsx` merender sapaan, pintasan, filter, KPI, perhatian per peran, dan tab analisis |
| Notifikasi | `notification-bell.tsx`, `notifications/index.tsx`, dan `lib/notifications.ts` sudah ada |
| Komponen | Pintasan, kartu KPI, filter, `Meter`/bar CSS, `MiniList`, `ReportTable`, antrean persetujuan, checklist setup, dan tombol **Unduh PDF** sudah ada tanpa komponen UI baru terpisah |
| Grafik | **[Aktual sebagian]** bar CSS tanpa dependency baru; Recharts/shadcn lazy-load masih **[Target]** |
| Navigasi | **[Aktual sebagian]** `bottomNavItemsByRole`; FAB memakai `can.create_inspection` dari Gate |
| Keadaan kosong | **[Aktual]** pesan positif bila tidak ada perhatian |
| Skeleton | **[Target]** belum dipakai karena tidak ada deferred props |

### 12.3 Data demo saat ini

| Seed | Isi |
|---|---|
| `ConsupDemoSeeder` | Proyek AZUR aktif, admin sistem, 4 kategori SIR, 4 aspek memo, satu grup `Umum`, dan 5 personel: `project_admin`, `project_head` yang eligible, `coordinator`, dan 2 `inspector`. Inspector kedua belum pernah login |
| `FindingDemoSeeder` | 14 SIR dengan sebaran Struktur 3, Arsitektur 4, MEP 3, HSE 4; 4 Closed dan 10 Open; `inspected_at` acak 1-60 hari lalu |
| Tidak ada | Seeder memo, approval, kontraktor pada paket kerja, grup kosong, memo draft/ditolak/terlambat, dan pengajuan pending |

Untuk mendemonstrasikan seluruh target Phase 7, seeder perlu diperluas sesuai keputusan bagian 14.

### 12.4 Dampak ke fase lain

| Fase | Dampak |
|---|---|
| Phase 6 | Notifikasi sudah terintegrasi ke lonceng, halaman notifikasi, dan Beranda |
| Phase 5 | Zona "Untuk Anda" memakai grup T-I/T-C/T-A dari dokumen dan notifikasi |
| Phase 4 | Kotak persetujuan, KPI M-25, dan antrean CM sudah tampil di Beranda |
| Phase 3 | Checklist setup dan status approver sudah tampil di Beranda Admin Proyek |
| Phase 1 | Daftar SIR sudah menerima `period`, `category`, dan `aging` untuk drill-down |

---

## 13. Konsekuensi Keputusan Desain

| Keputusan | Manfaat | Konsekuensi |
|---|---|---|
| Beranda = Dashboard | Satu tujuan utama | `/dashboard` sudah redirect 301; link/bookmark lama tetap aman |
| Konten per peran lewat konfigurasi | Mudah menambah peran | Perlu registri dan peta blok yang dirawat |
| Hak lihat luas, tampilan berbeda | Transparansi tetap terjaga | Pengguna bisa melihat data tim lain lewat filter |
| Closing rate kohort | Mendekati angka prototipe | Tidak menggambarkan jumlah yang ditutup pada periode berjalan |
| CM tanpa tombol Buat | Sesuai pemisahan tugas | Tombol, FAB, dan tab Persetujuan sudah mengikuti capability Gate |
| Admin Proyek tanpa tugas SIR | Sesuai policy create saat ini | Perlu keputusan bila Admin Proyek boleh membuat SIR |
| Navigasi per peran | Lebih relevan di HP | `project_admin` memakai **Lainnya**, bukan tab Pengaturan langsung |
| Tanpa cache | Angka selalu segar | Query agregat perlu indeks dan pemantauan |
| Per kontraktor dibatasi | Menjaga sensitivitas | Perlu aturan tegas untuk Koordinator |

---

## 14. Pertanyaan Terbuka

D1-D5 sudah diputuskan pada `consup-phase7-implementation-plan.md`: policy create saat ini dipakai, `/dashboard` redirect permanen, metrik faktual tanpa skor, koordinator/viewer mengikuti perlakuan minimal, dan closing rate memakai kohort periode.

1. Apakah policy create SIR/memo akan diubah sehingga capability Gate perlu disesuaikan? **[D1: tidak untuk Phase 7]**
2. Apakah redirect 301 `/dashboard` akan diubah menjadi penghapusan route? **[D2: tidak]**
3. Metrik mana yang benar-benar dipakai atasan untuk menilai kinerja proyek? **[D3: jumlah selesai + ketepatan waktu/overdue]**
4. Apakah koordinator dan viewer sudah dipakai, atau hanya peran cadangan? **[D4: perlakuan minimal sesuai policy]**
5. Apakah closing rate memakai kohort SIR yang dibuat pada periode, atau jumlah yang ditutup pada periode? **[D5: kohort dibuat]**
6. Berapa batas aging yang bermakna di lapangan: 3, 7, 14 hari, atau nilai lain? **[Dipakai sementara: 14 hari]**
7. Siapa yang boleh melihat metrik per kontraktor?
8. Adakah target closing rate atau SLA yang perlu ditandai?
9. Perlukah dashboard lintas proyek untuk direksi atau admin sistem?
10. Perlukah ekspor PDF/Excel dengan kop proyek seperti prototipe?
11. Apakah akan ada status Dibatalkan pada SIR? Jika ya, apakah dikecualikan dari closing rate?

---

## 15. Langkah Pengerjaan

1. **[Selesai]** Putuskan D1-D5 dan kunci definisi metrik.
2. **[Selesai]** Tombol Buat dan FAB memakai `can.create_inspection`/`can.create_memo` dari Gate.
3. **[Selesai]** Redirect `/dashboard` permanen ke `home`.
4. **[Aktual sebagian]** Peta blok terpusat di `HomeService`; registry deklaratif penuh belum.
5. **[Selesai]** KPI parity M-01..M-07 tersedia sebagai zona B.
6. **[Target]** Tambahkan grafik visual lazy-load bila disetujui; saat ini bar CSS.
7. **[Selesai]** Grup "Perlu perhatian" memakai T-I/T-C/T-A dengan empty state positif.
8. **[Aktual sebagian]** Filter `period`/`category`/`aging` dan drill-down sudah; indeks tambahan belum.
9. **[Aktual sebagian]** Bottom nav per peran sudah, dengan selisih `project_admin` memakai **Lainnya**.
10. **[Target]** Perluas seeder demo agar semua peran memiliki isi: memo draft/ditolak/terbit/terlambat, approval pending, grup kosong, kontraktor, dan akun belum login.
11. **[Selesai]** Test feature untuk route `home`, izin tombol, filter, drill-down, peran, dan approval KPI tersedia.
12. **[Target]** Opsional: ekspor ringkasan PDF dengan kop proyek.
