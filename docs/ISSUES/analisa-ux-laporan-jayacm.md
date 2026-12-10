# Analisa UI/UX: Beranda & Laporan Inspector (JayaCM)

> Dokumen ini merangkum penilaian atas implementasi saat ini (screenshot Beranda, `report.tsx`, `report.ts`, dan format spreadsheet laporan lama). Fokus pada alur, struktur informasi, interaksi, dan validasi, bukan kode.

- **Pengguna utama**: Inspector (lapangan, satu tangan, cahaya terang, sinyal bisa lemah)
- **Pembaca sekunder**: Project Head / supervisor, penerima PDF (manajemen)
- **Tanggal analisa**: 3 Desember 2026

---

## 1. Ringkasan Eksekutif

1. Dashboard dan halaman Laporan saat ini adalah **salinan hampir 1:1 dari spreadsheet manajemen** (tiga tabel: Monitoring, Distribusi Inspeksi, Closing Performance) yang dipadatkan ke ponsel. Itu sebabnya terasa seperti "web yang dikecilkan" dan generik.
2. Section disusun berdasarkan **dimensi data** (kategori, tim, area, paket, aspek), bukan berdasarkan **pertanyaan pengguna**. Akibatnya banyak bagian sulit dibaca: tidak jelas menjawab apa dan apakah angkanya bagus atau buruk.
3. Data kategori yang sama tampil **tiga kali** (Distribusi, Closing Performance, Kategori temuan).
4. Rekomendasi inti: **pisahkan "laporan" (PDF/ekspor, format lama dipertahankan) dari "tampilan di aplikasi"** (dirancang untuk dipindai cepat dan ditindaklanjuti).
5. Beranda sebaiknya berisi **hal yang perlu ditindak**, sedangkan analisis hanya hidup di halaman Laporan.

---

## 2. Penilaian Beranda (dari screenshot)

### Yang sudah baik
- Bottom nav lima tujuan dengan aksi tengah cocok untuk satu tangan.
- Konteks proyek aktif terlihat di atas.
- Pemisahan "Perlu perhatian" dari statistik sudah benar secara konsep.

### Masalah berdasarkan tingkat keparahan

**Kritis**
- Konten terpotong di sisi kanan pada bagian analisis (tombol "Und…", kolom "CLOSIN…", "Klik untuk membuk…", daftar Tim/Area/Paket/SIR terbaru).
- Kontradiksi: banner "Tidak ada yang perlu perhatian" diikuti lima seksi yang semuanya "Tidak ada." (pesan sama muncul enam kali).

**Tinggi**
- Hierarki terbalik: sapaan, filter, KPI, perhatian, analisis panjang, SIR terbaru di paling bawah.
- Informasi diulang: Total/Open/Closed/Closing rate muncul di kartu ringkasan dan di tabel Monitoring. "Total SIR" turunan dari Open + Closed.
- Lima `select` filter terbuka menghabiskan hampir satu layar sebelum ada data.
- Aksi utama lemah: "Buat SIR" dan "Buat memo" hanya pill kecil, padahal ada tiga jalur untuk aksi sama (pill, FAB, tab).
- Konten lebih cocok untuk supervisor daripada inspector.

**Sedang**
- Warna merek merah sama dengan warna status open/bahaya.
- Teks abu-abu kecil sulit dibaca di bawah matahari.
- Format tanggal tidak konsisten (`30/11/2026, 15.41.33`, `23 Nov`, `26/11/2026`); detik tidak berguna.
- Chip "600" tanpa makna jelas.
- Istilah tidak selaras: nav "Temuan" vs dashboard "SIR".

### Kenapa terasa "generik AI" dan "web di mobile"
1. Semua elemen berbobot sama (kartu, radius, bayangan identik).
2. Kartu di dalam kartu, sehingga padding terbuang dan ruang kosong terasa tidak disengaja.
3. Resep template: sapaan "Selamat datang, NAMA", hero gradien lembut, pill chip, panah di pojok kartu KPI.
4. Pola desktop di ponsel: tabel, dropdown berderet, tombol unduh.
5. Tidak ada elemen khas domain konstruksi: foto temuan, lokasi/area, tingkat keparahan, jatuh tempo.

