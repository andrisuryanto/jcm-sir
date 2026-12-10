# PRD — Inspector Supervision System (MVP: Form Inspeksi & Laporan)

**Versi:** 0.1 (Draft untuk validasi) · **Tanggal:** 21 November 2026 · **Pemilik:** Fullstack Developer

> Dokumen ini mencakup **MVP tahap awal** saja: menampilkan form inspeksi/temuan di HP dan menghasilkan laporan dari data tersebut. Bagian yang berasal dari prototipe diberi label **\[Prototipe\]**, bagian yang masih dugaan diberi label **\[Asumsi\]**, dan yang perlu dikonfirmasi ke lapangan ada di bagian Open Questions.

---

## 1. Ringkasan

**Masalah.** Inspector menghabiskan banyak waktu untuk dokumentasi dan penyusunan laporan administratif sehingga mengurangi waktu pengawasan di lapangan.

**Solusi MVP.** Aplikasi web *mobile-first* tempat inspector mencatat temuan lapangan lengkap dengan foto, lalu sistem otomatis menerbitkan dokumen laporan (PDF) dan daftar/ringkasan yang bisa dipantau. Pencatatan dilakukan sekali, laporan dihasilkan dari data itu.

**Pendekatan jangka panjang.** *Generic Core System + Project-Specific Configuration*. MVP dibangun di atas satu konfigurasi proyek, tetapi nama proyek, kategori, dan field form **tidak di-hardcode** sehingga proyek lain bisa ditambahkan kemudian tanpa menulis ulang inti sistem.

## 2. Latar Belakang & Temuan dari Prototipe

Prototipe saat ini (Google Apps Script + Sheets + Drive, proyek Azur Residences Bali) memiliki dua modul dengan siklus serupa:

- **Site Inspection Report (SIR):** input temuan, nomor unik, kategori disiplin (Struktur, Arsitektur, MEP, HSE), area pekerjaan, foto, tindak lanjut, status OPEN → CLOSED dengan foto bukti, output PDF dan dashboard closing performance. **\[Prototipe\]**
- **Memo Digital:** memo ke kontraktor dengan nomor memo, kategori (Peralatan, Material, Tenaga Kerja, Cara Pelaksanaan, Waktu, Mutu, Kebersihan, Lain-lain), kepada/up/tembusan, batas tindak lanjut (hari), instruksi, foto, dan closing. **\[Prototipe\]**

**Kelemahan yang ingin diperbaiki:** penomoran manual, inspector dipilih dari dropdown (bukan identitas login), nama proyek dan kategori ter-hardcode, satu foto per temuan, status hanya OPEN/CLOSED, tidak ada daftar/pencarian temuan, batas waktu belum dipantau.

## 3. Tujuan, Ruang Lingkup, dan Kriteria Sukses

### 3.1 Tujuan MVP

1. Inspector dapat mengisi form temuan dari HP dengan cepat (target: kurang dari 2 menit untuk temuan sederhana dengan 1-3 foto). **\[Asumsi target\]**
2. Sistem menerbitkan laporan PDF otomatis dari data yang diinput.
3. Pengguna dapat melihat daftar temuan, statusnya, dan ringkasan closing per kategori.
4. Arsitektur siap menerima konfigurasi proyek lain.

### 3.2 In Scope (MVP)

- Login dan pembatasan akses berdasarkan proyek dan peran
- Data master proyek/karyawan/jabatan/divisi dari HRIS (**read-only**)
- Form temuan inspeksi (mobile-first) dengan foto
- Penomoran dokumen otomatis
- Daftar temuan, detail, filter, pencarian
- Closing temuan dengan foto bukti
- Laporan PDF per temuan
- Dashboard ringkas (total, open, closed, closing rate per kategori)
- Satu konfigurasi proyek (kategori, field, template) yang disimpan sebagai data, bukan kode

### 3.3 Out of Scope (ditunda)

