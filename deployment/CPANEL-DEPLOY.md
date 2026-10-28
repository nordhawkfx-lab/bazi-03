# Deploy cPanel — Life Path Private

## Kemampuan admin saat ini

| Kebutuhan | Status |
|---|---|
| Membuat akun member dari nol | Sudah |
| Mengisi nama, username, alamat email klien, status aktif, profil BaZi, Ming Gua, dan hak akses | Sudah |
| Membuat password awal yang acak | Sudah; password tampil satu kali |
| Reset password member | Sudah; hanya Owner dengan step-up OTP yang masih berlaku |
| Membuat mailbox email baru untuk klien | Belum; portal hanya menyimpan alamat email yang sudah ada |
| Mengirim email undangan/password awal kepada member | Sudah; otomatis ketika email delivery aktif |
| Password recovery mandiri oleh member | Belum |
| Mengirim OTP login dan step-up admin | Sudah melalui Resend API |

### SOP membuat member

1. Login sebagai Owner atau Asisten melalui `/admin/login`. Login admin memerlukan password dan OTP.
2. Buka **Member → Tambah Member**.
3. Isi nama, username, alamat email klien yang sudah aktif, Pilar Hari Natal, Yong Shen, Ji Shen, Ming Gua bila tersedia, serta modul yang boleh dibuka.
4. Pastikan **Status Akun Aktif** sesuai kebutuhan, lalu pilih **Buat Member Sekarang**.
5. Password awal tetap ditampilkan sekali kepada admin sebagai jalur pemulihan operasional. Password tidak dapat ditampilkan ulang.
6. Sistem mengirim undangan berisi username, password awal, dan tautan login ke alamat email member. Pastikan status email minimal `accepted`, lalu pantau sampai `delivered` pada halaman Email.
7. Jika email gagal, kirim kredensial sekali-tampil melalui kanal privat. Jangan membuat akun member kedua.
8. Bila password terlewat, Owner harus melakukan step-up OTP lalu memakai aksi **Reset Password**. Password lama langsung tidak berlaku.

Catatan: perubahan password oleh member dan recovery mandiri belum tersedia. Jangan menjanjikan dua fitur ini kepada klien sebelum implementasinya selesai.

## Struktur server

- Extract artifact sebagai `/home/CPANEL_USER/bazi-portal/`, di luar document root domain utama.
- Merge isi `public_html/` artifact ke document root domain utama. Artifact hanya membawa `bazi-portal.php` dan asset portal; tidak membawa homepage atau `.htaccess`.
- Gabungkan rule `BAZI-PORTAL-HTACCESS.txt` ke `.htaccess` yang sudah ada, setelah `RewriteEngine On` dan sebelum catch-all lain.
- Homepage `index.html` domain utama tetap dipertahankan.
- `private/`, `app/`, `vendor/`, dan file konfigurasi harus berada di luar URL publik.
- Jika environment variable tersedia, salin `app/config/app.production.example.php` menjadi `app/config/app.php`.
- Jika shell/Application Manager tidak tersedia, salin `app/config/app.cpanel.example.php` menjadi `app/config/app.php`, isi langsung lewat File Manager, dan set permission `0640`.

## Environment wajib

Isi melalui fasilitas environment cPanel atau mekanisme secret hosting:

```text
APP_BASE_URL=https://bazilifepath.com
PRIVATE_STORAGE_ROOT=/home/CPANEL_USER/path-private-portal
OTP_HMAC_KEY=<random minimal 32 karakter; gunakan php -r "echo bin2hex(random_bytes(32)), PHP_EOL;">
RESEND_API_KEY=re_...
RESEND_WEBHOOK_SECRET=whsec_...
SENDER_EMAIL=login@domain-terverifikasi.tld
SENDER_NAME=Life Path Private
OWNER_USERNAME=<username-owner>
OWNER_NAME=<nama-owner>
OWNER_EMAIL=<email-owner>
OWNER_PASSWORD=<password-kuat-sementara-di-environment>
```

Set permission direktori `0750` dan file privat/config `0640`. User PHP harus dapat menulis `PRIVATE_STORAGE_ROOT`; user web lain tidak boleh membaca.

Untuk cPanel tanpa shell, data Owner dapat dibaca satu kali dari `app/config/owner-bootstrap.php`. Buat dari template, permission `0640`, jalankan `app/bin/create-owner.php` melalui **Advanced → Cron Jobs**, lalu hapus cron dan file bootstrap segera setelah sukses. Jangan menaruh password dalam kolom command cron.

## Urutan aktivasi

