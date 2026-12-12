<?php
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/modules/reservasi/');
}

$id = (int)($_POST['id'] ?? 0);
$dikonfirmasi = (($_POST['konfirmasi'] ?? '') === 'ya');

if ($id <= 0) {
    flash('error', 'ID reservasi tidak valid. Pembatalan tidak dapat diproses.');
    redirect('/modules/reservasi/');
}

$pdo = db();

// Ambil data reservasi dan kamar terlebih dahulu
$cekSt = $pdo->prepare("
    SELECT
        r.id,
        r.kamar_id,
        r.nama_tamu,
        r.check_in,
        r.check_out,
        r.jumlah_malam,
        r.total_biaya,
        r.status,
        k.nomor_kamar,
        k.tipe
    FROM reservasi r
    JOIN kamar k ON k.id = r.kamar_id
    WHERE r.id = ?
    LIMIT 1
");
$cekSt->execute([$id]);
$res = $cekSt->fetch();

if (!$res) {
    flash('error', "Reservasi #$id tidak ditemukan dalam sistem.");
    redirect('/modules/reservasi/');
}

$labelKamar = 'Kamar ' . ($res['nomor_kamar'] ?? '-') . (!empty($res['tipe']) ? ' (' . $res['tipe'] . ')' : '');
$labelTamu  = (string)($res['nama_tamu'] ?? '-');
$periode    = tgl((string)$res['check_in']) . ' s.d. ' . tgl((string)$res['check_out']);

// Cegah pembatalan jika status reservasi bukan Aktif
if (($res['status'] ?? '') !== 'Aktif') {
    $statusSaatIni = (string)($res['status'] ?? 'Tidak Diketahui');
    flash(
        'error',
        "Reservasi #$id ($labelKamar - $labelTamu, periode $periode) tidak dapat dibatalkan karena status reservasi saat ini adalah \"$statusSaatIni\"."
    );
    redirect('/modules/reservasi/');
}

// Langkah 1: Tampilkan halaman konfirmasi sebelum pembatalan dijalankan
if (!$dikonfirmasi) {
    page_header('Konfirmasi Pembatalan Reservasi', 'reservasi');
    ?>
    <style>
      .confirm-card {
        max-width: 620px;
        margin: 1.5rem 0;
        padding: 1.5rem;
        border: 1px solid #fecaca;
        background: #fffafa;
        border-radius: 12px;
      }
      .confirm-card h1 {
        margin-top: 0;
        font-size: 1.35rem;
        color: #991b1b;
      }
      .detail-list {
        list-style: none;
        padding: 0;
        margin: 1rem 0 1.25rem;
        border-top: 1px solid #fee2e2;
        border-bottom: 1px solid #fee2e2;
      }
      .detail-list li {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.55rem 0;
        border-bottom: 1px dashed #fecaca;
        font-size: 0.95rem;
      }
      .detail-list li:last-child {
        border-bottom: none;
      }
      .confirm-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        align-items: center;
      }
    </style>

    <div class="confirm-card">
      <h1>Konfirmasi Pembatalan Reservasi #<?= $id ?></h1>
      <p class="muted">
        Periksa kembali rincian reservasi berikut. Data reservasi akan dipertahankan dengan status <strong>Dibatalkan</strong> dan ketersediaan kamar akan diperbarui.
      </p>

      <ul class="detail-list">
        <li><span>ID Reservasi</span><strong>#<?= $id ?></strong></li>
        <li><span>Nama Tamu</span><strong><?= e($labelTamu) ?></strong></li>
        <li><span>Kamar</span><strong><?= e($labelKamar) ?></strong></li>
        <li><span>Periode Menginap</span><strong><?= e($periode) ?> (<?= (int)$res['jumlah_malam'] ?> malam)</strong></li>
        <li><span>Total Biaya</span><strong><?= rupiah((float)$res['total_biaya']) ?></strong></li>
        <li><span>Status Saat Ini</span><span class="badge ok"><?= e((string)$res['status']) ?></span></li>
      </ul>

      <div class="confirm-actions">
        <form method="post" action="batal.php" style="margin:0;">
          <input type="hidden" name="id" value="<?= $id ?>">
          <input type="hidden" name="konfirmasi" value="ya">
          <button class="btn danger" type="submit">Ya, Batalkan Reservasi</button>
        </form>
        <a class="btn" href="<?= BASE_URL ?>/modules/reservasi/">Kembali ke Daftar Reservasi</a>
      </div>
    </div>
    <?php
    page_footer();
    exit;
}

// Langkah 2: Eksekusi pembatalan & sinkronisasi status ketersediaan kamar
try {
    $pdo->beginTransaction();

    $st = $pdo->prepare("
        UPDATE reservasi
        SET status = 'Dibatalkan', dibatalkan_pada = NOW()
        WHERE id = ? AND status = 'Aktif'
    ");
    $st->execute([$id]);

    if ($st->rowCount() !== 1) {
        $pdo->rollBack();
        flash(
            'error',
            "Reservasi #$id ($labelKamar) gagal dibatalkan karena statusnya sudah berubah atau telah dibatalkan sebelumnya."
        );
        $pdo->commit();
    } else {
        $kamarId = (int)$res['kamar_id'];

        // Cek apakah kamar masih memiliki reservasi Aktif yang mencakup hari ini
        $aktifHariIniSt = $pdo->prepare("
            SELECT COUNT(*)
            FROM reservasi
            WHERE kamar_id = ?
              AND status = 'Aktif'
              AND check_in <= CURDATE()
              AND check_out > CURDATE()
        ");
        $aktifHariIniSt->execute([$kamarId]);
        $masihTerisiHariIni = ((int)$aktifHariIniSt->fetchColumn()) > 0;

        // Sinkronisasi kolom status kamar jika ada di tabel kamar
        $colsStmt = $pdo->query("SHOW COLUMNS FROM kamar");
        $kolomKamar = array_column($colsStmt->fetchAll(), 'Field');

        $statusKamarPesan = $masihTerisiHariIni
            ? 'Kamar masih memiliki reservasi aktif lain pada hari ini (tetap Terisi untuk hari ini, namun kosong pada periode yang dibatalkan).'
            : 'Kamar kini berstatus Tersedia untuk hari ini.';

        if (in_array('status_ketersediaan', $kolomKamar, true)) {
            $updKamar = $pdo->prepare("UPDATE kamar SET status_ketersediaan = ? WHERE id = ?");
            $updKamar->execute([$masihTerisiHariIni ? 'Terisi' : 'Tersedia', $kamarId]);
        } elseif (in_array('tersedia', $kolomKamar, true)) {
            $updKamar = $pdo->prepare("UPDATE kamar SET tersedia = ? WHERE id = ?");
            $updKamar->execute([$masihTerisiHariIni ? 0 : 1, $kamarId]);
        }

        $pdo->commit();
        flash(
            'success',
            "Reservasi #$id ($labelKamar - $labelTamu, periode $periode) berhasil diubah menjadi Dibatalkan. $statusKamarPesan"
        );
    }
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', "Terjadi kesalahan sistem saat membatalkan reservasi #$id ($labelKamar). Silakan coba lagi.");
}

redirect('/modules/reservasi/');
