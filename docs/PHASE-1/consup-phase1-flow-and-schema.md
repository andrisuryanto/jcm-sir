# CONSUP — Phase 1: Flow & Skema Database Sederhana

**Status:** Draft hipotesis kerja untuk *show up* ke atasan. Belum divalidasi ke personel lapangan.
**Cakupan:** login → buat inspeksi → export laporan PDF.
**Di luar cakupan:** integrasi HRIS, closing dengan verifikasi, approval, checklist, laporan periodik, offline.

> Label **[Asumsi]** menandai hal yang berasal dari pengetahuan umum/prototipe dan perlu dikonfirmasi.

---

## 1. Flow Utama

```mermaid
flowchart TD
    subgraph INS["Inspector"]
        A([Mulai]) --> B["Login"]
        E["Beranda: daftar inspeksi proyek"] --> F["Buat inspeksi baru"]
        F --> G["Isi form: kategori, area, uraian, foto, tindak lanjut"]
        G --> H["Simpan"]
        K["Lihat detail inspeksi"] --> L["Export laporan PDF"]
        L --> M([Selesai])
    end

    subgraph SYS["Sistem"]
        C{"Akun valid?"}
        D["Muat proyek dan peran pengguna"]
        I{"Data lengkap?"}
        J["Beri nomor otomatis, simpan data dan foto"]
    end

    subgraph ATS["Atasan - tahap berikutnya"]
        P["Lihat daftar dan dashboard"] --> Q["Unduh laporan"]
    end

    B --> C
    C -- Tidak --> B
    C -- Ya --> D --> E
    H --> I
    I -- Tidak --> G
    I -- Ya --> J --> K
    K -.->|tahap berikutnya| N["Closing: unggah foto bukti perbaikan"]
    J -.-> P

    classDef next stroke-dasharray: 5 5
    class N,P,Q next
```

Garis tegas = cakupan Phase 1. Garis putus-putus = tahap berikutnya.

### Siklus status inspeksi

```mermaid
stateDiagram-v2
    [*] --> Open: Inspeksi disimpan
    Open --> Closed: Closing dengan foto bukti (tahap berikutnya)
    Closed --> [*]
```

Phase 1 hanya membuat inspeksi berstatus **Open**. Status dan tabel log sudah disiapkan agar closing tinggal ditambahkan.

---

## 2. Halaman Phase 1

| Halaman | Fungsi | Catatan |
|---|---|---|
| Login | Masuk dengan email dan password | Sesi disimpan agar tidak sering login di HP |
| Beranda / Daftar inspeksi | Daftar inspeksi proyek, tombol **Buat inspeksi** | Kartu per inspeksi: nomor, kategori, area, status, tanggal |
| Buat inspeksi | Form pengisian | Mobile-first, foto dari kamera |
| Detail inspeksi | Seluruh data, galeri foto, tombol **Export PDF** | |
| Export PDF | Laporan satu inspeksi | Format dasar dulu; format resmi menunggu contoh dokumen |

## 3. Draf Field Form **[Asumsi — dari prototipe SIR, belum tervalidasi]**

| Field | Sumber | Wajib | Catatan |
|---|---|---|---|
| Proyek | Otomatis (proyek pengguna) | Ya | Tidak diketik |
| Nomor inspeksi | Otomatis | Ya | Tidak bisa diubah pengguna |
| Inspector | Otomatis (pengguna login) | Ya | Disimpan sebagai salinan nama dan jabatan |
| Tanggal/waktu | Otomatis, boleh diubah | Ya | |
| Kategori | Pilihan | Ya | Awal: Struktur, Arsitektur, MEP, HSE (dari prototipe) |
| Area pekerjaan | Teks | Ya | Contoh: Lantai 2 / Zona A |
| Uraian temuan | Teks panjang | Ya | |
| Foto dokumentasi | Kamera/galeri | Ya (min. 1) | Maksimal 5 foto, dikompres di klien |
| Tindak lanjut / instruksi | Teks panjang | Tidak | |

## 4. Aturan Bisnis Phase 1

| ID | Aturan | Status |
|---|---|---|
| BR-01 | Satu inspeksi milik tepat satu proyek | Asumsi |
| BR-02 | Pengguna hanya melihat dan membuat inspeksi pada proyek yang ditugaskan | Asumsi |
| BR-03 | Nomor dibuat otomatis, unik per proyek, aman dari duplikasi | Rekomendasi (prototipe manual) |
| BR-04 | Inspeksi minimal memiliki satu foto | Asumsi |
| BR-05 | Inspeksi tidak dihapus permanen (soft delete); perubahan status tercatat dengan pelaku dan waktu | Rekomendasi (keterlacakan) |
| BR-06 | Nama dan jabatan inspector disimpan sebagai salinan di dokumen, agar tidak berubah bila data pengguna berubah | Rekomendasi |

