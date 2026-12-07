<?php
require __DIR__ . '/lib.php';
header('Cache-Control: no-store');
$waktu = strtotime($cfg['tanggal'] . ' ' . ($cfg['jam'] ?: '00:00'));
$hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'][(int) date('w', $waktu)];
$tgl = tanggal_id($waktu);
// Alamat dasar situs, supaya file tetap ketemu di alamat seperti /Bapak-Adi-Wijaya
$root = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
$u = fn(string $p) => $root . $p;
// Nama tamu: ?to=Nama, atau dari alamat /Nama-Tamu (tanda hubung = spasi)
$tamu = is_string($_GET['to'] ?? null) ? $_GET['to'] : '';
if ($tamu === '') {
    $jalur = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
    if (str_starts_with($jalur, $root)) $jalur = substr($jalur, strlen($root));
    if ($jalur !== 'index.php') $tamu = str_replace(['-', '_', '+'], ' ', trim($jalur, '/'));
}
$tamu = mb_check_encoding($tamu, 'UTF-8') ? mb_substr(trim(preg_replace('/\s+/u', ' ', $tamu)), 0, 60) : '';
$pasangan = $cfg['nama_1'] . ' & ' . $cfg['nama_2'];
$lengkap = $cfg['lengkap_1'] . ' & ' . $cfg['lengkap_2'];
$foto = $cfg['foto_sampul'];
if ($foto === '') {
    $ada = preg_grep('/^[^.].*\.(jpe?g|png|webp)$/i', @scandir(__DIR__ . '/assets/images') ?: []);
    $foto = $ada ? 'assets/images/' . reset($ada) : '';
}
if ($foto !== '' && !is_file(__DIR__ . '/' . $foto)) $foto = '';
$foto_url = $foto === '' ? '' : implode('/', array_map('rawurlencode', explode('/', $foto))) . '?v=' . filemtime(__DIR__ . '/' . $foto);
// Foto galeri: NN.jpg (besar) dan NN-kecil.jpg (pratinjau, boleh tidak ada).
$galeri = [];
foreach (glob(__DIR__ . '/assets/galeri-web/*.jpg') ?: [] as $f) {
    if (str_ends_with($f, '-kecil.jpg')) continue;
    $besar = 'assets/galeri-web/' . basename($f);
    $kecil = substr($besar, 0, -4) . '-kecil.jpg';
    $versi = fn(string $g) => implode('/', array_map('rawurlencode', explode('/', $g))) . '?v=' . filemtime(__DIR__ . '/' . $g);
    $galeri[] = ['besar' => $versi($besar), 'kecil' => $versi(is_file(__DIR__ . '/' . $kecil) ? $kecil : $besar)];
}
$alamat = implode(', ', $cfg['alamat']);
$peta = $cfg['link_peta'] ?: 'https://www.google.com/maps/search/?' . http_build_query(['api' => 1, 'query' => $alamat . ', Pontianak']);
$kal = 'https://calendar.google.com/calendar/render?' . http_build_query([
    'action' => 'TEMPLATE', 'text' => 'Pernikahan ' . $lengkap, 'location' => $alamat, 'ctz' => $cfg['zona'],
    'dates' => $cfg['jam'] ? date('Ymd\THis', $waktu) . '/' . date('Ymd\THis', strtotime($cfg['tanggal'] . ' ' . $cfg['jam_selesai']))
                           : date('Ymd', $waktu) . '/' . date('Ymd', strtotime('+1 day', $waktu)),
]);
try {
    $daftar = ambil_ucapan($_GET['hal'] ?? 1, $tamu !== '' ? ['to' => $tamu] : []);
    $n = jumlah();
} catch (PDOException $x) { // undangan tetap tampil walau database bermasalah
    error_log((string) $x);
    $daftar = ['html' => '', 'nav' => ''];
    $n = ['total' => 0, 'hadir' => 0];
}
$v = fn(string $f) => $root . $f . '?v=' . filemtime(__DIR__ . '/' . $f);
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Undangan Pernikahan <?= e($lengkap) ?></title>
<meta name="description" content="<?= e("$hari, $tgl. $alamat") ?>">
<meta property="og:title" content="Undangan Pernikahan <?= e($lengkap) ?>">
<meta property="og:description" content="<?= e("$hari, $tgl") ?>">
<meta name="theme-color" content="#4a0d1b">
<script>document.documentElement.classList.add('js', 'tertutup')</script>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Marcellus&family=Italianno&family=Mulish:wght@400;600;700&display=swap">
<link rel="stylesheet" href="<?= $v('assets/style.css') ?>">
</head>
<body>
<div class="sampul<?= $foto_url ? ' berfoto' : '' ?>" id="sampul" role="dialog" aria-modal="true" aria-label="Sampul undangan">
  <?php if ($foto_url): ?><img class="foto" src="<?= e($u($foto_url)) ?>" alt="Foto <?= e($lengkap) ?>"><?php endif ?>
  <div class="songket atas" aria-hidden="true"></div>
  <div class="sampul-isi">
    <p>Undangan Pernikahan</p>
    <p class="nama-besar"><?= e($cfg['nama_1']) ?> <i>&amp;</i> <?= e($cfg['nama_2']) ?></p>
    <p class="kepada">Kepada Yth. <br>Bapak/Ibu/Saudara/i<strong><?= e($tamu ?: 'Tamu Undangan') ?></strong></p>
    <button class="tombol emas" id="buka" type="button">Buka undangan</button>
  </div>
  <div class="songket" aria-hidden="true"></div>
