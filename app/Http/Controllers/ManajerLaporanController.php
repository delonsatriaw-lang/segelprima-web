<?php

namespace App\Http\Controllers;

use App\Models\LaporanPenjualan;
use App\Models\Pesanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * ManajerLaporan (class diagram): +membuatLaporanPenjualan() +unduhLaporan()
 * Laporan_Penjualan (class diagram): +buatLaporan() +unduhLaporan()
 * Halaman admin: MenuLaporanPenjualan (tampilFormLaporan, tampilHasilLaporan)
 *
 * Penjualan dihitung dari pesanan yang pembayarannya sudah diterima
 * (status Diproses, Dikirim, Diterima, Selesai) berdasarkan tanggal_pesan.
 */
class ManajerLaporanController extends Controller
{
    public function tampilFormLaporan(Request $request)
    {
        $awal = $request->query('tanggal_mulai', now()->startOfMonth()->toDateString());
        $akhir = $request->query('tanggal_akhir', now()->endOfMonth()->toDateString());

        try {
            $ringkasan = $this->hitung(Carbon::parse($awal), Carbon::parse($akhir));
        } catch (\Throwable $e) {
            $ringkasan = ['total' => 0, 'jumlah' => 0, 'pesanan' => collect()];
        }

        return view('admin.laporan.index', [
            'awal' => $awal,
            'akhir' => $akhir,
            'ringkasan' => $ringkasan,
            'riwayat' => LaporanPenjualan::with('admin')->orderByDesc('id_laporan')->take(10)->get(),
        ]);
    }

    /** membuatLaporanPenjualan(): simpan data laporan + buat file sesuai format */
    public function membuatLaporanPenjualan(Request $request)
    {
        $data = $request->validate([
            'tanggal_mulai' => 'required|date',
            'tanggal_akhir' => 'required|date|after_or_equal:tanggal_mulai',
            'format_file' => 'required|in:PDF,Excel',
        ], [], [
            'tanggal_mulai' => 'Tanggal mulai',
            'tanggal_akhir' => 'Tanggal akhir',
            'format_file' => 'Format laporan',
        ]);

        $awal = Carbon::parse($data['tanggal_mulai'])->startOfDay();
        $akhir = Carbon::parse($data['tanggal_akhir'])->startOfDay();
        $hasil = $this->hitung($awal, $akhir);

        $laporan = LaporanPenjualan::create([
            'id_admin' => auth('admin')->id(),
            'periode_awal' => $awal->toDateString(),
            'periode_akhir' => $akhir->toDateString(),
            'total_penjualan' => $hasil['total'],
            'jumlah_pesanan' => $hasil['jumlah'],
            'tanggal_dibuat' => now(),
            'format_file' => $data['format_file'],
        ]);

        // File hanya arsip: kegagalan menyimpannya tidak boleh menggagalkan pembuatan laporan
        try {
            $laporan->update(['file_laporan' => $this->simpanFile($laporan, $data['format_file'] === 'PDF' ? 'pdf' : 'excel')]);
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan file laporan: '.$e->getMessage(), ['id_laporan' => $laporan->id_laporan]);
        }

        return redirect()->route('admin.laporan.show', $laporan);
    }

    public function tampilHasilLaporan(LaporanPenjualan $laporan)
    {
        $hasil = $this->hitung($laporan->periode_awal, $laporan->periode_akhir);

        return view('admin.laporan.show', [
            'laporan' => $laporan,
            'pesanan' => $hasil['pesanan'],
            'grafik' => $this->grafik($laporan->periode_awal, $laporan->periode_akhir, $hasil['pesanan']),
        ]);
    }

    /**
     * unduhLaporan(): file dibuat saat diminta lalu langsung dikirim ke peramban,
     * tanpa membaca dari disk (disk server hosting bisa kosong setelah deploy ulang).
     */
    public function unduhLaporan(LaporanPenjualan $laporan, string $format)
    {
        try {
            $isi = $this->buatIsi($laporan, $format);
        } catch (\Throwable $e) {
            Log::error('Gagal membuat file laporan '.$format.': '.$e->getMessage(), ['id_laporan' => $laporan->id_laporan]);

            return redirect()->route('admin.laporan.show', $laporan)
                ->with('error', 'Laporan belum dapat diunduh. Silakan coba lagi.');
        }

        return response($isi, 200, [
            'Content-Type' => $format === 'pdf' ? 'application/pdf' : 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$this->namaFile($laporan, $format).'"',
            'Content-Length' => strlen($isi),
        ]);
    }

