<?php
require dirname(__DIR__) . '/lib.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

const PIN_AWAL = '123456';
const MAKS_COBA = 5;        // percobaan PIN salah per alamat IP
const LAMA_KUNCI = 900;     // 15 menit
const LAMA_DIAM = 1800;     // keluar otomatis setelah 30 menit diam

function isian(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function pesan(string $t, bool $galat = false): never { $_SESSION['admin_pesan'] = [$t, $galat]; $h = (int) isian('hal'); header('Location: ' . ($h > 1 ? 'index.php?hal=' . $h : './'), true, 303); exit; }

function hash_pin(): string
{
    $h = db()->query("SELECT nilai FROM pengaturan WHERE kunci = 'pin'")->fetchColumn();
    if ($h) return $h;
    db()->prepare("INSERT OR IGNORE INTO pengaturan VALUES ('pin', ?)")->execute([password_hash(PIN_AWAL, PASSWORD_DEFAULT)]);
    return db()->query("SELECT nilai FROM pengaturan WHERE kunci = 'pin'")->fetchColumn();
}

function cek_pin(string $pin): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    db()->prepare('DELETE FROM percobaan WHERE waktu < ?')->execute([time() - LAMA_KUNCI]);
    $q = db()->prepare('SELECT COUNT(*) FROM percobaan WHERE ip = ?');
    $q->execute([$ip]);
    if ($q->fetchColumn() >= MAKS_COBA) pesan('Terlalu banyak PIN salah. Coba lagi 15 menit lagi.', true);
    // Dicatat sebelum diperiksa, supaya permintaan serentak tetap terhitung.
    db()->prepare('INSERT INTO percobaan VALUES (?, ?)')->execute([$ip, time()]);
    if (!password_verify($pin, hash_pin())) return false;
    db()->prepare('DELETE FROM percobaan WHERE ip = ?')->execute([$ip]);
    return true;
}

try {
    db()->exec('CREATE TABLE IF NOT EXISTS pengaturan (kunci TEXT PRIMARY KEY, nilai TEXT NOT NULL)');
    db()->exec('CREATE TABLE IF NOT EXISTS percobaan (ip TEXT NOT NULL, waktu INTEGER NOT NULL)');

    $masuk = isset($_SESSION['admin']) && hash_equals(hash_pin(), $_SESSION['admin']) // PIN berubah = sesi lain keluar
        && time() - ($_SESSION['admin_aktif'] ?? 0) < LAMA_DIAM;
    if ($masuk) $_SESSION['admin_aktif'] = time();
    else unset($_SESSION['admin']);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], isian('csrf'))) pesan('Halaman kedaluwarsa. Silakan ulangi.', true);
        $aksi = isian('aksi');
        if ($aksi === 'masuk') {
            if (!cek_pin(isian('pin'))) pesan('PIN salah.', true);
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            $_SESSION['admin'] = hash_pin();
            $_SESSION['admin_aktif'] = time();
            header('Location: ./', true, 303);
            exit;
        }
        if (!$masuk) pesan('Silakan masuk dulu.', true);
        if ($aksi === 'hapus') {
            $q = db()->prepare('DELETE FROM ucapan WHERE id = ?');
            $q->execute([(int) isian('id')]);
            pesan($q->rowCount() ? 'Ucapan dihapus.' : 'Ucapan sudah tidak ada.');
        }
        if ($aksi === 'pin') {
            $baru = isian('baru');
            if (!preg_match('/^\d{6,12}$/D', $baru)) pesan('PIN baru harus 6 sampai 12 angka.', true);
            if ($baru !== isian('ulang')) pesan('PIN baru dan ulangannya tidak sama.', true);
            if ($baru === PIN_AWAL) pesan('Jangan pakai PIN standar.', true);
            if (!cek_pin(isian('lama'))) pesan('PIN lama salah.', true);
            $h = password_hash($baru, PASSWORD_DEFAULT);
            db()->prepare("UPDATE pengaturan SET nilai = ? WHERE kunci = 'pin'")->execute([$h]);
            session_regenerate_id(true);
            $_SESSION['admin'] = $h;
            pesan('PIN berhasil diganti.');
        }
        if ($aksi === 'keluar') {
            unset($_SESSION['admin'], $_SESSION['admin_aktif']);
            session_regenerate_id(true);
            pesan('Anda sudah keluar.');
        }
        pesan('Perintah tidak dikenal.', true);
    }

    $baris = [];
    $n = ['total' => 0, 'hadir' => 0];
    $standar = false;
    if ($masuk) {
        ['baris' => $baris, 'hal' => $hal, 'akhir' => $akhir] = halaman($_GET['hal'] ?? 1, 20);
        $n = jumlah();
        $standar = password_verify(PIN_AWAL, hash_pin());
    }
} catch (PDOException $x) {
    error_log((string) $x);
    http_response_code(500);
    exit('Database tidak bisa dibuka. Periksa izin folder data.');
}
[$info, $galat] = $_SESSION['admin_pesan'] ?? ['', false];
unset($_SESSION['admin_pesan']);
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin undangan</title>
<link rel="stylesheet" href="../assets/admin.css?v=<?= filemtime(dirname(__DIR__) . '/assets/admin.css') ?>">
</head>
<body>
<main>
<h1>Admin undangan</h1>
<?php if ($info): ?><p class="info<?= $galat ? ' galat' : '' ?>" role="status"><?= e($info) ?></p><?php endif ?>
<?php if (!$masuk): ?>
  <form method="post">
    <?= $csrf ?><input type="hidden" name="aksi" value="masuk">
    <label for="pin">PIN</label>
    <input id="pin" name="pin" type="password" inputmode="numeric" autocomplete="current-password" maxlength="12" required autofocus>
    <button>Masuk</button>
  </form>
