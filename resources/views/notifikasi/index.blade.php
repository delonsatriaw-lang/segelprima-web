@extends(request()->routeIs('admin.*') ? 'layouts.admin' : 'layouts.klien')
@section('title', 'Notifikasi')
@section('judul', 'Notifikasi')
@section('sub', 'Semua pemberitahuan terbaru.')

@section('content')
    @unless (request()->routeIs('admin.*'))
        <h1 class="judul-halaman" style="margin-bottom:20px">Notifikasi</h1>
    @endunless

    <div class="card notif-halaman">
        <div class="notif-kepala">
            <h3>{{ $belumDibaca > 0 ? $belumDibaca.' belum dibaca' : 'Semua sudah dibaca' }}</h3>
            @if ($belumDibaca > 0)
                <form method="POST" action="{{ route(request()->routeIs('admin.*') ? 'admin.notifikasi.baca-semua' : 'notifikasi.baca-semua') }}">
                    @csrf
                    <button type="submit" class="notif-semua">Tandai semua dibaca</button>
                </form>
            @endif
        </div>
        @forelse ($items as $n)
            @include('partials.notif-item', ['n' => $n])
        @empty
            <div class="notif-kosong">Belum ada notifikasi.</div>
        @endforelse
    </div>
    {{ $items->links('partials.pagination') }}
@endsection