# CONSUP — Phase 6: Notifikasi Dalam Aplikasi

**Status:** Implementasi Mode A aktif untuk N-01 sampai N-08 dan penanda N-10; N-11/N-12 sudah aktif sebagai penanda, N-09 diputuskan cukup log audit, dan Mode B menunggu setelah deploy.  
**Prasyarat:** Phase 1-5 dan dokumen *Aturan Akses & Kepemilikan Data* (penerima notifikasi ditentukan dari peran dan kelompok).  
**Di luar cakupan Phase 6:** web push, WhatsApp, email, ringkasan harian, preferensi notifikasi per pengguna, pembaruan real-time (WebSocket).

> Label **[Disepakati]** = keputusan dalam diskusi. Label **[Rekomendasi]** = arah yang disarankan hasil audit kode. Label **[Asumsi]** = dugaan yang perlu dikonfirmasi.  
> **Kondisi kode saat ini:** migration `2026_11_28_200731_create_notifications_table.php`, `NotificationResolver`, `NotificationRecipientResolver`, `NotificationViewService`, delapan kelas Notification, route `notifications.*`, lonceng, halaman Notifikasi, dan shared prop Inertia sudah ada. `notifications:prune --days=90` dijadwalkan setiap hari pukul 02:00 Asia/Jakarta; produksi tetap memerlukan cron `schedule:run`. Migration belum tampak pada skema DB aktif yang diperiksa; jalankan `php artisan migrate` pada lingkungan yang belum menerapkannya.

---

## 1. Keputusan

| # | Keputusan | Status |
|---|---|---|
| 1 | Untuk tahap awal, notifikasi **di dalam aplikasi** sudah cukup | Disepakati |
| 2 | Notifikasi dikirim bila **ada yang perlu ditindaklanjuti** atau **dokumen berubah oleh orang lain**, bukan untuk setiap aktivitas | Rekomendasi |
| 3 | SIR baru **tidak** dinotifikasi (cukup tampil di daftar) | Rekomendasi; sesuai kode saat ini |
| 4 | Pelaku tidak menerima notifikasi atas tindakannya sendiri | Rekomendasi |
| 5 | Mekanisme dibuat **berbasis saluran (channel)** sehingga push/WhatsApp bisa ditambahkan nanti tanpa mengubah pemicu | Rekomendasi; aktual: `NotificationResolver` menulis kanal `database` langsung agar kolom tambahan terisi |
| 6 | Pengingat berbasis waktu dibagi dua mode; **Mode A tanpa penjadwal** dipakai lebih dulu, Mode B opsional | Rekomendasi |
| 7 | Penerima N-01/N-12 mengikuti penerima yang benar-benar dapat memutus sesuai `ApprovalService::canDecide()`, bukan semua `project_head` | Rekomendasi hasil audit |
| 8 | N-06 hanya berlaku untuk memo sampai tersedia alur edit isi SIR | Rekomendasi hasil audit |
| 9 | N-09 **tidak** dibuat sebagai notifikasi; cukup memakai log audit `project_member_logs` | Disepakati 2026-12-09 |
| 10 | N-10 Mode A memakai penanda “Segera jatuh tempo” mulai **H-3 sampai hari-H** | Disepakati 2026-12-09 |
| 11 | Mode B (pengingat terjadwal) dikerjakan **setelah deploy**, bukan sekarang | Disepakati 2026-12-09 |

---

## 2. Katalog Peristiwa

**Mode A** = muncul langsung dari tindakan pengguna (tanpa penjadwal). **Mode B** = dihasilkan oleh penjadwal server (cron).

Kolom **Kondisi kode** menunjukkan status aktual: N-01 sampai N-08 dan penanda N-10 sudah aktif; N-09 cukup log audit; N-11/N-12 aktif sebagai penanda; Mode B masih target.

