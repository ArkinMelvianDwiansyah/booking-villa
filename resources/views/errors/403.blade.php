@include('errors.layout', [
    'code' => '403',
    'label' => 'Akses Dibatasi',
    'title' => 'Anda tidak memiliki izin membuka halaman ini',
    'description' => 'Halaman atau tindakan ini hanya tersedia untuk peran tertentu di sistem reservasi Villa Dieng Pilihan.',
    'hint' => 'Jika Anda admin atau owner yang seharusnya memiliki akses, pastikan Anda masuk dengan akun yang sesuai atau hubungi pemilik akun utama.',
])
