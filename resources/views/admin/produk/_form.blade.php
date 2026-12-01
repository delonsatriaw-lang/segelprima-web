{{-- Form produk (dipakai halaman Kelola Produk untuk tambah, dan halaman Ubah Produk). Variabel: $edit (Produk|null), $pilihan --}}
@php
    $v = fn ($kolom, $default = '') => old($kolom, $edit ? $edit->$kolom : $default);
    // [kolom produk, label, halaman master untuk menambah pilihan]. Produk = bahan + ukuran + warna;
    // metode penyegelan & opsi cetak dipilih klien saat memesan (daftarnya dikelola di menu masing-masing).
    $isian = [
        ['bahan', 'Bahan', 'admin.bahan.index'],
        ['ukuran_mm', 'Ukuran (diameter)', 'admin.ukuran.index'],
        ['warna', 'Warna', 'admin.warna.index'],
    ];
@endphp
