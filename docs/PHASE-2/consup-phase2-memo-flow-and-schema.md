# CONSUP — Phase 2: Memo Digital (Turunan SIR)

**Status:** Draft hipotesis kerja. Keputusan arah sudah diambil: **memo adalah turunan dari SIR** (dibuat dari SIR yang sudah ada, bukan dokumen yang berdiri sendiri). Detail lain masih asumsi.
**Prasyarat:** Phase 1 (login, SIR, export PDF) selesai.
**Di luar cakupan Phase 2:** notifikasi otomatis ke kontraktor, approval bertingkat, master data kontraktor, integrasi HRIS.

> Label **[Asumsi]** = dugaan dari prototipe/pengetahuan umum yang perlu dikonfirmasi. Label **[Prototipe]** = terlihat di screenshot.

---

## 1. Peran Memo Dalam Alur

| | SIR (Phase 1) | Memo (Phase 2) |
|---|---|---|
| Menjawab | *Apa yang ditemukan* | *Siapa harus berbuat apa, paling lambat kapan* |
| Sifat | Catatan temuan lapangan | Surat/instruksi resmi ke kontraktor |
| Hubungan | Dokumen induk | Turunan: lahir dari satu SIR |
| Kategori | Disiplin teknis (Struktur, Arsitektur, MEP, HSE) | Aspek pelaksanaan (Peralatan, Material, Tenaga Kerja, Cara Pelaksanaan, Waktu, Mutu, Kebersihan, Lain-lain) **[Prototipe]** |

Konsekuensi dari keputusan "turunan SIR": data temuan tidak diketik ulang, dan setiap memo selalu bisa ditelusuri ke SIR asalnya.

---

## 2. Flow Utama

```mermaid
flowchart TD
    subgraph INS["Inspector"]
        A(["Buka detail SIR berstatus Open"]) --> B{"Perlu memo resmi ke kontraktor?"}
        B -- Tidak --> Z(["Lanjut alur SIR biasa"])
        B -- Ya --> C["Tekan Buat memo dari SIR"]
        D["Lengkapi: aspek, Kepada Yth, Up, tembusan, batas tindak lanjut, nama pekerjaan"]
        D --> E["Periksa data dari SIR dan pilih foto"] --> F["Simpan memo"]
        H["Bagikan PDF memo ke kontraktor"]
        I["Isi tanggal diterima kontraktor"]
        M["Verifikasi perbaikan di lapangan"] --> N["Closing memo: unggah foto bukti"]
        N --> O{"Tutup SIR terkait juga?"}
        O -- Ya --> P(["Memo dan SIR Closed"])
        O -- Tidak --> Q(["Memo Closed, SIR tetap Open"])
    end

    subgraph SYS["Sistem"]
        C2["Isi otomatis: proyek, area, uraian, instruksi, foto, inspector"]
        G["Beri nomor memo, simpan, buat PDF, catat log"]
        J["Hitung tenggat dari batas hari"]
        K{"Melewati tenggat?"}
        L["Tandai Terlambat di daftar dan dashboard"]
    end

    subgraph KON["Kontraktor - di luar sistem"]
        R["Menerima memo dan melakukan perbaikan"]
    end

    C --> C2 --> D
    F --> G --> H --> R --> I --> J --> K
    K -- Ya --> L --> M
    K -- Tidak --> M
```

### Siklus status memo

```mermaid
stateDiagram-v2
    [*] --> Open: Memo diterbitkan dari SIR
    Open --> Open: Tanggal diterima kontraktor diisi
    Open --> Closed: Closing dengan foto bukti
    Closed --> [*]
```

**Terlambat** bukan status tersendiri, melainkan keadaan turunan: memo berstatus Open yang melewati tenggat. Dengan begitu tidak ada proses terjadwal yang harus mengubah status.

---

## 3. Halaman Phase 2

| Halaman | Fungsi |
|---|---|
| Detail SIR (ubah) | Tambah tombol **Buat memo** dan daftar memo yang terkait |
| Buat memo | Form dengan data terisi otomatis dari SIR |
| Daftar memo | Filter status (Open/Closed/Terlambat), aspek, pencarian nomor |
| Detail memo | Seluruh data, foto, SIR asal, tombol **Export PDF**, **Tandai diterima**, **Closing** |
| Closing memo | Unggah foto bukti perbaikan, catatan; opsi menutup SIR terkait |

## 4. Pemetaan Field SIR → Memo

