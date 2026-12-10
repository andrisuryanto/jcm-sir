# CONSUP — Phase 3: Onboarding Proyek & Manajemen Personel

**Status:** Selesai — ditutup 2026-11-23. Implementasi dan pengujian Phase 3 telah diverifikasi; keputusan teknis final tercermin di dokumen ini.
**Prasyarat:** Phase 1 (login, SIR, export PDF) selesai; Phase 2 (memo turunan SIR) terdokumentasi.
**Di luar cakupan Phase 3:** integrasi HRIS, undangan via email, field kustom per proyek (form builder), approval bertingkat, akses kontraktor.

> Label **[Asumsi]** = dugaan yang perlu dikonfirmasi. Label **[Keputusan]** = sudah disepakati.

---

## 1. Keputusan yang Sudah Diambil

| # | Keputusan | Status |
|---|---|---|
| 1 | Aplikasi untuk **satu perusahaan** (internal), bukan multi-perusahaan | Keputusan |
| 2 | **Tidak ada registrasi mandiri.** Akun dibuat oleh admin atau admin proyek | Keputusan |
| 3 | Admin sistem membuat proyek dan menunjuk satu **Admin Proyek** (penanggung jawab setup) | Keputusan |
| 4 | Admin Proyek melanjutkan setup: personel, kategori, format nomor, lalu mengaktifkan proyek | Keputusan |
| 5 | Admin Proyek boleh menambah personel **ke proyeknya sendiri** | Keputusan |
| 6 | **Login memakai NRP** (Nomor Registrasi Pegawai); email **opsional** | Keputusan |
| 7 | Akun baru memakai **password sementara** yang wajib diganti saat login pertama | Keputusan (rekomendasi disetujui) |
| 8 | Peran bersifat **per proyek**, bukan global | Keputusan |
| 9 | Proyek berstatus **setup** dulu, baru **aktif** | Keputusan (rekomendasi disetujui) |
| 10 | NRP disimpan sebagai string, dinormalisasi `trim` + huruf besar, maksimal 30 karakter | Keputusan |
| 11 | Jabatan level 3 → `coordinator`, level 4 → `inspector`; Admin Proyek ditunjuk eksplisit oleh admin sistem | Keputusan |
| 12 | Pembuat SIR/memo: `project_admin`, `coordinator`, `inspector`; `viewer` tidak | Keputusan |
| 13 | Wizard memblokir loncat step; step 1 wajib 2 personel berbeda (Admin Proyek + pembuat SIR/memo), step 2 wajib, step 3 opsional, step 4 final | Keputusan |
| 14 | Setelah proyek aktif, Konfigurasi dibuka sebagai Pengaturan Proyek berbasis tab (Personel, Kategori & Aspek, Format Nomor) tanpa mengubah status proyek | Keputusan |

---

## 2. Peran & Hak Akses

### 2.1 Dua tingkat peran

| Tingkat | Peran | Keterangan |
|---|---|---|
| **Sistem** | `admin`, `user` | Admin sistem mengelola proyek dan akun lintas proyek |
| **Proyek** | `project_admin`, `coordinator`, `inspector`, `viewer` | Berlaku hanya di proyek tempat orang itu terdaftar |

### 2.2 Matriks hak akses

| Tindakan | Admin sistem | Admin proyek | Koordinator | Inspector | Viewer |
|---|:-:|:-:|:-:|:-:|:-:|
| Buat / arsipkan proyek | ✓ | – | – | – | – |
| Tunjuk / ganti Admin Proyek | ✓ | – | – | – | – |
| Setup proyek (personel, kategori, aspek, format nomor) | ✓ | ✓ | – | – | – |
| Aktifkan proyek | ✓ | ✓ | – | – | – |
| Tambah / keluarkan personel proyek | ✓ | ✓ (proyeknya) | – | – | – |
| Ubah nama / NRP / email akun | ✓ | – | – | – | – |
| Reset password akun | ✓ | Hanya akun yang belum pernah login | – | – | – |
| Nonaktifkan akun | ✓ | – | – | – | – |
| Buat SIR / memo | – | ✓ | ✓ | ✓ | – |
| Lihat data proyek, dashboard, laporan | ✓ | ✓ | ✓ | ✓ | ✓ |

Keputusan: Admin Proyek, Koordinator, dan Inspector dapat membuat SIR/memo; Viewer tidak. Admin sistem tidak membuat dokumen operasional proyek.

---

## 3. Identitas & Autentikasi

