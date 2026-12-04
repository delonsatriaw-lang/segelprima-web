{{-- Grafik manajemen: produk terlaris & Klien paling sering memesan (periode laporan) --}}
@php
    $maksPcs = max(1, collect($peringkat['produk'])->max('pcs'));
    $maksPesanan = max(1, collect($peringkat['klien'])->max('pesanan'));
@endphp
<h2 style="font-size:18px;margin:30px 0 14px">Grafik manajemen</h2>
<div class="grid-2 peringkat-grid">
    <div class="card peringkat">
        <h3>Produk terlaris</h3>
        <p class="peringkat-sub">5 produk dengan jumlah terjual terbanyak</p>
        @forelse ($peringkat['produk'] as $i => $r)
            <div class="peringkat-baris">
                <div class="peringkat-atas">
                    <span class="peringkat-nama"><b>{{ $i + 1 }}.</b> {{ $r['nama'] }}</span>
                    <span class="peringkat-nilai">{{ number_format($r['pcs'], 0, ',', '.') }} pcs</span>
                </div>
                <div class="peringkat-jalur"><i style="width: {{ max(3, round($r['pcs'] / $maksPcs * 100)) }}%"></i></div>
                <div class="peringkat-ket">Nilai penjualan @rupiah($r['nilai'])</div>
            </div>
        @empty
            <p class="kosong">Belum ada produk terjual pada periode ini.</p>
        @endforelse
    </div>
    <div class="card peringkat">
        <h3>Klien paling sering memesan</h3>
        <p class="peringkat-sub">5 perusahaan dengan jumlah pesanan terbanyak</p>
        @forelse ($peringkat['klien'] as $i => $r)
            <div class="peringkat-baris">
                <div class="peringkat-atas">
                    <span class="peringkat-nama"><b>{{ $i + 1 }}.</b> {{ $r['nama'] }}</span>
                    <span class="peringkat-nilai">{{ $r['pesanan'] }} pesanan</span>
                </div>
                <div class="peringkat-jalur emas"><i style="width: {{ max(3, round($r['pesanan'] / $maksPesanan * 100)) }}%"></i></div>
                <div class="peringkat-ket">Total belanja @rupiah($r['nilai'])</div>
            </div>
        @empty
            <p class="kosong">Belum ada pesanan pada periode ini.</p>
        @endforelse
    </div>
</div>
