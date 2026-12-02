@php
    $kelasBadge = match ($status) {
        'Menunggu Harga', 'Menunggu Pembayaran', 'Menunggu Verifikasi Pembayaran', 'Menunggu', 'Diajukan', 'Diproses', 'Menunggu Pengembalian', 'Menunggu Dikirim' => 'badge-kuning',
        'Ditolak', 'Dibatalkan', 'Pembayaran Ditolak', 'Tidak tersedia' => 'badge-merah',
        'Nonaktif' => 'badge-abu',
        default => '',
    };
@endphp
<span class="badge {{ $kelasBadge }}">{{ $status }}</span>
