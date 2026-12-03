<?php
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function kirim(array $d, int $kode = 200): never { http_response_code($kode); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function teks(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function param_tamu(mixed $to): array { return is_string($to) && $to !== '' ? ['to' => mb_substr($to, 0, 60)] : []; }

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        kirim(ambil_ucapan($_GET['hal'] ?? 1, param_tamu($_GET['to'] ?? '')));
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') kirim(['galat' => 'Metode tidak didukung.'], 405);
    if (!hash_equals($_SESSION['csrf'], teks('csrf'))) kirim(['galat' => 'Halaman sudah kedaluwarsa. Muat ulang lalu coba lagi.'], 403);
    if (teks('situs') !== '') kirim(['galat' => 'Ucapan tidak dapat dikirim.'], 422); // jebakan bot

    $nama = preg_replace('/\s+/u', ' ', teks('nama')) ?? '';
    $pesan = preg_replace("/\n{3,}/", "\n\n", str_replace("\r\n", "\n", teks('pesan')));
    $hadir = teks('kehadiran');
    if (!mb_check_encoding($nama . $pesan, 'UTF-8')) kirim(['galat' => 'Teks tidak terbaca.'], 422);
    if ($nama === '' || mb_strlen($nama) > 60) kirim(['galat' => 'Isi nama, paling banyak 60 huruf.'], 422);
    if (!in_array($hadir, ['hadir', 'tidak', 'ragu'], true)) kirim(['galat' => 'Pilih konfirmasi kehadiran.'], 422);
    if ($pesan === '' || mb_strlen($pesan) > 500) kirim(['galat' => 'Isi ucapan, paling banyak 500 huruf.'], 422);
    if (time() - ($_SESSION['kirim'] ?? 0) < 20) kirim(['galat' => 'Tunggu sebentar sebelum mengirim ucapan lagi.'], 429);

    $q = db()->prepare('INSERT INTO ucapan (nama, kehadiran, pesan, dibuat) VALUES (?,?,?,?)');
    $u = ['nama' => $nama, 'kehadiran' => $hadir, 'pesan' => $pesan, 'dibuat' => time()];
    $q->execute(array_values($u));
    $_SESSION['kirim'] = time();
    kirim(ambil_ucapan(1, param_tamu($_GET['to'] ?? '')) + ['jumlah' => jumlah()], 201);
} catch (PDOException $x) {
    error_log((string) $x);
    kirim(['galat' => 'Ucapan gagal diproses. Coba lagi nanti.'], 500);
}
