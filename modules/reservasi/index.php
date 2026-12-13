<?php
require_once __DIR__ . '/../../includes/functions.php';

$sql = "
    SELECT
        r.*,
        k.nomor_kamar,
        k.tipe,
        k.harga_per_malam
    FROM reservasi r
    JOIN kamar k ON k.id = r.kamar_id
    ORDER BY
        CASE WHEN r.status = 'Aktif' THEN 0 ELSE 1 END ASC,
        r.check_in DESC,
        r.id DESC
";

$res = db()->query($sql);
if (!$res) {
    error_log('Query reservasi gagal: ' . db()->error);
    die('Gagal mengambil data reservasi.');
}

$rows = $res->fetch_all(MYSQLI_ASSOC);
$res->free();

// Hitung malam, total, validasi tanggal, dan deteksi bentrok periode antar reservasi aktif
$items = [];
$aktifItems = [];
$daftarMasalah = [];

foreach ($rows as $r) {
    $id = (int)$r['id'];
    $inStr = (string)$r['check_in'];
    $outStr = (string)$r['check_out'];
    $harga = isset($r['harga_per_malam']) ? (float)$r['harga_per_malam'] : 0.0;

    $dIn = DateTimeImmutable::createFromFormat('Y-m-d', $inStr);
    $dOut = DateTimeImmutable::createFromFormat('Y-m-d', $outStr);
    $formatOk = ($dIn && $dIn->format('Y-m-d') === $inStr) && ($dOut && $dOut->format('Y-m-d') === $outStr);

    $tanggalValid = $formatOk && ($dOut > $dIn);
    $malam = $tanggalValid ? (int)$dIn->diff($dOut)->days : max(0, (int)$r['jumlah_malam']);
    $total = ($tanggalValid && $harga > 0) ? ($malam * $harga) : (float)$r['total_biaya'];

    $entry = [
        'row' => $r,
        'id' => $id,
        'in_str' => $inStr,
        'out_str' => $outStr,
        'harga' => $harga,
        'tanggal_valid' => $tanggalValid,
        'malam' => $malam,
        'total' => $total,
        'bentrok' => [],
    ];

    if (!$tanggalValid) {
        $daftarMasalah[] = sprintf(
            'Reservasi #%d (%s - Kamar %s): Tanggal check-out (%s) harus lebih besar dari check-in (%s).',
            $id,
            (string)$r['nama_tamu'],
            (string)$r['nomor_kamar'],
            tgl($outStr),
            tgl($inStr)
        );
    }

    $items[$id] = $entry;
    if (($r['status'] ?? '') === 'Aktif' && $formatOk) {
        $aktifItems[] = &$items[$id];
    }
}

$nAktif = count($aktifItems);
for ($i = 0; $i < $nAktif; $i++) {
    for ($j = $i + 1; $j < $nAktif; $j++) {
        $a = &$aktifItems[$i];
        $b = &$aktifItems[$j];

        if ((int)$a['row']['kamar_id'] !== (int)$b['row']['kamar_id']) {
            continue;
        }

        // Irisan dua rentang [in1, out1) dan [in2, out2)
        if ($a['in_str'] < $b['out_str'] && $b['in_str'] < $a['out_str']) {
            $a['bentrok'][] = $b;
            $b['bentrok'][] = $a;

            $daftarMasalah[] = sprintf(
                'Kamar %s (%s) sudah dipesan pada periode yang sama: Reservasi #%d (%s s.d. %s) bentrok dengan Reservasi #%d (%s s.d. %s).',
                (string)$a['row']['nomor_kamar'],
                (string)$a['row']['tipe'],
                $a['id'],
                tgl($a['in_str']),
                tgl($a['out_str']),
                $b['id'],
                tgl($b['in_str']),
                tgl($b['out_str'])
            );
        }
    }
}
unset($a, $b);

$totalSemuaBiaya = 0.0;
$totalSemuaMalam = 0;
foreach ($items as $it) {
    if (($it['row']['status'] ?? '') === 'Aktif') {
        $totalSemuaBiaya += $it['total'];
        $totalSemuaMalam += $it['malam'];
    }
}

page_header('Data Reservasi', 'reservasi');
?>

