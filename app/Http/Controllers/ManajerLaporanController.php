<?php

namespace App\Http\Controllers;

use App\Models\LaporanPenjualan;
use App\Models\Pesanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * ManajerLaporan (class diagram): +membuatLaporanPenjualan() +unduhLaporan()
 * Laporan_Penjualan (class diagram): +buatLaporan() +unduhLaporan()
 * Halaman admin: MenuLaporanPenjualan (tampilFormLaporan, tampilHasilLaporan)
 *
 * Penjualan dihitung dari pesanan yang pembayarannya sudah diterima
 * (status Diproses, Dikirim, Diterima, Selesai) berdasarkan tanggal_pesan.
 * Laporan juga memuat grafik manajemen: 5 produk terlaris (pcs terjual & nilai penjualan)
 * dan 5 Klien yang paling sering memesan (jumlah pesanan & total belanja) pada periode yang sama.
 * Ringkasan laporan (total & jumlah) selalu diselaraskan dengan rincian pesanan saat ditampilkan,
 * sehingga angka ringkasan, rincian, grafik, dan berkas unduhan tidak pernah berbeda.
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

        $riwayat = LaporanPenjualan::with('admin')->orderByDesc('id_laporan')->take(10)->get();
        $riwayat->each(fn (LaporanPenjualan $l) => $this->selaraskan($l));

        return view('admin.laporan.index', [
            'awal' => $awal,
            'akhir' => $akhir,
            'ringkasan' => $ringkasan,
            'riwayat' => $riwayat,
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

        $laporan->update(['file_laporan' => $this->simpanFile($laporan, $data['format_file'] === 'PDF' ? 'pdf' : 'excel')]);

        return redirect()->route('admin.laporan.show', $laporan);
    }

    public function tampilHasilLaporan(LaporanPenjualan $laporan)
    {
        $hasil = $this->selaraskan($laporan);

        return view('admin.laporan.show', [
            'laporan' => $laporan,
            'pesanan' => $hasil['pesanan'],
            'grafik' => $this->grafik($laporan->periode_awal, $laporan->periode_akhir, $hasil['pesanan']),
            'peringkat' => $this->peringkat($hasil['pesanan']),
        ]);
    }

    /** unduhLaporan(): file yang tersimpan dipakai; format lain dibuat saat diminta */
    public function unduhLaporan(LaporanPenjualan $laporan, string $format)
    {
        $this->selaraskan($laporan);
        $formatTersimpan = $laporan->format_file === 'PDF' ? 'pdf' : 'excel';
        $path = $laporan->file_laporan;

        if ($format !== $formatTersimpan || ! $path || ! Storage::disk('public')->exists($path)) {
            $path = $this->simpanFile($laporan, $format);
            if ($format === $formatTersimpan) {
                $laporan->update(['file_laporan' => $path]);
            }
        }

        return Storage::disk('public')->download($path, $this->namaFile($laporan, $format));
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

    /**
     * Menyamakan total & jumlah pesanan yang tersimpan dengan data pesanan terkini pada periode laporan
     * (mis. ada pesanan yang baru dibayar atau dibatalkan setelah laporan dibuat). Bila berubah,
     * berkas laporan lama dihapus agar dibuat ulang dengan angka yang sama saat diunduh.
     */
    private function selaraskan(LaporanPenjualan $laporan): array
    {
        $hasil = $this->hitung($laporan->periode_awal, $laporan->periode_akhir);

        if ((float) $laporan->total_penjualan !== (float) $hasil['total'] || (int) $laporan->jumlah_pesanan !== (int) $hasil['jumlah']) {
            if ($laporan->file_laporan) {
                Storage::disk('public')->delete($laporan->file_laporan);
            }
            $laporan->update([
                'total_penjualan' => $hasil['total'],
                'jumlah_pesanan' => $hasil['jumlah'],
                'file_laporan' => null,
            ]);
        }

        return $hasil;
    }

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

    /**
     * Grafik manajemen: produk terlaris dan Klien yang paling sering memesan pada periode laporan.
     * Produk dikelompokkan berdasarkan nama produk yang tersimpan di detail pesanan (salinan saat dipesan),
     * sehingga peringkat tetap benar walaupun data master produk diubah atau dihapus.
     */
    private function peringkat($pesanan, int $batas = 5): array
    {
        $produk = $pesanan->flatMap(fn ($p) => $p->detail)
            ->groupBy(fn ($d) => $d->nama_produk ?? 'Produk')
            ->map(fn ($baris, $nama) => [
                'nama' => $nama,
                'pcs' => (int) $baris->sum('jumlah_order'),
                'nilai' => (float) $baris->sum(fn ($d) => $d->hitungSubtotal()),
            ])
            ->sort(fn ($a, $b) => [$b['pcs'], $b['nilai']] <=> [$a['pcs'], $a['nilai']])
            ->values()->take($batas)->all();

        $klien = $pesanan->groupBy('id_klien')
            ->map(fn ($baris) => [
                'nama' => optional($baris->first()->klien)->nama_perusahaan ?? 'Klien terhapus',
                'pesanan' => $baris->count(),
                'nilai' => (float) $baris->sum(fn ($p) => $p->total),
            ])
            ->sort(fn ($a, $b) => [$b['pesanan'], $b['nilai']] <=> [$a['pesanan'], $a['nilai']])
            ->values()->take($batas)->all();

        return ['produk' => $produk, 'klien' => $klien];
    }

    /** Membuat file PDF (dompdf) atau Excel (.xls berbasis tabel HTML) di storage/app/public/laporan */
    private function simpanFile(LaporanPenjualan $laporan, string $format): string
    {
        $hasil = $this->hitung($laporan->periode_awal, $laporan->periode_akhir);
        $data = ['laporan' => $laporan, 'pesanan' => $hasil['pesanan'], 'peringkat' => $this->peringkat($hasil['pesanan'])];

        if ($format === 'pdf') {
            $path = 'laporan/laporan-'.$laporan->id_laporan.'.pdf';
            $isi = Pdf::loadView('admin.laporan.pdf', $data)->setPaper('a4', 'portrait')->output();
        } else {
            $path = 'laporan/laporan-'.$laporan->id_laporan.'.xls';
            $isi = view('admin.laporan.excel', $data)->render();
        }

        Storage::disk('public')->put($path, $isi);

        return $path;
    }

    private function namaFile(LaporanPenjualan $laporan, string $format): string
    {
        return 'laporan-penjualan-'.$laporan->periode_awal->format('Ymd').'-'.$laporan->periode_akhir->format('Ymd')
            .($format === 'pdf' ? '.pdf' : '.xls');
    }
}
