@php
    $adm = request()->routeIs('admin.*');
    $ikon = [
        'pesanan_baru' => '<path d="M3 8l9-5 9 5v8l-9 5-9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'pembayaran_lunas' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/>',
        'penawaran_harga' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'bukti_transfer' => '<path d="M4 16l4-4 3 3 5-6 4 5"/><rect x="3" y="4" width="18" height="16" rx="2"/>',
        'pembayaran_gagal' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/>',
        'pesanan_dikirim' => '<path d="M2 6h11v10H2zM13 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
        'pesanan_sampai' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/>',
        'komplain_dibalas' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'komplain_baru' => '<path d="M4 5h16v11H9l-5 4z"/><path d="M12 8.5v3M12 13.5v.5"/>',
        'pesanan_selesai' => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/>',
        'pembatalan_pesanan' => '<circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>',
        'refund_selesai' => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/>',
        'klien_baru' => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1"/><path d="M19 8v6M16 11h6"/>',
        'akun_diubah' => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 6-6h2"/><path d="M14.5 20.5l1-3.5 5-5 2.5 2.5-5 5z"/>',
        'akun_dihapus' => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1"/><path d="M17 8l5 5M22 8l-5 5"/>',
    ][$n->jenis] ?? '<path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7"/><path d="M10 20a2 2 0 0 0 4 0"/>';
@endphp
<div class="notif-baris">
<form method="POST" action="{{ route($adm ? 'admin.notifikasi.baca' : 'notifikasi.baca', $n->id_notifikasi) }}">
    @csrf
    <button type="submit" class="notif-item {{ $n->sudah_dibaca ? '' : 'baru' }}">
        <span class="notif-ikon {{ in_array($n->jenis, ['pembayaran_gagal', 'pembatalan_pesanan', 'akun_dihapus'], true) ? 'kuning' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $ikon !!}</svg>
        </span>
        <span class="notif-isi">
            <strong>{{ $n->judul }}</strong>
            <span class="pesan">{{ $n->pesan }}</span>
            <span class="waktu">{{ $n->dibuat_pada->diffForHumans() }}</span>
        </span>
        @unless ($n->sudah_dibaca)
            <span class="notif-titik" aria-label="Belum dibaca"></span>
        @endunless
    </button>
</form>
<form method="POST" action="{{ route($adm ? 'admin.notifikasi.hapus' : 'notifikasi.hapus', $n->id_notifikasi) }}" class="notif-hapus-form" data-konfirmasi-judul="Hapus notifikasi?" data-konfirmasi="Notifikasi ini akan dihapus." data-konfirmasi-tombol="Ya, hapus" data-konfirmasi-bahaya>
    @csrf
    @method('DELETE')
    <button type="submit" class="notif-hapus" aria-label="Hapus notifikasi" title="Hapus notifikasi">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
    </button>
</form>
</div>