| Field memo | Sumber | Dapat diubah |
|---|---|---|
| SIR terkait | Otomatis dari SIR asal | Tidak |
| Proyek | Otomatis | Tidak |
| Nomor memo | Otomatis | Tidak |
| Area pekerjaan | Salin dari SIR | Ya |
| Isi temuan / uraian | Salin dari SIR | Ya |
| Instruksi untuk kontraktor | Salin dari "tindak lanjut" SIR | Ya |
| Foto dokumentasi | Foto temuan SIR (dipilih mana yang ikut) | Ya (pilih/tambah) |
| Inspector | Pengguna login (disimpan sebagai salinan) | Tidak |
| Hal / aspek | Pilihan | **Wajib diisi** **[Prototipe]** |
| Kepada Yth (kontraktor/subkon) | Teks bebas | **Wajib diisi** **[Prototipe]** |
| Up (perhatian kepada) | Teks bebas | Ya |
| Nama pekerjaan | Teks bebas (tidak ada di SIR) | Ya **[Prototipe]** |
| Tembusan (cc) | Pilihan ganda + teks bebas, contoh Owner/PM/Site Manager | Ya **[Prototipe]** |
| Batas tindak lanjut (hari) | Angka, contoh 3 | **Wajib diisi** **[Prototipe]** |
| Tanggal dikeluarkan | Default hari ini | Ya **[Prototipe]** |
| Tanggal diterima kontraktor | Kosong, diisi kemudian | Opsional **[Prototipe]** |

---

## 5. Aturan Bisnis Phase 2

| ID | Aturan | Status |
|---|---|---|
| BM-01 | Setiap memo wajib berasal dari tepat satu SIR | **Keputusan** |
| BM-02 | Satu SIR boleh memiliki lebih dari satu memo (mis. memo susulan/pengingat) | Keputusan |
| BM-03 | Memo hanya bisa dibuat dari SIR berstatus Open | Keputusan |
| BM-04 | Nomor memo otomatis, unik per proyek, urutan terpisah dari nomor SIR | Rekomendasi |
| BM-05 | Tenggat = tanggal diterima kontraktor + batas hari; jika tanggal diterima belum diisi, dihitung dari tanggal dikeluarkan | Keputusan |
| BM-06 | Memo Open yang melewati tenggat ditandai Terlambat | Asumsi |
| BM-07 | Closing memo wajib minimal satu foto bukti | Keputusan |
| BM-08 | Setelah closing memo, sistem menawarkan menutup SIR terkait (memakai foto bukti yang sama). Jika SIR punya lebih dari satu memo, SIR hanya bisa ditutup bila semua memonya Closed | Keputusan |
| BM-09 | Memo tidak dihapus permanen; perubahan status tercatat (pelaku, waktu) | Rekomendasi |
| BM-10 | Nama dan jabatan penerbit disimpan sebagai salinan di dokumen memo | Rekomendasi |

---

## 6. Perubahan Skema Database

Prinsip: memo memakai pola yang sama dengan SIR (status, foto, log, penomoran) agar kode dan pola yang sudah ada bisa dipakai ulang.

### 6.1 ERD tambahan

```mermaid
erDiagram
    INSPECTIONS ||--o{ MEMOS : "menjadi dasar"
    PROJECTS ||--o{ MEMOS : "berisi"
    PROJECTS ||--o{ MEMO_ASPECTS : "mendefinisikan"
    MEMO_ASPECTS ||--o{ MEMOS : "mengklasifikasi"
    USERS ||--o{ MEMOS : "menerbitkan"
    MEMOS ||--o{ MEMO_PHOTOS : "memiliki"
    MEMOS ||--o{ MEMO_STATUS_LOGS : "riwayat status"

    MEMOS {
        bigint id PK
        bigint project_id FK
        bigint inspection_id FK
        string document_number
        bigint aspect_id FK
        string status
        date issued_at
        date received_at
        smallint deadline_days
    }
```

### 6.2 Tabel baru

#### `memo_aspects` (sumbu kategori memo, terpisah dari kategori SIR)

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| project_id | FK → projects | | |
| name | varchar(100) | | Awal: Peralatan, Material, Tenaga Kerja, Cara Pelaksanaan, Waktu Pelaksanaan, Mutu Pelaksanaan, Kebersihan, Lain-lain **[Prototipe]** |
| sort_order | smallint | | Default 0 |
| is_active | boolean | | Default true |

Unik `(project_id, name)`. Dipisah dari `inspection_categories` karena keduanya sumbu yang berbeda (bidang pekerjaan vs aspek pelaksanaan).

#### `memos`

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| project_id | FK → projects | | |
| inspection_id | FK → inspections | | **Wajib** (BM-01). Tidak unik, agar satu SIR bisa punya beberapa memo (BM-02) |
| document_number | varchar(60) | | Unik per proyek |
| aspect_id | FK → memo_aspects | | |
| created_by | FK → users | | |
| issuer_name | varchar(100) | | Salinan nama penerbit (BM-10) |
| issuer_position | varchar(100) | Ya | Salinan jabatan |
| addressee | varchar(150) | | Kepada Yth (kontraktor/subkon) |
| attention_to | varchar(150) | Ya | Up |
| work_name | varchar(150) | Ya | Nama pekerjaan |
| work_area | varchar(150) | | Salinan dari SIR, dapat diubah |
| body | text | | Isi temuan / uraian |
| instruction | text | | Instruksi untuk kontraktor |
| cc | json | Ya | Daftar tembusan |
| deadline_days | smallint unsigned | | Batas tindak lanjut (hari) |
| issued_at | date | | Tanggal dikeluarkan |
| received_at | date | Ya | Tanggal diterima kontraktor |
| status | varchar(20) | | `open` / `closed` (PHP enum, default `open`) |
| closed_at | datetime | Ya | |
| closed_by | FK → users | Ya | |
| closing_note | text | Ya | |
| extra_data | json | Ya | Field tambahan per proyek |
| created_at, updated_at, deleted_at | | | Soft delete (BM-09) |

