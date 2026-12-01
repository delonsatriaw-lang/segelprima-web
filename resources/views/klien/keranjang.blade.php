@extends('layouts.klien')
@section('title', 'Keranjang')

@section('content')
    <h1 class="judul-halaman" style="margin-bottom:18px">Keranjang</h1>

    @if ($item->isEmpty())
        <div class="card" style="text-align:center;padding:50px">
            <p class="muted" style="margin-bottom:18px">Keranjang Anda masih kosong.</p>
            <a href="{{ route('produk.index') }}" class="btn btn-primary">Lihat produk</a>
        </div>
    @else
        {{-- Form checkout: kotak centang tiap produk memakai atribut form="formCheckout" (form lain di dalam baris tetap terpisah) --}}
        <form method="POST" action="{{ route('keranjang.pilih') }}" id="formCheckout">@csrf</form>

        <div class="dua-kolom">
            <div class="card" style="padding:8px">
                <label class="keranjang-pilih-semua">
                    <input type="checkbox" id="pilihSemua" @checked($item->every(fn ($i) => $i->dipilih))>
                    <span>Pilih semua ({{ $item->count() }} produk)</span>
                </label>
                @foreach ($item as $i)
                    <div class="item-keranjang">
                        <label class="centang" title="Pilih untuk di-checkout">
                            <input type="checkbox" name="pilih[]" value="{{ $i->kunci }}" form="formCheckout" data-pilih data-pcs="{{ $i->jumlah }}" @checked($i->dipilih) aria-label="Pilih {{ $i->produk->nama_produk }} untuk di-checkout">
                        </label>
                        <div class="thumb">@include('partials.foto-produk', ['produk' => $i->produk])</div>
                        <div>
                            <h3>{{ $i->produk->nama_produk }}</h3>
                            <p class="spes">Metode penyegelan: {{ $i->metode }} · Opsi cetak: {{ $i->opsi }}</p>
                            @if ($i->butuhLogo)
                                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:8px 0">
                                    @if ($i->logo)
                                        <img src="{{ asset('storage/'.$i->logo) }}" alt="Logo" style="width:44px;height:44px;object-fit:contain;border:1px solid var(--garis);border-radius:8px;background:var(--krem)">
                                        <span class="small">Logo terunggah</span>
                                    @else
                                        <span class="small" style="color:#b42318">Logo belum diunggah</span>
                                    @endif
                                    <form method="POST" action="{{ route('keranjang.logo', $i->kunci) }}" enctype="multipart/form-data" style="display:flex;gap:6px;align-items:center">
                                        @csrf
                                        <input type="file" name="logo" accept=".png,.jpg,.jpeg,image/png,image/jpeg" required style="max-width:190px;font-size:12px" aria-label="File logo">
                                        <button type="submit" class="btn btn-outline btn-sm">{{ $i->logo ? 'Ganti logo' : 'Unggah logo' }}</button>
                                    </form>
                                </div>
                            @endif
                            <form method="POST" action="{{ route('keranjang.ubah', $i->kunci) }}" class="qty">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="jumlah" value="{{ $i->jumlah }}" min="{{ $i->produk->moq }}" max="{{ max($i->produk->stok, $i->produk->moq) }}" step="1" aria-label="Jumlah pcs">
                                <span class="small">pcs</span>
                                <button type="submit" class="btn btn-outline btn-sm">Ubah</button>
                            </form>
                            @if ($i->jumlah > $i->produk->stok)
                                <span class="small" style="color:#b42318">Melebihi stok ({{ $i->produk->stok_label }}). Kurangi jumlah pesanan.</span>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('keranjang.hapus', $i->kunci) }}" class="hapus-keranjang" data-konfirmasi-judul="Hapus dari keranjang?" data-konfirmasi="{{ $i->produk->nama_produk }} akan dikeluarkan dari keranjang." data-konfirmasi-tombol="Ya, hapus" data-konfirmasi-bahaya>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-hapus" aria-label="Hapus {{ $i->produk->nama_produk }} dari keranjang">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6"/></svg>
                                <span>Hapus</span>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="card ringkasan">
                <h3 class="card-title">Ringkasan pesanan</h3>
                @php $dipilih = $item->filter(fn ($i) => $i->dipilih); @endphp
                <div class="baris"><span>Produk dipilih</span><span data-ringkas-jenis>{{ $dipilih->count() }} dari {{ $item->count() }}</span></div>
                <div class="total"><span>Total jumlah</span><strong><span data-ringkas-pcs>@angka($dipilih->sum('jumlah'))</span> pcs</strong></div>
                <p class="muted small" style="margin:0 0 14px">Harga akan dikonfirmasi tim kami setelah pesanan diajukan. Produk yang tidak dicentang tetap tersimpan di keranjang.</p>
                <button type="submit" form="formCheckout" class="btn btn-primary btn-block" data-tombol-checkout @disabled($dipilih->isEmpty())>Lanjut ke checkout</button>
            </div>
        </div>

        @push('scripts')
        <script>
        (function () {
            var semua = document.getElementById('pilihSemua');
            var kotak = Array.prototype.slice.call(document.querySelectorAll('[data-pilih]'));
            var jenis = document.querySelector('[data-ringkas-jenis]');
            var pcs = document.querySelector('[data-ringkas-pcs]');
            var tombol = document.querySelector('[data-tombol-checkout]');
            function hitung() {
                var n = 0, total = 0;
                kotak.forEach(function (k) { if (k.checked) { n++; total += parseInt(k.dataset.pcs, 10) || 0; } });
                jenis.textContent = n + ' dari ' + kotak.length;
                pcs.textContent = total.toLocaleString('id-ID');
                tombol.disabled = n === 0;
                semua.checked = n === kotak.length;
                semua.indeterminate = n > 0 && n < kotak.length;
            }
            // Simpan pilihan di latar belakang supaya centang tidak hilang saat jumlah diubah / halaman dimuat ulang
            var form = document.getElementById('formCheckout');
            function simpan() {
                fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                }).catch(function () {});
            }
            semua.addEventListener('change', function () {
                kotak.forEach(function (k) { k.checked = semua.checked; });
                hitung();
                simpan();
            });
            kotak.forEach(function (k) { k.addEventListener('change', function () { hitung(); simpan(); }); });
            hitung();
        })();
        </script>
        @endpush
    @endif
@endsection
