@extends('layouts.klien')
@section('title', 'Ajukan Komplain')

@section('content')
    <div class="kotak-tengah lebar" style="max-width:760px">
        <h2>Ajukan komplain</h2>
        <p class="muted" style="margin:6px 0 22px">Ceritakan kendala agar tim kami cepat menindaklanjuti.</p>

        <form method="POST" action="{{ route('komplain.simpan') }}" enctype="multipart/form-data">
            @csrf
            <div class="grid-2 rapat">
                <div class="field">
                    <label for="id_pesanan">Pesanan</label>
                    <select id="id_pesanan" name="id_pesanan" required>
                        @foreach ($pesanan as $p)
                            <option value="{{ $p->id_pesanan }}" @selected(old('id_pesanan', $pilihPesanan) == $p->id_pesanan)>{{ $p->nomor }} — {{ $p->status_pesanan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="alasan_komplain">Alasan komplain</label>
                    <select id="alasan_komplain" name="alasan_komplain" required>
                        <option value="">Pilih alasan</option>
                        @foreach ($alasan as $a)
                            <option value="{{ $a }}" @selected(old('alasan_komplain', $pilihAlasan) === $a)>{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="field">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="2000" required placeholder="Jelaskan kendala yang dialami">{{ old('deskripsi') }}</textarea>
            </div>
            <div class="field">
                <label>Bukti pendukung</label>
                <label class="upload krem">
                    <strong>Tarik foto ke sini atau pilih berkas</strong>
                    <span style="margin-bottom:0">JPG, PNG, atau PDF</span>
                    <div class="nama-berkas"></div>
                    <input type="file" name="bukti_pendukung" accept=".jpg,.jpeg,.png,.pdf">
                </label>
            </div>
            <div style="display:flex;justify-content:space-between;gap:16px;margin-top:40px;flex-wrap:wrap">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('komplain.index') }}" class="btn btn-outline" style="min-width:126px">Batal</a>
                <button type="submit" class="btn btn-primary" style="min-width:176px">Kirim komplain</button>
            </div>
        </form>
    </div>
@endsection
