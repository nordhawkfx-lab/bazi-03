# Backup Email — Resend API ke SMTP Biznet Gio

## Keputusan

Gunakan tiga jalur dengan urutan berikut:

1. **Primary:** Resend API.
2. **Fallback konektivitas:** Resend SMTP, hanya bila endpoint API HTTPS diblokir tetapi koneksi SMTP keluar tersedia.
3. **Fallback provider:** SMTP akun email Biznet Gio/cPanel.

Perpindahan dilakukan manual melalui konfigurasi. Jangan mengirim otomatis ke dua provider sekaligus. Bila Resend sebenarnya sudah menerima permintaan tetapi respons ke aplikasi terputus, fallback otomatis dapat mengirim OTP yang sama dua kali dan membuat status tracking membingungkan.

## Fakta yang sudah terverifikasi

- Dokumentasi Biznet Gio untuk NEO Web Hosting menunjukkan SMTP authenticated tersedia melalui akun email cPanel. Host outgoing mengikuti nilai **Manual Settings** akun email; contoh umum menggunakan `mail.domain.tld`, port `465`, dan SSL.
- Username SMTP adalah alamat email lengkap. Password adalah password akun email tersebut.
- Biznet Gio menerapkan batas pengiriman per jam. Paket paling kecil yang tercantum memiliki batas 100 email/jam, sehingga kebutuhan sekitar 10 email/hari secara kapasitas sangat kecil.
- Nilai final hostname, port, TLS, dan ketersediaan SMTP tetap harus diambil dari cPanel paket yang benar. Jangan mengasumsikan semua produk Biznet Gio memiliki konfigurasi identik.

Sumber resmi:

