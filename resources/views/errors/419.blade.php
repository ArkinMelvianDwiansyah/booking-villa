@include('errors.layout', [
    'code' => '419',
    'label' => 'Sesi Halaman Berakhir',
    'title' => 'Sesi formulir Anda telah kedaluwarsa',
    'description' => 'Demi keamanan data reservasi, halaman yang dibiarkan terbuka terlalu lama memerlukan pembaruan token sebelum dikirim ulang.',
    'hint' => 'Klik tombol "Muat Ulang Halaman" di bawah, lalu ulangi pengiriman formulir Anda.',
    'showReload' => true,
])
