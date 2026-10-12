# Life Path Private — UI Foundation

Prototype front-end untuk portal internal khusus klien. Folder ini sengaja berdiri sendiri agar tidak mengubah website publik sebelum SRS tersedia.

## Preview

- `login.html` — halaman masuk (simulasi; belum ada autentikasi nyata)
- `index.html` — ikhtisar dan signal utama klien
- `calendar.html` — kalender personal dan evidence per tanggal
- `insights.html` — library insight personal
- `documents.html` — arsip dokumen konsultasi
- `sessions.html` — sesi mendatang dan riwayat pendampingan
- `support.html` — bantuan privat dan secure-message prototype
- `design-system.html` — prinsip, token visual, tipografi, komponen, dan states
- `portal.css` — source of truth token dan komponen visual
- `product.css` — implementasi produk berdasarkan DS–02
- `shell.js` — navigation shell yang dipakai bersama seluruh halaman
- `portal.js` — interaksi demo, kalender, tema, pencarian, dan navigasi mobile

## Batas prototype

- Data klien dan skor kalender adalah data contoh.
- Tombol login langsung membuka dashboard; tidak menyimpan kredensial.
- Belum ada backend, role/permission, database, pembayaran, atau file storage.
- Keputusan teknis tersebut menunggu SRS.

## Arah implementasi setelah SRS

1. Tetapkan role dan lifecycle akun klien.
2. Definisikan sumber perhitungan Kalender Hari Baik dan penjelasan setiap skor.
3. Petakan modul konsultasi, dokumen, notifikasi, dan support.
4. Pilih auth, database, audit log, serta kebijakan privasi/retensi data.
5. Migrasikan prototype ke stack produksi yang disepakati.
