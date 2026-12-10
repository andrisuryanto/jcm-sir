# CONSUP Backend — Phase 1 (Selesai)

**Status:** ✅ Selesai diimplementasikan.

---

## Menjalankan

```bash
php artisan migrate --seed
```

Pengguna demo (password: `password`):

| Email                   | Peran       |
| ----------------------- | ----------- |
| admin@consup.test       | admin       |
| koordinator@consup.test | coordinator |
| inspector1@consup.test  | inspector   |
| inspector2@consup.test  | inspector   |

Untuk data dummy findings (untuk testing list & pagination):

```bash
php artisan db:seed --class=FindingDemoSeeder
```

Setiap eksekusi menambah 14 findings. Jalankan beberapa kali untuk melewati batas pagination (15 per halaman).

---

## Isi yang sudah diimplementasikan

### Backend

| Path                                            | Keterangan                                                                                                                                                                         |
| ----------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `database/migrations/`                          | 9 migration: users (kolom tambahan), projects, project_user, inspection_categories, document_sequences, inspections, inspection_photos, inspection_status_logs, inspection_reports |
| `app/Enums/`                                    | `UserRole`, `InspectionStatus`, `PhotoType`, `ProjectStatus`                                                                                                                       |
| `app/Models/`                                   | User, Project, InspectionCategory, DocumentSequence, Inspection, InspectionPhoto, InspectionStatusLog, InspectionReport                                                            |
| `app/Http/Controllers/InspectionController.php` | index, create, store, **show**, **photo**                                                                                                                                          |
| `app/Http/Requests/StoreInspectionRequest.php`  | Validasi lengkap + guard category milik proyek                                                                                                                                     |
| `app/Services/DocumentNumberService.php`        | Penomoran otomatis per proyek per tahun, aman dari duplikasi (lockForUpdate)                                                                                                       |
| `database/seeders/ConsupDemoSeeder.php`         | 1 proyek (AZUR), 4 kategori, 4 pengguna demo                                                                                                                                       |
| `database/seeders/FindingDemoSeeder.php`        | 14 findings dummy lintas 4 kategori, campuran Open/Closed                                                                                                                          |

### Frontend

| Path                                                  | Keterangan                                                                                                                                |
| ----------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| `resources/js/pages/findings/index.tsx`               | Daftar inspeksi — filter status pill, search bar, `Item` component, `Empty` component, `Pagination` UI component                          |
| `resources/js/pages/findings/create.tsx`              | Form buat inspeksi — `react-hook-form` + `zodResolver`, `RichTextEditor`, `DateTimePicker`, `PhotoUploader`, `Select` dengan prop `items` |
| `resources/js/pages/findings/show.tsx`                | Detail inspeksi — galeri foto dengan lightbox, timeline status, section uraian + tindak lanjut                                            |
| `resources/js/pages/findings/schema.ts`               | Schema Zod + `defaultValues()`                                                                                                            |
| `resources/js/components/shared/photo-uploader.tsx`   | Kamera (mobile) + galeri, kompresi canvas (1280px, JPEG 0.80), preview, hapus                                                             |
| `resources/js/components/shared/date-time-picker.tsx` | Kalender + input waktu dalam satu popover, navigasi bulan/tahun via Select, locale ID                                                     |
| `resources/js/components/shared/rich-text-editor.tsx` | Tiptap — Bold/Italic/Underline, Heading 1-2, BulletList, OrderedList, TextAlign, Link                                                     |

### Shared & Config

| Path                                            | Keterangan                                                                           |
| ----------------------------------------------- | ------------------------------------------------------------------------------------ |
| `app/Http/Middleware/HandleInertiaRequests.php` | Shared props: `auth.user` (id, name, position, role, project), `flash.success/error` |
| `resources/js/app.tsx`                          | Flash toast handler (`FlashToasts`), skeleton navigation                             |
| `resources/js/components/ui/sonner.tsx`         | Custom toast — ikon Check/X animasi draw, card berwarna per tipe                     |
| `resources/js/config/navigation.ts`             | Bottom nav: Beranda · Temuan · FAB · Memo · Profil                                   |
| `resources/js/app/layouts/app-topbar.tsx`       | Logo JayaCM + Search dialog + Notifikasi (mobile default mode)                       |
| `resources/js/types/global.d.ts`                | Type declaration `route()` dari Ziggy                                                |

---

## Penyesuaian penting dari dokumen awal

1. **`inspected_at` validasi** — `before_or_equal:now` diganti `before_or_equal:now+5min` karena timezone server (`Asia/Jakarta`) harus sesuai. Set `APP_TIMEZONE=Asia/Jakarta` di `.env`.

2. **`upload_max_filesize`** — Naikkan di `/etc/php/8.3/fpm/php.ini`:

    ```bash
    sudo sed -i 's/^post_max_size = 8M/post_max_size = 60M/' /etc/php/8.3/fpm/php.ini
    sudo sed -i 's/^upload_max_filesize = 2M/upload_max_filesize = 15M/' /etc/php/8.3/fpm/php.ini
    sudo systemctl restart php8.3-fpm
    ```

3. **`description` & `follow_up`** — menggunakan `RichTextEditor` (Tiptap) bukan `<Textarea>`. Value berupa HTML string.

4. **`Select` Base UI** — membutuhkan prop `items` agar `SelectValue` menampilkan label bukan value mentah.

5. **Foto — tombol kamera** — hanya tampil di mobile (deteksi `navigator.userAgent`). Di desktop hanya ada "Pilih Foto".

6. **Route `findings.show` dan `findings.photo`** — ditambahkan di luar scope rencana awal. Foto disajikan via controller (bukan public) untuk proteksi akses.

---

## Yang belum dikerjakan di Phase 1

| Item                                                 | Status                     |
| ---------------------------------------------------- | -------------------------- |
| Export PDF per inspeksi                              | Phase 1 — belum dikerjakan |
| Closing inspeksi (dengan foto bukti)                 | Phase 1 — belum dikerjakan |
| Dashboard ringkas (total, open/closed, closing rate) | Phase 1 — belum dikerjakan |
| Halaman Profil (edit nama, jabatan, password)        | Belum                      |
| Admin UI (pengaturan proyek, pemetaan peran)         | Belum                      |
