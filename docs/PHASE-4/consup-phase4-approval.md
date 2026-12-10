# CONSUP — Phase 4: Sistem Persetujuan (Approval) Satu Tingkat

**Status:** Keputusan inti disepakati. Alur penerbitan memo, approver, dan bukti PDF menjadi acuan implementasi; detail operasional yang masih bertanda **[Asumsi]** perlu divalidasi saat technical planning.
**Prasyarat:** Phase 1 (SIR), Phase 2 (Memo turunan SIR), Phase 3 (onboarding proyek dan personel).
**Di luar cakupan Phase 4:** persetujuan bertingkat, persetujuan untuk dokumen selain memo, tanda tangan digital, notifikasi push, pendelegasian otomatis saat approver berhalangan.

> Label **[Asumsi]** = dugaan yang perlu dikonfirmasi. Label **[Disepakati]** = disepakati sementara dalam diskusi.

---

## 1. Keputusan Awal

| # | Keputusan | Status |
|---|---|---|
| 1 | Persetujuan **satu tingkat** sudah cukup untuk tahap ini | Disepakati |
| 2 | Cakupan awal: **Memo** saja (surat resmi ke kontraktor) | Disepakati |
| 3 | Approver adalah **CM / Kepala Proyek**, diturunkan dari jabatan HRIS level 3 dengan `leadership_role = project_head`, lalu diberi peran proyek `project_head` | Disepakati |
| 4 | Persetujuan adalah **konfigurasi per proyek** (wajib atau tidak) | Disepakati |
| 5 | **Status persetujuan terpisah** dari status Open/Closed | Disepakati |
| 6 | Memo yang disetujui **terkunci**; koreksi lewat memo susulan | Disepakati |
| 7 | **Nomor resmi diberikan saat disetujui**, bukan saat disimpan | Disepakati |
| 8 | Pembuat **tidak boleh menyetujui** dokumennya sendiri | Disepakati |

Mesin persetujuan dibuat **generik** (relasi polimorfik ke dokumen) sehingga dokumen lain, misalnya penutupan SIR atau laporan berkala, bisa dipasang kemudian tanpa merombak.

> Level jabatan mengacu ke data aktual `JobTitleSeeder.php` di `jcm-master`: **1** Board/Komisaris/Direksi, **2** Kepala Divisi/Biro/Wakil, **3** CM/Deputy CM/Kepala Bagian, **4** karyawan biasa (Inspector, Staff, dll.). Docblock seeder yang menyebut level 6–9 tidak sesuai dengan data dan tidak dipakai.

---

## 2. Peran & Hak Akses

Peran baru: **`project_head`** (CM/Kepala Proyek), ditambahkan ke peran proyek (`project_admin`, `coordinator`, `inspector`, `viewer`). Peran ini bukan input bebas: hanya anggota dengan `job_title_level = 3` dan `leadership_role = project_head` dari master jabatan HRIS yang boleh memegangnya. Admin Proyek (pemegang setup) dan `project_head` bisa orang yang sama, bisa berbeda.

Level 1–2 berada di luar keanggotaan proyek. Level 4 adalah pelaksana (Inspector/Staff) dan tidak boleh menjadi approver. Deputy CM (`project_deputy`, level 3) adalah pengganti alami bila CM berhalangan, tetapi tetap diberi peran proyek `project_head` saat bertindak sebagai approver.

| Tindakan | Admin sistem | Admin proyek | Project head (CM) | Koordinator | Inspector | Viewer |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| Atur kewajiban persetujuan di setup proyek | ✓ | ✓ | – | – | – | – |
| Tetapkan approver `project_head` dari personel level 3 ber-`leadership_role` `project_head`/`project_deputy` | ✓ | ✓ | – | – | – | – |
| Ajukan memo untuk persetujuan | – | ✓ | – | ✓ | ✓ | – |
| Batalkan pengajuan sendiri (saat menunggu) | – | pembuat | – | pembuat | pembuat | – |
| Setujui / tolak memo | – | – | ✓ | – | – | – |
| Lihat kotak masuk "Perlu persetujuan" | – | – | ✓ | – | – | – |
| Lihat riwayat persetujuan | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

Catatan: jika seseorang memegang dua peran di proyek (mis. Admin Proyek sekaligus project head), hak akses digabung, namun aturan "tidak boleh menyetujui dokumen sendiri" tetap berlaku. Admin sistem sengaja **tidak** dapat menyetujui atas nama CM (pemisahan tugas); bila CM berhalangan, solusinya menunjuk Deputy CM (`project_deputy`, level 3) atau `project_head` lain sebagai pengganti.