### Susunan Beranda yang disarankan
1. **Header ringkas**: proyek aktif, indikator sinkron/offline, notifikasi. Sapaan besar dan NRP pindah ke Profil.
2. **Perlu tindakan**: satu daftar gabungan, urut urgensi (judul, area, umur, status). Jika kosong, satu baris "Semua beres".
3. **Draft & antrean kirim** (penting untuk sinyal lemah; belum ada).
4. **Satu strip statistik** (Open, Terlambat, Closed) dalam satu baris; closing rate sebagai angka kecil.
5. **SIR terbaru** sebagai daftar baris (thumbnail foto, area, status).
6. Analisis dipindah ke halaman **Laporan**, dengan link dari strip statistik.
7. Kurangi kartu; pakai baris berpembatas tipis dan satu elemen dominan.
8. Pisahkan warna merek dari warna status.
9. Naikkan kontras dan ukuran teks sekunder; pakai tanggal relatif dengan satu format.

---

## 3. Konteks: Spreadsheet Laporan Lama

Sumber: "Dashboard Site Inspection Report", filter **Paket Pekerjaan: Show Unit Azur Bali**.

| Monitoring | Total |
|---|---|
| Total SIR | 58 |
| SIR Closed | 5 |
| SIR Open | 53 |
| Closing Rate | 8,77% |

| Kategori | Jumlah | Persentase | Closed | Open | Closing Rate |
|---|---|---|---|---|---|
| Struktur | 12 | 20,69% | 0 | 12 | 0,00% |
| Arsitektur | 32 | 55,17% | 2 | 30 | 6,25% |
| MEP | 11 | 18,97% | 2 | 9 | 18,18% |
| HSE (Safety) | 3 | 5,17% | 1 | 2 | 33,33% |

### Temuan pada spreadsheet
1. **Closing rate 8,77% vs 5/58 = 8,62%.** Dugaan: penyebut 57 (ada SIR dikecualikan) atau angka manual. Perlu dipastikan dan disamakan dengan `closing_rate_definition` di backend.
2. Penamaan tidak konsisten: "ARSITEKTUR" vs "ARSITEK", "HSE" vs "HSE (Safety)".
3. Pie chart 3D mendistorsi (potongan merah tampak terbesar karena perspektif).
4. Tidak ada tanggal pembuatan, ringkasan filter, atau nama pembuat laporan.
5. **Paket pekerjaan adalah pengiris utama laporan**, tetapi tidak ada sebagai filter di aplikasi.

### Pesan sebenarnya dari data
> Dari 58 SIR, 53 masih open, dan Struktur belum menutup satu pun.

Tiga tabel memaksa pembaca menghitung sendiri untuk sampai ke kesimpulan ini.

### Catatan koreksi
Tabel di `report.tsx` sudah punya fallback mobile (daftar baris di bawah breakpoint `sm`). Pemotongan "CLOSIN…" di screenshot kemungkinan berasal dari komponen Beranda yang berbeda atau build lama. **Perlu dikonfirmasi** apakah Beranda memakai komponen terpisah.

---

## 4. Penilaian Teknis `report.tsx`

### Tinggi
- **Data kategori sama tampil tiga kali** (Distribusi, Closing performance, MiniList "Kategori temuan"). Di mobile, tabel 5 kolom jadi 5 baris label-nilai per kategori (4 kategori = 20 baris).
- **Filter bermasalah**:
  - "Lingkup tim" dan "Tim" tumpang tindih.
  - Filter "Umur temuan" membuat closing rate tidak bermakna (umur hanya relevan untuk yang open).
  - Definisi closing rate ditempel di subjudul.
  - Filter Paket pekerjaan tidak ada.
- **Berbagi lemah**: hanya "Unduh PDF" membuka tab baru; tidak ada Bagikan. `generated_at` ada di data tetapi tidak ditampilkan.
- **Angka tidak bisa ditelusuri andal**: bucket "Umur SIR open" tidak bisa diketuk; Area dan Paket drill-down lewat `search` teks nama sehingga jumlah di tujuan bisa berbeda dari angka di kartu.