| ID | Peristiwa | Penerima | Sifat | Tujuan saat diketuk | Mode | Kondisi kode |
|---|---|---|---|---|---|---|
| N-01 | Memo diajukan untuk persetujuan (`ApprovalService::submit`) | Approver yang memenuhi `canDecide()`: `project_head` yang eligible, bukan pengaju, bukan pembuat, dan bukan editor terakhir | Perlu tindakan | Halaman keputusan `approvals.show` | A | Aktif |
| N-02 | Memo disetujui (`ApprovalService::approve`) | `created_by`, `submitted_by`, dan `updated_by` bila berbeda dengan pelaku; digabung menjadi satu penerima unik | Info | Detail memo | A | Aktif; `submit` menetapkan `updated_by` = pengaju, sehingga biasanya sama dengan `submitted_by` |
| N-03 | Memo ditolak, dengan catatan (`ApprovalService::reject`) | Penerima seperti N-02 yang berhak memperbaiki memo; catatan wajib terlihat | Perlu tindakan | Detail memo, catatan terlihat | A | Aktif |
| N-04 | SIR dibuka kembali oleh koordinator (`ReopenInspectionAction`) | Pembuat SIR dan anggota kelompok aktif SIR, kecuali pelaku | Perlu tindakan | Detail SIR | A | Aktif |
| N-05 | SIR atau memo ditutup oleh orang lain (`CloseInspectionAction`, `CloseMemoAction`) | Pembuat dokumen, kecuali pelaku | Info | Detail dokumen | A | Aktif |
| N-06 | Isi **memo** diubah oleh orang lain (`UpdateMemoAction`) | Pembuat memo, kecuali pelaku; pengaju/editor sebelumnya dapat ditambahkan bila relevan | Info | Detail memo, riwayat perubahan | A | Aktif; hanya memo draft/rejected yang dapat diubah |
| N-07 | Memo dibuat dari SIR Anda oleh orang lain (`CreateMemoAction`) | Pembuat SIR, kecuali pelaku | Info | Detail memo | A | Aktif |
| N-08 | SIR dipindahkan ke kelompok lain (`InspectionGroupService::moveInspection`) | Pembuat SIR dan anggota kelompok baru yang aktif, kecuali pelaku | Info | Detail SIR | A | Aktif |
| N-09 | Anda ditambahkan ke proyek / peran diubah | Pengguna yang bersangkutan | Info | Beranda proyek | A (opsional) | Tidak dinotifikasi; cukup log audit `project_member_logs` |
| N-10 | Tenggat memo H-3 sampai hari-H | Pembuat memo | Pengingat | Detail memo | B; Mode A berupa penanda | `is_due_soon` tampil di daftar, detail, dan kartu “Perlu perhatian” |
| N-11 | Memo melewati tenggat | Pembuat memo dan koordinator proyek | Peringatan | Detail memo | B; Mode A berupa penanda | `is_overdue`, badge daftar, dan kartu Beranda sudah ada; penerima koordinator belum |
| N-12 | Pengajuan persetujuan menunggu terlalu lama | Approver eligible yang belum memutus, sama seperti N-01 | Pengingat | Kotak masuk persetujuan | B; Mode A berupa penanda | Kotak masuk/badge sudah ada; ambang waktu belum ditentukan |

**Sengaja tidak dinotifikasi:** SIR baru dibuat, perubahan oleh diri sendiri, aktivitas viewer, tindakan admin sistem, dan perubahan isi SIR sampai alur edit SIR tersedia. Kebutuhan koordinator dan CM untuk memantau lebih tepat dipenuhi ringkasan harian pada tahap lanjut.

### 2.1 Aturan penentuan penerima

- Penerima ditentukan **saat peristiwa terjadi** berdasarkan peran proyek dan kelompok.
- Untuk N-01 dan N-12, pakai hasil `ApprovalService::canDecide()` sebagai daftar penerima. Jangan mengirim ke semua `project_head`: ada project head yang tidak eligible, sedang menjadi pengaju, atau menjadi editor terakhir memo. `pending_approvals_count` juga mengikuti hasil `canDecide()` yang sama.
- Untuk N-02 dan N-03, `updated_by` dibaca pada saat keputusan. Karena `submit()` menetapkan `updated_by` = pengaju, penerima ini biasanya bergabung dengan `submitted_by` lalu direduksi menjadi satu penerima unik.
- Untuk N-04 dan N-08, pakai keanggotaan aktif `inspection_group_user` pada kelompok SIR yang berlaku saat peristiwa terjadi.
- Untuk N-11, koordinator saat ini hanya tersedia sebagai peran proyek; belum ada kolom koordinator per kelompok.
- **Dikecualikan:** pelaku, akun nonaktif, dan pengguna yang bukan anggota aktif proyek.
- Penerima yang sama tidak menerima notifikasi ganda untuk satu peristiwa, misalnya pembuat sekaligus anggota kelompok.
- Pembatalan pengajuan memo menyelesaikan N-01 untuk semua penerima, walaupun peristiwa itu sendiri tidak membuat notifikasi baru.