---

## 5. Skema Database Sederhana

Prinsip desain:

- **Generic core + konfigurasi proyek:** nama proyek, kategori, dan format nomor disimpan sebagai **data**, bukan kode. Satu proyek dulu, tetapi proyek lain bisa ditambah tanpa mengubah struktur.
- **HRIS ditunda:** pengguna dan proyek dikelola lokal dulu. Disediakan kolom penghubung opsional (`hris_*`) yang **tidak dipakai di Phase 1**, supaya integrasi nanti tidak merombak tabel.
- **Field tambahan per proyek** ditampung di kolom JSON `extra_data` (belum dipakai di Phase 1). Field yang dipakai untuk filter dan dashboard tetap kolom terstruktur.

### 5.1 ERD

```mermaid
erDiagram
    USERS ||--o{ PROJECT_USER : "ditugaskan"
    PROJECTS ||--o{ PROJECT_USER : "memiliki anggota"
    PROJECTS ||--o{ INSPECTION_CATEGORIES : "mendefinisikan"
    PROJECTS ||--o{ DOCUMENT_SEQUENCES : "penomoran"
    PROJECTS ||--o{ INSPECTIONS : "berisi"
    INSPECTION_CATEGORIES ||--o{ INSPECTIONS : "mengklasifikasi"
    USERS ||--o{ INSPECTIONS : "membuat"
    INSPECTIONS ||--o{ INSPECTION_PHOTOS : "memiliki"
    INSPECTIONS ||--o{ INSPECTION_STATUS_LOGS : "riwayat status"
    INSPECTIONS ||--o{ INSPECTION_REPORTS : "menghasilkan"

    USERS {
        bigint id PK
        string name
        string email UK
        string role
        string position_title
        string hris_employee_id "opsional, ditunda"
    }
    PROJECTS {
        bigint id PK
        string code UK
        string name
        string number_format
        string hris_project_id "opsional, ditunda"
    }
    INSPECTIONS {
        bigint id PK
        bigint project_id FK
        string document_number
        bigint category_id FK
        bigint created_by FK
        string status
        datetime inspected_at
    }
```

### 5.2 Definisi Tabel

#### `users`

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| name | varchar(100) | | |
| email | varchar(150) | | Unik |
| password | varchar(255) | | Hash |
| role | enum(`admin`,`coordinator`,`inspector`,`viewer`) | | Default `inspector` **[Asumsi peran]** |
| position_title | varchar(100) | Ya | Jabatan, diisi manual di Phase 1 |
| hris_employee_id | varchar(50) | Ya | Disiapkan untuk integrasi HRIS, unik jika terisi |
| is_active | boolean | | Default true |
| remember_token, created_at, updated_at | | | Standar Laravel |

#### `projects`

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| code | varchar(30) | | Unik, contoh `AZUR` |
| name | varchar(150) | | Contoh: Azur Residences Bali |
| status | enum(`active`,`archived`) | | Default `active` |
| number_format | varchar(100) | | Pola nomor, contoh `SIR/{seq}/{month_roman}/{year}` **[Asumsi]** |
| settings | json | Ya | Konfigurasi lain (logo laporan, batas foto, dst.). Belum dipakai |
| hris_project_id | varchar(50) | Ya | Disiapkan untuk integrasi HRIS |
| created_at, updated_at | | | |

#### `project_user` (penugasan pengguna ke proyek)

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| project_id | FK → projects | | |
| user_id | FK → users | | |
| created_at, updated_at | | | |

Primary key gabungan `(project_id, user_id)`. Menggunakan tabel penghubung (bukan kolom `project_id` di `users`) agar pengguna lintas proyek (koordinator, direksi) tidak butuh perubahan struktur.

#### `inspection_categories`

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| project_id | FK → projects | | |
| name | varchar(100) | | Awal: Struktur, Arsitektur, MEP, HSE |
| sort_order | smallint | | Default 0 |
| is_active | boolean | | Default true |

Unik `(project_id, name)`.

#### `document_sequences` (penomoran otomatis)

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| project_id | FK → projects | | |
| year | smallint | | |
| last_number | int unsigned | | Default 0 |

Unik `(project_id, year)`. Penambahan nomor dilakukan di dalam transaksi dengan penguncian baris agar tidak ada nomor ganda saat dua pengguna menyimpan bersamaan.

