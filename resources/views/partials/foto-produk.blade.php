{{-- Foto produk: foto unggahan admin, atau ilustrasi seal Segel Prima bila belum ada foto --}}
@if ($produk && $produk->foto_produk)
    <img src="{{ $produk->foto_url }}" alt="{{ $produk->nama_produk }}" class="asli">
@else
    <img src="{{ asset('images/seal.svg') }}" alt="{{ $produk->nama_produk ?? 'Seal Segel Prima' }}">
@endif