### 2.2 Pengingat berbasis waktu: dua mode

| Peristiwa | Mode A (tanpa penjadwal) | Mode B (dengan penjadwal) |
|---|---|---|
| N-10 | Penanda “Segera jatuh tempo” di daftar memo, detail, dan kartu “Perlu perhatian” untuk tenggat **H-3 sampai hari-H**; sudah diimplementasikan | Notifikasi terjadwal otomatis |
| N-11 | Badge “Terlambat” di daftar/detail memo berdasarkan `is_overdue` dan kartu “Perlu perhatian” di Beranda sudah aktif; penerima koordinator belum | Notifikasi terjadwal otomatis |
| N-12 | Penanda pengajuan menunggu di kotak masuk persetujuan dan badge `pending_approvals_count` sudah aktif; ambang waktu belum ditentukan | Notifikasi terjadwal otomatis |
| Kebutuhan server | Tidak ada tambahan | Satu entri cron yang menjalankan penjadwal Laravel setiap menit |
| Kelemahan | Hanya terlihat bila pengguna membuka aplikasi | Menambah komponen yang harus dipantau saat deployment |

Rekomendasi: mulai dengan **Mode A**; beralih ke Mode B jika ternyata pengguna melewatkan tenggat karena jarang membuka aplikasi.

---

## 3. Flow

### 3.1 Dari peristiwa sampai dibaca

```mermaid
flowchart TD
    A["Tindakan pengguna: ajukan, putuskan, batalkan, tutup, ubah memo, pindah kelompok, buka kembali"] --> B["Transaksi berhasil di-commit"]
    B --> C["Tentukan penerima sesuai aturan N-ID; N-01/N-12 mengikuti canDecide"]
    C --> D["Kecualikan pelaku, akun nonaktif, dan non-anggota proyek aktif"]
    D --> E{"Ada notifikasi belum dibaca untuk dokumen dan peristiwa yang sama, dalam 10 menit?"}
    E -- Ya --> F["Gabungkan: perbarui teks dan waktu"]
    E -- Tidak --> G["Simpan notifikasi baru"]
    F --> H["Penanda jumlah belum dibaca di lonceng ikut berubah"]
    G --> H
    H --> I["Pengguna mengetuk notifikasi"]
    I --> J["Tandai dibaca dan buka dokumen tujuan"]
    J --> K{"Keputusan/cancellation menyelesaikan N-01?"}
    K -- Ya --> L["Tandai N-01 terkait selesai untuk semua penerima"]
```

### 3.2 Contoh: pengajuan persetujuan memo

```mermaid
sequenceDiagram
    actor P as Pembuat/pengaju memo
    participant S as Sistem
    actor A as ProjectHead yang eligible
    P->>S: Ajukan persetujuan
    S->>S: Tentukan penerima yang benar-benar dapat memutus
    S-->>A: Notifikasi baru, penanda lonceng bertambah
    A->>S: Ketuk notifikasi
    S->>S: Tandai dibaca, buka halaman keputusan
    A->>S: Setujui atau tolak
    S->>S: Tandai notifikasi pengajuan milik penerima lain selesai
    S-->>P: Notifikasi hasil keputusan
```

Jika ada lebih dari satu approver eligible, keputusan oleh salah satunya menyelesaikan N-01 untuk semuanya, sehingga tidak tersisa notifikasi basi.

### 3.3 Waktu pembuatan notifikasi

Karena pemicu aplikasi berjalan di dalam `DB::transaction`, pembuatan notifikasi harus terjadi setelah transaksi berhasil di-*commit*. Gunakan event yang menunggu commit atau `afterCommit()` untuk notification yang diantrekan. Notifikasi tidak boleh dibuat dari data yang masih mungkin di-roll back.

---

## 4. Perilaku Antarmuka (mobile-first)

