<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/database.php';

// BASE_URL dihitung otomatis dari lokasi folder terhadap document root (mis. /hotel-reservation)
define('BASE_URL', rtrim(str_replace(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])), '', str_replace('\\', '/', realpath(__DIR__ . '/..'))), '/'));

function db(): mysqli
{
    global $conn;

    if (!($conn instanceof mysqli)) {
        throw new RuntimeException('Koneksi database ($conn) belum tersedia.');
    }

    return $conn;
}

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function rupiah($n): string
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}

function tgl(?string $d): string
{
    $val = trim((string) $d);
    if ($val === '' || $val === '0000-00-00' || $val === '0000-00-00 00:00:00') {
        return '-';
    }

    $ts = strtotime($val);
    if ($ts === false) {
        return '-';
    }

    return date('d M Y', $ts);
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

// Notifikasi sekali tampil (disimpan di session)
function flash(?string $type = null, ?string $msg = null)
{
    if ($type) {
        $_SESSION['flash'] = [$type, $msg];
        return null;
    }

    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}

function jumlah_malam(string $in, string $out): int
{
    return (int) (new DateTime($in))->diff(new DateTime($out))->days;
}

/* Status kamar TIDAK disimpan; selalu dihitung dari reservasi aktif.
   Kamar "Terisi" bila ada reservasi Aktif yang mencakup hari ini (check_in <= hari ini < check_out).
   Reservasi Dibatalkan otomatis tidak dihitung. */
function daftar_kamar(): array
{
    $sql = "SELECT k.*, EXISTS(
                SELECT 1 FROM reservasi r
                WHERE r.kamar_id = k.id
                  AND r.status = 'Aktif'
                  AND CURDATE() >= r.check_in
                  AND CURDATE() < r.check_out
            ) AS terisi
            FROM kamar k
            ORDER BY k.nomor_kamar";

    $result = db()->query($sql);
    if (!$result) {
        error_log('Query daftar_kamar gagal: ' . db()->error);
        return [];
    }

    return $result->fetch_all(MYSQLI_ASSOC);
}

/* Dua periode [in,out) bertabrakan jika: in_baru < out_lama DAN out_baru > in_lama.
   Check-out hari yang sama dengan check-in tamu lain TIDAK dianggap bentrok. */
function ada_bentrok(int $kamarId, string $in, string $out): bool
{
    $sql = "SELECT COUNT(*) AS total
            FROM reservasi
            WHERE kamar_id = ?
              AND status = 'Aktif'
              AND ? < check_out
              AND ? > check_in";

    $st = db()->prepare($sql);
    if (!$st) {
        error_log('Prepare ada_bentrok gagal: ' . db()->error);
        return true;
    }

    $st->bind_param('iss', $kamarId, $in, $out);
    $st->execute();
    $res = $st->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $st->close();

    return (int) ($row['total'] ?? 0) > 0;
}

function page_header(string $title, string $active): void
{
    $nav = [
        'dashboard' => ['/', 'Dashboard'],
        'kamar'     => ['/modules/kamar/', 'Daftar Kamar'],
        'pesan'     => ['/modules/reservasi/tambah.php', 'Pemesanan'],
        'reservasi' => ['/modules/reservasi/', 'Data Reservasi'],
    ];
    $f = flash();
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' | Hotel Lestari</title><link rel="stylesheet" href="' . BASE_URL . '/assets/css/style.css"></head><body>';
    echo '<header class="top"><div class="wrap bar"><a class="brand" href="' . BASE_URL . '/">Hotel <b>Lestari</b></a><nav>';
    foreach ($nav as $k => [$url, $label]) {
        echo '<a href="' . BASE_URL . $url . '"' . ($k === $active ? ' class="on"' : '') . '>' . $label . '</a>';
    }
    echo '</nav></div></header><main class="wrap">';
    if ($f) {
        echo '<div class="alert ' . e($f[0]) . '" role="alert">' . e($f[1]) . '</div>';
    }
}

function page_footer(): void
{
    echo '</main><footer class="wrap foot">Sistem Reservasi Hotel &middot; Tugas Testing dan Implementasi Sistem</footer>';
    echo '<script src="' . BASE_URL . '/assets/js/script.js"></script></body></html>';
}