<style>
  .summary-strip {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0.85rem;
    margin: 1rem 0;
  }
  .summary-box {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 0.85rem 1rem;
    background: #f8fafc;
  }
  .summary-box .label {
    font-size: 0.8rem;
    color: #64748b;
    display: block;
  }
  .summary-box .val {
    font-size: 1.15rem;
    font-weight: 700;
    color: #0f172a;
    margin-top: 0.2rem;
    display: block;
  }
  .notice-box {
    border: 1px solid #fca5a5;
    background: #fef2f2;
    color: #991b1b;
    border-radius: 10px;
    padding: 0.9rem 1.1rem;
    margin-bottom: 1.1rem;
  }
  .notice-box h2 {
    margin: 0 0 0.45rem;
    font-size: 0.98rem;
  }
  .notice-box ul {
    margin: 0;
    padding-left: 1.2rem;
  }
  .notice-box li {
    margin-bottom: 0.25rem;
    font-size: 0.9rem;
  }
  .pill-err {
    display: inline-block;
    margin-top: 0.25rem;
    padding: 0.2rem 0.5rem;
    border-radius: 6px;
    background: #fee2e2;
    color: #991b1b;
    font-size: 0.78rem;
    font-weight: 600;
  }
  .pill-ok {
    display: inline-block;
    margin-top: 0.25rem;
    padding: 0.2rem 0.5rem;
    border-radius: 6px;
    background: #dcfce7;
    color: #166534;
    font-size: 0.78rem;
    font-weight: 600;
  }
  .meta-line {
    display: block;
    font-size: 0.8rem;
    color: #64748b;
    margin-top: 0.15rem;
  }
  tr.row-alert td {
    background: #fffafa;
  }
</style>

<h1>Data Reservasi</h1>

<div class="summary-strip">
  <div class="summary-box">
    <span class="label">Total Malam (Reservasi Aktif)</span>
    <span class="val"><?= (int)$totalSemuaMalam ?> Malam</span>
  </div>
  <div class="summary-box">
    <span class="label">Total Pendapatan (Reservasi Aktif)</span>
    <span class="val"><?= rupiah($totalSemuaBiaya) ?></span>
  </div>
  <div class="summary-box">
    <span class="label">Validasi Tanggal &amp; Bentrok</span>
    <span class="val"><?= count($daftarMasalah) === 0 ? 'Semua Aman' : count($daftarMasalah) . ' Perlu Dicek' ?></span>
  </div>
</div>

<?php if (!empty($daftarMasalah)): ?>
  <div class="notice-box" role="alert">
    <h2>Peringatan Validasi Tanggal &amp; Bentrok Periode Kamar</h2>
    <ul>
      <?php foreach ($daftarMasalah as $msg): ?>
        <li><?= e($msg) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Tamu</th>
        <th>Kamar</th>
        <th>Check-in</th>
        <th>Check-out</th>
        <th>Malam</th>
        <th>Total</th>
        <th>Status</th>
        <th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <?php
          $r = $it['row'];
          $adaMasalahRow = !$it['tanggal_valid'] || !empty($it['bentrok']);
        ?>
        <tr class="<?= $adaMasalahRow ? 'row-alert' : '' ?>">
          <td>#<?= $it['id'] ?></td>
          <td><?= e($r['nama_tamu']) ?></td>
          <td>
            <strong><?= e($r['nomor_kamar']) ?></strong>
            <small class="muted"><?= e($r['tipe']) ?></small>
            <?php if ($it['harga'] > 0): ?>
              <span class="meta-line"><?= rupiah($it['harga']) ?> / malam</span>
            <?php endif; ?>
          </td>
          <td>
            <?= e(tgl($it['in_str'])) ?>
            <span class="<?= $it['tanggal_valid'] ? 'pill-ok' : 'pill-err' ?>">
              <?= $it['tanggal_valid'] ? 'Tanggal Valid' : 'Cek Tanggal' ?>
            </span>
          </td>
          <td>
            <?= e(tgl($it['out_str'])) ?>
            <?php if (!$it['tanggal_valid']): ?>
              <span class="pill-err">Check-out harus lebih besar dari Check-in</span>
            <?php endif; ?>
          </td>
          <td>
            <strong><?= $it['malam'] ?></strong> malam
          </td>
          <td>
            <strong><?= rupiah($it['total']) ?></strong>
            <?php if ($it['harga'] > 0 && $it['malam'] > 0): ?>
              <span class="meta-line"><?= $it['malam'] ?> &times; <?= rupiah($it['harga']) ?></span>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge <?= $r['status'] === 'Aktif' ? 'ok' : 'bad' ?>">
              <?= e($r['status']) ?>
            </span>
            <?php foreach ($it['bentrok'] as $b): ?>
              <span class="pill-err">
                Sudah dipesan periode <?= e(tgl($b['in_str'])) ?> s.d. <?= e(tgl($b['out_str'])) ?> (#<?= $b['id'] ?>)
              </span>
            <?php endforeach; ?>
          </td>
          <td>
            <?php if ($r['status'] === 'Aktif'): ?>
              <form method="post" action="batal.php" data-confirm="Batalkan reservasi #<?= $it['id'] ?> atas nama <?= e($r['nama_tamu']) ?>?">
                <input type="hidden" name="id" value="<?= $it['id'] ?>">
                <button class="btn danger sm" type="submit">Batalkan</button>
              </form>
            <?php else: ?>
              -
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>

      <?php if (!$items): ?>
        <tr>
          <td colspan="9">Belum ada reservasi.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php page_footer(); ?>
