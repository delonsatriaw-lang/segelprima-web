@extends('layouts.klien')
@section('title', $produk->nama_produk)

@section('content')
    <div class="detail-produk">
        <div class="galeri">
            @include('partials.foto-produk', ['produk' => $produk])
            @unless ($produk->foto_produk)
                <img src="{{ asset('images/seal.svg') }}" alt="" class="kecil">
            @endunless
        </div>

        <div>
            <span class="lencana-stok @if (! $produk->bisaDipesan()) habis @endif">{{ $produk->stok_label }}</span>
            <h1>{{ $produk->nama_produk }}</h1>
            <p class="desk">{{ $produk->deskripsi ?: 'Seal induksi untuk botol plastik dan kaca, tersegel rapat.' }}</p>
            @if ($produk->daftar_wadah)
                <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:-4px 0 14px">
                    <span style="font-size:13px;font-weight:600;color:#1F3D2F;margin-right:2px">Cocok untuk:</span>
                    @foreach ($produk->daftar_wadah as $w)
                        <span style="font-size:12.5px;padding:3px 10px;border-radius:999px;background:#e8efe9;color:#1F3D2F;border:1px solid #cfdcd3">{{ $w }}</span>
                    @endforeach
                </div>
            @endif

            {{-- 1) Produk = bahan + ukuran + warna. Mengganti dropdown akan mencari produk dengan kombinasi tersebut --}}
            <h2 class="judul-langkah"><span>1</span> Pilih produk</h2>
            <form method="GET" action="{{ route('produk.spesifikasi', $produk) }}" class="spek-grid">
                @foreach ($spesifikasi as $kolom => $teks)
                    <div class="field">
                        <label for="{{ $kolom }}">{{ $teks }}</label>
                        <select id="{{ $kolom }}" name="{{ $kolom }}" data-auto-submit>
                            @foreach ($opsi[$kolom] as $o)
                                <option value="{{ $o }}" @selected($o === $produk->$kolom)>{{ $kolom === 'ukuran_mm' ? \App\Models\Produk::labelUkuran($o) : $o }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <noscript><button class="btn btn-outline btn-sm">Terapkan</button></noscript>
            </form>

            {{-- 2) Metode penyegelan & opsi cetak dipilih klien sendiri (daftarnya dikelola Admin) --}}
            <form method="POST" action="{{ route('keranjang.tambah') }}" enctype="multipart/form-data" id="formPesan">
                @csrf
                <input type="hidden" name="id_produk" value="{{ $produk->id_produk }}">

                <h2 class="judul-langkah"><span>2</span> Atur pesanan Anda</h2>
                <div class="spek-grid">
                    <div class="field">
                        <label for="metode_penyegelan">Metode penyegelan</label>
                        <select id="metode_penyegelan" name="metode_penyegelan" required>
                            @foreach ($daftarMetode as $m)
                                <option value="{{ $m }}" @selected($m === old('metode_penyegelan', $daftarMetode[0] ?? null))>{{ $m }}</option>
                            @endforeach
                        </select>
                        @error('metode_penyegelan') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="opsi_cetak">Opsi cetak</label>
                        <select id="opsi_cetak" name="opsi_cetak" required>
                            @foreach ($daftarOpsiCetak as $o)
                                <option value="{{ $o }}" @selected($o === old('opsi_cetak', $daftarOpsiCetak[0] ?? null))>{{ $o }}</option>
                            @endforeach
                        </select>
                        @error('opsi_cetak') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="field">
                        <label for="jumlah">Jumlah (pcs)</label>
                        <input type="number" id="jumlah" name="jumlah" min="{{ $produk->moq }}" max="{{ max($produk->stok, $produk->moq) }}" step="1"
                               value="{{ old('jumlah') }}" placeholder="Minimal {{ number_format($produk->moq, 0, ',', '.') }}" required>
                        @error('jumlah') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </div>

                {{-- Tampil hanya bila opsi cetak yang dipilih adalah cetak logo --}}
                <div class="field kotak-logo hidden" id="kotakLogo">
                    <label for="logo">Unggah logo untuk dicetak (PNG, JPG, atau JPEG, maks. 2 MB)</label>
                    <input type="file" id="logo" name="logo" accept=".png,.jpg,.jpeg,image/png,image/jpeg">
                    @error('logo') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="kotak-harga">
                    <div class="grosir">Harga dikonfirmasi setelah pesanan diajukan</div>
                    <div class="catatan">MOQ @angka($produk->moq) pcs</div>
                    <div class="catatan" @if (! $produk->bisaDipesan()) style="color:#b42318;font-weight:600" @endif>{{ $produk->stok_label }}</div>
                </div>

                <div class="tombol">
                    @auth('klien')
                        @if ($produk->bisaDipesan())
                            <button type="submit" class="btn btn-primary btn-block btn-lg">Tambah ke keranjang</button>
                        @else
                            <button type="button" class="btn btn-primary btn-block btn-lg" disabled>{{ $produk->stok <= 0 ? 'Stok habis' : 'Stok kurang dari MOQ' }}</button>
                        @endif
                    @else
                        {{-- Tamu: tombol keranjang mengarah ke halaman masuk, lalu kembali ke produk ini setelah masuk --}}
                        @if ($produk->bisaDipesan())
                            <a href="{{ route('login') }}" class="btn btn-primary btn-block btn-lg">Tambah ke keranjang</a>
                            <div class="catatan" style="margin-top:8px;text-align:center">Masuk atau daftar terlebih dahulu untuk memesan.</div>
                        @else
                            <button type="button" class="btn btn-primary btn-block btn-lg" disabled>{{ $produk->stok <= 0 ? 'Stok habis' : 'Stok kurang dari MOQ' }}</button>
                        @endif
                    @endauth
                </div>
            </form>

            @php $pesanWa = 'Halo Segel Prima, saya ingin bertanya tentang '.$produk->nama_produk.' ('.$produk->spesifikasi.').'; @endphp
            <a href="{{ \App\Services\WhatsApp::tautan($pesanWa) }}" id="tombolWa" class="btn btn-wa btn-block" style="margin-top:12px;max-width:460px"
               target="_blank" rel="noopener" data-basis="{{ \App\Services\WhatsApp::basis() }}" data-pesan="{{ $pesanWa }}">Tanya info lebih lanjut via WhatsApp</a>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Kolom unggah logo hanya muncul bila opsi cetak yang dipilih mengandung kata "logo"
    (function () {
        var opsi = document.getElementById('opsi_cetak');
        var kotak = document.getElementById('kotakLogo');
        if (!opsi || !kotak) return;
        function atur() {
            var teks = opsi.options[opsi.selectedIndex] ? opsi.options[opsi.selectedIndex].text.toLowerCase() : '';
            kotak.classList.toggle('hidden', teks.indexOf('logo') === -1);
        }
        opsi.addEventListener('change', atur);
        atur();
    })();

    // Pesan WhatsApp memuat produk + metode penyegelan & opsi cetak yang sedang dipilih
    (function () {
        var wa = document.getElementById('tombolWa');
        var metode = document.getElementById('metode_penyegelan');
        var opsi = document.getElementById('opsi_cetak');
        if (!wa || !metode || !opsi) return;
        function teks(select) {
            return select.options[select.selectedIndex] ? select.options[select.selectedIndex].text.trim() : '';
        }
        function susun() {
            var pesan = wa.dataset.pesan + ' Metode penyegelan: ' + teks(metode) + '; opsi cetak: ' + teks(opsi) + '.';
            wa.href = wa.dataset.basis + '?text=' + encodeURIComponent(pesan);
        }
        metode.addEventListener('change', susun);
        opsi.addEventListener('change', susun);
        susun();
    })();
</script>
@endpush
