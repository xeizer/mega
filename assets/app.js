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

// Muat ulang di halaman ucapan tertentu: lewati sampul
if (location.hash === '#daftar-ucapan') {
  document.documentElement.classList.remove('tertutup');
  $('isi').inert = false;
  $('sampul').inert = true;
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

// Salin alamat dan nomor rekening
for (const t of document.querySelectorAll('.salin')) {
  const awal = t.textContent;
  t.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(t.dataset.teks);
      t.textContent = t.dataset.selesai;
      setTimeout(() => { t.textContent = awal; }, 2500);
    } catch { prompt('Salin teks ini:', t.dataset.teks); }
  });
}

// Ucapan
async function minta(url, opsi) {
  let r, d;
  try { r = await fetch(url, opsi); d = await r.json(); }
  catch { throw new Error('Koneksi bermasalah. Coba lagi.'); }
  if (!r.ok) throw new Error(d.galat);
  return d;
}
function api(hal) {
  const q = new URLSearchParams();
  if (hal) q.set('hal', hal);
  if ($('halaman').dataset.to) q.set('to', $('halaman').dataset.to);
  return $('halaman').dataset.api + '?' + q;
}
function tampil(d) { $('daftar').innerHTML = d.html; $('halaman').innerHTML = d.nav; $('galat-hal').textContent = ''; }
function kabar(teks, galat = false) { $('info').textContent = teks; $('info').classList.toggle('galat', galat); }

$('form').addEventListener('submit', async ev => {
  ev.preventDefault();
  const f = ev.currentTarget, tombol = f.querySelector('[type=submit]');
  tombol.disabled = true; kabar('Mengirim…');
  try {
    const d = await minta(api(), { method: 'POST', body: new FormData(f) });
    tampil(d);
    $('n-total').textContent = d.jumlah.total; $('n-hadir').textContent = d.jumlah.hadir;
    $('kosong').hidden = true;
    f.reset(); kabar('Ucapan terkirim. Terima kasih!');
  } catch (x) { kabar(x.message, true); }
  tombol.disabled = false;
});

$('halaman').addEventListener('click', async ev => {
  const a = ev.target.closest('a');
  if (!a || ev.ctrlKey || ev.metaKey || ev.shiftKey) return;
  ev.preventDefault();
  $('halaman').inert = true;
  try {
    tampil(await minta(api(a.dataset.hal)));
    $('daftar-ucapan').scrollIntoView();
  } catch (x) { $('galat-hal').textContent = x.message; }
  $('halaman').inert = false;
});

// Galeri: ketuk untuk memperbesar, geser untuk pindah foto
const besar = $('besar');
if (besar) {
  const geser = $('geser'), foto = [...geser.children];
  let no = 0;
  const muat = () => {
    for (const i of [no, no - 1, no + 1]) if (foto[i]?.dataset.src) { foto[i].src = foto[i].dataset.src; delete foto[i].dataset.src; }
    $('nomor').textContent = `${no + 1} dari ${foto.length}`;
    $('sebelum').hidden = no === 0;
    $('sesudah').hidden = no === foto.length - 1;
  };
  const ke = (i, halus) => {
    if (i < 0 || i >= foto.length) return;
    no = i; muat();
    geser.scrollTo({ left: i * geser.clientWidth, behavior: halus && !matchMedia('(prefers-reduced-motion: reduce)').matches ? 'smooth' : 'instant' });
  };
  document.querySelector('.kisi').addEventListener('click', ev => {
    const a = ev.target.closest('a');
    if (!a) return;
    ev.preventDefault();
    document.documentElement.style.overflow = 'hidden';
    besar.showModal();
    ke(+a.dataset.no);
  });
  let jeda;
  geser.addEventListener('scroll', () => {
    clearTimeout(jeda);
    jeda = setTimeout(() => { const i = Math.round(geser.scrollLeft / geser.clientWidth); if (i !== no && besar.open) { no = i; muat(); } }, 120);
  });
  $('sebelum').addEventListener('click', () => ke(no - 1, true));
  $('sesudah').addEventListener('click', () => ke(no + 1, true));
  $('tutup').addEventListener('click', () => besar.close());
  besar.addEventListener('keydown', ev => {
    if (ev.key === 'ArrowLeft' || ev.key === 'ArrowRight') { ev.preventDefault(); ke(no + (ev.key === 'ArrowRight' ? 1 : -1), true); }
  });
  besar.addEventListener('close', () => { document.documentElement.style.overflow = ''; });
}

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
