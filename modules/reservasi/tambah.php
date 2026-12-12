<?php
require_once __DIR__ . '/../../includes/functions.php';
$errors = [];
$in = ['nama' => '', 'kamar' => (int)($_GET['kamar'] ?? 0), 'in' => '', 'out' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = ['nama' => trim($_POST['nama_tamu'] ?? ''), 'kamar' => (int)($_POST['kamar_id'] ?? 0),
           'in' => $_POST['check_in'] ?? '', 'out' => $_POST['check_out'] ?? ''];

    // Validasi sisi server (tidak bergantung pada JavaScript)
    if (mb_strlen($in['nama']) < 3 || mb_strlen($in['nama']) > 100) $errors[] = 'Nama tamu harus 3 sampai 100 karakter.';
    if ($in['kamar'] <= 0) $errors[] = 'Pilih kamar terlebih dahulu.';
    $okIn = valid_date($in['in']); $okOut = valid_date($in['out']);
    if (!$okIn) $errors[] = 'Tanggal check-in tidak valid.';
    if (!$okOut) $errors[] = 'Tanggal check-out tidak valid.';
    if ($okIn && $in['in'] < date('Y-m-d')) $errors[] = 'Tanggal check-in tidak boleh di masa lalu.';
    if ($okIn && $okOut && $in['out'] <= $in['in']) $errors[] = 'Tanggal check-out harus setelah check-in.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            // Kunci baris kamar agar dua pemesanan bersamaan tidak lolos bentrok
            $st = $pdo->prepare('SELECT harga_per_malam FROM kamar WHERE id = ? FOR UPDATE');
            $st->execute([$in['kamar']]);
            $harga = $st->fetchColumn();
            if ($harga === false) {
                $errors[] = 'Kamar tidak ditemukan.';
                $pdo->rollBack();
            } elseif (ada_bentrok($in['kamar'], $in['in'], $in['out'])) {
                $errors[] = 'Kamar sudah dipesan pada tanggal tersebut. Pilih tanggal atau kamar lain.';
                $pdo->rollBack();
            } else {
                $malam = jumlah_malam($in['in'], $in['out']);
                $pdo->prepare('INSERT INTO reservasi (kamar_id, nama_tamu, check_in, check_out, jumlah_malam, total_biaya) VALUES (?,?,?,?,?,?)')
                    ->execute([$in['kamar'], $in['nama'], $in['in'], $in['out'], $malam, $harga * $malam]);
                $id = $pdo->lastInsertId();
                $pdo->commit();
                flash('success', 'Reservasi berhasil dibuat.');
                redirect('/modules/reservasi/tambah.php?id=' . $id);
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Terjadi kesalahan saat menyimpan reservasi.';
        }
    }
}

// Ringkasan reservasi yang baru dibuat
$baru = null;
if (isset($_GET['id'])) {
    $st = db()->prepare('SELECT r.*, k.nomor_kamar, k.tipe, k.harga_per_malam FROM reservasi r JOIN kamar k ON k.id=r.kamar_id WHERE r.id=?');
    $st->execute([(int)$_GET['id']]);
    $baru = $st->fetch() ?: null;
}
$kamar = daftar_kamar();
page_header('Pemesanan', 'pesan');
?>
<h1>Pemesanan Kamar</h1>
<?php if ($baru): ?>
<section class="receipt">
  <h2>Reservasi #<?= (int)$baru['id'] ?> berhasil</h2>
  <dl>
    <dt>Tamu</dt><dd><?= e($baru['nama_tamu']) ?></dd>
    <dt>Kamar</dt><dd><?= e($baru['nomor_kamar']) ?> (<?= e($baru['tipe']) ?>)</dd>
    <dt>Menginap</dt><dd><?= tgl($baru['check_in']) ?> sampai <?= tgl($baru['check_out']) ?> (<?= (int)$baru['jumlah_malam'] ?> malam)</dd>
    <dt>Total biaya</dt><dd><strong><?= rupiah($baru['total_biaya']) ?></strong></dd>
  </dl>
  <a class="btn" href="<?= BASE_URL ?>/modules/reservasi/">Lihat semua reservasi</a>
</section>
<?php endif; ?>
<?php foreach ($errors as $er): ?><div class="alert error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="form" id="form-pesan" novalidate>
  <label>Nama tamu<input type="text" name="nama_tamu" value="<?= e($in['nama']) ?>" maxlength="100" required></label>
  <label>Kamar
    <select name="kamar_id" id="kamar" required>
      <option value="">-- Pilih kamar --</option>
      <?php foreach ($kamar as $k): ?>
      <option value="<?= (int)$k['id'] ?>" data-harga="<?= (int)$k['harga_per_malam'] ?>" <?= $in['kamar'] === (int)$k['id'] ? 'selected' : '' ?>>
        <?= e($k['nomor_kamar']) ?> - <?= e($k['tipe']) ?> - <?= rupiah($k['harga_per_malam']) ?>/malam
      </option>
      <?php endforeach; ?>
    </select>
  </label>
  <div class="row">
    <label>Check-in<input type="date" name="check_in" id="in" value="<?= e($in['in']) ?>" min="<?= date('Y-m-d') ?>" required></label>
    <label>Check-out<input type="date" name="check_out" id="out" value="<?= e($in['out']) ?>" min="<?= date('Y-m-d') ?>" required></label>
  </div>
  <div class="summary" id="summary">Pilih kamar dan tanggal untuk melihat total biaya.</div>
  <button class="btn gold" type="submit">Pesan sekarang</button>
</form>
<?php page_footer();
