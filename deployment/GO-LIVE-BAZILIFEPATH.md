# Go-Live Portal Internal BaZi Life Path

Tanggal audit: 24 Oktober 2026
Target: `https://bazilifepath.com`

Portal dipasang sebagai overlay domain utama. Homepage publik tetap dilayani oleh `index.html`; portal memakai front controller khusus `bazi-portal.php` untuk `/login`, `/admin`, `/kalender`, dan rute internal lain. Artifact tidak membawa `index.php` atau `.htaccess`, sehingga keduanya tidak menimpa file website utama.

## Hasil audit

| Area | Hasil |
|---|---|
| Test PHP | 121/121 lulus |
| Dependency PHP | Tidak ada advisory pada `composer audit --locked` |
| Dependency produksi npm | 0 vulnerability |
| Browser security smoke | Lulus: CSP, CSRF, XSS, header keamanan |
| iPhone | Lulus pada 320×568, 390×844, dan 844×390 |
| iPad | Lulus pada 768×1024, 820×1180, dan 1180×820 |
| Desktop | Lulus pada 1440×900 |

Perbaikan audit yang sudah diterapkan:

- Semua path transaksi storage sekarang menolak absolute path, `..`, segmen kosong, drive Windows, dan null byte.
- ID member, admin, dan OTP hanya menerima karakter aman dengan panjang terbatas.
- Respons portal mengirim `X-Robots-Tag: noindex, nofollow, noarchive`.
- Sidebar mobile dapat di-scroll pada iPhone landscape dan memakai tinggi viewport dinamis.
- Target sentuh minimal 44 px, input mobile 16 px, tabel admin scroll lokal, safe-area notch/home indicator didukung.
- Import Google Fonts yang diblok CSP dihapus; portal tidak bergantung pada font pihak ketiga.

Sisa pekerjaan go-live yang hanya dapat dilakukan di server:

- aktifkan HTTPS dan cek sertifikat/TLS;
- isi environment production dan verifikasi domain pengirim Resend;
- jalankan preflight pada filesystem hosting;
- uji email OTP nyata, webhook, backup, restore, dan scan ZAP pada staging HTTPS.

`style-src 'unsafe-inline'` masih dipakai karena view lama memuat CSS/atribut style inline. JavaScript tetap dibatasi ke `'self'` tanpa `unsafe-inline` dan tanpa `unsafe-eval`.

## File yang di-upload

Upload hanya isi artifact hasil `app/bin/build-production.php`:

- `app/src/`
- `app/views/`
- `app/content/`
- `app/data/calendar/`
- `app/data/fengshui/`
- `app/data/registry.json`
- `app/config/app.production.example.php`
- `app/config/app.cpanel.example.php`
- `app/config/owner-bootstrap.example.php`
- `app/bin/audit-verify.php`
- `app/bin/create-owner.php`
- `app/bin/preflight-check.php`
- `app/bin/purge.php`
- `public_html/bazi-portal.php`
- `public_html/assets/` khusus portal
- `vendor/`
- `private/` yang masih kosong
- `composer.json` dan `composer.lock`
- `DEPLOYMENT.md`, `EMAIL-FAILOVER-BIZNET-GIO.md`, dan `GO-LIVE-CHECKLIST.md`
- `BAZI-PORTAL-HTACCESS.txt` sebagai potongan aturan yang harus digabung ke `.htaccess` lama
- `ARTIFACT-MANIFEST.json`

Manifest JSON memuat daftar setiap file, ukuran, dan SHA-256. Jangan menambahkan file dari luar artifact.

## File yang jangan di-upload

- `.git/`, `.agent/`, `.agents/`
- `tests/`, `node_modules/`, `client-portal/`, `docs/`, folder phase, draft, report, scratch, dan tmp
- `user_password.txt`, `test_cookie.txt`, `phpinfo.php`, file ZIP lama, serta kredensial lokal
- `app/config/app.php` dari komputer lokal
- seluruh isi `private/` lokal, termasuk member, admin, sesi, OTP, audit, dan log email development
- halaman website publik di root repo
- `public_html/index.php` dan `.htaccess` dari source standalone; builder menggantinya dengan overlay yang aman