### Sedang
- Baris yang bisa diketuk dan yang tidak tampil identik (tanpa chevron); catatan "Klik untuk membuka…" hanya menambal.
- Tab ±28px dengan teks 12px (di bawah target sentuh 44px). Banyak teks `text-xs text-foreground/70`.
- Judul ganda "Laporan" (header layout dan h1 kartu).
- Istilah campur: tab "Temuan" berisi "SIR"; "Open/Closed" vs "Selesai/Menunggu/Terlambat".
- Antrean persetujuan: rata-rata dalam menit mentah; keterangan menit muncul dua kali; tombol "Lihat" dan baris daftar menuju tujuan serupa; catatan "Hanya untuk Project Head" adalah catatan izin internal.
- `value: row.status` pada "SIR terbaru" menampilkan nilai mentah (belum dilokalkan; `STATUS_LABELS` belum punya label `open` yang konsisten dipakai).
- Tidak ada indikator loading saat filter berganti, dan tidak ada tanda butuh koneksi.
- Dua implementasi berbeda (Beranda vs Laporan) dengan judul dan warna berbeda.

### Hal yang perlu dicek di kode
- **Parameter filter tidak konsisten**: `queryWith` mengirim `category`, sedangkan `inspectorReportUrl` dan `applyFilter` memakai `category_id`. Salah satu jalur mungkin diam-diam mengabaikan filter kategori.

---

## 5. Relevansi Konten per Section

Struktur saat ini mencampur tiga jenis konten:

1. **Tindak lanjut** ("apa yang harus saya kerjakan?"): SIR open, umur, memo terlambat.
2. **Kinerja** ("bagaimana kondisi proyek?"): closing rate, kategori, tim, paket.
3. **Administrasi** ("apakah proyek siap dipakai?"): tab Proyek, antrean persetujuan.

Asumsi: pembaca utama adalah inspector; Project Head/supervisor pembaca sekunder.

| Section | Relevan? | Catatan |
|---|---|---|
| Monitoring | Ya | Duplikat dengan Beranda; tanpa pembanding (target/tren), 8,6% tidak bermakna. |
| Distribusi inspeksi (%) | Rendah | Menjawab "porsi tiap kategori", bukan keputusan. Cukup di PDF. |
| Kinerja penutupan | Ya | Paling berguna, tetapi tertimbun di bawah dua tabel lain. |
| Kategori temuan | Duplikat | Data sama; menekankan yang closed, padahal inspector butuh yang open. |
| Tren pembuatan temuan | Membingungkan | Lihat bagian 6. |
| Umur SIR open | Ya, lemah | Bar = proporsi terhadap total open, bukan hari; tidak bisa melihat SIR mana yang tua. |
| Tim | Supervisor saja | Untuk "Tim saya" isinya satu baris. |
| Area kerja, Paket kerja | Tidak jelas | Hanya total tanpa status; tidak bisa disimpulkan baik/buruk. Lebih cocok sebagai filter. |
| SIR terbaru | Ya, salah tempat | Milik Beranda atau tab SIR. |
| Status memo | Membingungkan | Lihat bagian 6. |
| Antrean persetujuan | Ya (Project Head) | Perlu satuan waktu manusiawi. |
| Memo saya | Ya | Cukup jelas. |
| Aspek memo | Tidak jelas | Hitungan per aspek tanpa status dan tanpa tindakan. |
| Kontraktor | Mungkin | Tidak jelas apakah memo dikeluarkan kepada mereka atau belum dijawab. |
| Personel per peran, Kesiapan proyek, Tim inspeksi | Bukan laporan | Checklist setup; lebih cocok di halaman Setup (`setup.show`). |

---

## 6. Kenapa Beberapa Section Sulit Dibaca

