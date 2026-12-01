@php $adm = request()->routeIs('admin.*'); @endphp
{{-- data-cek: alamat yang ditanya berkala oleh app.js; data-terakhir: ID notifikasi terbaru saat halaman dibuka (yang lebih lama tidak di-pop-up) --}}
<div class="notif-lonceng" data-notif data-cek="{{ route($adm ? 'admin.notifikasi.cek' : 'notifikasi.cek', [], false) }}" data-terakhir="{{ $notifTerakhir ?? 0 }}">
    <button type="button" class="notif-tombol" data-toggle="#panelNotif" aria-label="Notifikasi">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>
        <span class="jumlah" data-notif-jumlah @if ($notifJumlah <= 0) hidden @endif>{{ $notifJumlah > 99 ? '99+' : $notifJumlah }}</span>
    </button>

    <div class="dropdown notif-panel" id="panelNotif">
        <div class="notif-kepala">
            <h3>Notifikasi</h3>
            <form method="POST" action="{{ route($adm ? 'admin.notifikasi.baca-semua' : 'notifikasi.baca-semua') }}" data-notif-semua @if ($notifJumlah <= 0) hidden @endif>
                @csrf
                <button type="submit" class="notif-semua">Tandai semua dibaca</button>
            </form>
        </div>
        <div class="notif-daftar" data-notif-daftar>
            @if ($notifTerbaru->isNotEmpty())
                @include('partials.notif-grup', ['grup' => \App\Models\Notifikasi::kelompokkan($notifTerbaru)])
            @else
                <div class="notif-kosong">Belum ada notifikasi.</div>
            @endif
        </div>
        <a href="{{ route($adm ? 'admin.notifikasi.index' : 'notifikasi.index') }}" class="notif-lihat">Lihat semua notifikasi</a>
    </div>
</div>
