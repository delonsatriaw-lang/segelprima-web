@php
    $adm = request()->routeIs('admin.*') || ($admin ?? false);
    $halaman = $halaman ?? false; // true = halaman Notifikasi (grup bisa dilipat), false = panel lonceng
@endphp
{{-- Notifikasi dikelompokkan per pesanan supaya tidak bercampur; tiap grup bisa dihapus sekaligus --}}
@foreach ($grup as $g)
    <details class="notif-grup {{ $g->kunci ? 'notif-grup-pesanan' : 'notif-grup-umum' }}" @if ($halaman ? true : $loop->index < 3) open @endif>
        <summary class="notif-grup-kepala">
            <span class="notif-grup-judul">
                <strong>{{ $g->judul }}</strong>
                <small>{{ $g->sub }} · {{ $g->items->count() }} notifikasi</small>
            </span>
            @if ($g->belum > 0)
                <span class="notif-grup-jumlah" aria-label="{{ $g->belum }} belum dibaca">{{ $g->belum }}</span>
            @endif
        </summary>
        <div class="notif-grup-aksi">
            @if ($g->tautan)
                <a href="{{ $adm ? route('admin.pesanan.index', ['kelola' => $g->tautan]) : route('pesanan.show', $g->tautan) }}">Lihat pesanan</a>
            @else
                <span></span>
            @endif
            <form method="POST" action="{{ route($adm ? 'admin.notifikasi.hapus-grup' : 'notifikasi.hapus-grup', $g->kunci) }}" data-konfirmasi-judul="Hapus notifikasi?" data-konfirmasi="Semua notifikasi {{ $g->judul }} akan dihapus." data-konfirmasi-tombol="Ya, hapus" data-konfirmasi-bahaya>
                @csrf
                @method('DELETE')
                <button type="submit" class="notif-hapus-grup">Hapus semua</button>
            </form>
        </div>
        @foreach ($g->items as $n)
            @include('partials.notif-item', ['n' => $n])
        @endforeach
    </details>
@endforeach
