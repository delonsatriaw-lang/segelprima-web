@php
    $kelasBadge = match ($status) {
        'Menunggu Harga', 'Menunggu Pembayaran', 'Menunggu Verifikasi Pembayaran', 'Menunggu', 'Diajukan', 'Diproses', 'Menunggu Pengembalian' => 'badge-kuning',
        'Ditolak', 'Dibatalkan', 'Pembayaran Ditolak', 'Tidak tersedia' => 'badge-merah',
        'Nonaktif' => 'badge-abu',
        'Menunggu Kirim Ulang', 'Dikirim Ulang', 'Kirim Ulang Diterima', 'Dana Dikembalikan' => 'badge-ungu',
        default => '',
    };
@endphp
<span class="badge {{ $kelasBadge }}">{{ $status }}</span>
