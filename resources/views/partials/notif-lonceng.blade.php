@php $adm = request()->routeIs('admin.*'); @endphp
<div class="notif-lonceng">
    <button type="button" class="notif-tombol" data-toggle="#panelNotif" aria-label="Notifikasi ({{ $notifJumlah }} belum dibaca)">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
        @if ($notifJumlah > 0)
            <span class="jumlah">{{ $notifJumlah > 99 ? '99+' : $notifJumlah }}</span>
        @endif
    </button>

    <div class="dropdown notif-panel" id="panelNotif">
        <div class="notif-kepala">
            <h3>Notifikasi</h3>
            @if ($notifJumlah > 0)
                <form method="POST" action="{{ route($adm ? 'admin.notifikasi.baca-semua' : 'notifikasi.baca-semua') }}">
                    @csrf
                    <button type="submit" class="notif-semua">Tandai semua dibaca</button>
                </form>
            @endif
        </div>
        <div class="notif-daftar">
            @forelse ($notifTerbaru as $n)
                @include('partials.notif-item', ['n' => $n])
            @empty
                <div class="notif-kosong">Belum ada notifikasi.</div>
            @endforelse
        </div>
        <a href="{{ route($adm ? 'admin.notifikasi.index' : 'notifikasi.index') }}" class="notif-lihat">Lihat semua notifikasi</a>
    </div>
</div>