<?php else: ?>
  <?php if ($standar): ?><p class="info galat">PIN masih standar (123456). Ganti di bawah supaya orang lain tidak bisa masuk.</p><?php endif ?>
  <details <?= $standar ? 'open' : '' ?>>
    <summary>Ganti PIN</summary>
    <form method="post">
      <?= $csrf ?><input type="hidden" name="aksi" value="pin">
      <label for="lama">PIN lama</label>
      <input id="lama" name="lama" type="password" inputmode="numeric" autocomplete="current-password" maxlength="12" required>
      <label for="baru">PIN baru (6 sampai 12 angka)</label>
      <input id="baru" name="baru" type="password" inputmode="numeric" autocomplete="new-password" pattern="[0-9]{6,12}" maxlength="12" required>
      <label for="ulang">Ulangi PIN baru</label>
      <input id="ulang" name="ulang" type="password" inputmode="numeric" autocomplete="new-password" pattern="[0-9]{6,12}" maxlength="12" required>
      <button>Simpan PIN</button>
    </form>
  </details>
  <h2><?= $n['total'] ?> ucapan, <?= $n['hadir'] ?> akan hadir</h2>
  <?php if (!$baris): ?><p>Belum ada ucapan.</p><?php endif ?>
  <?php foreach ($baris as $u): ?>
  <article>
    <ul><?= kartu($u) ?></ul>
    <details>
      <summary>Hapus</summary>
      <form method="post">
        <?= $csrf ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="hal" value="<?= $hal ?>"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
        <p>Ucapan dari <?= e($u['nama']) ?> akan dihapus permanen.</p>
        <button class="bahaya">Ya, hapus</button>
      </form>
    </details>
  </article>
  <?php endforeach ?>
  <nav class="halaman" aria-label="Halaman ucapan"><?= navigasi($hal, $akhir) ?></nav>
  <form method="post" class="keluar"><?= $csrf ?><input type="hidden" name="aksi" value="keluar"><button class="polos">Keluar</button></form>
<?php endif ?>
</main>
</body>
</html>