Indeks: unik `(project_id, document_number)`; `(project_id, status)`; `(inspection_id)`; `(project_id, issued_at)`.

Tenggat dan status Terlambat **tidak disimpan**; dihitung dari `received_at` atau `issued_at` ditambah `deadline_days` (BM-05, BM-06).

#### `memo_photos`

Struktur sama dengan `inspection_photos`, ditambah satu kolom:

| Kolom tambahan | Tipe | Null | Keterangan |
|---|---|---|---|
| source_photo_id | FK → inspection_photos | Ya | Terisi jika foto berasal dari SIR. Baris memo menunjuk ke berkas yang sama (tanpa menggandakan file) |

Catatan implementasi: berkas fisik baru boleh dihapus bila tidak ada lagi baris foto (SIR maupun memo) yang menunjuk ke path tersebut.

#### `memo_status_logs`

Sama dengan `inspection_status_logs`, dengan `memo_id` sebagai pengganti `inspection_id`.

### 6.3 Perubahan pada tabel yang sudah ada

| Tabel | Perubahan | Alasan |
|---|---|---|
| `document_sequences` | Tambah kolom `document_type` (`sir`/`memo`); ubah kunci unik menjadi `(project_id, document_type, year)` | Nomor SIR dan nomor memo punya urutan terpisah |
| `projects` | Tambah kolom `memo_number_format`, default `{seq}/{code}/JC/{month_roman}/{year}` **[Asumsi dari contoh prototipe `001/AZUR/JC/X/2026`; "JC" tampaknya inisial perusahaan, sebaiknya jadi konfigurasi]** | Format nomor memo berbeda dari SIR |
| `DocumentNumberService` | Terima parameter jenis dokumen | Memakai mesin penomoran yang sama |

Jika Phase 1 belum dipakai di lingkungan mana pun, perubahan di atas bisa digabung ke migration awal; jika sudah berjalan, buat migration baru.

---

## 7. Konsekuensi Keputusan Desain

| Keputusan | Manfaat | Konsekuensi |
|---|---|---|
| Memo wajib punya SIR asal | Jejak jelas, data tidak diketik ulang, dashboard tidak ganda | Memo tanpa SIR (jika ternyata ada di lapangan) tidak bisa dibuat; perlu SIR dulu |
| Satu SIR boleh banyak memo | Mendukung memo susulan/pengingat | Aturan penutupan SIR jadi sedikit lebih kompleks (BM-08) |
| Aspek memo dipisah dari kategori SIR | Dua sumbu analisis (bidang × aspek) | Satu tabel konfigurasi tambahan |
| Tenggat dihitung, bukan disimpan | Tidak butuh job terjadwal | Query daftar/dashboard menghitung tenggat saat dibaca |
| Foto memo menunjuk berkas SIR | Hemat penyimpanan, bukti konsisten | Logika penghapusan berkas perlu hati-hati |
| Kontraktor tidak punya akses sistem | Sederhana di Phase 2 | Pengiriman memo manual (PDF dibagikan); notifikasi ditunda |

## 8. Pertanyaan Terbuka (untuk validasi)

1. Satu SIR boleh punya berapa memo? (default sementara: 0 sampai banyak)
2. Apakah memo hanya boleh dibuat dari SIR yang masih Open?
3. Bagaimana hubungan closing: apakah menutup memo otomatis menutup SIR?
4. Tenggat dihitung sejak tanggal **diterima** kontraktor atau sejak **dikeluarkan**?
5. Siapa yang berhak menerbitkan memo: inspector, atau perlu persetujuan/tanda tangan atasan?
6. Bagaimana memo disampaikan ke kontraktor (PDF dibagikan lewat WhatsApp/email, atau cetak)?
7. Format PDF memo resmi (butuh contoh dokumen, termasuk kop dan tanda tangan).
8. Kontraktor/subkon: cukup teks bebas atau perlu daftar master?
9. Tembusan: pilihan tetap (Owner/PM/Site Manager) atau bebas?

## 9. Langkah Pengerjaan Phase 2

1. Validasi aturan BM-02 sampai BM-08 ke atasan/inspector (pertanyaan di atas).
2. Migration: `memo_aspects`, `memos`, `memo_photos`, `memo_status_logs`, serta perubahan `document_sequences` dan `projects`.
3. Model, enum, dan perluasan `DocumentNumberService` untuk dua jenis dokumen.
4. Halaman: tombol dan daftar memo di detail SIR, form buat memo (terisi otomatis), daftar, detail.
5. PDF memo, tandai diterima, closing memo (dan opsi menutup SIR).
6. Dashboard: ringkasan memo (open, closed, terlambat, per aspek).