---

## 3. Flow Persetujuan Memo

```mermaid
flowchart TD
    subgraph INS["Pembuat memo"]
        A(["Buat memo dari SIR"]) --> B["Simpan sebagai Draft"]
        B --> C{"Proyek mewajibkan persetujuan?"}
        C -- Tidak --> T["Terbitkan langsung"]
        C -- Ya --> D["Ajukan persetujuan"]
        R["Perbaiki sesuai catatan penolakan"] --> D
        S["Bagikan PDF final ke kontraktor"]
    end

    subgraph SYS["Sistem"]
        E["Status Menunggu, masuk kotak masuk CM"]
        F["Beri nomor resmi, kunci isi, buat PDF final, catat log"]
    end

    subgraph CM["CM / Kepala Proyek"]
        G["Buka kotak masuk dan pratinjau PDF draft"] --> H{"Keputusan"}
        H -- Setujui --> I["Setujui, catatan opsional"]
        H -- Tolak --> J["Tolak, catatan wajib"]
    end

    D --> E --> G
    E -.->|dibatalkan pembuat| B
    I --> F --> S
    T --> F
    J --> R
```

### 3.1 Status persetujuan memo

```mermaid
stateDiagram-v2
    [*] --> Draft: Memo dibuat dari SIR
    Draft --> Pending: Diajukan
    Pending --> Draft: Dibatalkan pembuat
    Pending --> Approved: Disetujui project head
    Pending --> Rejected: Ditolak dengan catatan
    Rejected --> Pending: Direvisi dan diajukan ulang
    Approved --> [*]
```

Jika proyek **tidak** mewajibkan persetujuan, memo langsung berstatus `not_required` saat diterbitkan, dan perilaku Phase 2 berjalan seperti semula.

### 3.2 Hubungan dengan siklus Open/Closed

Status persetujuan hanya menentukan **apakah memo sudah resmi terbit**. Siklus Open → Closed (Phase 2) hanya berlaku untuk memo yang sudah terbit (`approved` atau `not_required`).

| Status persetujuan | Bernomor | Masuk daftar/dashboard memo terbit | Bisa di-closing | PDF |
|---|:-:|:-:|:-:|---|
| Draft | Tidak | Tidak | Tidak | Pratinjau berlabel DRAFT |
| Pending | Tidak | Tidak | Tidak | Pratinjau berlabel MENUNGGU PERSETUJUAN |
| Rejected | Tidak | Tidak | Tidak | Pratinjau berlabel DRAFT |
| Approved / not_required | Ya | Ya | Ya | PDF final; `approved` memuat blok teks persetujuan + QR verifikasi, `not_required` hanya blok penerbitan |

---

## 4. Halaman Phase 4

| Halaman | Peran | Fungsi |
|---|---|---|
| Setup proyek, tab **Persetujuan** | Admin Proyek | Toggle wajib/tidak untuk memo; pilih approver dari personel level 3 yang memenuhi syarat (default CM/`project_head`) |
| Detail memo (ubah) | Semua anggota | Lencana status persetujuan; tombol **Ajukan**, **Batalkan pengajuan**, **Revisi**; catatan penolakan; riwayat persetujuan |
| Kotak masuk **Perlu persetujuan** | Project head | Daftar memo berstatus Pending, urut terlama, menampilkan lama menunggu |
| Halaman keputusan | Project head | Pratinjau PDF, tombol **Setujui** dan **Tolak** |
| Navigasi (ubah) | Project head | Item "Persetujuan" dengan penanda jumlah memo menunggu |
| Verifikasi QR | Publik | Halaman ringkas hasil verifikasi memo `approved` sesuai BA-17 |

Catatan mobile-first untuk approver:
- Tombol **Setujui** dan **Tolak** menempel di bawah layar; **Tolak** membuka drawer dengan isian catatan wajib; **Setujui** meminta konfirmasi singkat.
- Pratinjau PDF harus nyaman dibaca di HP (tampilan per halaman, bisa diperbesar).
- Tanpa notifikasi push di tahap ini, penanda jumlah di navigasi adalah petunjuk utama; pengajuan juga dapat diberitahukan manual (mis. lewat WhatsApp).

---

## 5. Aturan Bisnis Phase 4

