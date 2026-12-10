# Rencana Implementasi — Daftar, Buat & Detail Inspeksi (Phase 1)

**Status:** ✅ Semua tahap selesai diimplementasikan.

---

## Tahap 1 — Backend: Controller & Routes ✅

| File                                            | Status                                        |
| ----------------------------------------------- | --------------------------------------------- |
| `app/Http/Controllers/InspectionController.php` | ✅ Dibuat — index, create, store, show, photo |
| `routes/web.php`                                | ✅ 5 route terdaftar                          |

**Route aktif:**

```
GET  /findings                  → findings.index
GET  /findings/create           → findings.create
GET  /findings/photo/{photo}    → findings.photo   (stream file dari disk lokal)
POST /findings                  → findings.store
GET  /findings/{inspection}     → findings.show
```

---

## Tahap 2 — Backend: Validasi & Unggah Foto ✅

`app/Http/Requests/StoreInspectionRequest.php`

| Field                | Rule                                                                      |
| -------------------- | ------------------------------------------------------------------------- |
| `category_id`        | `required\|integer\|exists:inspection_categories,id` + guard milik proyek |
| `inspector_name`     | `required\|string\|max:100`                                               |
| `inspector_position` | `nullable\|string\|max:100`                                               |
| `inspected_at`       | `required\|date\|before_or_equal:now+5min` _(timezone Asia/Jakarta)_      |
| `work_area`          | `required\|string\|max:150`                                               |
| `description`        | `required\|string\|max:5000`                                              |
| `follow_up`          | `nullable\|string\|max:5000`                                              |
| `photos`             | `required\|array\|min:1\|max:5`                                           |
| `photos.*`           | `required\|file\|mimes:jpg,jpeg,png,webp\|max:10240`                      |
| `captions.*`         | `nullable\|string\|max:200`                                               |

**Foto disimpan** di `storage/app/inspections/{inspection_id}/` via disk `local`.

---

## Tahap 3 — Frontend: Halaman Daftar ✅

`resources/js/pages/findings/index.tsx`

- Filter status pill: Semua / Open / Closed
- Search bar → Inertia `router.get` preserve state
- Kartu inspeksi pakai komponen `Item` dari `@/components/ui/item`
- Empty state pakai komponen `Empty` dari `@/components/ui/empty`
- Pagination pakai `Pagination` + `PaginationLink` dari `@/components/ui/pagination`

---

## Tahap 4 — Frontend: Form Buat Inspeksi ✅

`resources/js/pages/findings/create.tsx`

Stack: `react-hook-form` + `zodResolver` (pola jcm-hris), bukan `useForm` Inertia.

| Field          | Komponen                                                     |
| -------------- | ------------------------------------------------------------ |
| `category_id`  | `Select` Base UI — prop `items` wajib untuk resolve label    |
| `inspected_at` | `DateTimePicker` — kalender + input waktu dalam satu popover |
| `work_area`    | `Input`                                                      |
| `description`  | `RichTextEditor` (Tiptap)                                    |
| `follow_up`    | `RichTextEditor` (Tiptap)                                    |
| Foto           | `PhotoUploader`                                              |

Submit: `router.post(route("findings.store"), formData, { forceFormData: true })`

---

## Tahap 5 — Frontend: Komponen Unggah Foto ✅

`resources/js/components/shared/photo-uploader.tsx`

- Dua input terpisah: `capture="environment"` (kamera) dan tanpa capture (galeri)
- Tombol kamera hanya tampil di mobile (`navigator.userAgent`)
- Kompresi canvas: sisi terpanjang ≤ 1280px, JPEG quality 0.80
- Preview thumbnail + hapus + input keterangan per foto
- Counter: `n / 5 foto`

---

## Tahap 6 — Frontend: Halaman Detail ✅ _(di luar scope rencana awal)_

`resources/js/pages/findings/show.tsx`

- Section: Info (kategori, tanggal, area, inspector), Uraian, Tindak Lanjut, Foto, Riwayat Status
- Galeri foto dengan lightbox click-to-enlarge
- Status timeline (Open → Closed dengan nama pelaku dan waktu)
- Foto diakses via `findings.photo` route (stream dari disk lokal, terproteksi auth)

---

## Komponen Shared yang Dibuat

| Komponen                                 | Keterangan                                           |
| ---------------------------------------- | ---------------------------------------------------- |
| `components/shared/date-time-picker.tsx` | Kalender + waktu, navigasi bulan/tahun, locale ID    |
| `components/shared/photo-uploader.tsx`   | Kamera + galeri, kompresi, preview                   |
| `components/shared/rich-text-editor.tsx` | Tiptap — format teks, heading, list, alignment, link |

---

## Yang Belum Dikerjakan dari Phase 1 Original

| Item dari `consup-phase1-flow-and-schema.md`                | Status   |
| ----------------------------------------------------------- | -------- |
| Export PDF laporan per inspeksi (FR-25, FR-26)              | ❌ Belum |
| Closing inspeksi dengan foto bukti (FR-23, FR-24)           | ❌ Belum |
| Dashboard ringkas: total, open/closed, closing rate (FR-28) | ❌ Belum |

Ketiga item di atas bisa dianggap sebagai **Phase 1 lanjutan** atau dialihkan ke Phase 2.
