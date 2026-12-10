# CONSUP — Aturan Akses & Kepemilikan Data (Lintas Fase)

**Penempatan:** Aturan kelompok dan hak kelola ditunda ke fase terpisah setelah Phase 4. Phase 4 hanya mengerjakan persetujuan memo sesuai `consup-phase4-approval.md`.  
**Rencana teknis:** `docs/PHASE-5/plan-inspection-groups-implementation.md`.  
**Berlaku untuk:** SIR (Phase 1), Memo (Phase 2), peran proyek (Phase 3), persetujuan (Phase 4).
**Di luar cakupan:** kelompok bertingkat, berbagi dokumen lintas kelompok secara khusus, akses kontraktor.

> Label **[Disepakati]** = keputusan dalam diskusi. Label **[Asumsi]** = dugaan yang perlu dikonfirmasi.

---

## 1. Keputusan

| #   | Keputusan                                                                                                         | Status               |
| --- | ----------------------------------------------------------------------------------------------------------------- | -------------------- |
| 1   | Semua anggota proyek **dapat melihat** seluruh SIR dan memo proyek, termasuk milik kelompok lain                  | Disepakati           |
| 2   | **Mengelola** SIR hanya oleh **pembuat** dan **anggota kelompok yang sama**                                       | Disepakati           |
| 3   | **Koordinator** boleh mengelola sebagai **cadangan** di seluruh kelompok proyek                                   | Disepakati           |
| 4   | **CM (Kepala Proyek)** tidak membuat dan tidak mengelola SIR maupun memo; hanya melihat dan **menyetujui memo**   | Disepakati (koreksi) |
| 5   | Inspector bekerja dalam **kelompok** (per site atau per bidang); satu inspector boleh di lebih dari satu kelompok | Disepakati           |
| 6   | Memo **mewarisi kelompok** dari SIR asalnya                                                                       | Rekomendasi          |
| 7   | Tampilan daftar default difilter ke **kelompok saya**; filter "Semua" selalu tersedia                             | Rekomendasi          |

"Mengelola" berarti: mengubah isi, menambah/menghapus foto, menutup, membuat memo dari SIR, serta mengubah dan mengajukan memo.

---

## 2. Konsep Kelompok

- **Kelompok** adalah label per proyek, misalnya "Site A - Struktur" atau "Site B - MEP". Boleh berdasarkan site, bidang, atau keduanya.
- Setiap proyek otomatis punya kelompok **"Umum"**. Selama belum ada kelompok lain, setiap inspector baru otomatis masuk ke "Umum", sehingga aturan akses berjalan sama tanpa kasus khusus. Setelah Admin Proyek membuat kelompok lain, penambahan otomatis berhenti.
- Setiap SIR memiliki **satu kelompok**, default dari kelompok pembuatnya (dipilih manual bila pembuat tergabung di beberapa kelompok).
- Kolaborasi lintas kelompok ditangani oleh dua hal: SIR terlihat oleh semua, dan seorang inspector boleh tergabung di lebih dari satu kelompok.

---

## 3. Matriks Hak

