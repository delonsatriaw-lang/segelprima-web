{{-- Penanda "perlu tindakan" pada baris tabel: sama dengan yang dihitung angka penanda menu / lonceng --}}
@if (! empty($tindakan))
    <span class="tindakan" title="Menunggu tindakan Anda"><i aria-hidden="true"></i>{{ $tindakan }}</span>
@endif