| Elemen | Perilaku | Kondisi kode saat ini |
|---|---|---|
| **Lonceng** di topbar | Selalu terlihat; penanda jumlah belum dibaca, angka maksimal “99+” | `notification-bell.tsx` terpasang di topbar |
| **Mobile** | Ketuk lonceng membuka halaman Notifikasi layar penuh | Aktif, menuju `notifications.index` |
| **Desktop** | Ketuk lonceng membuka panel kecil berisi 5 terbaru dan tautan “Lihat semua” | Aktif via `Popover` + `ScrollArea` |
| **Halaman Notifikasi** | Tab *Belum dibaca* dan *Semua*; tombol *Tandai semua dibaca* | Aktif; paginasi 10 item |
| **Item notifikasi** | Ikon jenis, judul singkat, nomor dokumen, waktu relatif, penanda belum dibaca; label proyek bila pengguna memiliki lebih dari satu proyek | Aktif |
| **Bottom navigation** | Tidak ditambah; notifikasi tetap lewat lonceng | Sesuai |
| **Persetujuan** | Menu “Persetujuan” tetap terpisah dari lonceng untuk `project_head` yang berhak memutus; lonceng hanya penunjuk | Aktif; badge `pending_approvals_count` mengikuti `canDecide()` |
| **Pembaruan** | Polling ringan sekitar 60 detik dan saat aplikasi kembali aktif, tanpa WebSocket | Aktif via `usePoll(..., { mode: "rest" })` + `visibilitychange` |
| **Kartu “Perlu perhatian”** | Di Beranda (Mode A): memo segera jatuh tempo, memo terlambat, tanda terima belum dikonfirmasi, pengajuan menunggu, SIR dibuka kembali | Aktif; penanda “segera jatuh tempo” (H-3 sampai hari-H) sudah ada; ambang N-12 belum ditentukan |

Komponen yang sesuai: `Button`, `Badge`, `Popover` (desktop), `Tabs`, `ScrollArea`, `Skeleton`, dan `sonner` untuk toast singkat saat pengguna sedang berada di aplikasi.

---

## 5. Aturan Bisnis

| ID | Aturan | Status |
|---|---|---|
| NT-01 | Notifikasi hanya untuk tindakan yang diperlukan atau perubahan oleh orang lain; SIR baru tidak dinotifikasi | Rekomendasi |
| NT-02 | Pelaku tidak menerima notifikasi atas tindakannya sendiri | Rekomendasi |
| NT-03 | Penerima ditentukan saat peristiwa terjadi, hanya anggota aktif proyek, sesuai peran dan kelompok; N-01/N-12 mengikuti `canDecide()` | Rekomendasi |
| NT-04 | Notifikasi bersifat pribadi: hanya penerimanya yang dapat melihat dan mengubah statusnya | Rekomendasi |
| NT-05 | Notifikasi menyimpan teks ringkas dan referensi dokumen; bila dokumen tidak lagi dapat diakses, tujuan menampilkan pesan “tidak tersedia” | Rekomendasi |
| NT-06 | Membuka notifikasi menandainya dibaca; selesainya tindakan terkait, termasuk persetujuan atau pembatalan pengajuan, menandai notifikasi terkait dibaca otomatis | Rekomendasi |
| NT-07 | Peristiwa serupa dari pelaku yang sama pada dokumen yang sama dalam 10 menit digabung menjadi satu notifikasi | Asumsi |
| NT-08 | N-01 dikirim hanya ke approver eligible; satu keputusan menyelesaikannya untuk semua | Rekomendasi |
| NT-09 | Notifikasi tidak memuat data sensitif, misalnya password sementara | Rekomendasi |
| NT-10 | Notifikasi dibuat hanya setelah transaksi berhasil di-*commit* | Rekomendasi |
| NT-11 | Pengingat waktu N-10 sampai N-12 berjalan di Mode A terlebih dahulu; Mode B bila penjadwal tersedia | Rekomendasi |
| NT-12 | Notifikasi lebih dari 90 hari dapat dibersihkan | Asumsi |
| NT-13 | Belum ada preferensi per pengguna; semua jenis aktif | Rekomendasi |
| NT-14 | N-06 tidak berlaku untuk SIR sampai tersedia alur edit isi SIR | Rekomendasi |

---

## 6. Perubahan Skema Database

**Kondisi kode saat ini:** migration `2026_11_28_200731_create_notifications_table.php` sudah ada, `User` memakai `Illuminate\Notifications\Notifiable`, dan delapan kelas Notification memakai kanal `database`. Migration belum tampak pada skema DB aktif yang diperiksa; jalankan `php artisan migrate` sebelum menguji lingkungan tersebut.

