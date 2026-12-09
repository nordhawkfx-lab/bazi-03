# Hari Baik — implementasi v2.3.0

Keputusan owner 15 November 2026: hari pilihan minimal netral bagi profil. Stem clash atau Ji Shen menggugurkan tanggal, termasuk Operasi dan Diagnosa. Officer hanya menambah, mengurangi, atau tidak mengubah skor. Dukungan personal merupakan bonus.

Dokumen ini mencatat perilaku implementasi aktif. Formula v2.1 dalam dokumen rancangan lama merupakan referensi historis ketika bertentangan dengan keputusan tersebut.

## Syarat utama

Semua 13 mode melewati pemeriksaan yang sama:

| Pemeriksaan | Hari dikeluarkan ketika |
|---|---|
| S0 | Flag larangan semua aktivitas penting aktif pada Yi atau Ji |
| S1 | Batang Langit hari berpasangan clash dengan Batang Langit pilar hari natal member |
| S2 | Elemen batang hari sama dengan Ji Shen pertama pada profil |
| S3 | Cabang hari clash dengan cabang bulan solar atau tahun BaZi pada tengah hari di data sumber |

S3 membandingkan cabang secara langsung. Nama Officer `破` tidak menjadi hard gate tersendiri. Pada data sebenarnya, Officer dan clash bulan dapat berkaitan; yang menggugurkan tetap fakta clash-nya.

S1 hanya memeriksa empat pasangan dua arah: `甲↔庚` (Jia↔Geng), `乙↔辛` (Yi↔Xin), `丙↔壬` (Bing↔Ren), dan `丁↔癸` (Ding↔Gui). Arah pengendaliannya adalah Logam mengendalikan Kayu untuk Jia↔Geng dan Yi↔Xin, serta Air mengendalikan Api untuk Bing↔Ren dan Ding↔Gui. S1 tidak memeriksa Cabang Bumi, shio, zodiac, cabang tersembunyi, atau empat pilar natal lainnya. S2 memeriksa elemen batang hari, sesuai definisi metode yang sudah tersedia.

## Yi/Ji aktivitas

Aktivitas pada Ji menggugurkan; aktivitas pada Yi menambah skor. Jika keduanya tidak mencantumkan aktivitas tersebut, statusnya netral.

| Mode | Tindakan Tongshu yang diperiksa |
|---|---|
| Buka Usaha | `042` 开市 |
| Pindah Rumah | `077` 移徙 |
| Masuk Rumah | `013` 入宅 |
| Kontrak | `079` 立券; `094` 订盟 hanya bonus tambahan |
| Perjalanan | `017` 出行 |
| Renovasi — Mulai Fondasi | `099` 起基 |
| Renovasi — Pasang Tiang / Kolom | `081` 竖柱 |

Fondasi dan pemasangan kolom memiliki scope spesifik. Keduanya tidak boleh dilabeli seolah menilai seluruh pekerjaan bongkar, penggalian, atau interior. `073` 破土 bukan proksi renovasi umum.

Project, setup seminar, pelaksanaan seminar, Beramal, serta mode medis tidak memakai Yi/Ji proksi sebagai hard gate aktivitas. Pada pelaksanaan seminar, Ji perjalanan merupakan catatan mobilitas peserta. Seluruh mode tetap memakai S0–S3.

Catatan `馀事勿取` / `余事勿取` pada Yi atau Ji membatasi pemilihan tanggal pada aktivitas yang tercantum di Yi. Jika mode memiliki padanan Tongshu langsung dan tindakannya tidak ada di Yi, tanggal dikeluarkan untuk mode itu. Jika padanan langsung belum tersedia (Project, seminar, Beramal, Operasi, Diagnosa), hasilnya `UNKNOWN`/Belum dinilai dan tanggal tidak masuk Hari pilihan. Jika tindakan ada di Yi, aturan lain tetap berlaku. Tanpa catatan pembatas ini, ketiadaan aktivitas di Yi tetap netral. Officer dan bonus personal tidak mengesampingkan pembatasan tersebut.

## Skor dan status

