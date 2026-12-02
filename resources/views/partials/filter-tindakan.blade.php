{{-- Tombol saring "Perlu tindakan (n)" di atas tabel. $jumlah, $aktif, $urlSemua, $urlTindakan --}}
@if ($jumlah > 0 || $aktif)
    <div class="filter-status filter-tindakan">
        <a href="{{ $urlSemua }}" class="{{ $aktif ? '' : 'aktif' }}">Semua</a>
        <a href="{{ $urlTindakan }}" class="perlu {{ $aktif ? 'aktif' : '' }}"><i aria-hidden="true"></i>Perlu tindakan <span>{{ $jumlah }}</span></a>
    </div>
@endif