| ID | Aturan | Status |
|---|---|---|
| BA-01 | Persetujuan satu tingkat; approver adalah anggota proyek level 3 ber-`leadership_role` `project_head` yang memegang peran proyek `project_head` (salah satu cukup) | Disepakati |
| BA-02 | Cakupan awal hanya memo | Disepakati |
| BA-03 | Kewajiban persetujuan memo diatur per proyek; default **wajib** | Disepakati |
| BA-04 | Memo Draft/Pending/Rejected tidak bernomor resmi, tidak masuk daftar/dashboard memo terbit, dan PDF-nya berlabel DRAFT | Disepakati |
| BA-05 | Nomor resmi diberikan saat disetujui (atau saat diterbitkan bila tidak wajib persetujuan), **dalam transaksi yang sama** dengan perubahan status | Disepakati |
| BA-06 | Penolakan wajib catatan; persetujuan boleh tanpa catatan | Rekomendasi |
| BA-07 | Pembuat tidak dapat menyetujui atau menolak dokumennya sendiri | Disepakati |
| BA-08 | Hanya satu pengajuan aktif per dokumen; selama Pending isi tidak dapat diubah; pembuat dapat membatalkan (kembali ke Draft) | Rekomendasi |
| BA-09 | Memo yang disetujui terkunci; koreksi lewat memo susulan (BM-02) | Disepakati |
| BA-10 | Siklus Open/Closed, tenggat, dan closing hanya berlaku untuk memo terbit | Disepakati |
| BA-11 | "Tanggal dikeluarkan" memo otomatis sama dengan tanggal disetujui (atau tanggal diterbitkan bila tidak wajib persetujuan) | Disepakati |
| BA-12 | Setiap pengajuan dan keputusan dicatat (siapa, kapan, catatan, putaran); riwayat tidak dihapus | Rekomendasi |
| BA-13 | Nama, jabatan proyek, judul jabatan HRIS, dan level jabatan approver disimpan sebagai salinan saat keputusan | Disepakati |
| BA-14 | Jika persetujuan diwajibkan, proyek harus punya minimal satu anggota level 3 ber-`leadership_role` `project_head` yang memegang peran proyek `project_head` (syarat aktivasi); `project_head` terakhir tidak dapat dikeluarkan atau diturunkan. Level 4 dan level 1–2 tidak memenuhi syarat | Disepakati |
| BA-15 | Admin sistem tidak menyetujui memo atas nama CM; pengganti diambil dari level 3 ber-`leadership_role` `project_deputy` (Deputy CM) atau `project_head` lain, lalu diberi peran proyek `project_head` | Disepakati |
| BA-16 | Memo yang belum terbit tidak menghalangi penutupan SIR; pengajuan memo hanya dapat dilakukan selama SIR masih Open | Disepakati |
| BA-17 | Bukti PDF `approved` memuat blok teks approver dan QR verifikasi; halaman verifikasi menampilkan nomor memo, proyek, status, nama/jabatan approver, dan tanggal persetujuan tanpa isi memo | Disepakati |
| BA-18 | Pengajuan memo dapat dilakukan oleh Inspector, Koordinator, dan Admin Proyek; Project head dan Viewer tidak mengajukan | Disepakati |

---

## 6. Perubahan Skema Database

### 6.1 ERD (bagian baru)

```mermaid
erDiagram
    PROJECTS ||--o{ APPROVAL_SETTINGS : "mengatur"
    PROJECTS ||--o{ APPROVALS : "berisi"
    MEMOS ||--o{ APPROVALS : "diajukan sebagai"
    USERS ||--o{ APPROVALS : "mengajukan dan memutuskan"

    APPROVAL_SETTINGS {
        bigint id PK
        bigint project_id FK
        string document_type "memo"
        boolean is_required
        string approver_role "project_head"
    }
    APPROVALS {
        bigint id PK
        bigint project_id FK
        string approvable_type
        bigint approvable_id
        smallint round
        string status "pending, approved, rejected, cancelled"
        bigint submitted_by FK
        datetime submitted_at
        bigint decided_by FK
        datetime decided_at
        text decision_note
    }
```

### 6.2 Tabel baru

#### `approval_settings`

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| project_id | FK → projects | | |
| document_type | varchar(30) | | Awal: `memo` |
| is_required | boolean | | Default `true` |
| approver_role | varchar(20) | | Default `project_head`; diturunkan dari `leadership_role` HRIS |
| created_at, updated_at | | | |

Unik `(project_id, document_type)`. Dibuat otomatis (default) saat proyek dibuat; jika baris belum ada, dianggap memakai nilai default.