| Aspek | Ketentuan |
|---|---|
| Pengenal login | **NRP** (unik). Disimpan sebagai **string**, bukan angka, agar angka nol di depan tidak hilang. Dinormalisasi (trim, huruf besar) sebelum dicocokkan |
| Email | **Opsional.** Unik jika diisi. Tidak dipakai untuk login |
| Password | Hash standar Laravel; minimal 8 karakter, wajib konfirmasi, tidak boleh sama dengan password saat ini maupun NRP |
| Password sementara | 10 karakter acak, ditampilkan **sekali** kepada pembuat akun lewat sheet setelah personel ditambahkan, tidak dapat dilihat lagi |
| Login pertama | Wajib ganti password sebelum masuk ke aplikasi |
| Lupa password | **Tidak ada reset otomatis via email** (tidak semua personel punya email). Pengguna meminta ke admin proyek (jika belum pernah login) atau admin sistem |
| Pembatasan percobaan | Pembatasan laju login (throttle) berdasarkan NRP dan alamat IP |
| Sesi | Berbasis session; masa aktif cukup panjang agar tidak sering login di HP lapangan |

### 3.1 Alur login

```mermaid
flowchart TD
    A(["Buka aplikasi"]) --> B["Isi NRP dan password"]
    B --> C{"Kredensial valid dan akun aktif?"}
    C -- Tidak --> B
    C -- Ya --> D{"Wajib ganti password?"}
    D -- Ya --> E["Ganti password"] --> F
    D -- Tidak --> F{"Punya proyek?"}
    F -- Tidak --> G(["Pesan: belum ditugaskan ke proyek, hubungi admin"])
    F -- Satu --> H{"Status proyek"}
    F -- Lebih dari satu --> I["Pilih proyek aktif"] --> H
    H -- Setup dan bukan Admin Proyek --> J(["Pesan: proyek belum aktif"])
    H -- Setup dan Admin Proyek --> K(["Wizard setup proyek"])
    H -- Aktif --> L(["Beranda proyek"])
```

---

## 4. Flow Onboarding Proyek

```mermaid
flowchart TD
    subgraph ADM["Admin sistem"]
        A(["Mulai"]) --> B["Buat proyek: nama dan kode"]
        B --> C["Tunjuk Admin Proyek: cari NRP atau buat akun baru"]
        C --> D["Bagikan NRP dan password sementara ke Admin Proyek"]
    end

    subgraph PAD["Admin Proyek"]
        E["Login pertama dan ganti password"] --> F["Langkah 1: tambah personel dan tentukan peran"]
        F --> G["Langkah 2: atur kategori SIR dan aspek memo"]
        G --> H["Langkah 3: atur format nomor dan kop laporan"]
        H --> I{"Checklist aktivasi terpenuhi?"}
        I -- Tidak --> F
        I -- Ya --> J["Aktifkan proyek"]
    end

    subgraph MEM["Anggota proyek"]
        K["Login dengan NRP dan password sementara"] --> L["Ganti password"] --> M(["Mulai memakai CONSUP"])
    end

    D --> E
    J --> K
```

### 4.1 Status proyek

```mermaid
stateDiagram-v2
    [*] --> Setup: Admin sistem membuat proyek
    Setup --> Active: Checklist aktivasi terpenuhi
    Active --> Archived: Proyek selesai
    Archived --> Active: Dibuka kembali oleh admin sistem
```

### 4.2 Checklist aktivasi

- Minimal satu Admin Proyek (ditunjuk saat proyek dibuat)
- Minimal satu pembuat SIR/memo (`project_admin`, `coordinator`, atau `inspector`); wizard step 1 mewajibkan minimal 2 personel berbeda: 1 Admin Proyek + 1 pembuat SIR/memo
- Minimal satu **kategori SIR** aktif
- Minimal satu **aspek memo** aktif
- Format nomor SIR dan memo valid serta lolos pratinjau

Proyek berstatus **setup** tidak dapat dipakai membuat SIR atau memo. Step 3 boleh dilewati bila format default `{seq}`/`{year}` tetap dipakai; step 2 wajib diisi dan step 4 adalah langkah aktivasi akhir. Akses langsung ke step berikutnya diblokir server-side sampai prasyarat terpenuhi.

---

## 5. Flow Tambah Personel