## Langkah upload cPanel

1. Backup `/home/CPANEL_USER/public_html` dan `.htaccess` domain utama.
2. Upload ZIP artifact dan extract di luar webroot sebagai `/home/CPANEL_USER/bazi-portal/`.
3. Salin isi folder artifact `public_html/` ke `/home/CPANEL_USER/public_html/` dengan mode **merge**. Jangan hapus atau replace isi website lama.
4. Buka `BAZI-PORTAL-HTACCESS.txt`. Sisipkan rule-nya ke `.htaccess` domain utama tepat setelah `RewriteEngine On` dan sebelum catch-all WordPress/framework lain. Jangan mengganti `.htaccess` lama.
5. Pastikan `index.html` website utama tetap ada. Artifact tidak menyertakan `index.php`.
6. Karena shell access tidak aktif, salin `app/config/app.cpanel.example.php` menjadi `app/config/app.php`. Edit nilainya lewat File Manager dan set permission `0640`.
7. Siapkan storage tetap di luar webroot, misalnya `/home/CPANEL_USER/bazi-portal-private`, permission direktori `0750` dan file `0640`.
8. Isi nilai berikut langsung di `app/config/app.php`:

```text
APP_BASE_URL=https://bazilifepath.com
PRIVATE_STORAGE_ROOT=/home/CPANEL_USER/bazi-portal-private
OTP_HMAC_KEY=<random minimal 32 karakter>
RESEND_API_KEY=re_...
RESEND_WEBHOOK_SECRET=whsec_...
SENDER_EMAIL=<alamat domain yang sudah terverifikasi>
SENDER_NAME=Life Path Private
```

Jika folder aplikasi bukan `/home/CPANEL_USER/bazi-portal`, tambahkan:

```text
BAZI_PORTAL_ROOT=/home/CPANEL_USER/path-release-portal
```

9. Untuk membuat Owner tanpa shell access:

   - Copy `app/config/owner-bootstrap.example.php` menjadi `app/config/owner-bootstrap.php`.
   - Isi username, nama, email, dan password Owner; set permission `0640`.
   - Buka **Advanced → Cron Jobs** dan isi Cron Email agar hasil dikirim ke email Anda.
   - Tambahkan cron sementara **Once Per Minute** dengan command:

```text
/usr/local/bin/php -q /home/CPANEL_USER/bazi-portal/app/bin/create-owner.php
```

   - Bila provider memakai path PHP berbeda, gunakan path PHP yang ditampilkan pada halaman Cron Jobs atau tanyakan support hosting.
   - Setelah email menyatakan Owner berhasil dibuat, segera hapus cron tersebut dan hapus `app/config/owner-bootstrap.php` melalui File Manager.

10. Atur webhook Resend ke `https://bazilifepath.com/webhooks/resend`.
11. Pastikan `https://bazilifepath.com/` masih membuka homepage lama.
12. Uji `https://bazilifepath.com/login`, `/admin/login`, OTP, `/kalender`, buka/tutup menu pada iPhone/iPad, logout, dan reset password.
13. Jalankan cron purge dan audit sesuai `DEPLOYMENT.md`, lalu lakukan backup serta restore drill.

## Membuat artifact bersih

Jalankan dari root proyek. Output harus berupa folder baru di luar proyek:

```powershell
php app/bin/build-production.php --output="C:\path\baru\bazi-portal-production"
Compress-Archive -LiteralPath "C:\path\baru\bazi-portal-production\*" -DestinationPath "C:\path\baru\bazi-portal-production.zip"
```

Sebelum upload, cocokkan jumlah file dan hash di `ARTIFACT-MANIFEST.json`.