#### `inspections` (tabel inti)

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| project_id | FK → projects | | |
| document_number | varchar(60) | | Unik per proyek |
| category_id | FK → inspection_categories | | |
| created_by | FK → users | | |
| inspector_name | varchar(100) | | Salinan nama saat dibuat (BR-06) |
| inspector_position | varchar(100) | Ya | Salinan jabatan saat dibuat |
| inspected_at | datetime | | Waktu inspeksi/temuan |
| work_area | varchar(150) | | Area pekerjaan |
| description | text | | Uraian temuan |
| follow_up | text | Ya | Tindak lanjut / instruksi perbaikan |
| status | enum(`open`,`closed`) | | Default `open` |
| closed_at | datetime | Ya | Tahap berikutnya |
| closed_by | FK → users | Ya | Tahap berikutnya |
| closing_note | text | Ya | Tahap berikutnya |
| extra_data | json | Ya | Field tambahan per proyek (belum dipakai) |
| created_at, updated_at, deleted_at | | | Soft delete (BR-05) |

Indeks: unik `(project_id, document_number)`; `(project_id, status)`; `(project_id, category_id)`; `(project_id, inspected_at)`.

#### `inspection_photos`

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| inspection_id | FK → inspections | | |
| type | enum(`finding`,`closing`) | | `closing` dipakai di tahap berikutnya |
| disk | varchar(20) | | Default `local` |
| path | varchar(255) | | |
| original_name | varchar(150) | Ya | |
| mime_type | varchar(50) | | |
| size_bytes | int unsigned | | |
| caption | varchar(200) | Ya | |
| sort_order | smallint | | Default 0 |
| uploaded_by | FK → users | | |
| created_at, updated_at | | | |

#### `inspection_status_logs`

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| inspection_id | FK → inspections | | |
| from_status | varchar(20) | Ya | Kosong saat pembuatan |
| to_status | varchar(20) | | |
| changed_by | FK → users | | |
| note | text | Ya | |
| created_at | timestamp | | |

#### `inspection_reports` (opsional di Phase 1)

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| inspection_id | FK → inspections | | |
| version | smallint | | Naik saat PDF diterbitkan ulang (mis. setelah closing) |
| file_path | varchar(255) | | |
| generated_by | FK → users | | |
| created_at | timestamp | | |

Unik `(inspection_id, version)`. Jika ingin tercepat, Phase 1 boleh membuat PDF langsung saat diminta tanpa menyimpannya, dan tabel ini ditambahkan belakangan.

### 5.3 Data Awal (seeder demo)

- 1 proyek: kode `AZUR`, nama *Azur Residences Bali*, format nomor `SIR/{seq}/{month_roman}/{year}`.
- 4 kategori: Struktur, Arsitektur, MEP, HSE.
- Beberapa pengguna demo: 1 admin, 1 koordinator, 2 inspector (semua ditugaskan ke proyek di atas).

---

## 6. Konsekuensi Keputusan Desain

| Keputusan | Manfaat | Konsekuensi |
|---|---|---|
| Kategori, format nomor, dan proyek sebagai data | Menambah proyek atau mengubah kategori tanpa ubah kode | Perlu seeder/pengaturan awal; belum ada antarmuka admin |
| `project_user` sebagai tabel penghubung | Mendukung pengguna lintas proyek | Sedikit lebih banyak join daripada satu kolom `project_id` |
| Salinan nama/jabatan inspector di `inspections` | Dokumen lama tetap akurat | Ada duplikasi data kecil |
| Kolom `hris_*` opsional disiapkan | Integrasi HRIS nanti tanpa merombak tabel | Kolom kosong selama Phase 1 |
| `extra_data` JSON | Field khusus proyek tanpa migrasi per proyek | Tidak bisa dipakai untuk filter/dashboard kecuali dipromosikan jadi kolom |
| Satu tabel `inspections` untuk temuan | Sederhana dan cocok dengan alur SIR | Jika nanti ada inspeksi berbasis checklist (Approved/Rejected), perlu tabel tambahan (mis. jenis inspeksi dan butir checklist) |

## 7. Pertanyaan Terbuka (untuk validasi)

1. Apakah yang dimaksud "inspeksi" oleh atasan adalah **temuan seperti SIR**, atau **checklist dengan hasil Approved/Rejected**? Menentukan apakah `inspections` cukup atau perlu diperluas.
2. Apakah pola nomor `SIR/{seq}/{bulan romawi}/{tahun}` benar, dan apakah urutan direset per tahun atau per bulan?
3. Apakah inspector menutup temuannya sendiri, atau perlu verifikasi pihak lain?
4. Format dan kop PDF resmi (butuh contoh dokumen).
5. Peran apa saja yang sebenarnya ada, dan siapa yang berhak membuat inspeksi?

## 8. Langkah Berikutnya

1. Validasi dokumen ini ke atasan (flow dan draf field).
2. Susun migration dan seeder Laravel dari skema di atas.
3. Bangun halaman: login, daftar, buat inspeksi, detail, export PDF.
4. Setelah ada contoh dokumen asli: sempurnakan field dan template PDF.