```mermaid
flowchart TD
    A(["Admin Proyek: Tambah personel"]) --> B["Isi NRP, nama, peran proyek, jabatan, email opsional"]
    B --> C{"NRP sudah terdaftar?"}

    C -- Ya --> D["Tampilkan nama pemilik NRP untuk konfirmasi"]
    D --> E{"Akun aktif?"}
    E -- Tidak --> F(["Tolak: hubungi admin sistem"])
    E -- Ya --> G{"Sudah terdaftar di proyek lain?"}
    G -- Ya --> H["Tampilkan peringatan dan minta konfirmasi"]
    G -- Tidak --> I
    H --> I["Hubungkan akun ke proyek dengan peran dan jabatan"]

    C -- Tidak --> J["Buat akun baru: NRP, nama, password sementara, wajib ganti password"]
    J --> I

    I --> K["Catat log tindakan"]
    K --> L{"Akun baru?"}
    L -- Ya --> M["Tampilkan password sementara sekali"]
    L -- Tidak --> N(["Selesai"])
    M --> N
```

Catatan: pada cabang "NRP sudah terdaftar", sistem **menampilkan nama pemilik NRP** agar kesalahan ketik NRP tidak menghubungkan orang yang salah. Nama yang diketik Admin Proyek tidak menimpa nama pada akun yang sudah ada.

### 5.1 Keluar proyek, ganti peran, reset password

| Kejadian | Perilaku |
|---|---|
| Personel dikeluarkan | Hanya dilepas dari proyek. Akun dan dokumen lamanya tetap utuh |
| Ganti peran/jabatan | Berlaku ke depan. Dokumen lama tetap memakai salinan nama dan jabatan saat dibuat |
| Admin Proyek terakhir | Tidak boleh dikeluarkan atau diturunkan perannya sebelum ada penggantinya |
| Buat ulang password sementara | Admin Proyek: hanya akun yang belum pernah login. Admin sistem: akun mana pun |
| Nonaktifkan akun | Hanya admin sistem. Akun nonaktif tidak bisa login, dokumen lamanya tetap |

---

## 6. Halaman Phase 3

**Admin sistem**

| Halaman | Fungsi |
|---|---|
| Daftar proyek | Buat proyek, tunjuk/ganti Admin Proyek, arsipkan/buka kembali |
| Daftar pengguna | Cari berdasarkan NRP/nama, ubah data akun, reset password, nonaktifkan |

**Admin Proyek (wizard setup, dapat dibuka kembali setelah aktif)**

| Langkah | Isi |
|---|---|
| 1. Personel | Daftar personel proyek, tambah, ubah peran/jabatan, keluarkan |
| 2. Kategori | Kategori SIR dan aspek memo: tambah, ubah nama, urutan, nonaktifkan |
| 3. Format nomor & kop | Pola nomor SIR/memo dengan pratinjau, logo dan judul laporan |
| 4. Ringkasan | Checklist aktivasi dan tombol **Aktifkan proyek** |
| Pengaturan proyek | Membuka halaman Pengaturan Proyek berbasis tab; form tambah/ubah dibuka lewat sheet dari tombol aksi, tanpa mengubah status proyek |

**Umum**

| Halaman | Fungsi |
|---|---|
| Login | NRP + password |
| Ganti password wajib | Muncul saat login pertama atau setelah reset |
| Profil | Ubah password, isi/ubah email opsional |
| Pemilih proyek | Hanya muncul bila pengguna terdaftar di lebih dari satu proyek |

---

## 7. Aturan Bisnis Phase 3

| ID | Aturan | Status |
|---|---|---|
| BP-01 | Tidak ada registrasi mandiri; akun hanya dibuat oleh admin sistem atau Admin Proyek | Keputusan |
| BP-02 | Hanya admin sistem yang membuat proyek dan menunjuk Admin Proyek | Keputusan |
| BP-03 | Setiap proyek memiliki minimal satu Admin Proyek | Keputusan |
| BP-04 | NRP unik, disimpan sebagai string, dan tidak dapat diubah oleh Admin Proyek | Keputusan |
| BP-05 | Email opsional dan unik bila diisi; tidak dipakai untuk login | Keputusan |
| BP-06 | Akun baru wajib ganti password saat login pertama; password sementara hanya ditampilkan sekali | Keputusan |
| BP-07 | Admin Proyek hanya mengelola personel proyeknya dan tidak dapat mengangkat admin sistem | Keputusan |
| BP-08 | Admin Proyek hanya dapat membuat ulang password sementara untuk akun yang belum pernah login | Keputusan |
| BP-09 | Mengeluarkan personel hanya melepas keanggotaan proyek; akun dan dokumen lama tetap | Keputusan |
| BP-10 | Proyek berstatus setup tidak dapat dipakai membuat SIR/memo | Keputusan |
| BP-11 | Admin Proyek terakhir tidak dapat dikeluarkan atau diturunkan perannya | Keputusan |
| BP-12 | Personel yang sudah ada di proyek lain boleh ditambahkan dengan peringatan dan konfirmasi | Keputusan |
| BP-13 | Perubahan peran/jabatan berlaku ke depan; dokumen lama memakai salinan | Keputusan |
| BP-14 | Seluruh tindakan manajemen personel dicatat (siapa, kapan, apa) | Keputusan |
| BP-15 | Pembuat SIR/memo adalah `project_admin`, `coordinator`, dan `inspector`; `viewer` tidak | Keputusan |
| BP-16 | Wizard memblokir akses ke step berikutnya sampai prasyarat terpenuhi; step 1 wajib 2 personel berbeda, step 2 wajib, step 3 opsional, step 4 final | Keputusan |
| BP-17 | Setelah aktif, setup dibuka ulang sebagai Pengaturan Proyek berbasis tab tanpa mengubah status proyek | Keputusan |

