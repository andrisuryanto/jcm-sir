# CONSUP — Rencana Hardening Keamanan Sistem Auth

**Status:** Rencana implementasi (belum dieksekusi)
**Tanggal audit:** 2026-12-09
**Acuan:** audit kode `LoginController`, `LoginRequest`, `ChangePasswordRequest`,
`TemporaryPasswordService`, `EnsurePasswordChanged`, `config/session.php`,
`bootstrap/app.php`

> Dokumen ini rencana kerja bertahap. Label **[Aktual]** = kondisi kode saat ini,
> **[Target]** = belum diterapkan, **[Keputusan]** = perlu jawaban user sebelum tahap terkait dikerjakan.

**Kesimpulan audit:** baseline keamanan auth saat ini **cukup baik untuk aplikasi
internal** — tidak ditemukan lubang fatal. Namun fondasi ini belum lengkap:
lockout hanya per (NRP + IP), konfigurasi trusted proxy berisiko, kebijakan
password minimal, belum ada 2FA, dan tidak ada jejak audit percobaan login.

---

## 1. Kondisi Aktual

| Area | Aktual | Catatan |
|---|---|---|
| Rate limiter login | Manual di `LoginController`: maks. 5 percobaan / 60 detik per kunci `nrp\|ip`; dibersihkan setelah berhasil | Tidak ada lockout per akun; IP mudah diganti |
| Form publik aktivasi proyek | `throttle:5,1` di route | Pola yang sama bisa dipakai sebagai referensi |
| Hashing password | Cast `hashed` (bcrypt bawaan Laravel); password sementara `Str::password(10)` | Rounds mengikuti default framework |
| Kebijakan password baru | Min. 8 karakter, wajib konfirmasi, berbeda dari password lama, tidak sama dengan NRP, password lama diverifikasi (`Hash::check`) | Tanpa kompleksitas / cek kebocoran |
| Password sementara | `must_change_password` dipaksa middleware `EnsurePasswordChanged` (semua route operasional di-redirect) | Baik; logout dikecualikan secara benar |
| Pesan error login | Generik: “NRP, password, atau status akun tidak valid.” | Anti-enumerasi di level pesan sudah benar |
| Session | Regenerate setelah login & ganti password; logout invalidate + regenerate token; cookie `http_only`, `SameSite=Lax`, lifetime 120 menit | Flag `Secure` bergantung env/HTTPS |
| Akun nonaktif | Dicek saat login (`is_active`) | Baik |
| Reset password | Tidak ada self-service; hanya lewat admin → password sementara + paksa ganti (Gate/policy di `UserPolicy`) | By design; konsekuensi operasional saja |
| CSRF | Stack web bawaan Laravel | Tidak ada catatan |
| 2FA/MFA | **Belum ada** | Gap terbesar untuk akun admin |
| Audit log login | **Belum ada** (hanya `last_login_at` untuk login berhasil) | Percobaan gagal tidak terlihat |
| Trusted proxies | `trustProxies(at: '*')` + semua header X-Forwarded-* di `bootstrap/app.php` | Risiko bila tanpa reverse proxy penyaring |

---

## 2. Temuan & Risiko

| # | Temuan | Severity | Dampak |
|---|---|---|---|
| F1 | Lockout login hanya per (NRP + IP) | Tinggi | Rotasi IP melewati limiter → brute-force per akun tetap mungkin |
| F2 | `trustProxies(at: '*')` mempercayai semua X-Forwarded-* | Tinggi (tergantung deployment) | Tanpa proxy penyaring, IP untuk rate limiter bisa dipalsukan → F1 makin mudah dilewati |
| F3 | Kebijakan password hanya min. 8 karakter | Sedang | Password lemah lolos; tidak ada deteksi password yang sudah bocor di breach |
| F4 | Belum ada 2FA/MFA | Sedang (tinggi untuk admin) | Kebocoran satu password = akses penuh, termasuk admin sistem |
| F5 | Tidak ada audit log percobaan login | Rendah–Sedang | Serangan gagal berulang tidak terdeteksi |
| F6 | Cookie `Secure` bergantung konfigurasi deployment | Rendah | Salah konfigurasi production = cookie terkirim lewat HTTP |

