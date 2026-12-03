@extends('layouts.admin')
@section('title', 'Kelola Pesanan')
@section('judul', 'Kelola Pesanan')
@section('sub', 'Pantau dan perbarui status pesanan.')

@section('content')
    <form method="GET" action="{{ route('admin.pesanan.index') }}" class="baris-aksi" style="gap:10px;justify-content:space-between;align-items:flex-start;flex-wrap:wrap">
        @include('partials.filter-tindakan', [
            'jumlah' => $jumlahTindakan, 'aktif' => $perlu,
            'urlSemua' => route('admin.pesanan.index', array_filter(['status' => $status])),
            'urlTindakan' => route('admin.pesanan.index', ['perlu' => 1]),
        ])
        @if ($perlu) <input type="hidden" name="perlu" value="1"> @endif
        <select name="status" class="input" style="width:240px;margin-left:auto" data-auto-submit>
            <option value="">Semua status</option>
            @foreach (\App\Models\Pesanan::DAFTAR_STATUS as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </form>

    <div class="tabel-wrap">
        <div class="tabel-scroll">
            <table class="tabel">
                <thead><tr><th>No.</th><th>Klien</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($items as $p)
                    @php $tindakan = $p->tindakanAdmin('pesanan'); @endphp
                    <tr class="{{ $kelola && $kelola->id_pesanan === $p->id_pesanan ? 'aktif' : '' }} {{ $tindakan ? 'perlu-tindakan' : '' }}">
                        <td>{{ $p->nomor }}</td>
                        <td>{{ $p->klien->nama_perusahaan ?? '-' }}</td>
                        <td>{{ $p->tanggal_pesan->translatedFormat('d M Y') }}</td>
                        <td>{{ $p->hargaSudahDitetapkan() ? 'Rp '.number_format($p->total, 0, ',', '.') : '-' }}</td>
                        <td>@include('partials.badge', ['status' => $p->status_pesanan])@include('partials.tindakan')</td>
                        <td><a href="{{ route('admin.pesanan.index', array_filter(['kelola' => $p->id_pesanan, 'status' => $status, 'perlu' => $perlu ? 1 : null, 'page' => request('page')])) }}#kelola" class="btn btn-outline btn-sm">Kelola</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="kosong">{{ $perlu ? 'Tidak ada pesanan yang menunggu tindakan.' : 'Belum ada pesanan.' }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $items->links('partials.pagination') }}

    @if ($kelola)
        <div class="panel" id="kelola">
            <div class="panel-judul">
                <span>Kelola {{ $kelola->nomor }} · {{ $kelola->klien->nama_perusahaan ?? '-' }}</span>
                @include('partials.badge', ['status' => $kelola->status_pesanan])
            </div>
            <div class="form-samping" style="--sisi:330px">
                <div>
                    @foreach ($kelola->detail as $d)
                        <div class="item-ringkas rinci">
                            <div class="thumb kecil">@include('partials.foto-produk', ['produk' => $d])</div>
                            <div class="item-isi">
                                <strong>{{ $d->nama_produk ?? 'Produk' }} × @angka($d->jumlah_order) pcs</strong>
                                <small>{{ $d->spesifikasi }}</small>
                                @if ($d->file_logo)
                                    <div class="logo-klien">
                                        <span class="logo-klien-label">Logo dari klien (untuk dicetak)</span>
                                        @if ($d->logo_url)
                                        <div class="logo-klien-baris">
                                            <a href="{{ $d->logo_url }}" target="_blank" rel="noopener" class="logo-klien-gambar" title="Buka logo ukuran penuh">
                                                <img src="{{ $d->logo_url }}" alt="Logo klien">
                                            </a>
                                            <a href="{{ $d->logo_url }}" download class="btn btn-outline btn-sm">Unduh logo</a>
                                        </div>
                                        @else
                                            <small class="muted" style="display:block">{{ \App\Support\Berkas::HILANG }}</small>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach

                    {{-- Harga satuan, subtotal, dan total dalam daftar rincian --}}
                    @if ($kelola->hargaSudahDitetapkan())
                        @include('partials.rincian-harga', ['pesanan' => $kelola])
                    @endif

                    {{-- Penawaran harga: Admin mengisi harga per pcs sesuai keputusan Owner --}}
                    @if ($kelola->status_pesanan === \App\Models\Pesanan::MENUNGGU_HARGA)
                        <form method="POST" action="{{ route('admin.pesanan.harga', $kelola) }}" class="panel" style="margin-top:18px;padding:18px"
                              data-konfirmasi-judul="Terbitkan faktur?" data-konfirmasi="Harga akan disimpan dan faktur diterbitkan. Klien akan menerima notifikasi dan email berisi faktur." data-konfirmasi-tombol="Ya, terbitkan">
                            @csrf
                            @method('PATCH')
                            <h3 class="card-title" style="margin-bottom:6px">Tetapkan harga</h3>
                            @foreach ($kelola->detail as $d)
                                <div class="field">
                                    <label for="harga_{{ $d->id_detail }}">Harga per pcs (sesuai keputusan Owner) — {{ $d->nama_produk ?? 'Produk' }} × @angka($d->jumlah_order) pcs</label>
                                    <input type="number" id="harga_{{ $d->id_detail }}" name="harga_satuan[{{ $d->id_detail }}]" min="1" step="any" required
                                           value="{{ old('harga_satuan.'.$d->id_detail) }}" placeholder="Rp per pcs">
                                    @error('harga_satuan.'.$d->id_detail) <div class="error">{{ $message }}</div> @enderror
                                </div>
                            @endforeach
                            <button type="submit" class="btn btn-primary">Simpan harga &amp; terbitkan faktur</button>
                        </form>
                    @endif
                    <div class="grid-2 info-grid" style="margin-top:18px">
                        <div class="info-kv"><div class="k">Alamat pengiriman</div><div class="v">{{ $kelola->alamat_pengiriman }}</div></div>
                        <div class="info-kv"><div class="k">Kontak klien</div><div class="v">{{ $kelola->klien->contact_person ?? '-' }} · {{ $kelola->klien->nomor_telepon ?? '' }}</div></div>
                        <div class="info-kv"><div class="k">Catatan</div><div class="v" style="white-space:pre-line">{{ $kelola->catatan ?: '-' }}</div></div>
                        <div class="info-kv"><div class="k">Total</div><div class="v besar">{{ $kelola->hargaSudahDitetapkan() ? 'Rp '.number_format($kelola->total, 0, ',', '.') : 'Harga belum ditetapkan' }}</div></div>
                        <div class="info-kv"><div class="k">Bukti transfer</div><div class="v">
                            @if ($kelola->bukti_transfer_url)
                                <a href="{{ $kelola->bukti_transfer_url }}" target="_blank" rel="noopener">Lihat bukti</a>
                                @if ($kelola->tanggal_bukti_transfer) · {{ $kelola->tanggal_bukti_transfer->translatedFormat('d M Y H.i') }} @endif
                            @else
                                {{ $kelola->bukti_transfer ? \App\Support\Berkas::HILANG : 'Belum ada' }}
                            @endif
                        </div></div>
                        <div class="info-kv"><div class="k">Pengiriman</div><div class="v">
                            @if ($kelola->pengiriman)
                                {{ $kelola->pengiriman->ekspedisi }} · {{ $kelola->pengiriman->tanggal_kirim->translatedFormat('d M Y') }}
                            @elseif ($kelola->status_pesanan === 'Diproses')
                                <a href="{{ route('admin.pengiriman.index', ['pesanan' => $kelola->id_pesanan]) }}">Isi data pengiriman</a>
                            @else
                                -
                            @endif
                        </div></div>
                    </div>
                </div>
                <div>
                    <div class="info-kv">
                        <div class="k">Status pesanan</div>
                        <div class="v">@include('partials.badge', ['status' => $kelola->status_pesanan])</div>
                    </div>

                    {{-- Dokumen --}}
                    <div class="info-kv">
                        <div class="k">Dokumen</div>
                        <div style="display:grid;gap:8px;margin-top:6px">
                            <a href="{{ route('admin.pesanan.surat', $kelola) }}" class="btn btn-outline btn-sm">Unduh Surat Pemesanan</a>
                            @if ($kelola->nomor_faktur)
                                <a href="{{ route('admin.pesanan.faktur', $kelola) }}" class="btn btn-outline btn-sm">Unduh Faktur</a>
                            @endif
                        </div>
                    </div>

                    {{-- Verifikasi bukti transfer --}}
                    @if ($kelola->status_pesanan === \App\Models\Pesanan::MENUNGGU_VERIFIKASI)
                        <div class="info-kv">
                            <div class="k">Bukti transfer klien</div>
                            @if ($kelola->bukti_transfer_url)
                                <a href="{{ $kelola->bukti_transfer_url }}" target="_blank" rel="noopener" class="bukti" style="text-decoration:none;min-height:0">
                                    @if ($kelola->bukti_transfer_pdf)
                                        Bukti transfer (PDF)<br>Klik untuk membuka
                                    @else
                                        <img src="{{ $kelola->bukti_transfer_url }}" alt="Bukti transfer" style="max-height:240px">
                                    @endif
                                </a>
                            @endif
                            <div class="hint">Total tagihan: @rupiah($kelola->total)</div>
                        </div>

                        <form method="POST" action="{{ route('admin.pesanan.verifikasi-pembayaran', $kelola) }}"
                              data-konfirmasi-judul="Setujui pembayaran?" data-konfirmasi="Status pesanan menjadi Diproses dan Klien menerima email konfirmasi pembayaran." data-konfirmasi-tombol="Ya, setujui">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-primary btn-block">Setujui pembayaran</button>
                        </form>

                        <form method="POST" action="{{ route('admin.pesanan.tolak-pembayaran', $kelola) }}" style="margin-top:16px"
                              data-konfirmasi-judul="Tolak bukti transfer?" data-konfirmasi="Status pesanan menjadi Pembayaran Ditolak. Klien akan menerima notifikasi dan email berisi alasan penolakan." data-konfirmasi-tombol="Ya, tolak" data-konfirmasi-bahaya>
                            @csrf
                            @method('PATCH')
                            <div class="field">
                                <label for="catatan_verifikasi">Alasan penolakan <span style="color:#b3261e">*</span> (wajib diisi)</label>
                                <textarea id="catatan_verifikasi" name="catatan_verifikasi" rows="3" minlength="5" maxlength="500" required
                                          placeholder="Mis. nominal transfer tidak sesuai faktur">{{ old('catatan_verifikasi') }}</textarea>
                                @error('catatan_verifikasi') <div class="error">{{ $message }}</div> @enderror
                            </div>
                            <button type="submit" class="btn btn-danger btn-block">Tolak bukti transfer</button>
                        </form>
                        <div style="height:16px"></div>
                    @elseif ($kelola->pembayaranDitolak())
                        <div class="info-kv"><div class="k">Alasan penolakan pembayaran</div><div class="v" style="white-space:pre-line">{{ $kelola->catatan_verifikasi ?: '-' }}</div>
                            <div class="hint">Menunggu Klien mengunggah ulang bukti transfer (atau membatalkan pesanan).</div></div>
                    @endif

                    {{-- Pesanan dibatalkan Klien: alasan + pengembalian dana --}}
                    @if ($kelola->status_pesanan === \App\Models\Pesanan::DIBATALKAN)
                        <div class="info-kv">
                            <div class="k">Dibatalkan oleh Klien</div>
                            <div class="v" style="white-space:pre-line">{{ $kelola->alasan_pembatalan ?: '-' }}</div>
                            @if ($kelola->tanggal_pembatalan)
                                <div class="hint">{{ $kelola->tanggal_pembatalan->translatedFormat('d M Y H.i') }}</div>
                            @endif
                        </div>

                        @if ($kelola->status_refund === \App\Models\Pesanan::REFUND_MENUNGGU)
                            <div class="alert {{ $kelola->refundTerlambat() ? 'alert-error' : 'alert-kuning' }}" style="margin:0 0 14px">
                                <strong>Dana harus dikembalikan{{ $kelola->refundTerlambat() ? ' — sudah melewati batas!' : '' }}</strong><br>
                                Jumlah: @rupiah($kelola->total)<br>
                                Batas: {{ $kelola->batas_refund->translatedFormat('d M Y H.i') }} (1x24 jam)
                            </div>
                            <form method="POST" action="{{ route('admin.pesanan.pengembalian-dana', $kelola) }}" enctype="multipart/form-data"
                                  data-konfirmasi-judul="Dana sudah dikembalikan?" data-konfirmasi="Pastikan transfer pengembalian dana ke Klien sudah dilakukan. Klien akan menerima notifikasi dan email." data-konfirmasi-tombol="Ya, sudah">
                                @csrf
                                @method('PATCH')
                                <div class="field">
                                    <label for="keterangan_refund">Keterangan pengembalian</label>
                                    <input type="text" id="keterangan_refund" name="keterangan_refund" maxlength="255" required
                                           value="{{ old('keterangan_refund') }}" placeholder="Mis. transfer ke rekening klien, ref. 12345">
                                    @error('keterangan_refund') <div class="error">{{ $message }}</div> @enderror
                                </div>
                                <div class="field">
                                    <label for="bukti_refund">Bukti transfer pengembalian (opsional)</label>
                                    <input type="file" id="bukti_refund" name="bukti_refund" accept=".jpg,.jpeg,.png,.pdf">
                                    @error('bukti_refund') <div class="error">{{ $message }}</div> @enderror
                                </div>
                                <button type="submit" class="btn btn-primary btn-block">Dana sudah dikembalikan</button>
                            </form>
                            <div style="height:16px"></div>
                        @elseif ($kelola->status_refund === \App\Models\Pesanan::REFUND_SELESAI)
                            <div class="info-kv">
                                <div class="k">Pengembalian dana</div>
                                <div class="v">@include('partials.badge', ['status' => $kelola->status_refund])</div>
                                <div class="hint">
                                    {{ $kelola->tanggal_refund?->translatedFormat('d M Y H.i') }} · {{ $kelola->keterangan_refund }}
                                    @if ($kelola->bukti_refund_url) · <a href="{{ $kelola->bukti_refund_url }}" target="_blank" rel="noopener">Lihat bukti</a> @endif
                                </div>
                            </div>
                        @else
                            <div class="info-kv"><div class="k">Pengembalian dana</div><div class="v">Tidak diperlukan (belum ada pembayaran)</div></div>
                        @endif
                    @endif
                </div>
        </div>
    @endif
@endsection
