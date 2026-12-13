<?php
require_once __DIR__ . '/includes/functions.php';

$kamar = daftar_kamar();
$terisi = array_sum(array_column($kamar, 'terisi'));

$resAktif = db()->query("SELECT COUNT(*) AS jml FROM reservasi WHERE status='Aktif'");
if (!$resAktif) {
    error_log('Query hitung reservasi aktif gagal: ' . db()->error);
    die('Gagal memuat data dashboard.');
}
$rowAktif = $resAktif->fetch_assoc();
$aktif = (int) ($rowAktif['jml'] ?? 0);
$resAktif->free();

$sqlTerbaru = "SELECT r.*, k.nomor_kamar
               FROM reservasi r
               JOIN kamar k ON k.id = r.kamar_id
               ORDER BY r.id DESC
               LIMIT 5";
$resTerbaru = db()->query($sqlTerbaru);
if (!$resTerbaru) {
    error_log('Query reservasi terbaru gagal: ' . db()->error);
    die('Gagal memuat daftar reservasi terbaru.');
}
$terbaru = $resTerbaru->fetch_all(MYSQLI_ASSOC);
$resTerbaru->free();

page_header('Dashboard', 'dashboard');
?>
<section class="hero">
  <h1>Kamar mana yang kosong malam ini?</h1>
  <p><?= count($kamar) - $terisi ?> dari <?= count($kamar) ?> kamar tersedia hari ini, <?= tgl(date('Y-m-d')) ?>.</p>
  <a class="btn gold" href="<?= BASE_URL ?>/modules/reservasi/tambah.php">Pesan kamar</a>
</section>
<div class="stats">
  <div class="stat"><span><?= count($kamar) ?></span>Total kamar</div>
  <div class="stat ok"><span><?= count($kamar) - $terisi ?></span>Tersedia</div>
  <div class="stat bad"><span><?= $terisi ?></span>Terisi</div>
  <div class="stat"><span><?= $aktif ?></span>Reservasi aktif</div>
</div>
<h2>Reservasi terbaru</h2>
<div class="table-wrap"><table>
<tr><th>Tamu</th><th>Kamar</th><th>Check-in</th><th>Check-out</th><th>Total</th><th>Status</th></tr>
<?php foreach ($terbaru as $r): ?>
<tr><td><?= e($r['nama_tamu']) ?></td><td><?= e($r['nomor_kamar']) ?></td><td><?= tgl($r['check_in']) ?></td><td><?= tgl($r['check_out']) ?></td><td><?= rupiah($r['total_biaya']) ?></td><td><span class="badge <?= $r['status'] === 'Aktif' ? 'ok' : 'bad' ?>"><?= e($r['status']) ?></span></td></tr>
<?php endforeach; if (!$terbaru): ?><tr><td colspan="6">Belum ada reservasi. Buat pemesanan pertama di halaman Pemesanan.</td></tr><?php endif; ?>
</table></div>
<?php page_footer(); ?>