Implementasi: memakai tabel `notifications` bawaan Laravel dengan kanal `database`, lalu menambahkan kolom agar mudah disaring dan diselesaikan otomatis. Migration dibuat dengan `php artisan make:notifications-table`; karena primary key `users` adalah bigint, `morphs` bawaan sudah sesuai.

### 6.1 Tabel `notifications`

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | uuid PK | | Bawaan Laravel |
| type | varchar | | Nama kelas notifikasi (bawaan) |
| notifiable_type, notifiable_id | | | Penerima (pengguna), bawaan Laravel |
| data | json | | Teks ringkas, nomor dokumen, nama pelaku, tujuan berupa nama route dan parameter |
| read_at | timestamp | Ya | Bawaan Laravel |
| created_at, updated_at | | | Bawaan Laravel |
| **project_id** | FK → projects | Ya | **Tambahan:** menyaring per proyek |
| **event** | varchar(40) | | **Tambahan:** kode peristiwa, contoh `memo.submitted` |
| **subject_type** | varchar(60) | Ya | **Tambahan:** jenis dokumen (`inspection`, `memo`) |
| **subject_id** | bigint unsigned | Ya | **Tambahan:** id dokumen; dipakai untuk penyelesaian otomatis dan penggabungan |

Indeks: `(notifiable_id, read_at)`, `(subject_type, subject_id)`, `(project_id, created_at)`.

### 6.2 Dampak ke kode

| Area | Perubahan |
|---|---|
| Migration | Tabel `notifications` beserta kolom `project_id`, `event`, `subject_type`, dan `subject_id` sudah dibuat |
| Notification | Satu kelas per jenis peristiwa dengan `via()` = `database`; kanal lain masih target dan perlu penyesuaian `NotificationResolver` |
| Servis | `NotificationRecipientResolver` memakai peran proyek, `ApprovalService::canDecide()`, keanggotaan `inspection_group_user`, dan status aktif. `NotificationResolver` menangani penyelesaian otomatis N-01 serta penggabungan notifikasi |
| Pemicu | `ApprovalService` (N-01/N-02/N-03), `CreateMemoAction` (N-07), `UpdateMemoAction` (N-06), `CloseMemoAction` dan `CloseInspectionAction` (N-05), `ReopenInspectionAction` (N-04), `InspectionGroupService::moveInspection` (N-08), setup personel (N-09 opsional). Pembatalan pengajuan menyelesaikan N-01 |
| Waktu pemicu | Event/notification yang dibuat di dalam transaksi harus menunggu commit; jangan menulis notifikasi sebelum transaksi berhasil |
| Shared props Inertia | `notifications.unread_count`, `notifications.recent`, dan kartu “Perlu perhatian” untuk Beranda sudah tersedia |
| Frontend | `notification-bell.tsx` di topbar, halaman Notifikasi, kartu perhatian di Beranda, dan polling ringan sudah tersedia |
| Pembersihan | Perintah `notifications:prune --days=90` dijadwalkan harian pukul 02:00 Asia/Jakarta dengan `withoutOverlapping(10)`; produksi perlu cron `* * * * * php artisan schedule:run` |
| Test | Penentuan penerima per peristiwa, pengecualian pelaku, pengecualian project head yang tidak eligible, pembatalan pengajuan, penggabungan, penyelesaian otomatis, dan pembatasan akses (NT-04) |

### 6.3 Dampak ke fase lain

| Fase | Dampak |
|---|---|
| Phase 4 | Kotak masuk persetujuan tetap menjadi daftar tugas `project_head` yang berhak memutus; lonceng hanya penunjuk. N-01 selesai otomatis saat memo diputuskan atau pengajuan dibatalkan |
| Phase 5 | Penerima N-04/N-08 memakai keanggotaan kelompok aktif. Hanya koordinator yang memicu N-04/N-08 sesuai policy saat ini |
| Aturan Akses | Penerima ditentukan dengan kelompok dan peran; N-01/N-12 memakai aturan approval yang sebenarnya, bukan asumsi “semua project_head” |

---

## 7. Konsekuensi Keputusan Desain

