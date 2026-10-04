# Deploy cPanel — Life Path Private

## Struktur server

- Extract artifact di direktori akun yang **bukan** document root.
- Arahkan document root subdomain tepat ke `public_html/` milik artifact.
- `private/`, `app/`, `vendor/`, dan file konfigurasi harus berada di luar URL publik.
- Salin `app/config/app.production.example.php` menjadi `app/config/app.php` di server. Jangan unggah config lokal.

## Environment wajib

Isi melalui fasilitas environment cPanel atau mekanisme secret hosting:

```text
APP_BASE_URL=https://portal.domain-anda.tld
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

## Urutan aktivasi

1. Jalankan `composer install --no-dev --prefer-dist --classmap-authoritative` bila folder `vendor/` tidak ikut dipakai.
2. Jalankan `php app/bin/preflight-check.php`.
3. Jalankan satu kali `php app/bin/create-owner.php`, lalu hapus `OWNER_PASSWORD` dari environment/shell history.
4. Atur webhook Resend ke `https://DOMAIN/webhooks/resend` dan lakukan login OTP ke mailbox nyata.
5. Uji `/login`, `/admin/login`, `/kalender`, logout, revoke sesi, dan role Asisten.
6. Setelah HTTPS terbukti, cek HSTS, CSP, cookie Secure/HttpOnly/SameSite, dan jalankan OWASP ZAP staging.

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
3. Alihkan document root/symlink release ke versi baru, lakukan smoke test.
4. Bila gagal, kembalikan release sebelumnya dan restore snapshot `private/` hanya bila format data berubah.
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