---

## 8. Perubahan Skema Database

### 8.1 ERD (bagian yang berubah)

```mermaid
erDiagram
    USERS ||--o{ PROJECT_USER : "anggota"
    PROJECTS ||--o{ PROJECT_USER : "memiliki"
    PROJECTS ||--o{ PROJECT_MEMBER_LOGS : "riwayat personel"
    USERS ||--o{ PROJECT_MEMBER_LOGS : "pelaku dan target"

    USERS {
        bigint id PK
        string nrp UK
        string name
        string email UK "opsional"
        string system_role "admin atau user"
        boolean must_change_password
        datetime last_login_at
        boolean is_active
        string hris_employee_id "opsional, ditunda"
    }
    PROJECTS {
        bigint id PK
        string code UK
        string name
        string status "setup, active, archived"
        datetime activated_at
    }
    PROJECT_USER {
        bigint project_id FK
        bigint user_id FK
        string role "project_admin, coordinator, inspector, viewer"
        string position_title
        bigint added_by FK
    }
```

### 8.2 Perubahan pada tabel yang sudah ada

#### `users`

| Perubahan | Detail |
|---|---|
| Tambah `nrp` | `varchar(30)`, **unik**, wajib. Pengenal login |
| Ubah `email` | Menjadi **nullable**; tetap unik bila terisi |
| Ganti nama `role` → `system_role` | Nilai: `admin` atau `user`. Peran proyek pindah ke `project_user` |
| Tambah `must_change_password` | `boolean`, default `false`; akun baru dan akun yang direset diberi `true` |
| Tambah `last_login_at` | `datetime`, nullable. Dipakai untuk menentukan akun "belum pernah login" (BP-08) |
| Tambah `created_by` | FK → users, nullable |
| `position_title` | Tetap ada sebagai jabatan umum/ dari HRIS kelak. Jabatan di proyek disimpan di `project_user` |
| `hris_employee_id` | Tetap disiapkan; kemungkinan akan diisi dengan NRP bila HRIS memakai NRP yang sama **[Asumsi]** |

Karena login tidak memakai email, tabel `password_reset_tokens` bawaan Laravel tidak dipakai.

#### `projects`

| Perubahan | Detail |
|---|---|
| Nilai `status` | `setup` (default baru), `active`, `archived` |
| Tambah `activated_at` | `datetime`, nullable |
| Tambah `created_by` | FK → users |

#### `project_user`

| Perubahan | Detail |
|---|---|
| Tambah `role` | `varchar(20)`: `project_admin`, `coordinator`, `inspector`, `viewer` (PHP enum) |
| Tambah `position_title` | `varchar(100)`, nullable. Jabatan di proyek ini; dipakai sebagai salinan di dokumen |
| Tambah `added_by` | FK → users, nullable |

### 8.3 Tabel baru: `project_member_logs`

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | bigint unsigned PK | | |
| project_id | FK → projects | Ya | Kosong untuk tindakan tingkat sistem |
| user_id | FK → users | | Akun yang menjadi target tindakan |
| actor_id | FK → users | | Pelaku |
| action | varchar(30) | | `account_created`, `member_added`, `role_changed`, `member_removed`, `password_reset`, `account_deactivated` |
| details | json | Ya | Nilai sebelum/sesudah, catatan |
| created_at | timestamp | | |

### 8.4 Dampak ke kode Phase 1 dan 2