</div>

<main id="isi">
  <header class="pembuka" id="awal">
    <div class="songket atas" aria-hidden="true"></div>
    <div class="pembuka-isi">
      <p>Kami akan menikah</p>
      <h1><span><?= e($cfg['nama_1']) ?></span><i>&amp;</i><span><?= e($cfg['nama_2']) ?></span></h1>
      <p class="tanggal"><?= e("$hari, $tgl") ?></p>
    </div>
    <div class="songket" aria-hidden="true"></div>
  </header>

  <section class="terang">
    <div class="wadah tengah">
      <p class="salam">Dengan penuh sukacita, kami mengundang Bapak/Ibu/Saudara/i untuk hadir dan memberikan doa restu di hari pernikahan kami.</p>
      <div class="mempelai">
        <p class="lengkap"><?= e($cfg['lengkap_1']) ?></p>
        <p class="ortu"><?= e($cfg['anak_1']) ?><br><strong><?= e($cfg['ortu_1']) ?></strong></p>
        <p class="dan" aria-hidden="true">&amp;</p>
        <p class="lengkap"><?= e($cfg['lengkap_2']) ?></p>
        <p class="ortu"><?= e($cfg['anak_2']) ?><br><strong><?= e($cfg['ortu_2']) ?></strong></p>
      </div>
      <div class="hitung" id="hitung" data-waktu="<?= date('c', $waktu) ?>" data-akhir="<?= date('c', strtotime('+1 day', strtotime($cfg['tanggal']))) ?>">
        <div><b data-s="hari">–</b>hari</div><div><b data-s="jam">–</b>jam</div><div><b data-s="menit">–</b>menit</div><div><b data-s="detik">–</b>detik</div>
      </div>
    </div>
  </section>

  <section class="acara">
    <div class="wadah dua">
      <div id="waktu">
        <h2>Waktu</h2>
        <p class="angka"><?= date('j', $waktu) ?></p>
        <p class="besar"><?= e("$hari, $tgl") ?></p>
        <dl class="susunan">
          <?php foreach ($cfg['susunan'] as $acara => $ket): ?><div><dt><?= e($acara) ?></dt><dd><?= e($ket) ?></dd></div>
          <?php endforeach ?>
        </dl>
        <a class="tombol garis" href="<?= e($kal) ?>" target="_blank" rel="noopener">Simpan ke kalender</a>
      </div>
      <div id="tempat">
        <h2>Tempat</h2>
        <address><?= implode('<br>', array_map('e', $cfg['alamat'])) ?></address>
        <a class="tombol garis" href="<?= e($peta) ?>" target="_blank" rel="noopener">Buka di Google Maps</a>
        <button class="tombol teks salin" type="button" data-selesai="Alamat disalin" data-teks="<?= e($alamat) ?>">Salin alamat</button>
      </div>
    </div>
  </section>

  <?php if ($galeri): ?>
  <section class="terang galeri" id="galeri">
    <div class="wadah">
      <h2>Galeri</h2>
      <div class="kisi">
        <?php foreach ($galeri as $i => $g): ?><a href="<?= e($u($g['besar'])) ?>" data-no="<?= $i ?>"><img src="<?= e($u($g['kecil'])) ?>" alt="Foto <?= $i + 1 ?>" loading="lazy"></a>
        <?php endforeach ?>
      </div>
    </div>
  </section>
  <dialog class="besar-foto" id="besar" aria-label="Foto galeri">
    <div class="geser" id="geser" tabindex="0">
      <?php foreach ($galeri as $i => $g): ?><img data-src="<?= e($u($g['besar'])) ?>" alt="Foto <?= $i + 1 ?>"><?php endforeach ?>
    </div>
    <p id="nomor" aria-live="polite"></p>
    <button type="button" id="sebelum" aria-label="Foto sebelumnya">‹</button>
    <button type="button" id="sesudah" aria-label="Foto berikutnya">›</button>
    <button type="button" id="tutup" aria-label="Tutup">✕</button>
  </dialog>
  <?php endif ?>

  <section class="terang" id="ucapan">
    <div class="wadah ucapan">
      <div>
        <h2>Ucapan &amp; doa</h2>
        <p>Tuliskan ucapan untuk <?= e($cfg['nama_1']) ?> dan <?= e($cfg['nama_2']) ?>, sekaligus kabari kami apakah Anda bisa hadir.</p>
        <form id="form" action="<?= e($u('api.php')) ?>" method="post">
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <div class="jebakan" aria-hidden="true"><input name="situs" tabindex="-1" autocomplete="off"></div>
          <label for="nama">Nama</label>
          <input id="nama" name="nama" maxlength="60" required autocomplete="name" value="<?= e($tamu) ?>">
          <fieldset>
            <legend>Kehadiran</legend>
            <div class="pilihan">
              <label><input type="radio" name="kehadiran" value="hadir" required><span>Hadir</span></label>
              <label><input type="radio" name="kehadiran" value="tidak"><span>Tidak hadir</span></label>
              <label><input type="radio" name="kehadiran" value="ragu"><span>Belum pasti</span></label>
            </div>
          </fieldset>
          <label for="pesan">Ucapan</label>
          <textarea id="pesan" name="pesan" rows="4" maxlength="500" required></textarea>
          <button class="tombol maron" type="submit">Kirim ucapan</button>
          <p class="info" id="info" role="status"></p>
        </form>
      </div>
      <div id="daftar-ucapan">
        <p class="jumlah"><b id="n-total"><?= $n['total'] ?></b> ucapan, <b id="n-hadir"><?= $n['hadir'] ?></b> akan hadir</p>
        <p id="kosong" <?= $n['total'] ? 'hidden' : '' ?>>Belum ada ucapan. Jadilah yang pertama.</p>
        <ul id="daftar"><?= $daftar['html'] ?></ul>
        <nav class="halaman" id="halaman" aria-label="Halaman ucapan" data-to="<?= e($tamu) ?>" data-api="<?= e($u('api.php')) ?>"><?= $daftar['nav'] ?></nav>
        <p class="info galat" id="galat-hal" role="status"></p>
      </div>
    </div>
  </section>

  <?php if ($cfg['rekening']): ?>
  <section class="terang rekening" id="rekening">
    <div class="wadah">
      <h2>Kirim hadiah</h2>
      <p>Doa restu Anda sudah sangat berarti. Jika ingin mengirim hadiah, Anda bisa lewat rekening berikut.</p>
      <div class="dua-bank">
      <?php foreach ($cfg['rekening'] as $r): ?>
      <div class="kartu-bank">
        <img src="<?= e($u($r['logo'])) ?>" alt="<?= e($r['bank']) ?>" loading="lazy">
        <p class="nomor"><?= e($r['nomor']) ?></p>
        <?php if ($r['atas_nama']): ?><p>a.n. <?= e($r['atas_nama']) ?></p><?php endif ?>
        <button class="tombol maron salin" type="button" data-teks="<?= e($r['nomor']) ?>" data-selesai="Nomor disalin" aria-label="Salin nomor rekening <?= e($r['bank']) ?>">Salin nomor</button>
      </div>
      <?php endforeach ?>
      </div>
    </div>
  </section>
  <?php endif ?>

  <footer>
    <div class="songket atas" aria-hidden="true"></div>
    <p>Kehadiran dan doa restu Anda sangat berarti bagi kami. Terima kasih.</p>
    <p class="nama-besar"><?= e($cfg['nama_1']) ?> <i>&amp;</i> <?= e($cfg['nama_2']) ?></p>
  </footer>
  <?php if ($cfg['musik']): ?>
  <audio id="musik" src="<?= e($u($cfg['musik'])) ?>" loop preload="none"></audio>
  <button class="musik" id="tombol-musik" type="button" aria-pressed="false" aria-label="Musik latar">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18V5l11-2v13"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="17.5" cy="16" r="2.5"/><path class="coret" d="M3 3l18 18"/></svg>
  </button>
  <?php endif ?>
  <nav class="nav" aria-label="Bagian undangan">
    <a href="#awal"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20S4 15 4 9a4 4 0 0 1 8-1 4 4 0 0 1 8 1c0 6-8 11-8 11z"/></svg>Awal</a>
    <a href="#waktu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v14H4zM4 10h16M8 3v5M16 3v5"/></svg>Waktu</a>
    <a href="#tempat"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6-7-12a7 7 0 0 1 14 0c0 6-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>Tempat</a>
    <?php if ($galeri): ?><a href="#galeri"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v14H4zM4 16l5-5 4 4 3-3 4 4"/><circle cx="15.5" cy="8.8" r="1.3"/></svg>Galeri</a><?php endif ?>
    <a href="#ucapan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H10l-5 4v-4H4z"/></svg>Ucapan</a>
  </nav>
</main>
<script src="<?= $v('assets/app.js') ?>"></script>
</body>
</html>
