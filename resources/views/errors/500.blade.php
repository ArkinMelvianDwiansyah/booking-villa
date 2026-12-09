@include('errors.layout', [
    'code' => '500',
    'label' => 'Gangguan Server',
    'title' => 'Terjadi kendala teknis sementara di sistem kami',
    'description' => 'Permintaan Anda belum dapat diproses saat ini karena gangguan internal di server. Data reservasi yang sudah tersimpan tetap aman.',
    'hint' => 'Silakan coba muat ulang beberapa saat lagi, atau hubungi pengelola melalui halaman Kontak jika kendala berlanjut.',
    'showReload' => true,
])
