<?php
require_once __DIR__ . '/../../includes/functions.php';
$kamar = daftar_kamar();
page_header('Daftar Kamar', 'kamar');
?>
<h1>Daftar Kamar</h1>
<p class="muted">Status dihitung dari reservasi aktif yang mencakup hari ini. Kamar berstatus Terisi tetap bisa dipesan untuk tanggal lain.</p>
<div class="cards">
<?php foreach ($kamar as $k): ?>
  <article class="card">
    <div class="card-top"><h3>Kamar <?= e($k['nomor_kamar']) ?></h3>
      <span class="badge <?= $k['terisi'] ? 'bad' : 'ok' ?>"><?= $k['terisi'] ? 'Terisi' : 'Tersedia' ?></span></div>
    <p class="type"><?= e($k['tipe']) ?> &middot; Lantai <?= (int)$k['lantai'] ?> &middot; <?= (int)$k['kapasitas'] ?> tamu</p>
    <p class="muted"><?= e($k['fasilitas']) ?></p>
    <p class="price"><?= rupiah($k['harga_per_malam']) ?> <small>/ malam</small></p>
    <a class="btn" href="<?= BASE_URL ?>/modules/reservasi/tambah.php?kamar=<?= (int)$k['id'] ?>">Pesan kamar ini</a>
  </article>
<?php endforeach; ?>
</div>
<?php page_footer();