| Tindakan                                    | Inspector (pembuat atau kelompok sama) | Inspector (kelompok lain) |  Koordinator   | CM (`project_head`) |  Admin Proyek  | Viewer |
| ------------------------------------------- | :------------------------------------: | :-----------------------: | :------------: | :-----------------: | :------------: | :----: |
| Lihat SIR/memo, ekspor PDF                  |                   ✓                    |             ✓             |       ✓        |          ✓          |       ✓        |   ✓    |
| Buat SIR baru (ke kelompoknya sendiri)      |                   ✓                    |             ✓             | ✓ **[Asumsi]** |          –          | ✓ **[Asumsi]** |   –    |
| Ubah isi SIR, foto                          |                   ✓                    |             –             |  ✓ (cadangan)  |          –          |       –        |   –    |
| Tutup SIR                                   |                   ✓                    |             –             |  ✓ (cadangan)  |          –          |       –        |   –    |
| Buka kembali SIR (alasan wajib)             |                   –                    |             –             |       ✓        |          –          |       –        |   –    |
| Buat memo dari SIR                          |                   ✓                    |             –             |  ✓ (cadangan)  |          –          |       –        |   –    |
| Ubah dan ajukan memo yang belum terbit      |                   ✓                    |             –             |  ✓ (cadangan)  |          –          |       –        |   –    |
| Tutup memo terbit                           |                   ✓                    |             –             |  ✓ (cadangan)  |          –          |       –        |   –    |
| Setujui atau tolak memo                     |                   –                    |             –             |       –        |          ✓          |       –        |   –    |
| Pindahkan kelompok SIR (tanpa mengubah isi) |                   –                    |             –             |       ✓        |          –          | ✓ **[Asumsi]** |   –    |
| Atur kelompok dan keanggotaannya            |                   –                    |             –             |       –        |          –          |       ✓        |   –    |

Keterangan:

- Peran proyek dapat digabung pada satu orang; haknya digabung, kecuali aturan pemisahan tugas pada bagian 5.
- Penutupan selalu mensyaratkan foto bukti (BM-07). Hak tutup memo hanya untuk memo yang sudah terbit (BA-10).
- CM sengaja tidak punya hak buat atau kelola. Hal ini menghilangkan benturan "mengelola lalu menyetujui" pada memo.

---

## 4. Alur Pemeriksaan Hak Kelola

```mermaid
flowchart TD
    A(["Pengguna ingin mengubah, menutup, atau membuat memo dari SIR"]) --> B{"Anggota aktif proyek?"}
    B -- Tidak --> X(["Ditolak"])
    B -- Ya --> C{"Peran di proyek"}
    C -- Viewer atau CM --> X
    C -- Admin Proyek saja --> X
    C -- Koordinator --> OK(["Diizinkan, lanjut cek aturan status"])
    C -- Inspector --> D{"Pembuat dokumen?"}
    D -- Ya --> OK
    D -- Tidak --> E{"Anggota kelompok yang sama dengan SIR?"}
    E -- Ya --> OK
    E -- Tidak --> X
```

Pemeriksaan hak ini **terpisah dari aturan status**: setelah diizinkan, aksi tetap tunduk pada status dokumen (misalnya memo yang sudah disetujui terkunci, memo yang belum terbit tidak bisa ditutup, SIR yang sudah Closed tidak bisa diubah kecuali dibuka kembali).

---

## 5. Aturan Kepemilikan & Kasus Tepi

| Kasus                                                 | Aturan                                                                                                                |
| ----------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| Pembuat pindah ke kelompok lain                       | Tetap boleh mengelola dokumen buatannya selama masih anggota aktif proyek **[Asumsi]**                                |
| Pembuat keluar dari proyek                            | Hak pembuat hilang; dokumen tetap bisa dikelola kelompok SIR dan koordinator                                          |
| Kelompok tanpa inspector aktif                        | SIR di dalamnya hanya dapat dikelola koordinator; koordinator atau Admin Proyek dapat memindahkannya ke kelompok lain |
| Tidak ada koordinator di proyek                       | Admin Proyek menambah koordinator, atau memindahkan kelompok SIR ke kelompok yang aktif                               |
| Inspector di beberapa kelompok                        | Boleh mengelola SIR milik semua kelompoknya                                                                           |
| Seseorang memegang peran inspector dan `project_head` | Hak digabung, namun **tidak boleh menyetujui memo yang ia buat atau ubah** (BA-07 tetap berlaku sebagai pengaman)     |
| SIR dipindah ke kelompok lain                         | Memo turunannya ikut berpindah (kelompok diturunkan dari SIR); tercatat di log                                        |
| Kelompok "Umum"                                       | Tidak dapat dihapus selama masih berisi SIR                                                                           |

---

## 6. Aturan Bisnis

