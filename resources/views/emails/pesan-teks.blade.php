{!! $judul !!}

{!! $sapaan !!}

@foreach ($paragraf as $p)
{!! $p !!}

@endforeach
@if ($kotak)
{!! $kotak !!}

@endif
@foreach ($rincian as $label => $nilai)
{!! $label !!}: {!! $nilai !!}
@endforeach
@if ($tombol)

{!! $tombol['label'] !!}: {!! $tombol['url'] !!}
@endif
@if ($lampiran)

Lampiran: {!! collect($lampiran)->pluck('nama')->join(', ') !!}
@endif
@if ($catatanBawah)

{!! $catatanBawah !!}
@endif

--
Email ini dikirim otomatis oleh sistem pemesanan Segel Prima, mohon tidak membalas email ini.
PT Segel Prima