1. **Tren pembuatan temuan.** Panjang bar = total SIR yang *dibuat* minggu itu, dibagi closed/open menurut status *sekarang*. Pembaca hampir pasti mengira "closed" berarti ditutup pada minggu itu. Dengan satu baris data, tampak seperti progress bar. Jika tujuannya melihat penumpukan, yang dibutuhkan adalah "open di akhir minggu" dan "ditutup minggu ini".
2. **Status memo.** Bar dihitung terhadap status terbanyak (`statusMax`), bukan total, sehingga bar penuh hanya berarti "terbanyak". Daftar status juga mencampur siklus hidup (draft, diterbitkan, selesai) dan urgensi (terlambat); tidak jelas apakah angka saling menjumlah.
3. **Tidak ada pembanding.** Tanpa target, periode sebelumnya, atau penanda normal, angka tidak bisa diinterpretasi.
4. **Jargon tanpa penjelasan.** "Closing rate", "Aspek", "Pembuat dokumen aktif", "Kesiapan proyek". Label "Tim" dan "Area kerja" tidak menyebut ukurannya.
5. **Tidak ada kesimpulan.** Semua data mentah, tanpa kalimat seperti "Struktur belum menutup satu pun SIR".

---

## 7. Struktur Konten yang Diusulkan (berbasis pertanyaan)

### Inspector: tiga pertanyaan
1. **"Seberapa banyak yang masih terbuka, dan ada yang mendesak?"** Satu baris ringkasan ("53 dari 58 open") dengan bar closed/open, ditambah daftar SIR open terlama.
2. **"Di mana yang paling tertinggal?"** Satu daftar kategori gabungan diurutkan dari open terbanyak, dengan satu kalimat kesimpulan di atasnya.
3. **"Apa yang berubah belakangan ini?"** Tren dengan definisi jelas, atau dihapus jika data belum cukup.

### Project Head / supervisor (tambahan)
Perbandingan tim, antrean persetujuan, memo per kontraktor, semuanya dengan penjelasan ukuran.

### Dibuang atau dipindah
- Distribusi persen: cukup di PDF.
- Area dan Paket: jadikan filter (kecuali ditambah status).
- SIR terbaru: ke Beranda.
- Tab Proyek: ke Setup.

### Aturan uji tiap section
Judul harus bisa ditulis sebagai **pertanyaan**; di bawahnya ada **jawaban satu kalimat atau satu angka**, plus **tindakan yang bisa diketuk**.

### Contoh daftar kategori gabungan (data 58 SIR)

| Kategori | Open | Total | Closing rate |
|---|---|---|---|
| Struktur | 12 | 12 | 0% |
| Arsitektur | 30 | 32 | 6,25% |
| MEP | 9 | 11 | 18,18% |
| HSE | 2 | 3 | 33,33% |

Tiap baris punya bar closed/open, chevron, dan menuju daftar SIR open untuk kategori tersebut dengan jumlah yang sama persis.

---

## 8. Rencana Penyesuaian Implementasi

### Fase 1: frontend saja (data di `report.ts` sudah cukup)

**Header dan filter**

| Sekarang | Perubahan |
|---|---|
| h1 "Laporan" di kartu | Hapus; `AppLayout` sudah punya title. |
| `closing_rate_definition` di subjudul | Pindah ke ikon info (popover). |
| 5 `select` terbuka | Satu tombol "Filter (n)" membuka bottom sheet + chip filter aktif yang bisa dihapus (`activeFilterLabels` sudah siap). |
| `group_scope` + `group_id` | Satu pilihan "Tim" default "Tim saya". |
| Filter `aging` global | Keluarkan; jadikan bagian "Umur open" yang bisa diketuk. |
| "Unduh PDF" tunggal | Jadikan "Bagikan" (`navigator.share` dengan fallback unduh). |

**Tab**
- Ubah label "Temuan" menjadi "SIR" (satu glosarium se-aplikasi).
- Segmented selebar layar, tinggi 44px.
- Cek `meta.tabs` per peran; untuk inspector, tab Proyek dan Memo mungkin tidak perlu.

**Tab SIR untuk inspector**
1. Satu baris ringkasan dari `sir.summary` (menggantikan tabel Monitoring).
2. Satu daftar kategori dari `sir.categories`, diurutkan `open` terbanyak, dengan chevron dan drill-down `status=open` + kategori. `percent` jadi angka sekunder atau hanya di PDF.
3. Umur open: bucket bisa diketuk; `gte14` berwarna peringatan.
4. Rincian (Tim, Area, Paket) sebagai bagian sekunder yang bisa dilipat; tren dibatasi ±8 minggu terakhir.
5. Hapus "SIR terbaru" dari Laporan; jika dipertahankan, lokalkan status lewat `STATUS_LABELS`.

