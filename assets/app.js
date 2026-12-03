const $ = id => document.getElementById(id);

// Sampul
$('isi').inert = true;
$('buka').addEventListener('click', () => {
  document.documentElement.classList.remove('tertutup');
  $('isi').inert = false;
  $('sampul').inert = true;
  scrollTo(0, 0);
  putar();
});

// Musik: browser baru mengizinkan suara setelah tamu mengetuk "Buka undangan"
const musik = $('musik');
let mauMusik = false;
async function putar() {
  if (!musik) return;
  mauMusik = true;
  musik.volume = .5;
  try { await musik.play(); } catch { mauMusik = false; }
}
if (musik) {
  for (const j of ['play', 'pause']) musik.addEventListener(j, () => $('tombol-musik').setAttribute('aria-pressed', !musik.paused));
  $('tombol-musik').addEventListener('click', () => { if (musik.paused) putar(); else { mauMusik = false; musik.pause(); } });
  document.addEventListener('visibilitychange', () => { if (document.hidden) musik.pause(); else if (mauMusik) putar(); });
}

// Hitung mundur
const hitung = $('hitung');
const target = Date.parse(hitung.dataset.waktu), akhir = Date.parse(hitung.dataset.akhir);
function detak() {
  const sisa = Math.floor((target - Date.now()) / 1000);
  if (sisa <= 0) {
    hitung.className = 'hitung selesai';
    hitung.textContent = Date.now() < akhir ? 'Hari bahagia kami telah tiba.' : 'Acara telah selesai. Terima kasih atas doa Anda.';
    return clearInterval(jam);
  }
  const nilai = { hari: Math.floor(sisa / 86400), jam: Math.floor(sisa / 3600) % 24, menit: Math.floor(sisa / 60) % 60, detik: sisa % 60 };
  for (const b of hitung.querySelectorAll('b')) b.textContent = nilai[b.dataset.s];
}
const jam = setInterval(detak, 1000);
detak();

// Salin alamat
$('salin').addEventListener('click', async ev => {
  const t = ev.currentTarget;
  try { await navigator.clipboard.writeText(t.dataset.teks); t.textContent = 'Alamat disalin'; }
  catch { prompt('Salin alamat ini:', t.dataset.teks); }
});

// Ucapan
async function minta(url, opsi) {
  let r, d;
  try { r = await fetch(url, opsi); d = await r.json(); }
  catch { throw new Error('Koneksi bermasalah. Coba lagi.'); }
  if (!r.ok) throw new Error(d.galat);
  return d;
}
function kabar(teks, galat = false) { $('info').textContent = teks; $('info').classList.toggle('galat', galat); }

$('form').addEventListener('submit', async ev => {
  ev.preventDefault();
  const f = ev.currentTarget, tombol = f.querySelector('[type=submit]');
  tombol.disabled = true; kabar('Mengirim…');
  try {
    const d = await minta('api.php', { method: 'POST', body: new FormData(f) });
    $('daftar').insertAdjacentHTML('afterbegin', d.html);
    $('n-total').textContent = d.jumlah.total; $('n-hadir').textContent = d.jumlah.hadir;
    $('kosong').hidden = true;
    f.reset(); kabar('Ucapan terkirim. Terima kasih!');
  } catch (x) { kabar(x.message, true); }
  tombol.disabled = false;
});

$('lagi').addEventListener('click', async ev => {
  const t = ev.currentTarget; t.disabled = true;
  try {
    const d = await minta('api.php?sebelum=' + t.dataset.sebelum);
    $('daftar').insertAdjacentHTML('beforeend', d.html);
    t.dataset.sebelum = d.terakhir; t.hidden = !d.lagi;
  } catch (x) { t.textContent = x.message; }
  t.disabled = false;
});

// Tandai bagian yang sedang dilihat
const menu = [...document.querySelectorAll('.nav a')];
const pantau = new IntersectionObserver(isi => {
  for (const x of isi) if (x.isIntersecting) {
    for (const a of menu) {
      if (a.hash === '#' + x.target.id) a.setAttribute('aria-current', 'true');
      else a.removeAttribute('aria-current');
    }
  }
}, { rootMargin: '-45% 0px -45%' });
for (const a of menu) pantau.observe(document.querySelector(a.hash));