Risiko kecil yang dicatat tanpa tindakan khusus: selisih timing saat NRP tidak
ditemukan (tidak ada hash-compare) — dapat dimitigasi dummy hash di Tahap 4 bila diinginkan.

---

## 3. Rencana Implementasi Bertahap

Urutan disusun dari risiko/usaha termurah ke yang terbesar. Setiap tahap
**dikerjakan dan diverifikasi terpisah** (test fitur baru harus lulus sebelum lanjut).

### Tahap 1 — Quick wins konfigurasi & visibilitas (tanpa perubahan perilaku login)

Target: menutup F2, F5, F6 dan memperkuat F3 pada saat ganti password.

1. **Trusted proxies** — batasi `trustProxies` hanya ke proxy yang benar-benar
   berada di depan aplikasi. Bila deployment tidak memakai reverse proxy, set
   trusted proxies kosong/sesuai aturan Laravel. Dokumentasikan keputusan di
   checklist §6. *(F2)*
2. **Checklist production** — `SESSION_SECURE_COOKIE=true` di environment
   production; verifikasi aplikasi selalu di belakang HTTPS. *(F6)*
3. **Audit log login** — listener Laravel `Illuminate\Auth\Events\Login` dan
   `Failed` yang menulis ke `activity_logs` (atau tabel khusus bila volume
   besar): NRP, IP, user-agent, berhasil/gagal, timestamp. Tanpa mengubah
   respons ke pengguna. *(F5)*
4. **Kebijakan password** — ganti aturan manual di `ChangePasswordRequest`
   menjadi rule object terpusat, mis. `Password::min(8)->mixedCase()->numbers()->symbols()`
   ditambah `uncompromised()` bila jaringan keluar ke layanan HIBP diizinkan. **[Keputusan D1]**
   Berlaku hanya saat ganti password; tidak memaksa reset massal pengguna lama.
   *(F3)*

Estimasi: **S** (kecil). Risiko breaking: rendah (aturan password baru hanya
berlaku pada perubahan password berikutnya).

Kriteria penerimaan Tahap 1:

- Percobaan login gagal tercatat di log audit dengan NRP/IP yang benar; login berhasil juga tercatat.
- Ganti password dengan kandidat lemah (mis. hanya huruf kecil pendek) ditolak dengan pesan Indonesia yang jelas.
- Konfigurasi trusted proxies terbaca di config dan tidak lagi `'*'` bila deployment tanpa proxy.

### Tahap 2 — Anti brute-force berbasis akun

Target: menutup F1.

1. Tambahkan limiter kedua berkunci **NRP saja** (global per akun, lintas IP),
   misalnya: 10 kegagalan dalam 1 jam → kunci sementara 15 menit.
   **[Keputusan D2: ambang & durasi lockout]**
2. Pertahankan limiter per (NRP + IP) yang ada sebagai lapis pertama.
3. Pesan saat terkunci tetap generik (“Terlalu banyak percobaan. Coba lagi beberapa saat lagi.”)
   agar tidak membocorkan status akun; tidak ada jalur bypass dari UI.
4. Lockout berakhir otomatis (decay cache); opsional jalur unlock oleh admin
   sistem di Tahap 4 bila diperlukan operasional.
5. Pastikan `CACHE_STORE` yang dipakai RateLimiter adalah store yang konsisten
   antar-instance (database/redis), bukan `array`.

Estimasi: **S–M**. Risiko breaking: rendah–sedang (pengguna sah yang lupa
password berulang bisa terkunci sementara — mitigasi: pesan jelas + reset oleh admin).

Kriteria penerimaan Tahap 2:

- 10 percobaan gagal dari **IP berbeda-beda** untuk satu NRP tetap memicu lockout.
- Setelah lockout kedaluwarsa, login benar kembali bisa.
- Login berhasil me-reset counter kegagalan.
- Test fitur mensimulasikan rotasi IP (header `X-Forwarded-For` berbeda) dan membuktikan lockout tetap aktif.

### Tahap 3 — MFA untuk admin sistem

Target: menutup F4, dimulai dari populasi berisiko tertinggi.

1. Spike singkat memilih mekanisme: TOTP (authenticator app) vs passkey/WebAuthn.
   Evaluasi opsi bawaan ekosistem Laravel (mis. Fortify) terhadap package
   yang lebih kecil — Fortify membawa permukaan perubahan besar (registrasi,
   reset password, email verification) sehingga harus diputuskan sadar. **[Keputusan D3]**
