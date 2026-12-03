<?php
$cfg = require __DIR__ . '/config.php';
date_default_timezone_set($cfg['zona']);
const PER_HALAMAN = 10;

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off']);
ini_set('session.use_strict_mode', '1');
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function db(): PDO
{
    static $db;
    if ($db) return $db;
    $dir = __DIR__ . '/data';
    if (!is_dir($dir) && !@mkdir($dir, 0755) && !is_dir($dir)) throw new PDOException('Folder data tidak ada dan tidak bisa dibuat.');
    // Awalan ".ht" membuat Apache menolak file ini diunduh dari browser.
    $db = new PDO('sqlite:' . $dir . '/.ht.ucapan.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA busy_timeout = 5000');
    $db->exec("CREATE TABLE IF NOT EXISTS ucapan (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nama TEXT NOT NULL,
        kehadiran TEXT NOT NULL CHECK (kehadiran IN ('hadir','tidak','ragu')),
        pesan TEXT NOT NULL,
        dibuat INTEGER NOT NULL
    )");
    return $db;
}

function halaman(mixed $hal, int $per = PER_HALAMAN): array
{
    $akhir = max(1, (int) ceil((int) db()->query('SELECT COUNT(*) FROM ucapan')->fetchColumn() / $per));
    $hal = min($akhir, max(1, is_string($hal) || is_int($hal) ? (int) $hal : 1));
    $q = db()->prepare('SELECT * FROM ucapan ORDER BY id DESC LIMIT ? OFFSET ?');
    $q->bindValue(1, $per, PDO::PARAM_INT);
    $q->bindValue(2, ($hal - 1) * $per, PDO::PARAM_INT);
    $q->execute();
    return ['baris' => $q->fetchAll(), 'hal' => $hal, 'akhir' => $akhir];
}

// Nomor halaman: pertama, terakhir, dan tetangga halaman sekarang.
function navigasi(int $hal, int $akhir, array $param = [], string $jangkar = ''): string
{
    if ($akhir < 2) return '';
    $url = fn(int $h) => e('?' . http_build_query($param + ['hal' => $h]) . $jangkar);
    $tautan = fn(int $h, string $isi, string $label) => '<a href="' . $url($h) . '" data-hal="' . $h . '" aria-label="' . $label . '"'
        . ($h === $hal && $isi === (string) $h ? ' aria-current="page"' : '') . '>' . $isi . '</a>';
    $html = $hal > 1 ? $tautan($hal - 1, '‹', 'Halaman sebelumnya') : '';
    $lalu = 0;
    foreach (array_unique([1, ...range(max(1, $hal - 1), min($akhir, $hal + 1)), $akhir]) as $h) {
        if ($h - $lalu > 1) $html .= '<span>…</span>';
        $html .= $tautan($h, (string) $h, 'Halaman ' . $h);
        $lalu = $h;
    }
    return $html . ($hal < $akhir ? $tautan($hal + 1, '›', 'Halaman berikutnya') : '');
}

function ambil_ucapan(mixed $hal = 1, array $param = []): array
{
    $h = halaman($hal);
    return ['html' => implode('', array_map('kartu', $h['baris'])), 'nav' => navigasi($h['hal'], $h['akhir'], $param, '#daftar-ucapan')];
}

function jumlah(): array
{
    $r = ['total' => 0, 'hadir' => 0];
    foreach (db()->query('SELECT kehadiran, COUNT(*) n FROM ucapan GROUP BY kehadiran') as $b) {
        $r['total'] += (int) $b['n'];
        if ($b['kehadiran'] === 'hadir') $r['hadir'] = (int) $b['n'];
    }
    return $r;
}

function tanggal_id(int $t): string
{
    $bulan = [1 => 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function kartu(array $u): string
{
    $label = ['hadir' => 'Akan hadir', 'tidak' => 'Tidak bisa hadir', 'ragu' => 'Belum pasti'][$u['kehadiran']];
    return '<li class="kartu"><div class="kartu-atas"><strong>' . e($u['nama']) . '</strong><span class="status ' . $u['kehadiran'] . '">' . $label
        . '</span></div><p>' . nl2br(e($u['pesan'])) . '</p><time>' . tanggal_id((int) $u['dibuat']) . ', ' . date('H.i', (int) $u['dibuat']) . '</time></li>';
}
