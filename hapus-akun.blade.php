@extends('layouts.klien')
@section('title', 'Hapus Akun')

@section('content')
    <div class="kotak-tengah lebar" style="max-width:640px">
        <h2>Hapus akun {{ $klien->nama_perusahaan }}?</h2>
        <p class="muted" style="margin:6px 0 18px;overflow-wrap:anywhere">{{ $klien->email }}</p>

        @if (! empty($penghalang))
            <div class="alert alert-kuning" style="margin-bottom:18px">
                <strong>Akun belum bisa dihapus.</strong>
                <ul>
                    @foreach ($penghalang as $alasan)
                        <li>{{ $alasan }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="dua-tombol" style="margin-top:24px">
                <a href="{{ route('pesanan.index') }}" class="btn btn-primary">Lihat pesanan saya</a>
                <a href="{{ route('akun') }}" class="btn btn-outline">Kembali</a>
            </div>
        @else
            @if ($punyaRiwayat)
                <div class="alert alert-kuning" style="margin-bottom:18px">
                    Akun ini punya riwayat pesanan. Setelah dihapus, Anda tidak bisa masuk lagi dan email ini bisa dipakai mendaftar ulang.
                    Data transaksi (faktur dan laporan penjualan) tetap disimpan untuk pembukuan.
                </div>
            @else
                <div class="alert alert-kuning" style="margin-bottom:18px">
                    Akun ini belum pernah memesan, jadi seluruh datanya akan <strong>dihapus permanen</strong>. Email ini bisa dipakai mendaftar ulang.
                </div>
            @endif

            <form method="POST" action="{{ route('akun.hapus') }}">
                @csrf
                @method('DELETE')
                <div class="field">
                    <label for="password">Masukkan kata sandi untuk konfirmasi</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                    @error('password') <div class="error">{{ $message }}</div> @enderror
                </div>
                <label class="check">
                    <input type="checkbox" name="konfirmasi" value="1" required>
                    <span>Saya mengerti bahwa penghapusan akun tidak dapat diurungkan.</span>
                </label>
                @error('konfirmasi') <div class="error" style="color:var(--merah);font-size:12px;margin:-4px 0 10px">{{ $message }}</div> @enderror

                <div class="dua-tombol" style="margin-top:28px">
                    <a href="{{ route('akun') }}" class="btn btn-outline">Batal</a>
                    <button type="submit" class="btn btn-danger" data-konfirmasi-judul="Hapus akun?" data-konfirmasi="Yakin hapus akun ini? Tindakan ini tidak dapat diurungkan." data-konfirmasi-tombol="Ya, hapus akun" data-konfirmasi-bahaya>Ya, hapus akun</button>
                </div>
            </form>
        @endif
    </div>
@endsection