| Keputusan | Manfaat | Konsekuensi |
|---|---|---|
| Hanya dalam aplikasi | Sederhana, tanpa biaya atau infrastruktur tambahan | Pengguna hanya tahu bila membuka aplikasi; pengajuan mendesak mungkin perlu diberi tahu manual |
| Berbasis saluran | Push/WhatsApp bisa ditambah tanpa mengubah pemicu | Aktual: `NotificationResolver` menulis kanal `database` langsung; penambahan kanal lain perlu mengubah resolver, bukan pemicu |
| Polling, bukan real-time | Tanpa WebSocket, mudah di-deploy | Tertunda sampai sekitar 1 menit |
| Mode A untuk pengingat | Tanpa cron | Pengingat tidak aktif mendorong; hanya terlihat saat aplikasi dibuka |
| Penerima approval mengikuti `canDecide()` | Tidak ada notifikasi untuk orang yang tidak dapat memutus | Resolver harus menyalin aturan approval dengan benar; perubahan policy harus diikuti |
| N-06 hanya untuk memo | Tidak membuat notifikasi untuk fitur yang belum ada | Perlu revisi dokumen bila edit SIR ditambahkan |
| Penggabungan notifikasi | Mengurangi kebisingan | Pengguna kehilangan detail tiap perubahan kecil; detail tetap ada di riwayat aktivitas |
| SIR baru tidak dinotifikasi | Menghindari banjir notifikasi | Anggota yang ingin tahu SIR baru harus melihat daftar |
| Penyelesaian otomatis | Tidak ada notifikasi basi | Logika tambahan pada approve, reject, dan cancel submission |

---

## 8. Pertanyaan Terbuka (untuk validasi)

1. **Perlukah pengingat tenggat menjadi notifikasi** dengan penjadwal, atau cukup penanda di daftar dan kartu “Perlu perhatian”? — **Dijawab:** Mode A penanda H-3 sampai hari-H; Mode B setelah deploy.
2. Berapa lama pengajuan persetujuan dianggap **menunggu terlalu lama** untuk N-12?
3. Apakah koordinator perlu diberi tahu saat memo di kelompoknya diajukan atau disetujui? Saat ini tidak, dan kode belum menyimpan koordinator per kelompok.
4. Apakah inspector perlu notifikasi bila ada **SIR baru di kelompoknya**? Saat ini tidak.
5. Apakah **ringkasan harian** untuk koordinator dan CM akan dibutuhkan?
6. Untuk pengguna di lebih dari satu proyek: tampil **semua proyek** dalam satu lonceng atau hanya proyek aktif?
7. Apakah N-06 perlu diperluas ke SIR bila fitur edit isi SIR ditambahkan?
8. Apakah N-09 (ditambahkan ke proyek / peran berubah) perlu diimplementasikan atau cukup menjadi log audit? — **Dijawab:** cukup log audit `project_member_logs`.
9. Seberapa lama notifikasi perlu disimpan (asumsi 90 hari)?
10. Apakah ke depan WhatsApp atau push akan dibutuhkan, sehingga perlu menyiapkan data nomor kontak?

---

## 9. Status Pengerjaan

- [x] Migration tabel `notifications` beserta `project_id`, `event`, `subject_type`, dan `subject_id`.
- [x] `NotificationRecipientResolver` dan `NotificationResolver`, termasuk aturan `canDecide()`, dedupe 10 menit, dan pembatalan pengajuan.
- [x] Kelas Notification dan pemicu `afterCommit` untuk N-01 sampai N-08.
- [x] Shared props `notifications.*`, `pending_approvals_count`, lonceng, halaman Notifikasi, dan polling ringan.
- [x] Kartu “Perlu perhatian” di Beranda: `overdue`, `receipt`, `pending`, dan `reopened`.
- [x] N-10 Mode A: `is_due_soon` H-3 sampai hari-H di daftar memo, detail memo, dan kartu “Perlu perhatian”.
- [x] `isOverdue()` diselaraskan dengan `scopeOverdue()`: hari-H belum dianggap terlambat, baru terhitung terlambat setelah tanggal tenggat lewat.
- [x] `notifications:prune --days=90` beserta test feature untuk penerima, pengecualian pelaku, NT-04, NT-06, NT-07, dan NT-10.
- [x] `notifications:prune --days=90` dijadwalkan harian pukul 02:00 Asia/Jakarta; test memastikan cron dan deskripsi jadwal.
- [x] Keputusan 2026-12-09: N-09 cukup log audit; N-10 H-3 + hari-H; Mode B setelah deploy.
- [ ] Validasi pertanyaan terbuka nomor 2, 6, 7, dan 9.
- [ ] Mode B setelah deploy.