- [Pengaturan email melalui cPanel/Webmail](https://kb.biznetgio.com/id_ID/informasi/cara-untuk-melihat-pengaturan-email-di-cpanel-dan-webmail)
- [Konfigurasi IMAP/POP3 dan SMTP](https://kb.biznetgio.com/id_ID/informasi/konfigurasi-imap-dan-pop3-email-di-outlook)
- [Ketentuan dan batas pengiriman NEO Web Hosting](https://kb.biznetgio.com/id_ID/informasi/ketentuan-penggunaan-email-pada-layanan-neo-web-hosting)
- [Port layanan WHM/cPanel](https://kb.biznetgio.com/id_ID/informasi/list-service-port-pada-whm-cpanel)
- [SMTP Resend](https://resend.com/changelog/smtp-service)

## Status aplikasi sekarang

Portal sudah mempunyai `EmailTransportInterface`, tracking privat, retry terbatas, dan redaction OTP. Implementasi transport yang tersedia baru `ResendTransport` melalui API.

Artinya:

- Resend API dapat dipakai setelah domain dan secret selesai dikonfigurasi.
- SMTP Resend dan SMTP Biznet Gio **belum dapat dipilih dari config**.
- Fallback SMTP ini adalah rencana implementasi, bukan fitur aktif.

## Data yang harus diminta dari Biznet Gio/cPanel

Buat satu akun khusus, misalnya `portal-login@domain.tld`. Jangan memakai mailbox pribadi Owner.

Catat dari halaman **Connect Devices → Manual Settings**:

```text
SMTP host       = nilai dari cPanel
SMTP port       = utamakan 465 SSL; gunakan 587 STARTTLS bila direkomendasikan panel
SMTP username   = alamat email lengkap
SMTP password   = secret khusus aplikasi
Encryption      = SSL/TLS wajib
From address    = mailbox/domain yang sama dan sah
Hourly limit    = sesuai paket
```

Tanyakan ke support Biznet Gio:

1. Apakah PHP pada paket ini boleh membuka koneksi outbound ke port 465 atau 587?
2. Apakah ada pembatasan sender, recipient, ukuran pesan, atau jumlah koneksi?
3. Apakah SMTP wajib memakai hostname tertentu dan sertifikat TLS-nya valid untuk hostname tersebut?
4. Bagaimana melihat bounce, rejection, dan log pengiriman?
5. Apakah tersedia relay internal khusus aplikasi, atau wajib memakai akun mailbox authenticated?

Jangan memakai `localhost:25` tanpa jawaban resmi. Dokumentasi publik membuktikan SMTP akun email tersedia, tetapi tidak membuktikan adanya relay internal tanpa autentikasi.

## Perubahan kode yang diperlukan

### 1. Transport SMTP

Tambahkan `SmtpTransport` yang mengimplementasikan `EmailTransportInterface`. Gunakan library SMTP terawat, validasi sertifikat TLS, timeout pendek, dan autentikasi wajib.

Transport harus:

- menolak koneksi plaintext;
- tidak mencatat password, OTP, body email, atau header autentikasi;
- mengembalikan Message-ID/provider ID bila tersedia;
- membedakan kegagalan koneksi, autentikasi, quota, dan rejection permanen;
- memakai alamat pengirim yang sesuai dengan domain SMTP.

### 2. Konfigurasi eksplisit

Target konfigurasi:

```text
EMAIL_TRANSPORT=resend_api|resend_smtp|biznet_smtp

SMTP_HOST=
SMTP_PORT=465
SMTP_ENCRYPTION=ssl
SMTP_USERNAME=
SMTP_PASSWORD=
SMTP_FROM_EMAIL=
SMTP_FROM_NAME=Life Path Private
```

`Config` production harus fail-closed sesuai transport yang dipilih. Contoh: ketika `EMAIL_TRANSPORT=biznet_smtp`, aplikasi wajib menolak boot bila host, port, encryption, username, password, atau sender kosong.

### 3. Tracking

Pertahankan satu `EmailLogRepository`, tetapi tambahkan field:

```text
transport=resend_api|resend_smtp|biznet_smtp
attempt_count=
provider_message_id=
accepted_at=
delivery_status=
```

Untuk SMTP Biznet, status `accepted` hanya berarti mail server menerima pesan. Itu bukan bukti email sudah masuk inbox. Tanpa webhook, bounce harus dipantau dari mailbox pengirim atau log cPanel.

### 4. Health check CLI

Buat command yang menguji DNS, koneksi TLS, autentikasi, dan pengiriman ke mailbox UAT. Command tidak boleh menampilkan secret. Jangan melakukan health check email pada setiap request web.

### 5. Test wajib

- SMTP sukses dengan fake server/transport.
- TLS atau sertifikat gagal.
- Password SMTP salah.
- Timeout dan koneksi ditolak.
- Quota/rejection tidak membocorkan response sensitif ke UI.
- OTP tidak masuk log.
- Retry memakai OTP yang sama.
- Provider switch tidak mengubah format email.
- Login admin end-to-end sampai email diterima mailbox UAT.

## Runbook failover

### Kondisi pemicu

Pindah provider hanya bila ada bukti Resend tidak dapat dipakai, misalnya koneksi API gagal berulang dan dashboard Resend memastikan pesan tidak diterima. Satu timeout belum cukup untuk berpindah karena status pengiriman dapat ambigu.

### Perpindahan

1. Catat waktu, error reference, provider aktif, dan OTP challenge yang terdampak.
2. Hentikan percobaan login admin berulang selama diagnosis.
3. Uji SMTP Biznet dari CLI menggunakan mailbox UAT.
4. Ubah `EMAIL_TRANSPORT` menjadi `biznet_smtp`; jangan mengubah kode langsung di server.
5. Reload PHP-FPM bila environment hosting memerlukannya.
6. Jalankan health check dan satu login Owner.
7. Buat challenge OTP baru. Jangan mencoba memakai challenge yang emailnya gagal dikirim.
8. Pantau log cPanel, folder spam, bounce mailbox, dan tracking portal.
9. Catat hasil serta operator yang melakukan perpindahan.

### Kembali ke Resend

1. Pastikan status Resend normal dan pengiriman UAT berhasil.
2. Ubah transport kembali ke `resend_api`.
3. Uji satu OTP baru dan webhook sampai status `delivered`.
4. Rotasi credential bila insiden berkaitan dengan dugaan kebocoran.

## DNS dan deliverability

- Pasang SPF, DKIM, dan DMARC berdasarkan nilai yang diberikan cPanel/Biznet Gio.
- Bila Resend dan Biznet dipakai pada domain yang sama, gabungkan mekanisme SPF dalam **satu** record SPF. Jangan membuat dua record SPF terpisah.
- Uji penerimaan Gmail, Outlook, dan domain bisnis; periksa spam serta alignment From/DKIM/DMARC.
- Gunakan subdomain pengirim khusus bila reputasi email portal perlu dipisahkan dari email kantor.

## Risiko fallback Biznet Gio

- Gangguan hosting dapat mematikan aplikasi dan SMTP pada saat yang sama.
- Shared mail server dapat memiliki reputasi IP yang lebih rendah daripada provider transaksional.
- Tracking delivery tidak sedetail webhook Resend.
- Bounce dan complaint handling lebih manual.
- Salah konfigurasi SPF/DKIM/DMARC meningkatkan risiko email masuk spam.
- Failover otomatis berisiko mengirim duplikat karena SMTP lintas-provider tidak mempunyai idempotency key bersama.

## Kriteria siap dipakai

Fallback dianggap siap hanya jika:

- kode `SmtpTransport` dan config selector sudah dibuat;
- seluruh test SMTP lulus;
- cPanel memberi konfigurasi final dan koneksi TLS berhasil;
- email UAT diterima pada beberapa provider mailbox;
- SPF/DKIM/DMARC lulus;
- batas pengiriman paket dicatat;
- Owner sudah melakukan satu simulasi failover dan failback;
- password SMTP tersimpan sebagai secret, bukan di repository atau dokumen.
