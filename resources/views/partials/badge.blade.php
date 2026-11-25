@php
    $kelasBadge = match ($status) {
        'Menunggu Penawaran', 'Menunggu Pembayaran', 'Menunggu Verifikasi Pembayaran', 'Menunggu', 'Diajukan', 'Diproses', 'Menunggu Pengembalian' => 'badge-kuning',
        'Ditolak', 'Dibatalkan', 'Pembayaran Ditolak' => 'badge-merah',
        'Nonaktif' => 'badge-abu',
        default => '',
    };
@endphp
<span class="badge {{ $kelasBadge }}">{{ $status }}</span>