- Modul Memo Digital terpisah (tergantung jawaban Open Question #1)
- Checklist inspeksi berbasis Approved/Rejected
- Laporan harian, mingguan, bulanan
- Approval bertingkat dan verifikasi closing oleh pihak lain
- Form builder visual (konfigurasi diubah lewat developer/seed dulu)
- Mode offline penuh
- Notifikasi (WhatsApp/email), akses pihak eksternal (kontraktor/owner)
- Integrasi dua arah dengan HRIS

### 3.4 Kriteria Sukses (demo)

- Inspector login dari HP, mengisi form dengan foto, dan menyimpan tanpa error.
- PDF laporan terbit otomatis dan sesuai format yang disepakati.
- Temuan dapat ditutup dengan foto bukti dan statusnya terlihat di daftar dan dashboard.
- Menambah kategori atau mengganti nama proyek tidak memerlukan perubahan kode inti.

## 4. Pengguna dan Peran **\[Asumsi\]**

Peran dasar diturunkan dari jabatan di HRIS melalui tabel pemetaan yang dikelola di sistem ini (bukan di HRIS). Nama jabatan HRIS belum tentu sama dengan peran lapangan, sehingga pemetaan perlu dikonfirmasi.

| Peran | Tanggung jawab di MVP |
| --- | --- |
| Inspector | Membuat temuan, mengunggah foto, menutup temuan miliknya (aturan closing lihat BR-06) |
| Koordinator/Atasan Tim Supervisi | Melihat seluruh temuan proyek, melihat dashboard dan laporan; kemungkinan bisa melihat lebih dari satu proyek |
| Admin Sistem | Mengelola pemetaan jabatan → peran dan konfigurasi proyek |
| Direksi (read-only) | Melihat dashboard lintas proyek **\[Asumsi\]** |

Catatan dari HRIS: satu karyawan umumnya terdaftar di **satu proyek dengan satu jabatan** (pengecualian: direksi). Desain akses harus tetap mengizinkan pengguna lintas proyek sebagai kasus khusus.

## 5. Prinsip Produk (Mobile-First)

Pengguna utama bekerja di lapangan dengan smartphone, sering sambil berdiri atau berjalan, dengan sinyal yang belum tentu stabil. Maka:

1. **Desain dimulai dari layar HP** (lebar sekitar 360-430 px), desktop adalah perluasan, bukan sebaliknya.
2. **Ketik sesedikit mungkin:** gunakan pilihan (select), nilai default, dan data otomatis (tanggal, inspector, proyek, nomor).
3. **Satu tangan:** aksi utama di area jangkauan ibu jari (tombol simpan menempel di bawah layar).
4. **Foto adalah warga kelas satu:** ambil dari kamera langsung, banyak foto per temuan, terkompres otomatis.
5. **Tidak kehilangan input:** form yang belum tersimpan tidak boleh hilang karena sinyal putus atau layar tertutup.
6. **Jelas dan cepat:** status simpan/unggah selalu terlihat, tidak ada layar kosong tanpa indikator.

## 6. Alur Pengguna (MVP)

**Alur utama: mencatat temuan**

1. Inspector login → sistem mengenali proyek dan perannya dari HRIS.
2. Beranda menampilkan tombol besar **Buat Temuan Baru** dan daftar temuan terbaru milik proyek.
3. Inspector mengisi form (kategori, area pekerjaan, uraian, foto, tindak lanjut). Inspector, proyek, tanggal, dan nomor terisi otomatis.
4. Inspector menekan **Simpan**. Sistem menyimpan data, mengunggah foto, dan menerbitkan PDF.
5. Layar konfirmasi menampilkan nomor dokumen, tautan pratinjau/unduh PDF, dan tombol bagikan.

**Alur: closing temuan**

1. Inspector membuka daftar temuan, memilih temuan berstatus Open (tanpa mengetik nomor).
2. Mengunggah foto bukti perbaikan dan catatan singkat, lalu **Tutup Temuan**.
3. Status berubah menjadi Closed, tercatat siapa dan kapan, dan dashboard ikut berubah.

**Alur: memantau**

1. Atasan membuka dashboard: total temuan, open/closed, closing rate per kategori, daftar temuan melewati batas waktu **\[bergantung BR-05\]**.
2. Dapat memfilter per kategori, status, dan rentang tanggal, lalu membuka laporan PDF dari daftar.

## 7. Kebutuhan Fungsional

Prioritas: **M** = Must (wajib untuk demo), **S** = Should, **C** = Could.

### 7.1 Autentikasi dan Akses

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-01 | Pengguna login dan memperoleh sesi (session-based). Akun terhubung ke ID karyawan HRIS. | M |
| FR-02 | Pengguna hanya melihat dan mengisi data proyek yang ditugaskan kepadanya, kecuali peran lintas proyek. | M |
| FR-03 | Peran sistem diturunkan dari pemetaan jabatan HRIS → peran, dikelola admin. | M |
| FR-04 | Pengguna bisa tetap login di HP dalam durasi wajar agar tidak berulang login di lapangan. | S |

### 7.2 Data Master dari HRIS (read-only)

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-05 | Sistem membaca proyek, divisi, karyawan, jabatan, dan penugasan karyawan-proyek dari HRIS tanpa mengubahnya. | M |
| FR-06 | Sistem menyimpan salinan/referensi data yang dibutuhkan agar dokumen lama tetap menampilkan nama dan jabatan **saat dokumen dibuat**, meski data HRIS berubah. | M |
| FR-07 | Daftar inspector di form diambil dari karyawan proyek tersebut, atau otomatis dari pengguna yang login. | M |

### 7.3 Form Temuan Inspeksi

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-08 | Form dirender dari **definisi form per proyek** (daftar field, tipe, wajib/tidak, opsi) yang disimpan sebagai data. | M |
| FR-09 | Field awal mengikuti prototipe SIR: kategori temuan, area pekerjaan, uraian temuan, foto dokumentasi, tindak lanjut/instruksi perbaikan. **\[Prototipe\]** | M |
| FR-10 | Tersedia field tambahan yang berguna dan murah: nama pekerjaan, kontraktor terkait, batas waktu tindak lanjut (hari). **\[Asumsi, dikonfirmasi lewat Open Question\]** | S |
| FR-11 | Field otomatis: proyek, inspector, tanggal/waktu, nomor dokumen, status awal Open. | M |
| FR-12 | Validasi di sisi klien dan server dengan pesan galat jelas dalam bahasa Indonesia. | M |
| FR-13 | Draf form tersimpan otomatis di perangkat sampai berhasil dikirim. | S |

### 7.4 Foto dan Dokumentasi

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-14 | Ambil foto langsung dari kamera atau pilih dari galeri. | M |
| FR-15 | Beberapa foto per temuan (batas awal: 5 foto, dapat dikonfigurasi). | M |
| FR-16 | Foto dikompres di sisi klien sebelum unggah (target sekitar 1-2 MB per foto, sisi terpanjang sekitar 1600 px). | M |
| FR-17 | Foto dapat diberi keterangan singkat (opsional) dan dihapus sebelum simpan. | C |
| FR-18 | Foto disimpan terkait dengan temuan, dengan jenis: *temuan* atau *bukti closing*. | M |

### 7.5 Penomoran Dokumen

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-19 | Nomor dokumen dihasilkan otomatis, unik, tidak bisa diubah pengguna, dengan pola yang dikonfigurasi per proyek (kode proyek, urutan, bulan romawi, tahun). | M |
| FR-20 | Penomoran aman dari duplikasi saat beberapa pengguna menyimpan bersamaan. | M |

### 7.6 Daftar, Detail, dan Closing

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-21 | Daftar temuan (terbaru di atas) dengan status, kategori, area, tanggal. Filter dan pencarian nomor/kata kunci. | M |
| FR-22 | Halaman detail temuan: seluruh data, galeri foto, riwayat status. | M |
| FR-23 | Closing dilakukan dari detail/daftar temuan: foto bukti (wajib), catatan (opsional). Tidak perlu mengetik nomor. | M |
| FR-24 | Status tercatat dengan pelaku dan waktu. Status MVP: Open dan Closed; model data memungkinkan penambahan status lain. | M |

### 7.7 Laporan dan Dashboard

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-25 | PDF laporan per temuan terbit otomatis saat simpan dan dapat diunduh ulang kapan saja. | M |
| FR-26 | Tata letak PDF mengikuti template yang dikonfigurasi per proyek (kop, logo, field, foto). Format resmi **\[menunggu contoh PDF dari prototipe\]**. | M |
| FR-27 | PDF yang sudah terbit mencerminkan data saat itu; jika temuan ditutup, tersedia versi terbaru yang memuat data closing dan foto bukti. | S |
| FR-28 | Dashboard: total temuan, open, closed, closing rate; distribusi dan closing performance per kategori. **\[Prototipe\]** | M |
| FR-29 | Laporan rekap (daftar temuan dalam rentang tanggal) dalam bentuk PDF atau ekspor. | C |

### 7.8 Konfigurasi Proyek

| ID | Kebutuhan | Prio |
| --- | --- | --- |
| FR-30 | Setiap proyek punya konfigurasi: daftar kategori, definisi form, pola nomor, template laporan, batas foto. | M |
| FR-31 | MVP cukup menyediakan **satu konfigurasi** (proyek Azur Bali) yang dimuat dari seed/pengaturan, tanpa antarmuka form builder. | M |
| FR-32 | Antarmuka admin sederhana untuk mengubah daftar kategori dan pola nomor. | C |

## 8. Konsep Data (tingkat konseptual, belum skema)

Skema database baru disusun setelah proses bisnis tervalidasi. Di bawah ini hanya gambaran entitas dan hubungannya.

- **Proyek** (dari HRIS) memiliki **Konfigurasi Proyek** (kategori, definisi form, pola nomor, template laporan).
- **Karyawan** (dari HRIS) bertugas di satu **Proyek** dengan satu **Jabatan**; sistem menyimpan referensi dan salinan (snapshot) yang dibutuhkan.
- **Pengguna sistem** terhubung ke satu Karyawan dan memiliki **Peran**.
- **Temuan Inspeksi** milik satu Proyek, dibuat oleh satu Pengguna, memiliki nomor unik, kategori, status, nilai field (sesuai definisi form), dan banyak **Lampiran Foto**.
- **Riwayat Status** mencatat perubahan status temuan (siapa, kapan, catatan, foto bukti).
- **Laporan/Dokumen** (PDF) diturunkan dari Temuan dan menyimpan versi serta waktu terbit.

Catatan desain: nilai field yang bervariasi per proyek disimpan fleksibel (misalnya kolom JSON) sedangkan field yang dipakai untuk pelaporan dan filter (kategori, status, tanggal, proyek) tetap berupa kolom terstruktur agar dashboard cepat dan konsisten.

## 9. Aturan Bisnis

| ID | Aturan | Status |
| --- | --- | --- |
| BR-01 | Satu temuan milik tepat satu proyek. | Asumsi |
| BR-02 | Nomor dokumen unik per proyek dan dibuat otomatis oleh sistem. | Asumsi (prototipe memakai input manual) |
| BR-03 | Pengguna hanya mengakses data proyeknya, kecuali peran lintas proyek (mis. direksi). | Dikonfirmasi sebagian (pola HRIS) |
| BR-04 | Temuan hanya bisa ditutup dengan minimal satu foto bukti. | Prototipe |
| BR-05 | Batas waktu tindak lanjut dihitung dalam hari sejak tanggal temuan; temuan Open melewati batas ditandai terlambat. | Asumsi (hanya terlihat pada Memo) |
| BR-06 | Siapa yang boleh menutup temuan (pembuat saja, sesama inspector, atau atasan) belum ditentukan. Default MVP: inspector proyek tersebut. | **Open Question** |
| BR-07 | Temuan yang sudah dibuat tidak dihapus; koreksi dicatat sebagai perubahan beserta pelaku dan waktu. | Asumsi (keterlacakan) |
| BR-08 | Data historis tetap menampilkan nama dan jabatan saat dokumen dibuat. | Rekomendasi desain |

## 10. Kebutuhan UI/UX Mobile-First

### 10.1 Prinsip layout

- Satu kolom, jarak antar elemen lega, teks dasar minimal 16 px agar tidak memicu zoom otomatis di iOS.
- Target sentuh minimal 44 × 44 px; tombol aksi utama selalu terlihat (bar aksi menempel di bawah).
- Navigasi sederhana: tab bawah atau tombol aksi mengambang untuk **Buat Temuan**; maksimal 3-4 tujuan utama (Beranda, Temuan, Dashboard, Profil).
- Form panjang dibagi menjadi bagian yang jelas (accordion atau langkah singkat) dan menampilkan progres.
- Mendukung mode terang dan gelap (ThemeProvider yang sudah ada), kontras baik untuk dipakai di bawah sinar matahari.

### 10.2 Pola interaksi

- Pilihan kategori memakai select/drawer (bukan ketik); area pekerjaan memakai saran dari input sebelumnya agar tidak mengetik ulang. **\[Asumsi\]**
- Tombol kamera besar; pratinjau foto berupa thumbnail yang bisa dihapus; indikator kemajuan unggah per foto.
- Tombol **Simpan** menampilkan status (menyimpan, berhasil, gagal) dan mencegah kirim ganda.
- Jika koneksi gagal: tampilkan pesan jelas, input tetap tersimpan, dan tersedia tombol coba lagi.
- Konfirmasi sebelum meninggalkan form yang belum tersimpan.
- Daftar temuan berbentuk kartu (bukan tabel lebar) dengan status berwarna dan ikon; tabel hanya di layar besar.

### 10.3 Pemetaan komponen shadcn/ui (usulan)

| Kebutuhan | Komponen |
| --- | --- |
| Form dan validasi | Form, Input, Textarea, Select, Label |
| Pilihan di HP | Drawer atau Sheet |
| Daftar dan detail | Card, Badge, Tabs, Separator |
| Aksi | Button, Dialog/AlertDialog (konfirmasi) |
| Status/notifikasi | Sonner (toast), Skeleton, Progress |
| Dashboard | Card, Table (desktop), Chart bila diperlukan |

Sesuai prinsip proyek: tidak membuat komponen paralel jika shadcn/ui sudah menyediakan primitifnya.

## 11. Kebutuhan Non-Fungsional

- **Kinerja:** halaman form terbuka dalam kurang dari 3 detik pada jaringan 4G biasa; unggah foto tidak memblokir pengisian form.
- **Keandalan:** pengiriman foto yang gagal bisa diulang tanpa mengisi ulang form; tidak ada penyimpanan setengah jadi yang membingungkan (temuan dan lampiran konsisten).
- **Keamanan:** akses berbasis peran dan proyek di sisi server; validasi file (jenis dan ukuran); foto dan PDF tidak dapat diakses tanpa login; akun HRIS read-only (user database hanya SELECT bila memakai koneksi langsung); data sensitif HR tidak ikut dibaca.
- **Keterlacakan:** pelaku dan waktu untuk pembuatan temuan dan perubahan status.
- **Kompatibilitas:** browser mobile terkini (Chrome Android, Safari iOS) dan desktop; dipasang sebagai PWA bila memungkinkan (ikon di layar utama).
- **Pemeliharaan:** konfigurasi proyek terpisah dari kode; penamaan dan struktur modul rapi agar bisa ditambah tahap berikutnya.
- **Pencadangan:** basis data dan berkas unggahan masuk jadwal backup.

## 12. Pendekatan Teknis (sesuai stack terkunci)

- **Arsitektur:** monolit Laravel 13 + Inertia.js (React 19, TypeScript). Tidak ada layer API terpisah; data ke frontend lewat props `Inertia::render()`.
- **UI:** shadcn/ui + Tailwind CSS 4, ikon lucide-react, notifikasi sonner, Ziggy untuk route.
- **Auth:** session-based (Laravel native). Sanctum tidak diperlukan selama tidak ada klien non-browser.
- **Data HRIS (read-only):** dibaca melalui lapisan layanan master data (mengikuti pola `MasterApiService` yang sudah ada **\[Asumsi: ini jalur akses HRIS, perlu dikonfirmasi\]**), dengan sinkronisasi/salinan lokal untuk data yang dibutuhkan dokumen historis.
- **Basis data:** MySQL/MariaDB; nilai field variabel per proyek memakai kolom JSON, field pelaporan berupa kolom terstruktur.
- **File:** penyimpanan lewat sistem filesystem Laravel (disk lokal atau object storage, dapat ditukar lewat konfigurasi).
- **PDF:** template HTML ke PDF di sisi server (usulan awal DomPDF; evaluasi Chromium headless jika tata letak resmi menuntut presisi tinggi).
- **TanStack Query:** belum dipakai di MVP; Inertia sudah mencukupi.
- **Offline:** di luar MVP. Yang dilakukan hanya menjaga draf lokal dan pesan galat yang jelas.

## 13. Asumsi

1. Demo awal memakai alur SIR (temuan → tindak lanjut → closing).
2. MVP hanya untuk satu proyek (Azur Bali) dengan arsitektur siap multi-proyek.
3. Akses HRIS read-only dan tersedia dari aplikasi ini (koneksi basis data atau layanan master data).
4. Format PDF resmi dapat diperoleh dari contoh dokumen prototipe.
5. Pengguna memiliki kamera HP dan koneksi internet di lokasi (setidaknya intermiten).
6. Satu karyawan pada umumnya satu proyek dan satu jabatan.

## 14. Open Questions (urut prioritas)

1. **Apakah form yang diminta adalah form temuan seperti SIR, atau form inspeksi berbasis checklist (Approved/Rejected)?** Menentukan isi form dan laporan.
2. **Apa hubungan SIR dan Memo?** Apakah memo terbit dari SIR, atau dokumen yang berdiri sendiri?
3. **Siapa yang boleh menutup temuan, dan apakah ada verifikasi?** (BR-06)
4. **Bisa dapatkan contoh PDF SIR dan Memo serta struktur kolom sheet "SIR Monitoring"?** Menentukan format laporan dan field final.
5. **Aturan penomoran dokumen yang sebenarnya** (contoh prototipe tidak konsisten dengan tanggal).
6. **Jabatan HRIS mana yang memetakan ke peran inspector, koordinator, dan lainnya?**
7. **Apakah aplikasi ini dan HRIS satu server/basis data?** Menentukan cara membaca data HRIS.
8. **Seberapa stabil sinyal di lokasi proyek**, apakah mode offline akan dibutuhkan?
9. **Siapa penerima laporan** (internal saja atau juga owner/kontraktor)?

## 15. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Salah menebak jenis form (temuan vs checklist) | Demo tidak sesuai harapan | Konfirmasi Open Question #1 sebelum membangun form |
| Format laporan resmi belum diketahui | PDF dirombak berulang | Minta contoh PDF prototipe; template dibuat terpisah dari data |
| Unggah foto lambat di sinyal lemah | Inspector enggan memakai | Kompres di klien, unggah bertahap, coba ulang, draf lokal |
| Over-engineering demi fleksibilitas | Tenggat meleset | Satu konfigurasi dulu, tanpa form builder; fleksibilitas hanya pada data |
| Jabatan HRIS tidak cocok dengan peran lapangan | Akses keliru | Tabel pemetaan di sistem ini dan validasi ke tim lapangan |
| Ketergantungan pada HRIS | Gangguan jika HRIS berubah | Lapisan layanan, salinan lokal, akun read-only |

## 16. Tahapan Pengerjaan MVP (urutan, bukan estimasi waktu)

1. **Validasi:** jawab Open Question #1-4, kumpulkan contoh PDF.
2. **Fondasi:** autentikasi, koneksi data HRIS read-only, pemetaan peran, struktur konfigurasi proyek.
3. **Form dan foto:** form temuan mobile-first, kamera, kompresi, penomoran otomatis, simpan.
4. **Daftar dan detail:** daftar temuan, filter, detail, closing dengan foto bukti.
5. **Laporan:** template PDF, penerbitan otomatis, unduh ulang.
6. **Dashboard ringkas:** total, open/closed, closing rate per kategori.
7. **Uji lapangan singkat:** dicoba oleh 1-2 inspector di HP, perbaikan dari umpan balik, lalu demo.

## 17. Kriteria Penerimaan Demo

- [ ] Login dari HP berhasil dan hanya menampilkan proyek yang berhak.
- [ ] Form temuan terbuka nyaman di layar HP (tanpa zoom atau scroll horizontal).
- [ ] Dapat mengambil dan melampirkan minimal 3 foto, ukuran terkompres.
- [ ] Nomor dokumen terbit otomatis dan unik.
- [ ] Setelah simpan, PDF terbit dan dapat diunduh/dibagikan.
- [ ] Temuan muncul di daftar dengan status Open; dapat ditutup dengan foto bukti menjadi Closed.
- [ ] Dashboard menampilkan total, open, closed, closing rate per kategori dengan data yang akurat.
- [ ] Mengubah daftar kategori/nama proyek dilakukan lewat konfigurasi, bukan perubahan kode inti.