#### `approvals` (satu baris per pengajuan)

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| project_id | FK → projects | | |
| approvable_type | varchar(60) | | Polimorfik, awal: memo |
| approvable_id | bigint unsigned | | |
| round | smallint unsigned | | Nomor putaran pengajuan, mulai dari 1 |
| status | varchar(20) | | `pending`, `approved`, `rejected`, `cancelled` (PHP enum) |
| submitted_by | FK → users | | |
| submitted_at | datetime | | |
| decided_by | FK → users | Ya | Terisi saat diputuskan |
| decided_at | datetime | Ya | |
| decision_note | text | Ya | Wajib saat `rejected` (BA-06) |
| verification_token | varchar(64) | Ya | Token unik untuk QR verifikasi (BA-17), diisi saat `approved` |
| approver_name | varchar(100) | Ya | Salinan nama saat keputusan (BA-13) |
| approver_position | varchar(100) | Ya | Salinan jabatan di proyek saat keputusan |
| approver_job_title | varchar(100) | Ya | Salinan judul jabatan HRIS saat keputusan (BA-13) |
| approver_job_title_level | tinyint unsigned | Ya | Salinan level jabatan saat keputusan, mis. 3 (BA-13) |
| created_at, updated_at | | | |

Unik `(approvable_type, approvable_id, round)` dan unik `verification_token` untuk baris yang tidak null. Indeks `(project_id, status)` untuk kotak masuk approver. Satu pengajuan `pending` per dokumen ditegakkan oleh logika aplikasi dalam transaksi (BA-08).

### 6.3 Perubahan pada tabel yang sudah ada

| Tabel | Perubahan | Alasan |
|---|---|---|
| `memos` | Tambah `approval_status` `varchar(20)`: `draft`, `pending`, `approved`, `rejected`, `not_required`. Default `draft` | Status persetujuan terpisah dari `status` Open/Closed |
| `memos` | `document_number` menjadi **nullable** (diisi saat disetujui/diterbitkan) | BA-05. Kunci unik `(project_id, document_number)` tetap berlaku; beberapa nilai NULL diperbolehkan |
| `memos` | `issued_at` diisi saat disetujui/diterbitkan, bukan saat disimpan | BA-11 |
| `project_user` | Nilai `role` bertambah: `project_head`, hanya untuk anggota dengan `job_title_level = 3` dan `leadership_role` `project_head`/`project_deputy` | Peran approver |

### 6.4 Dampak ke Phase 2 dan 3

| Area | Dampak |
|---|---|
| **Phase 2: alur memo** | "Simpan memo" menjadi "Simpan draft"; penerbitan terjadi lewat persetujuan (atau langsung bila tidak wajib). BM-04 dan penomoran bergeser ke saat terbit |
| **Phase 2: daftar & dashboard** | Hanya menghitung memo terbit (`approved`/`not_required`); tambah ringkasan jumlah memo menunggu |
| **Phase 2: tenggat** | Tenggat dihitung dari tanggal diterima kontraktor atau tanggal dikeluarkan (kini = tanggal disetujui) |
| **Phase 3: peran** | Tambah `project_head` ke `ProjectRole`, matriks hak akses, dan langkah tambah personel; validasi `job_title_level = 3` + `leadership_role` `project_head`/`project_deputy` |
| **Phase 3: checklist aktivasi** | Tambah syarat: minimal satu anggota level 3 ber-`leadership_role` `project_head` memegang peran `project_head` bila persetujuan memo diwajibkan (BA-14) |
| **Phase 3: setup proyek** | Tambah tab **Persetujuan** pada halaman Pengaturan proyek |

### 6.5 Dampak ke kode

| Area | Perubahan |
|---|---|
| Enum | `ProjectRole::ProjectHead`; `JobTitleLevel` (1–4) dipakai untuk validasi approver; enum baru `ApprovalStatus` (memo) dan `ApprovalDecision` (pending/approved/rejected/cancelled) |
| Service | `ApprovalService` dengan operasi `submit`, `approve`, `reject`, `cancel`; semuanya dalam transaksi. `approve` sekaligus memanggil `DocumentNumberService`, mengisi `issued_at`, dan mengunci memo |
| Policy | `MemoPolicy`: `submit`, `cancel`, `approve`, `update` (ditolak bila Pending/Approved). Aturan BA-07 dan BA-15 di sini |
| Query | Daftar dan dashboard memo difilter ke memo terbit; kotak masuk approver difilter `pending` di proyek aktif |
| Shared props | Tambah `pending_approvals_count` untuk `project_head` |
| Navigasi frontend | `NavItem` perlu dukungan **lencana jumlah**; item "Persetujuan" hanya untuk `project_head` |
| PDF | Watermark/label status pada draft dan pending; blok "Disetujui oleh (nama, jabatan, tanggal)" + QR verifikasi pada PDF final yang disetujui |

