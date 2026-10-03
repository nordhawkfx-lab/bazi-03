# Paket Antigravity — BaZi Life Path v0.5

Paket ini berisi rancangan untuk coding PHP native + file JSON + cPanel. Mulai dengan SRS 01, lalu dokumen 02–08 sesuai urutan. `05A` adalah wireframe HTML dengan data sintetis. Buka kedua HTML langsung di browser; dokumen Markdown dapat dibaca di editor Markdown. Relasi data Mermaid dirender oleh editor yang mendukung Mermaid.

## Isi dan otoritas

| Berkas/folder | Kegunaan |
|---|---|
| `01-SRS-Interaction-Bazi-Life-Path-v0_5.html` | Baseline aktif: 109 requirement, 100 Must dan 9 Should. Bagian historis diberi penanda dan tidak menjadi expected aktif. |
| `02-Sitemap-Routes-Flows-v0_5.md` | Sitemap, route, aksi, guard dan alur. |
| `03-Data-Storage-Spec-v0_5.md` | Model data/relasi, JSON, transaksi dan recovery. |
| `04-Rule-Engine-Fixtures-v0_5.md` | Evaluator, empat gate, hasil umum, tier dan audit aktual. |
| `05-UX-Blueprint-Review-v0_5.md` | Kontrak UX, kritik dan rating heuristik. |
| `05A-UX-Wireframes-v0_5.html` | Contoh interaksi dan state; bukan aplikasi produksi. |
| `06-Technical-Contracts-v0_5.md` | Modul, DTO, HTTP, OTP, SMTP, queue dan PDF. |
| `07-Verification-Retrocheck-v0_5.md` | Retrocheck, rating dan acceptance/evidence. |
| `08-Antigravity-Handoff-Runbook-v0_5.md` | Brief coding, milestone, preflight dan operasi. |
| `schemas/`, `samples/` | 21 skema dan 20 JSON contoh; contoh disabled/pending tidak boleh diaktifkan sebagai data produksi. |
| `fixtures/`, `tools/`, `reports/` | Fixture, oracle Python, audit, dan matriks 109 requirement. |
| `source-calendar/` | Enam JSON pengguna, byte asli; bukan seluruh dataset tiga tahun. |
| `package-manifest.json` | SHA-256 setiap berkas paket kecuali manifest itu sendiri. |

SRS dan rulepack yang telah disahkan mengatur perilaku domain. Ada tiga review agen AI dalam paket ini; kritik UX menggunakan perspektif heuristik Nielsen, bukan review resmi NN/G.

## Jalankan pemeriksaan referensi

Gunakan Python 3.11+ biasa, tanpa `-O`, dari akar paket setelah ZIP diekstrak. Script memakai standard library; tidak membutuhkan PHP produk atau profil member nyata.

```bash
python3 tools/validate_authoring_schemas.py source-calendar
python3 tools/reference_oracle.py fixtures/synthetic-v0_5.json
python3 tools/check_rule_invariants.py
python3 tools/audit_sources.py source-calendar reports/source-audit-rerun.json
```

Hasil pemeriksaan saat handoff: 25 pemeriksaan struktur authoring lulus, 42 fixture sintetis lulus, 72.000 vector invariant oracle lulus, dan enam file/184 tanggal lulus pemeriksaan subset sumber. Validator authoring hanya menangani kata kunci yang dipakai paket; implementasi wajib memakai validator standar yang dikunci versinya, ditambah pemeriksaan semantik. Expected audit aktual kondisional terhadap metode month/year yang diusulkan, bukan hasil produksi yang telah disahkan. Oracle adalah referensi independen untuk dibandingkan dengan implementasi PHP kelak.

## Mulai coding dan tutup dependency

Mulai dari M0–M2 pada dokumen 08; lanjutkan auth/admin/kalender menurut dependency. Coding staging dapat berjalan. Produksi masih membutuhkan pengesahan metode agregasi month/year, sumber boundary Li Chun aktual, references asli atau pengganti berversi yang disahkan, inventory/checksum kalender lengkap, dan tes aplikasi/hosting/UAT. Kalender tiga tahun dinyatakan sudah tetap tersedia oleh pengguna; audit paket ini terbatas enam contoh bulan yang dilampirkan.

Jangan mengubah sumber kalender asli, stack, empat gate, rentang akses, atau menyamakan UNKNOWN dengan PASS. Jangan memakai flag persetujuan fixture sebagai persetujuan produksi. Gunakan brief siap salin di dokumen 08 §5 dan laporkan bukti tiap milestone pada matriks verifikasi.