**Visual dan keterbacaan**
- Teks sekunder dari `text-xs text-foreground/70` menjadi minimal `text-sm` dengan opasitas ±80%.
- Chevron untuk semua baris yang bisa diketuk; hapus catatan "Klik untuk membuka…".
- Warna status terpisah dari warna merek (open satu warna, closed hijau, terlambat oranye), konsisten dengan Beranda.

**Tab Memo**
- Tampilkan rata-rata antrean sebagai "2 hari"/"3 jam".
- Hapus catatan "Hanya untuk Project Head".
- Satukan tombol "Lihat" dan baris daftar.

### Fase 2: butuh backend
1. Filter **Paket pekerjaan** (`options.packages`, `filters.package_id`), diterapkan ke semua agregasi dan PDF.
2. `id` pada `areas` dan `packages` agar drill-down memakai filter pasti, bukan `search` teks.
3. **Satu definisi closing rate** (selesaikan 8,77% vs 8,62%); tampil di popover dan dipakai PDF.
4. **PDF**: pertahankan tiga tabel dan urutannya; tambahkan `generated_at`, ringkasan filter (termasuk paket), nama pembuat, satu nama resmi per kategori; ganti pie 3D dengan bar horizontal atau hapus.

### Urutan pengerjaan
1. Daftar kategori gabungan + chevron + drill-down open (dampak terbesar, tanpa backend).
2. Filter bottom sheet + chip + penggabungan Tim.
3. Tombol Bagikan + penyederhanaan header.
4. Fase 2.

---

## 9. Pertanyaan Validasi

**Dengan inspector**
- Apa yang pertama kali dilakukan saat membuka aplikasi? (Dugaan: buat SIR atau cek yang belum selesai.)
- Section Laporan mana yang dibuka dan dimanfaatkan, mana yang selalu dilewati?
- Apakah "SIR" dan "Temuan" dipahami sebagai hal yang sama?
- Seberapa sering sinyal buruk; apakah draft/antrean offline masalah nyata?
- Apakah Area dan Paket dipakai untuk menilai kinerja atau hanya mencari data?

**Dengan manajemen / penerima PDF**
- Apa yang dicari pertama kali: closing rate total atau per kategori?
- Apakah format tiga tabel wajib (standar perusahaan/permintaan klien) atau kebiasaan?
- Apakah laporan selalu dibuat per paket pekerjaan?
- Apakah 8,77% disengaja (penyebut 57) atau salah hitung?

**Dengan Project Head**
- Apa itu "Aspek" memo dan "Kontraktor", dan keputusan apa yang diambil dari angka itu?
- Siapa yang benar-benar membuka tab Proyek, dan apakah paham itu checklist setup?

**Untuk tim**
- Apakah Beranda memang memakai komponen terpisah dari `report.tsx`?
- Dari mana halaman Laporan dibuka, karena bottom nav tidak memiliki tab Laporan?

---

## 10. Batasan Analisa

- Screenshot Beranda hanya dari satu akun dengan data sangat sedikit (1 SIR, closing rate 100%). Uji ulang dengan data padat (±58 SIR, banyak memo, daftar panjang).
- Angka spreadsheet dibaca dari gambar; beberapa kolom di foto pertama buram, dikonfirmasi lewat foto kedua.
- Penilaian dibuat tanpa observasi langsung pengguna; semua poin berstatus hipotesis sampai divalidasi di lapangan.
- Isi `meta.tabs` per peran dan komponen Beranda belum terlihat; perlu dikonfirmasi.

## 11. Langkah Berikutnya

1. Wireframe teks halaman **Laporan** versi baru berbasis pertanyaan (contoh data 58 SIR).
2. Wireframe teks **Beranda inspector** (tindakan dulu).
3. Tata letak **PDF** yang mempertahankan format spreadsheet, dengan tambahan metadata.
4. Alur **Buat SIR** (termasuk draft dan perilaku offline).
