{{-- Nama produk tidak diketik bebas: dibentuk otomatis dari bahan, ukuran, dan warna (lihat Produk::namaBaku) --}}
<div class="field">
    <label for="nama_otomatis">Nama produk (otomatis)</label>
    <input type="text" id="nama_otomatis" data-nama-otomatis readonly tabindex="-1"
           value="{{ $edit ? $edit->nama_produk : '' }}" placeholder="Terisi otomatis setelah bahan, ukuran, dan warna dipilih"
           style="background:#f3f6f4;cursor:default">
    <div class="hint">Nama dibentuk sistem dari spesifikasi seal, sehingga tidak dapat diisi dengan produk lain.</div>
</div>
