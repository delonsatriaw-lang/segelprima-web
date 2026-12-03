{{-- Deskripsi dibentuk dari spesifikasi + wadah yang dicentang (Produk::deskripsiBaku); foto opsional dengan pratinjau --}}
@php
    $wadahTerpilih = old('cocok_untuk', $edit ? \App\Models\Produk::wadahDari($edit->deskripsi) : []);
    $fotoAwal = $edit && $edit->foto_produk ? $edit->foto_url : asset('images/seal.svg');
@endphp
<div class="field">
    <label>Cocok untuk wadah</label>
    <div class="grid-2 rapat" style="gap:2px 16px">
        @foreach (\App\Models\Produk::WADAH as $w)
            <label class="check" style="margin-bottom:6px"><input type="checkbox" name="cocok_untuk[]" value="{{ $w }}" @checked(in_array($w, (array) $wadahTerpilih, true))> {{ $w }}</label>
        @endforeach
    </div>
    @error('cocok_untuk') <div class="error">{{ $message }}</div> @enderror
    @error('cocok_untuk.*') <div class="error">{{ $message }}</div> @enderror
    <div class="hint">Deskripsi produk disusun otomatis, mis. "Seal aluminium foil diameter 28 mm warna abu-abu metalik untuk tutup botol plastik PET dan botol kaca."</div>
</div>
<div class="field">
    <label>Foto produk (opsional)</label>
    <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
        <img src="{{ $fotoAwal }}" alt="Pratinjau foto produk" data-pratinjau-foto data-awal="{{ $fotoAwal }}"
             style="width:120px;height:120px;object-fit:cover;border-radius:10px;border:1px solid #dfe7e2;background:#f3f6f4">
        <label class="upload" style="padding:14px;flex:1;min-width:220px">
            <span style="margin:0">JPG/PNG/WEBP maks. 2 MB{{ $edit && $edit->foto_produk ? ' · kosongkan bila tidak diganti' : '' }}</span>
            <div class="nama-berkas"></div>
            <input type="file" name="foto_produk" accept=".jpg,.jpeg,.png,.webp">
        </label>
    </div>
    @error('foto_produk') <div class="error">{{ $message }}</div> @enderror
    <div class="hint">Pastikan foto menampilkan seal sesuai spesifikasi di atas. Bila dikosongkan, katalog menampilkan ilustrasi seal Segel Prima.</div>
</div>
