@extends($isAdmin ? 'layouts.admin' : 'layouts.klien')
@section('title', 'Keluar')
@section('judul', 'Keluar')

@section('content')
    <div class="modal-latar">
        <div class="modal-kotak">
            <h2>Keluar dari sistem?</h2>
            <p>Sesi Anda akan diakhiri.{{ $isAdmin ? '' : ' Pesanan di keranjang tetap tersimpan.' }}</p>
            <form method="POST" action="{{ route('logout') }}" class="dua-tombol">
                @csrf
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : ($isAdmin ? route('admin.dashboard') : route('beranda')) }}" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Keluar</button>
            </form>
        </div>
    </div>
@endsection