    public function hapusLaporan(LaporanPenjualan $laporan)
    {
        return $this->hapusData($laporan, route('admin.laporan.index'), function (LaporanPenjualan $l) {
            Storage::disk('public')->delete([
                'laporan/laporan-'.$l->id_laporan.'.pdf',
                'laporan/laporan-'.$l->id_laporan.'.xls',
            ]);
        });
    }

    /* ---------------------------------------------------------------- */

    /** buatLaporan(): hitung total penjualan & jumlah pesanan dalam periode */
    private function hitung(Carbon $awal, Carbon $akhir): array
    {
        $pesanan = Pesanan::with(['klien', 'detail.produk'])
            ->whereIn('status_pesanan', Pesanan::STATUS_TERJUAL)
            ->whereBetween('tanggal_pesan', [$awal->toDateString(), $akhir->toDateString()])
            ->orderBy('tanggal_pesan')->orderBy('id_pesanan')
            ->get();

        return [
            'total' => $pesanan->sum(fn ($p) => $p->total),
            'jumlah' => $pesanan->count(),
            'pesanan' => $pesanan,
        ];
    }

    /** Data grafik batang: per minggu bila periode <= 62 hari, selain itu per bulan */
    private function grafik(Carbon $awal, Carbon $akhir, $pesanan): array
    {
        $batang = [];
        $perMinggu = $awal->diffInDays($akhir) <= 62;
        $mulai = $awal->copy();

        while ($mulai->lte($akhir)) {
            $selesai = $perMinggu ? $mulai->copy()->addDays(6) : $mulai->copy()->endOfMonth();
            if ($selesai->gt($akhir)) {
                $selesai = $akhir->copy();
            }

            $nilai = $pesanan->filter(fn ($p) => $p->tanggal_pesan->between($mulai, $selesai))->sum(fn ($p) => $p->total);
            $batang[] = [
                'label' => $perMinggu ? $mulai->format('j').'–'.$selesai->translatedFormat('j M') : $mulai->translatedFormat('M Y'),
                'nilai' => $nilai,
            ];

            $mulai = $perMinggu ? $mulai->copy()->addDays(7) : $mulai->copy()->startOfMonth()->addMonth();
        }

        return $batang;
    }

    /** Membuat isi file: PDF (dompdf) atau Excel (.xls berbasis tabel HTML) */
    private function buatIsi(LaporanPenjualan $laporan, string $format): string
    {
        $hasil = $this->hitung($laporan->periode_awal, $laporan->periode_akhir);
        $data = ['laporan' => $laporan, 'pesanan' => $hasil['pesanan']];

        if ($format === 'pdf') {
            // dompdf menyimpan cache font di storage/fonts; foldernya dipastikan ada
            File::ensureDirectoryExists(storage_path('fonts'));

            return Pdf::loadView('admin.laporan.pdf', $data)->setPaper('a4', 'portrait')->output();
        }

        return view('admin.laporan.excel', $data)->render();
    }

    /** Menyimpan arsip file laporan di storage/app/public/laporan */
    private function simpanFile(LaporanPenjualan $laporan, string $format): string
    {
        $path = 'laporan/laporan-'.$laporan->id_laporan.($format === 'pdf' ? '.pdf' : '.xls');
        Storage::disk('public')->put($path, $this->buatIsi($laporan, $format));

        return $path;
    }

    private function namaFile(LaporanPenjualan $laporan, string $format): string
    {
        return 'laporan-penjualan-'.$laporan->periode_awal->format('Ymd').'-'.$laporan->periode_akhir->format('Ymd')
            .($format === 'pdf' ? '.pdf' : '.xls');
    }
}
