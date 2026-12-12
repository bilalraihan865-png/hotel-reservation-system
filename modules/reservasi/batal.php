<?php
require_once __DIR__ . '/../../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/modules/reservasi/');

$id = (int)($_POST['id'] ?? 0);
$pdo = db();
try {
    $pdo->beginTransaction();
    // Hanya reservasi berstatus Aktif yang bisa dibatalkan; data tidak dihapus, hanya status diubah.
    $st = $pdo->prepare("UPDATE reservasi SET status='Dibatalkan', dibatalkan_pada=NOW() WHERE id=? AND status='Aktif'");
    $st->execute([$id]);
    if ($st->rowCount() === 1) {
        $pdo->commit();
        flash('success', "Reservasi #$id berhasil dibatalkan. Ketersediaan kamar sudah diperbarui.");
    } else {
        $pdo->rollBack();
        flash('error', 'Reservasi tidak ditemukan atau sudah dibatalkan sebelumnya.');
    }
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', 'Terjadi kesalahan saat membatalkan reservasi.');
}
redirect('/modules/reservasi/');