---

## 7. Konsekuensi Keputusan Desain

| Keputusan | Manfaat | Konsekuensi |
|---|---|---|
| Satu tingkat persetujuan | Sederhana, cepat diimplementasi | Proyek yang butuh pemeriksaan bertingkat harus menunggu perluasan (struktur data sudah menyisakan ruang lewat `round` dan polimorfik) |
| Status persetujuan terpisah dari Open/Closed | Tidak ada ledakan status; logika tenggat dan closing tidak berubah | Query harus selalu mempertimbangkan dua dimensi status |
| Nomor resmi saat disetujui | Urutan nomor bebas celah dari draft yang ditolak | Draft tidak punya nomor; pengguna yang terbiasa menomori di awal perlu penjelasan |
| Memo disetujui terkunci | Integritas dan keterlacakan dokumen resmi | Salah ketik setelah disetujui harus lewat memo susulan |
| Approver berdasarkan peran, bukan orang tertentu | Fleksibel bila CM berganti atau ada wakil | Siapa pun dengan peran itu dapat menyetujui; pemisahan wewenang diatur lewat penunjukan peran |
| Admin sistem tidak dapat menyetujui | Pemisahan tugas | CM yang berhalangan tanpa wakil menghambat penerbitan memo |
| Tanpa notifikasi push | Tidak butuh infrastruktur tambahan | Approver harus membuka aplikasi; pemberitahuan manual lewat WhatsApp |
| QR verifikasi | Kontraktor dapat mengecek keaslian memo tanpa login | Butuh token unik, halaman publik, dan batasan data yang ditampilkan |
| Mesin persetujuan polimorfik | Dokumen lain dapat dipasang kemudian | Sedikit lebih abstrak dibanding kolom khusus di memo |

---

## 8. Status Pertanyaan Terbuka

1. **Dokumen lain yang perlu persetujuan CM:** diputuskan hanya memo untuk Phase 4. Penutupan SIR dan dokumen lain tidak masuk cakupan.
2. **Jika CM berhalangan:** Deputy CM (`project_deputy`, level 3) atau `project_head` lain ditunjuk manual ke peran proyek `project_head`; tidak ada pengalihan otomatis.
3. **Bukti persetujuan di PDF:** blok teks ditambah QR verifikasi (BA-17), tanpa gambar tanda tangan.
4. **Pemeriksaan sebelum CM:** tidak ada di Phase 4; persetujuan tetap satu tingkat.
5. **Memo terbit dibatalkan/void:** tidak disediakan; koreksi memakai memo susulan sesuai BM-02.
6. **Memo tanpa CM:** tersedia toggle per proyek dengan default wajib untuk proyek baru (BA-03). Jika dimatikan, status `not_required` dan tanpa QR persetujuan. Proyek existing yang saat migrasi belum memiliki `project_head` eligible boleh tetap `not_required` agar memo lama tidak macet.
7. **Batas waktu menunggu dan pengingat otomatis:** belum masuk cakupan Phase 4; dicatat untuk fase berikutnya.
8. **Edit saat menunggu persetujuan:** BA-08 tetap menjadi acuan—pembuat membatalkan pengajuan terlebih dahulu, lalu mengubah memo dan mengajukan ulang.

## 9. Langkah Pengerjaan Phase 4

1. Keputusan utama selesai; validasi detail BA-08 saat technical planning.
2. Migration: `approval_settings`, `approvals` termasuk `verification_token`, serta perubahan `memos` dan nilai peran di `project_user`.
3. Enum, model, `ApprovalService`, dan `MemoPolicy`.
4. Ubah alur penerbitan memo Phase 2: draft vs terbit, nomor saat disetujui.
5. Halaman: tab setup Persetujuan, tombol dan riwayat di detail memo, kotak masuk, halaman keputusan, lencana navigasi.
6. PDF: label draft/menunggu, blok teks persetujuan, QR verifikasi, dan halaman verifikasi publik.
7. Dashboard: hanya memo terbit, ringkasan jumlah menunggu.
8. Test: BA-03, BA-05, BA-07, BA-08, BA-09, BA-10, BA-13, BA-14, BA-15, BA-16, BA-17, BA-18, validasi level 3, dan alur tolak → revisi → setujui.
