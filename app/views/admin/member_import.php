<?php
$exampleJson = <<<'JSON'
{
  "schema_version": "1.0",
  "members": [
    {
      "name": "Budi Santoso",
      "username": "budi.santoso",
      "email": "budi@example.com",
      "pilar_hari_natal": {
        "batang": "Kayu Yang",
        "cabang": "Tikus"
      },
      "yong_shen": ["api"],
      "ji_shen": ["air"],
      "birth_profile": {
        "date": "1990-05-17",
        "time": "08:30",
        "timezone": "+07:00",
        "place": "Jakarta",
        "jenis_kelamin": "laki-laki"
      },
      "access_start_date": "2026-10-24",
      "retention_months": 12,
      "sections": ["hari_bisnis", "feng_shui_kerja"],
      "active": true
    }
  ]
}
JSON;
?>

<div class="page-heading">
  <div>
    <a href="/admin/members">&larr; Kembali ke Daftar Member</a>
    <h1>Impor Member dari JSON</h1>
    <p>Tambahkan hingga 100 member sekaligus. Seluruh file diperiksa sebelum satu pun akun dibuat.</p>
  </div>
  <a href="/admin/members/import/example" class="btn">Unduh Contoh JSON</a>
</div>

<?php if (!empty($flashError)): ?>
  <div class="alert alert-error" role="alert">
    <strong>Impor dibatalkan.</strong><br>
    <?= htmlspecialchars($flashError) ?> Tidak ada member dari file ini yang disimpan.
  </div>
<?php endif; ?>

<div class="import-layout">
  <section class="card">
    <h2>1. Pilih file</h2>
    <form action="/actions/admin/members/import" method="POST" enctype="multipart/form-data" data-json-import-form>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
      <input type="hidden" name="MAX_FILE_SIZE" value="1048576">

      <label class="upload-zone" for="json_file" data-upload-zone>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4"/></svg>
        <strong>Pilih atau jatuhkan file JSON</strong>
        <span data-upload-label>Maksimal 1 MB · 1-100 member</span>
        <input id="json_file" name="json_file" type="file" accept=".json,application/json" required data-json-file>
      </label>

      <div class="import-safety-list" aria-label="Cara kerja impor">
        <div><strong>Validasi penuh</strong><span>Format, username, pilar, elemen, section, dan duplikat diperiksa.</span></div>
        <div><strong>All-or-nothing</strong><span>Jika satu baris salah, seluruh impor dibatalkan tanpa data parsial.</span></div>
        <div><strong>Kredensial aman</strong><span>Password dibuat otomatis dan hanya ditampilkan sekali setelah berhasil.</span></div>
      </div>

      <button type="submit" class="btn btn-primary" data-import-submit>Validasi &amp; Impor Member</button>
    </form>
  </section>

  <aside class="card import-guide">
    <div class="import-guide-head">
      <div>
        <h2>2. Ikuti format ini</h2>
        <p>Salin contoh atau unduh file siap-edit.</p>
      </div>
      <button type="button" class="btn btn-sm" data-copy-json>Salin JSON</button>
    </div>
    <pre><code data-example-json><?= htmlspecialchars($exampleJson) ?></code></pre>
    <p class="import-note"><strong>Wajib:</strong> name, username, email, pilar_hari_natal, yong_shen, ji_shen. Field lain opsional.</p>
    <p class="import-note"><strong>Pilar hari natal:</strong> tulis batang dan cabang dengan nama Indonesia seperti contoh. Yong Shen dan Ji Shen masing-masing satu elemen berbeda: kayu, api, tanah, logam, atau air.</p>
    <p class="import-note"><strong>Ming Gua/Kua:</strong> tidak perlu isi angka. Isi tanggal lahir dan jenis_kelamin (laki-laki/perempuan) agar dihitung otomatis. Untuk tanggal 3-5 Februari, jam lahir juga wajib karena batas tahun BaZi mengikuti Li Chun.</p>
    <p class="import-note"><strong>Masa akses:</strong> access_start_date memakai format YYYY-MM-DD. retention_months hanya dapat diisi 6, 12, atau 24.</p>
    <p class="import-note">Kode section yang tersedia: <?= htmlspecialchars(implode(', ', array_keys(\App\Admin\MemberSectionCatalog::options()))) ?>.</p>
  </aside>
</div>