| Area | Perubahan |
|---|---|
| Enum `UserRole` | Dipecah menjadi `SystemRole` (admin, user) dan `ProjectRole` (project_admin, coordinator, inspector, viewer). Metode seperti `canCreateInspection()` pindah ke `ProjectRole` |
| Otorisasi | Semua query dan aksi dibatasi oleh keanggotaan proyek dan **peran di proyek aktif**, bukan peran global |
| Penyimpanan salinan di dokumen | Nama dari akun; jabatan diambil dari `project_user.position_title` (cadangan: `users.position_title`) |
| Login | Field `nrp` menggantikan `email` pada form dan autentikasi |
| Shared props Inertia | `auth.user` memuat `nrp`, `name`, `system_role`, daftar proyek, dan **proyek aktif beserta peran** di dalamnya |
| Navigasi frontend | `NavItem.roles` merujuk ke peran proyek; item administrasi sistem memakai `system_role` |
| Seeder | Pengguna demo diberi NRP contoh, satu admin sistem, dan peran proyek di `project_user` |

---

## 9. Konsekuensi Keputusan Desain

| Keputusan | Manfaat | Konsekuensi |
|---|---|---|
| Login NRP, email opsional | Sesuai kebiasaan perusahaan; tidak bergantung email | Tidak ada reset otomatis; reset manual oleh admin |
| Peran per proyek | Orang yang sama bisa berperan berbeda di proyek berbeda | Otorisasi harus selalu mempertimbangkan proyek aktif |
| Setup didelegasikan ke Admin Proyek | Admin pusat tidak menjadi hambatan | Perlu batas kewenangan yang jelas (BP-07, BP-08) |
| Status proyek setup → aktif | Mencegah data masuk ke proyek setengah jadi | Perlu checklist aktivasi dan satu langkah tambahan |
| Password sementara | Tidak perlu infrastruktur email | Penyampaian bergantung pada kehati-hatian manusia (WhatsApp); wajib ganti saat login pertama menekan risikonya |
| Jabatan per proyek di `project_user` | Perubahan di satu proyek tidak memengaruhi proyek lain | Dua tempat jabatan (umum dan per proyek); aturan prioritasnya harus konsisten |
| Log tindakan personel | Keterlacakan dan bahan audit | Tabel tambahan yang terus bertambah |

---

## 10. Validasi Pertanyaan Terbuka

| # | Pertanyaan | Keputusan / Status |
|---|---|---|
| 1 | Format NRP | String, `trim` + huruf besar, maksimal 30 karakter; angka nol di depan dipertahankan |
| 2 | Admin sistem | Akun awal `NRP000001` (`Admin CONSUP`); admin lain mengikuti seeder/penunjukan |
| 3 | Jabatan Admin Proyek | Admin Proyek ditunjuk eksplisit oleh admin sistem; level 3 → `coordinator`, level 4 → `inspector` |
| 4 | Pembuat SIR/memo | Admin Proyek, Koordinator, dan Inspector diizinkan; Viewer tidak |
| 5 | Multi-proyek | Diizinkan; Admin Proyek melihat peringatan dan konfirmasi saat menambah personel dari proyek lain |
| 6 | Kebijakan password | Minimal 8 karakter, wajib konfirmasi, berbeda dari password saat ini dan NRP; password sementara 10 karakter, wajib diganti |
| 7 | Kesetaraan NRP HRIS | Ditunda sampai integrasi HRIS; kolom `hris_employee_id` sudah disiapkan |
| 8 | Personel non-pegawai | Di luar cakupan Phase 3; tetap memerlukan NRP internal bila harus masuk proyek |

## 11. Langkah Pengerjaan Phase 3

- [x] Konfirmasi aturan NRP, admin sistem, peran, dan pembuat dokumen.
- [x] Migration perubahan `users`, `projects`, `project_user`, dan tabel `project_member_logs`.
- [x] Pecah enum peran, perbarui otorisasi (policy/gate) berbasis proyek aktif.
- [x] Ubah login ke NRP, tambahkan ganti password wajib dan pembatasan percobaan.
- [x] Halaman admin sistem: daftar proyek dan daftar pengguna.
- [x] Wizard setup Admin Proyek (personel, kategori/aspek, format nomor, aktivasi).
- [x] Perbarui shared props dan konfigurasi navigasi frontend, lalu pemilih proyek.
- [x] Perbarui seeder dan uji alur end-to-end: admin → Admin Proyek → inspector → SIR.
- [x] Rapikan dokumentasi, jalankan regresi, dan tutup Phase 3.
