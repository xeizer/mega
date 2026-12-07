<?php
// Semua isi undangan diatur di sini. Bagian yang dikosongkan ('') tidak ditampilkan.
return [
    'nama_1'    => 'Mega',
    'nama_2'    => 'Bayu',
    'lengkap_1' => 'Mega Kumala Sari',
    'lengkap_2' => 'Bayu Mustakim',
    'anak_1'    => 'Putri ketiga dari',
    'ortu_1'    => 'Bapak Madsum & Ibu Rubiah',
    'anak_2'    => 'Putra keempat dari',
    'ortu_2'    => 'Bapak Hajiri (Alm.) & Ibu Hartati',
    // Kosongkan untuk memakai foto pertama (urut nama) di assets/images.
    'foto_sampul' => 'assets/images/latar-web.jpg',          // contoh: 'assets/images/foto.jpg'
    'tanggal'   => '2026-12-20',
    'jam'       => '09:00',       // mulai: dipakai hitung mundur dan kalender
    'jam_selesai' => '15:00',     // selesai: dipakai kalender
    'susunan'   => [              // nama acara => keterangan jam
        'Akad nikah' => 'Pukul 09.00 WIB',
        "Walimatul 'Urs" => 'Pukul 11.00–15.00 WIB',
    ],
    'zona'      => 'Asia/Pontianak',
    'alamat'    => ['Jl Khatulistiwa Gg Teluk Betung 1', 'Jalur 6, RT 002/RW 020', 'Siantan Hilir'],
    // Titik lokasi di Google Maps.
    'link_peta' => 'https://maps.app.goo.gl/nKp9T6D73RUA6hPQA',
    'rekening'  => [              // 'atas_nama' kosong = tidak ditampilkan
        ['bank' => 'Bank Kalbar (BPD)', 'logo' => 'assets/bank/kalbar.png', 'nomor' => '1025320294', 'atas_nama' => 'Mega Kumala Sari'],
        ['bank' => 'BCA', 'logo' => 'assets/bank/bca.png', 'nomor' => '8855634941', 'atas_nama' => 'Bayu Mustakim'],
    ],
    'musik'     => 'assets/musik.wav', // kosongkan bila tidak ingin musik
];
