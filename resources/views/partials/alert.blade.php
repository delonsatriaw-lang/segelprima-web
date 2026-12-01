@php $urungkan = request()->routeIs('admin.*') ? session('urungkan') : null; @endphp
@if (session('success'))
    <div class="alert alert-sukses" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <span>{{ session('success') }}</span>
        @if ($urungkan && ($urungkan['sampai'] ?? 0) > now()->timestamp)
            <form method="POST" action="{{ route('admin.urungkan') }}" style="margin:0">
                @csrf
                <button type="submit" class="btn btn-outline btn-sm">Urungkan</button>
            </form>
        @endif
    </div>
@endif
@if (session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
@endif
@if ($errors->any() && empty($tanpaDaftarError))
    <div class="alert alert-error">
        <strong>Periksa kembali isian Anda:</strong>
        <ul>
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </div>
@endif
