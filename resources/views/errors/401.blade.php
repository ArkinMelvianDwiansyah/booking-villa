@include('errors.layout', [
    'code' => '401',
    'label' => 'Autentikasi Diperlukan',
    'title' => 'Silakan masuk terlebih dahulu untuk melanjutkan',
    'description' => 'Halaman ini memerlukan akun pengelola yang terautentikasi sebelum dapat diakses.',
    'hint' => 'Masuk menggunakan email dan kata sandi dashboard admin Anda, atau kembali ke beranda publik.',
    'showLogin' => true,
])
