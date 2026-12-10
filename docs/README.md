# CONSUP Layout (mobile-first)

Dokumentasi arsitektur layout aplikasi jcm-consup.

## 1. Komponen shadcn/ui yang dibutuhkan

```bash
npx shadcn@latest add drawer button avatar dropdown-menu scroll-area
```

> `sheet` sudah tidak dipakai — mobile drawer kini menggunakan `drawer` (Base UI, swipe dari bawah ke atas).

## 2. Struktur file

```
resources/js/
├── types/navigation.ts            # NavItem, NavGroup, AuthUser, SharedProps
├── config/
│   ├── app.ts                     # nama & deskripsi aplikasi (ganti di satu tempat)
│   └── navigation.ts              # mainNavGroups, bottomNavItems, createAction
├── context/
│   └── theme-provider-context.tsx # ThemeProviderContext + useTheme()
├── app/
│   ├── providers/
│   │   └── ThemeProvider.tsx      # ThemeProvider (wraps ThemeProviderContext)
│   └── layouts/
│       ├── app-layout.tsx         # rangka halaman (default export)
│       ├── app-topbar.tsx         # topbar dua mode: default & navigasi
│       ├── bottom-navigation.tsx  # tab bawah mengambang + FAB (mobile)
│       ├── mobile-drawer.tsx      # drawer menu dari bawah (Drawer, bukan Sheet)
│       ├── app-sidebar.tsx        # sidebar tetap di layar lg+
│       ├── main-menu.tsx          # daftar menu, dipakai drawer dan sidebar
│       ├── mode-toggle.tsx        # toggle light/dark mode
│       ├── user-menu.tsx          # dropdown akun (desktop)
│       ├── user-summary.tsx       # avatar + nama + jabatan
│       └── app-brand.tsx          # nama aplikasi + nama proyek (sidebar)
├── lib/
│   ├── nav-utils.ts               # isNavActive(), canSee()
│   └── user.ts                    # getInitials(), logout()
└── pages/home.tsx                 # contoh pemakaian AppLayout
```

## 3. Perilaku responsif

| Layar                  | Navigasi                                             | Topbar                                                              |
| ---------------------- | ---------------------------------------------------- | ------------------------------------------------------------------- |
| Mobile (di bawah `lg`) | Bottom navigation mengambang; `project_admin` memakai tab **Lainnya** untuk membuka drawer | **Mode default:** brand + pencarian/notifikasi. **Mode navigasi:** ← judul → aksi |
| Desktop (`lg` ke atas) | Sidebar tetap di kiri (w-64)                         | Judul halaman + ModeToggle + UserMenu dropdown                      |

### Bottom navigation (mobile)

Bar mengambang (`mx-3 mb-3 rounded-2xl shadow-xl`) dengan maksimal **5 slot**:

- **Role `inspector` / `admin`:** 2 tab kiri + FAB tengah + 2 tab kanan
- **Role `coordinator` / `viewer`:** hingga 4 tab berjejer (FAB disembunyikan)

Item aktif ditandai dengan **circle background** (`rounded-full bg-primary`).  
Untuk `project_admin`, tab kanan adalah **Lainnya** dan membuka drawer; peran lain tetap memakai tab Profil. Drawer memuat menu lengkap termasuk Pengaturan proyek dan Profil. Setelah proyek aktif, **Pengaturan proyek** membuka halaman berbasis tab (Personel, Kategori & Aspek, Format Nomor, Master Pekerjaan), bukan wizard. Form tambah/ubah pada tiap tab dibuka lewat sheet dari tombol aksi, tidak tampil langsung.

### Topbar dua mode (mobile)

| Kondisi                | Tampilan mobile                                              |
| ---------------------- | ------------------------------------------------------------ |
| `backHref` tidak diisi | Brand kiri + pencarian/notifikasi kanan. Transparan.         |
| `backHref` diisi       | ← kembali · judul di tengah · aksi di kanan. Solid + border. |

Judul halaman di mode default **tidak** ada di topbar — dirender sebagai `<h1>` besar di dalam `<main>` agar tampil seperti aplikasi native.

### Drawer navigasi (mobile)

Menggunakan komponen `Drawer` (Base UI `@base-ui/react/drawer`, `swipeDirection="down"`), bukan `Sheet`. Dapat ditutup dengan swipe ke bawah. Berisi:

- Header: nama app + nama proyek
- Menu lengkap (`mainNavGroups`) termasuk menu admin dan profil
- Footer: UserSummary + ModeToggle + tombol Keluar

## 4. Props AppLayout

```tsx
<AppLayout
    title="Judul Halaman"
    description="Teks opsional di bawah judul" // hanya di mode default mobile
    backHref={route("parent.index")} // aktifkan mode navigasi
    actions={<Button>Simpan</Button>} // slot kanan topbar (mode navigasi)
    hideBottomNav // untuk halaman form dengan action bar sendiri
>
    {/* konten */}
</AppLayout>
```

## 5. Yang perlu disesuaikan (asumsi)

1. **Nama route Ziggy** di `config/navigation.ts` harus sesuai dengan `routes/web.php`:
   `home`, `findings.index`, `findings.create`, `dashboard`, `profile.edit`, `admin.project-config.index`, `admin.role-mapping.index`, `logout`.
2. **Shared props** `auth.user` dikirim dari `HandleInertiaRequests` (contoh di bawah).
3. **Peran** (`admin`, `coordinator`, `inspector`, `viewer`) masih asumsi. Konfirmasi pemetaan jabatan HRIS sebelum finalisasi `types/navigation.ts` dan `config/navigation.ts`.
4. **Global `route()`** perlu tipe dari `ziggy-js` di `types/global.d.ts`.
5. **Meta viewport** di `resources/views/app.blade.php` wajib memuat `viewport-fit=cover`:

```html
<meta
    name="viewport"
    content="width=device-width, initial-scale=1, viewport-fit=cover"
/>
```

6. `<Toaster />` (sonner) dan `ThemeProvider` sudah ada di root (`app.tsx`), tidak perlu ditambahkan lagi di layout.

## 6. Contoh shared props

```php
// app/Http/Middleware/HandleInertiaRequests.php
public function share(Request $request): array
{
    $user = $request->user();

    return [
        ...parent::share($request),
        'auth' => [
            'user' => $user ? [
                'id'       => $user->id,
                'name'     => $user->name,
                'position' => $user->position_name,  // dari data HRIS (read-only)
                'role'     => $user->system_role,    // hasil pemetaan jabatan → peran
                'project'  => $user->project ? [
                    'id'   => $user->project->id,
                    'name' => $user->project->name,
                    'code' => $user->project->code,
                ] : null,
            ] : null,
        ],
    ];
}
```

Nama atribut (`position_name`, `system_role`, `project`) hanya contoh; sesuaikan dengan model Anda.

## 7. Catatan implementasi

- `ThemeProviderContext` menggunakan naming kebab-case (`theme-provider-context.tsx`) — konsisten dengan konvensi project.
- `ModeToggle` tersedia di tiga titik: topbar desktop, footer sidebar, footer drawer mobile.
- Font yang digunakan: **Geist** (heading) + **Inter Variable** (body) — keduanya dari `@fontsource-variable`.
- Build tool: Vite 8 + Rolldown; pastikan `@fontsource-variable/geist` dan `@fontsource-variable/inter` terinstall.
