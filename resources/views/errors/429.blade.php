@include('errors.layout', [
    'code' => '429',
    'label' => 'Terlalu Banyak Permintaan',
    'title' => 'Mohon tunggu sebentar sebelum mencoba lagi',
    'description' => 'Sistem mendeteksi terlalu banyak permintaan dalam waktu singkat dari perangkat Anda sehingga akses dibatasi sementara.',
    'hint' => 'Tunggu sekitar 1 menit lalu muat ulang halaman. Jika butuh bantuan cepat terkait reservasi, silakan hubungi pengelola melalui halaman Kontak.',
    'showReload' => true,
])