- `ELIGIBLE`: seluruh syarat utama lolos, data wajib valid dan lengkap. Label Bagus jika skor ≥60, Biasa jika di bawah 60.
- `INELIGIBLE`: ada syarat utama yang gagal. Label Jelek, skor dan tier publik `null`.
- `UNKNOWN`: keputusan belum cukup karena data wajib hilang, invalid, bertentangan, atau aktivitas tidak memiliki padanan langsung saat `馀事勿取` berlaku. Data bermasalah berlabel Belum tersedia; padanan yang belum dapat dipastikan berlabel Belum dinilai. Keduanya tidak masuk Hari pilihan.
- Jika suatu hard gate sudah diketahui gagal, tanggal tetap dikeluarkan walaupun ada data lain yang belum lengkap.

Bonus tidak dapat menyelamatkan tanggal yang gagal. Ketiadaan Tian Yi atau kecocokan Yong Shen bukan kegagalan. Field profil yang belum diisi berbeda dari faktor yang diketahui tidak aktif.

Skor dukungan merupakan bobot produk 0–100 dan tidak mengubah keputusan hard gate. Pada mode medis, tier dengan skor di bawah 60 berlabel `Dukungan rendah` (ID `NETRAL` dipertahankan untuk kompatibilitas); status pilihan tetap `Biasa` jika seluruh syarat utama lolos. Ini berlaku untuk seluruh tanggal yang memenuhi kondisi tersebut, bukan hanya tanggal contoh.

Tian Yi Gui Ren dihitung dari batang natal. Tian Yi Doctor (`天医`) aktif untuk skor medis hanya ketika spirit itu hadir dan jalur hari kuning.

Beramal mempertahankan kualitas personal existing setelah lolos pemeriksaan bersama. Label pelanggan diseragamkan menjadi Bagus/Biasa/Jelek; empat tingkat internal tetap tersedia pada `general_status`.

## Profil dan integritas sumber

Profil yang disimpan admin langsung aktif jika pilar natal, Yong Shen, dan Ji Shen valid serta Yong berbeda dari Ji. Flag verifikasi lama tidak memblokir profil yang valid. `profile_method` membedakan `admin_verified`, `admin_manual`, dan `unverified`.

Adapter menyimpan informasi field hilang/invalid sebelum melakukan normalisasi. Field wajib yang hilang tidak berubah menjadi `[]` atau `false` yang berarti aman. Array kosong yang memang eksplisit pada sumber tetap sah.

Validasi mencakup tipe field, daftar ID aktivitas, pilar hari vs detailnya, deity vs path, konflik Yi/Ji, alignment ID dengan teks aktivitas setelah flag dipisahkan, serta tanggal/bulan dan urutan seluruh tanggal dalam berkas.

Catatan `诸事不宜`, `馀事勿取`, `余事勿取`, dan `无` dipisahkan sebelum memasangkan ID dengan Hanzi agar terjemahan tidak bergeser.

Detail diagnostik tetap di hasil internal/log. Dossier mentah dan skor tidak ditampilkan untuk data yang tidak dapat divalidasi.

## Konteks lokasi opsional

Input `door_direction`, `renovation_area`, dan `travel_direction` hanya berlaku untuk rencana saat ini; tidak menimpa profil member. Input diteruskan ke navigasi tanggal, filter, perubahan tampilan, ringkasan cetak, dan ekspor JSON.

Nilai arah diperiksa terhadap enum delapan arah; sektor renovasi juga menerima tengah. Nilai tidak sah ditolak dengan HTTP 400.

Arah pintu/tujuan diperbandingkan dengan Sha sumber. Sektor renovasi diperbandingkan dengan posisi fetal spirit yang berhasil dikenali. Frasa tidak dikenal dan input kosong tetap Belum dinilai, tidak dianggap aman. Faktor lokasi merupakan catatan, sesuai policy SOFT; tidak mengubah S1–S3 menjadi lunak.

## Penyajian

Hari pilihan memuat hanya Bagus/Biasa di grid, daftar, ringkasan cetak, dan JSON. Grid mempertahankan posisi hari dalam minggu dengan sel kosong untuk tanggal yang disaring.

Tanggal terpilih harus termasuk hasil filter. Bila hasil kosong, detail dan dossier ikut kosong; tidak ada fallback ke tanggal Jelek atau tanggal dengan skor pendukung tertinggi.

## Verifikasi

`php tests/run-tests.php` memeriksa regresi integritas data, hard gate termasuk medis, Officer, konteks lokasi, terjemahan, kesamaan grid/daftar, dan ekspor.

`php app/bin/stress-date-selection.php` menjalankan oracle terpisah pada seluruh 1.127 tanggal × 60 pilar natal × 13 mode (879.060 evaluasi). Script hanya membaca data dan tidak menyimpan hasil ke profil member.