1. Jalankan `composer install --no-dev --prefer-dist --classmap-authoritative` bila folder `vendor/` tidak ikut dipakai.
2. Jalankan `php app/bin/preflight-check.php`.
3. Jalankan satu kali `php app/bin/create-owner.php`, lalu hapus `OWNER_PASSWORD` dari environment/shell history.
4. Atur webhook Resend ke `https://DOMAIN/webhooks/resend` dan lakukan login OTP ke mailbox nyata.
5. Uji `/login`, `/admin/login`, `/kalender`, logout, revoke sesi, dan role Asisten.
6. Setelah HTTPS terbukti, cek HSTS, CSP, cookie Secure/HttpOnly/SameSite, dan jalankan OWASP ZAP staging.
7. Buat satu member UAT dari panel admin, uji login, hak akses kalender/insight/dokumen, reset password, dan pencabutan sesi.

## Email dan fallback SMTP

- Jalur aktif saat ini hanya **Resend API** untuk OTP admin.
- SMTP Biznet Gio belum aktif di kode production. Jangan mengisi variabel SMTP lalu menganggap fallback otomatis sudah bekerja.
- Rencana implementasi dan runbook perpindahan provider ada di [EMAIL-FAILOVER-BIZNET-GIO.md](EMAIL-FAILOVER-BIZNET-GIO.md).
- Sebelum go-live, ambil konfigurasi SMTP yang sebenarnya dari **cPanel → Email Accounts → Connect Devices → Manual Settings**. Jangan menebak hostname.

## Cron dan backup

Gunakan lock anti-overlap (`flock`) dan arahkan output ke log privat dengan rotasi. Contoh jadwal; sesuaikan path PHP hosting:

```cron
17 2 * * * flock -n /home/USER/private/locks/purge-cron.lock php /home/USER/portal/app/bin/purge.php >> /home/USER/private/ops/purge.log 2>&1
37 2 * * * flock -n /home/USER/private/locks/audit-cron.lock php /home/USER/portal/app/bin/audit-verify.php >> /home/USER/private/ops/audit.log 2>&1
```

- Backup harian: `private/`, `app/config/app.php`, dan versi artifact aktif; enkripsi sebelum off-server copy.
- Retensi minimum yang disarankan: 7 harian, 4 mingguan, 3 bulanan.
- Lakukan restore drill ke direktori terpisah sebelum go-live dan setiap kuartal.
- Monitor ruang disk, exit code cron, kegagalan login/throttle, error aplikasi, dan status webhook Resend.

## Rollback

1. Jangan menimpa release aktif. Simpan tiap artifact sebagai direktori release bertanggal.
2. Backup `private/` sebelum pergantian versi.
3. Alihkan `BAZI_PORTAL_ROOT` atau folder `/home/CPANEL_USER/bazi-portal` ke release baru, lalu lakukan smoke test. Document root domain utama tidak dipindah.
4. Bila gagal, kembalikan root portal ke release sebelumnya. Pulihkan `.htaccess` backup hanya bila rule portal bermasalah; restore snapshot `private/` hanya bila format data berubah.
5. Catat waktu, operator, versi manifest, alasan rollback, dan hasil verifikasi audit chain.

## Break-glass Owner

- Jangan membuat bypass OTP dan jangan mengubah `APP_ENV` dari `production`.
- Jika Resend gagal, pulihkan API key/domain/webhook atau alihkan `SENDER_EMAIL` ke domain Resend lain yang sudah terverifikasi, kemudian jalankan preflight dan uji mailbox.
- Jika password Owner hilang, pulihkan snapshot privat terenkripsi terakhir ke staging terisolasi; jangan menjalankan `create-owner.php` pada storage yang sudah mempunyai Owner.
- Setiap insiden harus dicatat manual: waktu, operator, alasan, perubahan config, hasil login, dan waktu secret dirotasi. Simpan catatan di lokasi audit privat, bukan webroot.
- Setelah akses pulih: rotasi password Owner, `OTP_HMAC_KEY` bila dicurigai bocor, API key Resend, webhook secret, lalu revoke seluruh sesi admin.

## Risiko yang tetap memerlukan tindakan Owner

- Resend belum dianggap siap sebelum domain SPF/DKIM, API key terbatas, signed webhook, dan delivery nyata terbukti.
- ZAP/TLS scan harus dilakukan pada staging HTTPS; hasil lokal tidak menggantikannya.
- Backup belum dianggap aman sebelum off-server copy dan restore drill berhasil.
- Password awal member tetap harus diberikan lewat kanal privat terpisah dan ditampilkan hanya sekali.
- SMTP Biznet Gio masih cold-standby secara operasional; kode transport SMTP harus diimplementasikan dan diuji sebelum dapat dipakai sebagai fallback.
