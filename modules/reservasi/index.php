<?php
require_once __DIR__ . '/../../includes/functions.php';
$rows = db()->query("SELECT r.*, k.nomor_kamar, k.tipe FROM reservasi r JOIN kamar k ON k.id=r.kamar_id ORDER BY r.status ASC, r.check_in DESC")->fetchAll();
page_header('Data Reservasi', 'reservasi');
?>
<h1>Data Reservasi</h1>
<div class="table-wrap"><table>
<tr><th>ID</th><th>Tamu</th><th>Kamar</th><th>Check-in</th><th>Check-out</th><th>Malam</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
<?php foreach ($rows as $r): ?>
<tr>
  <td>#<?= (int)$r['id'] ?></td><td><?= e($r['nama_tamu']) ?></td>
  <td><?= e($r['nomor_kamar']) ?> <small class="muted"><?= e($r['tipe']) ?></small></td>
  <td><?= tgl($r['check_in']) ?></td><td><?= tgl($r['check_out']) ?></td><td><?= (int)$r['jumlah_malam'] ?></td>
  <td><?= rupiah($r['total_biaya']) ?></td>
  <td><span class="badge <?= $r['status'] === 'Aktif' ? 'ok' : 'bad' ?>"><?= e($r['status']) ?></span></td>
  <td><?php if ($r['status'] === 'Aktif'): ?>
    <form method="post" action="batal.php" data-confirm="Batalkan reservasi #<?= (int)$r['id'] ?> atas nama <?= e($r['nama_tamu']) ?>?">
      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn danger sm" type="submit">Batalkan</button>
    </form><?php else: ?>-<?php endif; ?></td>
</tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="9">Belum ada reservasi.</td></tr><?php endif; ?>
</table></div>
<?php page_footer();