| ID    | Aturan                                                                                                             | Status      |
| ----- | ------------------------------------------------------------------------------------------------------------------ | ----------- |
| AK-01 | Semua anggota proyek dapat melihat seluruh SIR dan memo proyek; daftar default difilter ke kelompok pengguna       | Disepakati  |
| AK-02 | Mengelola SIR dan memo: pembuat atau anggota kelompok SIR; koordinator sebagai cadangan di seluruh kelompok proyek | Disepakati  |
| AK-03 | CM tidak membuat atau mengelola SIR/memo; hanya melihat dan menyetujui memo                                        | Disepakati  |
| AK-04 | Viewer hanya dapat melihat                                                                                         | Rekomendasi |
| AK-05 | Memo mewarisi kelompok dari SIR asal; hak kelola memo mengikuti SIR asal                                           | Rekomendasi |
| AK-06 | Pembuat tetap boleh mengelola dokumennya walau pindah kelompok, selama masih anggota aktif proyek                  | Asumsi      |
| AK-07 | Membuka kembali SIR/memo hanya oleh koordinator, dengan alasan wajib dan tercatat                                  | Rekomendasi |
| AK-08 | Memindahkan kelompok SIR dapat dilakukan koordinator dan Admin Proyek; tidak mengubah isi dan tercatat             | Asumsi      |
| AK-09 | Seorang inspector boleh tergabung di lebih dari satu kelompok                                                      | Disepakati  |
| AK-10 | Kelompok "Umum" dibuat otomatis di setiap proyek dan tidak dapat dihapus selama masih berisi SIR                   | Rekomendasi |
| AK-11 | Setiap perubahan isi SIR/memo dicatat (siapa, kapan, nilai sebelum dan sesudah)                                    | Rekomendasi |
| AK-12 | Aturan "pembuat/pengubah tidak boleh menyetujui" (BA-07) tetap berlaku untuk pemegang peran ganda                  | Rekomendasi |
| AK-13 | Penutupan SIR atau memo wajib disertai foto bukti                                                                  | Prototipe   |
| AK-14 | Pemeriksaan hak (siapa) dan pemeriksaan status (kapan boleh) dilakukan terpisah dan keduanya harus lolos           | Rekomendasi |

---

## 7. Perubahan Skema Database

### 7.1 ERD (bagian baru)

```mermaid
erDiagram
    PROJECTS ||--o{ INSPECTION_GROUPS : "memiliki"
    INSPECTION_GROUPS ||--o{ INSPECTION_GROUP_USER : "beranggota"
    USERS ||--o{ INSPECTION_GROUP_USER : "tergabung"
    INSPECTION_GROUPS ||--o{ INSPECTIONS : "mengelompokkan"
    PROJECTS ||--o{ ACTIVITY_LOGS : "mencatat"
    USERS ||--o{ ACTIVITY_LOGS : "pelaku"

    INSPECTION_GROUPS {
        bigint id PK
        bigint project_id FK
        string name
        boolean is_default
        boolean is_active
    }
    INSPECTION_GROUP_USER {
        bigint group_id FK
        bigint user_id FK
    }
    ACTIVITY_LOGS {
        bigint id PK
        bigint project_id FK
        string subject_type
        bigint subject_id
        bigint actor_id FK
        string action
        json changes
        datetime created_at
    }
```

### 7.2 Tabel baru

#### `inspection_groups`

| Kolom                  | Tipe               | Null | Keterangan                   |
| ---------------------- | ------------------ | ---- | ---------------------------- |
| id                     | bigint unsigned PK |      |                              |
| project_id             | FK → projects      |      |                              |
| name                   | varchar(100)       |      | Contoh: Site A - Struktur    |
| description            | varchar(255)       | Ya   |                              |
| is_default             | boolean            |      | `true` untuk kelompok "Umum" |
| is_active              | boolean            |      | Default true                 |
| created_at, updated_at |                    |      |                              |

Unik `(project_id, name)`.

#### `inspection_group_user`