2. Scope awal: **hanya admin sistem** (`system_role = admin`). Role proyek
   menyusul bila ada kebutuhan. **[Keputusan D4]**
3. Alur: enrolment wajib pada login pertama setelah fitur aktif (atau oleh
   admin lain), recovery codes sekali tampil, state “MFA pending” tidak
   mengizinkan akses operasional (pola mengikuti `must_change_password`).
4. Password sementara + MFA: akun dengan password sementara tetap dipaksa
   ganti password terlebih dahulu (middleware yang ada), enrolment MFA setelahnya.

Estimasi: **L** (besar). Risiko breaking: sedang (alur login admin berubah;
wajibkan masa transisi + jalur reset MFA oleh admin lain/dev).

Kriteria penerimaan Tahap 3:

- Admin tanpa MFA terdaftar tidak dapat memakai area admin; enrolment selesai dalam satu alur terpandu.
- Kode TOTP/passkey salah ditolak dan ikut terhitung kegagalan login.
- Recovery code berfungsi sekali pakai; reset MFA oleh admin lain tercatat di audit log.

### Tahap 4 — Peningkatan opsional berkelanjutan

Dikerjakan hanya bila ada kebutuhan nyata:

- Captcha/proof-of-work setelah sekian kegagalan (mengurangi gesekan dibanding lockout keras).
- Dummy hash-compare untuk NRP tidak ditemukan (mitigasi timing enumeration, risiko rendah).
- Alerting ambang: notifikasi admin bila kegagalan login per jam melewati ambang.
- MFA untuk semua role / project_head.
- Review berkala: daftar akun admin aktif, akun dormant, dan rotasi password sementara yang belum diganti (`must_change_password` menumpuk).

Estimasi: **M** per item, dipilih satu per satu.

---

## 4. Keputusan yang Dibutuhkan

| ID | Pertanyaan | Pilihan awal yang disarankan |
|---|---|---|
| D1 | Ketatnya kebijakan password baru? | Min. 12 karakter + `uncompromised()` bila egress HIBP diizinkan; bila tidak, min. 10 + mixedCase + numbers + symbols |
| D2 | Ambang lockout akun? | 10 gagal / 1 jam → kunci 15 menit |
| D3 | Mekanisme MFA? | Spike dulu (TOTP vs passkey, Fortify vs package kecil) sebelum komitmen |
| D4 | Scope MFA awal? | Admin sistem saja |
| D5 | Trusted proxies production? | Sesuai topologi deployment aktual — wajib dijawab sebelum Tahap 1 selesai |

---

## 5. Urutan Eksekusi yang Disarankan

```
Tahap 1 (konfigurasi + audit log + password policy)
   └─> Tahap 2 (lockout per akun)
          └─> Tahap 3 (MFA admin)
                 └─> Tahap 4 (opsional, sesuai kebutuhan)
```

Tahap 1 dan 2 dapat dikerjakan berurutan dalam satu sesi kerja; Tahap 3
membutuhkan keputusan D3/D4 dan sebaiknya menjadi pekerjaan terpisah.

---

## 6. Checklist Deployment (production)

- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] HTTPS aktif dan `X-Forwarded-Proto` dari proxy tepercaya benar
- [ ] `TRUSTED_PROXIES` hanya berisi proxy aktual (bukan `*` tanpa penyaring)
- [ ] `CACHE_STORE` konsisten antar-instance (`database`/`redis`, bukan `array`/`file` per-instance)
- [ ] `SESSION_LIFETIME` sesuai kebutuhan (default 120 menit)
- [ ] Halaman `auth/temporary-password` dan alur reset admin teruji di staging

---

## 7. Catatan

- Tidak ada self-service “lupa password” saat ini — by design, reset selalu
  lewat admin. Bila nanti dibuka, wajib memakai token reset bawaan Laravel
  (expiry + throttle), bukan mekanisme buatan sendiri.
- Semua perubahan Tahap 1–2 harus disertai feature test mengikuti pola
  `tests/Feature/Phase3OnboardingTest.php` (login, lockout, ganti password).
