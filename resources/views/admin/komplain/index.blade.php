@extends('layouts.admin')
@section('title', 'Kelola Komplain')
@section('judul', 'Kelola Komplain')
@section('sub', 'Tinjau komplain dan berikan penyelesaian.')

@section('content')
    @include('partials.filter-tindakan', [
        'jumlah' => $jumlahTindakan, 'aktif' => $perlu,
        'urlSemua' => route('admin.komplain.index'), 'urlTindakan' => route('admin.komplain.index', ['perlu' => 1]),
    ])
    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th>No.</th><th>Klien</th><th>Pesanan</th><th>Alasan</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($items as $k)
                    @php $tindakan = $k->tindakanAdmin(); @endphp
                    <tr class="{{ $tinjau && $tinjau->id_komplain === $k->id_komplain ? 'aktif' : '' }} {{ $tindakan ? 'perlu-tindakan' : '' }}">
                        <td>{{ $k->nomor }}</td>
                        <td>{{ $k->pesanan->klien->nama_perusahaan ?? '-' }}</td>
                        <td><a href="{{ route('admin.pesanan.index', ['kelola' => $k->id_pesanan]) }}">{{ $k->pesanan->nomor }}</a></td>
                        <td>{{ $k->alasan_komplain }}</td>
                        <td class="small">{{ $k->tanggal_komplain->translatedFormat('d M Y') }}</td>
                        <td>@include('partials.badge', ['status' => $k->status_komplain])@include('partials.tindakan')</td>
                        <td><a href="{{ route('admin.komplain.index', array_filter(['tinjau' => $k->id_komplain, 'page' => request('page')])) }}#tinjau" class="btn btn-outline btn-sm">Tinjau</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="kosong">Belum ada komplain.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $items->links('partials.pagination') }}

    @if ($tinjau)
        <div class="panel" id="tinjau">
            <div class="panel-judul"><span>Tinjau {{ $tinjau->nomor }}</span>@include('partials.badge', ['status' => $tinjau->status_komplain])</div>
            <div class="form-samping depan" style="--sisi:290px">
                <div>
                    <div class="info-kv"><div class="k">Deskripsi</div><div class="v" style="font-size:14px;white-space:pre-line">{{ $tinjau->deskripsi }}</div></div>
                    @if ($tinjau->bukti_url)
                        <a href="{{ $tinjau->bukti_url }}" target="_blank" rel="noopener" class="bukti" style="min-height:158px;text-decoration:none">
                            @if ($tinjau->bukti_pdf)
                                Bukti pendukung (PDF)<br>Klik untuk membuka
                            @else
                                <img src="{{ $tinjau->bukti_url }}" alt="Foto bukti">
                            @endif
                        </a>
                    @else
                        <div class="bukti" style="min-height:158px">Tidak ada foto bukti</div>
                    @endif
                    <p class="small muted" style="margin-top:10px">Pesanan {{ $tinjau->pesanan->nomor }}: {{ $tinjau->pesanan->ringkasan_produk }}</p>
                </div>
                @php
                    $url = fn ($a = null) => route('admin.komplain.index', array_filter(['tinjau' => $tinjau->id_komplain, 'aksi' => $a, 'page' => request('page')])).'#tinjau';
                    $ulang = $tinjau->pengirimanUlang;
                @endphp
                <div>
                    {{-- Riwayat tanggapan --}}
                    @if ($tinjau->tanggapan_admin)
                        <div class="info-kv"><div class="k">{{ $tinjau->status_komplain === 'Ditolak' ? 'Alasan penolakan' : 'Keterangan saat diproses' }}</div>
                            <div class="v" style="font-size:14px;white-space:pre-line">{{ $tinjau->tanggapan_admin }}</div></div>
                    @endif
                    @if ($tinjau->solusi)
                        <div class="info-kv"><div class="k">Penyelesaian</div><div class="v" style="font-size:14px">{{ $tinjau->teks_solusi }}</div></div>
                    @endif
                    @if ($tinjau->solusi === 'Refund')
                        <div class="info-kv"><div class="k">Dana dikembalikan</div><div class="v" style="font-size:14px">
                            Rp {{ number_format((float) $tinjau->nominal_refund, 0, ',', '.') }}
                            @if ($tinjau->bukti_refund_url) · <a href="{{ $tinjau->bukti_refund_url }}" target="_blank" rel="noopener">Lihat bukti</a> @endif
                        </div></div>
                    @endif
                    @if ($ulang)
                        <div class="info-kv"><div class="k">Kirim ulang barang</div><div class="v" style="font-size:14px">
                            @include('partials.badge', ['status' => $ulang->status])
                            <span class="small muted" style="display:block;margin-top:6px;white-space:pre-line">{{ $ulang->catatan }}</span>
                            @if (! $ulang->tanggal_terima)
                                <a href="{{ route('admin.pengiriman.index', $ulang->tanggal_kirim ? [] : ['kirim' => 'u-'.$ulang->id_pengiriman_ulang]) }}" class="small">{{ $ulang->tanggal_kirim ? 'Lihat di menu Pengiriman' : 'Isi pengiriman di menu Pengiriman' }}</a>
                            @else
                                <span class="small muted">Sampai {{ $ulang->tanggal_terima->translatedFormat('d M Y') }}</span>
                            @endif
                        </div></div>
                    @endif
                    @if ($tinjau->keterangan_selesai)
                        <div class="info-kv"><div class="k">Keterangan penyelesaian</div><div class="v" style="font-size:14px;white-space:pre-line">{{ $tinjau->keterangan_selesai }}</div></div>
                    @endif

                    {{-- ===== Tombol aksi sesuai status ===== --}}
                    @if ($tinjau->status_komplain === 'Diajukan')
                        @if (in_array($aksi, ['proses', 'tolak'], true))
                            <form method="POST" action="{{ route('admin.komplain.update', $tinjau) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="keputusan" value="{{ $aksi }}">
                                <div class="field">
                                    <label for="tanggapan_admin">{{ $aksi === 'tolak' ? 'Alasan penolakan' : 'Keterangan untuk klien' }}</label>
                                    <textarea id="tanggapan_admin" name="tanggapan_admin" rows="4" required
                                              placeholder="{{ $aksi === 'tolak' ? 'Jelaskan mengapa komplain ditolak' : 'Mis. komplain diterima, barang akan kami periksa' }}">{{ old('tanggapan_admin') }}</textarea>
                                    @error('tanggapan_admin') <div class="error">{{ $message }}</div> @enderror
                                </div>
                                <div class="baris-tombol sama">
                                    <a href="{{ $url() }}" class="btn btn-outline btn-lg">Batal</a>
                                    <button type="submit" class="btn {{ $aksi === 'tolak' ? 'btn-danger' : 'btn-primary' }} btn-lg">{{ $aksi === 'tolak' ? 'Tolak komplain' : 'Proses komplain' }}</button>
                                </div>
                                @if ($aksi === 'tolak')
                                    <p class="small muted" style="margin-top:10px">Komplain yang ditolak langsung selesai dan tidak dapat diubah lagi.</p>
                                @endif
                            </form>
                        @else
                            <p class="small muted" style="margin-bottom:10px">Komplain baru. Pilih tindakan:</p>
                            <div class="baris-tombol sama">
                                <a href="{{ $url('tolak') }}" class="btn btn-danger btn-lg">Tolak</a>
                                <a href="{{ $url('proses') }}" class="btn btn-primary btn-lg">Proses</a>
                            </div>
                        @endif

                    @elseif ($tinjau->status_komplain === 'Diproses')
                        @if ($aksi === 'refund' && ! $tinjau->solusi)
                            <form method="POST" action="{{ route('admin.komplain.refund', $tinjau) }}" enctype="multipart/form-data">
                                @csrf
                                <div class="field">
                                    <label for="nominal_refund">Nominal refund (Rp)</label>
                                    <input type="text" inputmode="numeric" id="nominal_refund" name="nominal_refund" required
                                           value="{{ old('nominal_refund', (int) round((float) $tinjau->pesanan->total)) }}">
                                    <div class="small muted" style="margin-top:4px">Total pesanan: Rp {{ number_format((float) $tinjau->pesanan->total, 0, ',', '.') }}</div>
                                    @error('nominal_refund') <div class="error">{{ $message }}</div> @enderror
                                </div>
                                <div class="field">
                                    <label for="bukti_refund">Bukti transfer pengembalian dana</label>
                                    <input type="file" id="bukti_refund" name="bukti_refund" accept=".jpg,.jpeg,.png,.pdf" required>
                                    @error('bukti_refund') <div class="error">{{ $message }}</div> @enderror
                                </div>
                                <div class="field">
                                    <label for="keterangan_selesai">Keterangan untuk klien</label>
                                    <textarea id="keterangan_selesai" name="keterangan_selesai" rows="3" required placeholder="Mis. dana sudah ditransfer ke rekening perusahaan Anda">{{ old('keterangan_selesai') }}</textarea>
                                    @error('keterangan_selesai') <div class="error">{{ $message }}</div> @enderror
                                </div>
                                <div class="baris-tombol sama">
                                    <a href="{{ $url() }}" class="btn btn-outline btn-lg">Batal</a>
                                    <button type="submit" class="btn btn-primary btn-lg">Simpan refund & selesai</button>
                                </div>
                            </form>
                        @elseif ($aksi === 'kirim-ulang' && ! $tinjau->solusi)
                            <form method="POST" action="{{ route('admin.komplain.kirim-ulang', $tinjau) }}">
                                @csrf
                                <div class="field">
                                    <label for="catatan">Hasil pengecekan / barang yang dikirim ulang</label>
                                    <textarea id="catatan" name="catatan" rows="4" required placeholder="Mis. sudah dicek, 2.000 pcs seal cacat diganti baru">{{ old('catatan') }}</textarea>
                                    @error('catatan') <div class="error">{{ $message }}</div> @enderror
                                </div>
                                <div class="baris-tombol sama">
                                    <a href="{{ $url() }}" class="btn btn-outline btn-lg">Batal</a>
                                    <button type="submit" class="btn btn-primary btn-lg">Lanjut ke pengiriman</button>
                                </div>
                                <p class="small muted" style="margin-top:10px">Barang akan muncul di menu Pengiriman dengan jenis "Kirim ulang", terpisah dari pengiriman pesanan awal.</p>
                            </form>
                        @elseif ($aksi === 'selesai' && $tinjau->bisaDiselesaikan())
                            <form method="POST" action="{{ route('admin.komplain.selesai', $tinjau) }}">
                                @csrf
                                <div class="field">
                                    <label for="keterangan_selesai">Keterangan penyelesaian</label>
                                    <textarea id="keterangan_selesai" name="keterangan_selesai" rows="4" required placeholder="Jelaskan bagaimana komplain diselesaikan">{{ old('keterangan_selesai') }}</textarea>
                                    @error('keterangan_selesai') <div class="error">{{ $message }}</div> @enderror
                                </div>
                                <div class="baris-tombol sama">
                                    <a href="{{ $url() }}" class="btn btn-outline btn-lg">Batal</a>
                                    <button type="submit" class="btn btn-primary btn-lg">Tandai selesai</button>
                                </div>
                                <p class="small muted" style="margin-top:10px">Komplain yang sudah selesai tidak dapat diubah lagi.</p>
                            </form>
                        @elseif (! $tinjau->solusi)
                            <p class="small muted" style="margin-bottom:10px">Pilih penyelesaian komplain:</p>
                            <div style="display:grid;gap:8px">
                                <a href="{{ $url('refund') }}" class="btn btn-outline btn-lg">Refund dana</a>
                                <a href="{{ $url('kirim-ulang') }}" class="btn btn-outline btn-lg">Kirim ulang barang</a>
                                <a href="{{ $url('selesai') }}" class="btn btn-primary btn-lg">Selesai</a>
                            </div>
                        @elseif ($tinjau->bisaDiselesaikan())
                            <p class="small muted" style="margin-bottom:10px">Barang kirim ulang sudah sampai di klien.</p>
                            <a href="{{ $url('selesai') }}" class="btn btn-primary btn-lg btn-block">Selesai</a>
                        @else
                            <p class="small muted">Menunggu barang kirim ulang sampai di klien. Tombol Selesai muncul setelah barang ditandai sudah sampai di menu Pengiriman.</p>
                        @endif

                    @else
                        <p class="small muted" style="margin-top:6px">Komplain ini sudah {{ strtolower($tinjau->status_komplain) }}{{ $tinjau->tanggal_selesai ? ' pada '.$tinjau->tanggal_selesai->translatedFormat('d M Y H.i') : '' }} dan tidak dapat diubah.</p>
                    @endif

                    @if ($tinjau->admin)
                        <p class="small muted" style="margin-top:12px">Ditangani oleh {{ $tinjau->admin->nama_admin }}</p>
                    @endif
                </div>
            </div>
        </div>
    @endif
@endsection