| Kolom                  | Tipe                   | Null | Keterangan |
| ---------------------- | ---------------------- | ---- | ---------- |
| group_id               | FK → inspection_groups |      |            |
| user_id                | FK → users             |      |            |
| created_at, updated_at |                        |      |            |

Primary key gabungan `(group_id, user_id)`. Hanya pengguna yang menjadi anggota proyek tersebut yang dapat dimasukkan (divalidasi aplikasi).

#### `activity_logs` (riwayat perubahan isi dan tindakan)

| Kolom        | Tipe               | Null | Keterangan                                             |
| ------------ | ------------------ | ---- | ------------------------------------------------------ |
| id           | bigint unsigned PK |      |                                                        |
| project_id   | FK → projects      |      |                                                        |
| subject_type | varchar(60)        |      | `inspection`, `memo`, dst.                             |
| subject_id   | bigint unsigned    |      |                                                        |
| actor_id     | FK → users         |      | Pelaku                                                 |
| action       | varchar(40)        |      | `updated`, `group_changed`, `closed`, `reopened`, dst. |
| changes      | json               | Ya   | Nilai sebelum dan sesudah                              |
| created_at   | timestamp          |      |                                                        |

Indeks `(subject_type, subject_id)` dan `(project_id, created_at)`. Log status yang sudah ada (`inspection_status_logs`, `memo_status_logs`) tetap dipakai; `activity_logs` melengkapinya untuk perubahan isi dan pemindahan kelompok.

### 7.3 Perubahan pada tabel yang sudah ada

| Tabel         | Perubahan                                                                                               | Alasan                                          |
| ------------- | ------------------------------------------------------------------------------------------------------- | ----------------------------------------------- |
| `inspections` | Tambah `group_id` (FK → inspection_groups, wajib); tambah `updated_by` (FK → users, nullable)           | Kelompok pemilik SIR; pelaku perubahan terakhir |
| `inspections` | Indeks `(project_id, group_id)`                                                                         | Filter default per kelompok                     |
| `memos`       | Tidak ada kolom kelompok; kelompok diturunkan dari SIR asal. Tambah `updated_by` (FK → users, nullable) | Memo mewarisi kelompok (AK-05)                  |
| `projects`    | Saat dibuat, otomatis membuat kelompok "Umum"                                                           | AK-10                                           |

Data Phase 1 yang sudah ada: migration mengisi `group_id` ke kelompok "Umum" proyek masing-masing (backfill), lalu menjadikannya wajib.

---

## 8. Dampak ke Dokumen dan Kode Fase Lain

### 8.1 Tambalan dokumen

| Dokumen | Perubahan                                                                                                                                                               |
| ------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Phase 1 | Tambah `group_id` dan `updated_by` pada SIR; daftar default memakai filter kelompok; SIR mengikuti matriks hak di dokumen ini                                           |
| Phase 2 | BM-08 dan hak penutupan memo mengikuti bagian 3; memo mewarisi kelompok; tidak ada hak CM untuk menutup memo                                                            |
| Phase 3 | Matriks hak bagian 2.2 diganti oleh bagian 3 dokumen ini; Pengaturan proyek tambah tab **Kelompok**; keanggotaan otomatis ke kelompok "Umum" saat inspector ditambahkan |
| Phase 4 | Sudah konsisten: CM hanya menyetujui. Tambahan: BA-07 ditegakkan juga untuk pengubah dokumen (AK-12)                                                                    |

### 8.2 Dampak ke kode

