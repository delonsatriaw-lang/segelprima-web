@extends(request()->routeIs('admin.*') ? 'layouts.admin' : 'layouts.klien')
@section('title', 'Notifikasi')
@section('judul', 'Notifikasi')
@section('sub', 'Pemberitahuan dikelompokkan per pesanan.')

@section('content')
    @php $adm = request()->routeIs('admin.*'); @endphp
    @unless ($adm)
        <h1 class="judul-halaman" style="margin-bottom:6px">Notifikasi</h1>
        <p class="sub-halaman">Pemberitahuan dikelompokkan per pesanan. Klik judul pesanan untuk membuka atau menutup daftarnya.</p>
    @endunless

    <div class="card notif-halaman">
        <div class="notif-kepala">
            <h3>{{ $belumDibaca > 0 ? $belumDibaca.' belum dibaca' : 'Semua sudah dibaca' }}</h3>
            <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
                @if ($belumDibaca > 0)
                    <form method="POST" action="{{ route($adm ? 'admin.notifikasi.baca-semua' : 'notifikasi.baca-semua') }}">
                        @csrf
                        <button type="submit" class="notif-semua">Tandai semua dibaca</button>
                    </form>
                @endif
                @if ($jumlahSemua > 0)
                    <form method="POST" action="{{ route($adm ? 'admin.notifikasi.hapus-semua' : 'notifikasi.hapus-semua') }}" data-konfirmasi-judul="Hapus semua notifikasi?" data-konfirmasi="Seluruh notifikasi akan dihapus dan tidak dapat dikembalikan." data-konfirmasi-tombol="Ya, hapus semua" data-konfirmasi-bahaya>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="notif-semua merah">Hapus semua</button>
                    </form>
                @endif
            </div>
        </div>
        @if ($grup->isNotEmpty())
            @include('partials.notif-grup', ['grup' => $grup, 'halaman' => true])
        @else
            <div class="notif-kosong">Belum ada notifikasi.</div>
        @endif
    </div>
@endsection