| Area     | Perubahan                                                                                                                                                     |
| -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Model    | `InspectionGroup`; relasi `inspections.group`, `users.inspectionGroups`; relasi memo → kelompok lewat SIR                                                     |
| Policy   | `InspectionPolicy::manage()` dan `MemoPolicy::manage()` mengikuti alur bagian 4; dipanggil bersama pemeriksaan status                                         |
| Query    | Scope `visibleInProject` dan filter default kelompok pengguna; koordinator dan CM default melihat **semua** kelompok **[Asumsi]**                             |
| Logging  | Servis pencatat aktivitas dipanggil di setiap perubahan isi dan pemindahan kelompok                                                                           |
| Frontend | Filter kelompok di daftar; pemilih kelompok di form SIR bila pengguna di beberapa kelompok; tombol aksi disembunyikan sesuai hak; riwayat perubahan di detail |
| Seeder   | Kelompok "Umum" per proyek, contoh kelompok tambahan, dan keanggotaan demo                                                                                    |

---

## 9. Konsekuensi Keputusan Desain

| Keputusan                                 | Manfaat                                                                      | Konsekuensi                                                                                                   |
| ----------------------------------------- | ---------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| Lihat luas, kelola dibatasi               | Kolaborasi lintas bidang tanpa mekanisme khusus; kontrol atas perubahan data | Tidak ada kerahasiaan antarkelompok; jika dibutuhkan kelak, perlu pembatasan lihat tambahan                   |
| CM tanpa hak buat/kelola                  | Pemisahan tugas yang bersih; tidak ada benturan menyetujui dokumen sendiri   | CM tidak bisa membuka kembali atau memperbaiki dokumen; perlu meminta koordinator                             |
| Koordinator sebagai satu-satunya cadangan | Sederhana                                                                    | Jika koordinator tidak ada, penanganannya lewat Admin Proyek (memindahkan kelompok atau menambah koordinator) |
| Kelompok "Umum" default                   | Aturan seragam tanpa kasus khusus                                            | Sebelum kelompok diatur, semua inspector dapat mengelola semua SIR                                            |
| Memo mewarisi kelompok dari SIR           | Tidak ada data ganda; konsisten                                              | Memindahkan kelompok SIR otomatis memindahkan memo turunannya                                                 |
| Log perubahan isi                         | Keterlacakan saat banyak orang boleh mengubah                                | Tabel log terus bertambah                                                                                     |

---

## 10. Pertanyaan Terbuka (untuk validasi)

1. Apakah **koordinator boleh membuat SIR/memo sendiri**, atau murni pengawas dan cadangan pengelola?
2. Apakah **Admin Proyek** boleh membuat SIR, atau murni mengelola konfigurasi?
3. Jika koordinator berhalangan, apakah penanganan lewat Admin Proyek (pindah kelompok atau menambah koordinator) cukup?
4. Perlukah CM memiliki fitur **"minta buka kembali"** atau komentar pada SIR/memo, karena ia tidak dapat membuka sendiri?
5. Satu SIR yang melibatkan dua kelompok sekaligus: cukup dengan inspector yang bergabung di kedua kelompok, atau perlu kelompok tambahan pada SIR?
6. Apakah kelompok berkaitan dengan **kategori SIR** (bidang), sehingga filter dan kelompok bisa saling terhubung?
7. Apakah koordinator dan CM sebaiknya default melihat semua kelompok (asumsi saat ini), atau juga memakai kelompok tertentu?

## 11. Langkah Pengerjaan

Langkah di bawah tidak termasuk Phase 4 dan dikerjakan setelah alur persetujuan memo selesai.

1. Konfirmasi pertanyaan nomor 1-3.
2. Migration: `inspection_groups`, `inspection_group_user`, `activity_logs`; tambah `group_id` dan `updated_by` pada `inspections`, `updated_by` pada `memos`; backfill kelompok "Umum".
3. Model, relasi, dan pembuatan otomatis kelompok "Umum" saat proyek dibuat.
4. `InspectionPolicy` dan `MemoPolicy` berdasarkan alur bagian 4; servis pencatat aktivitas.
5. Filter default kelompok di daftar, pemilih kelompok di form, dan tab **Kelompok** di Pengaturan proyek.
6. Tampilan riwayat perubahan di detail SIR dan memo.
7. Test: matriks hak per peran, kasus tepi bagian 5, dan benturan peran ganda (AK-12).
