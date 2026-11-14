<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Produk;
use App\Services\Ollama;
use App\Services\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * ManajerChatbot (class diagram): -modelFaq -modelProduk
 *   +menggunakanChatbot() +cariFAQProduk() +mintaJawaban()
 * Terhubung ke «External Service» Ollama (App\Services\Ollama).
 *
 * Alur jawaban:
 * 1. cariFAQProduk(): cari FAQ aktif & produk yang relevan dengan pertanyaan.
 * 2. mintaJawaban(): bila Ollama aktif, FAQ/produk tadi dikirim sebagai konteks ke Ollama.
 *    Bila Ollama tidak aktif / gagal, jawaban disusun langsung dari FAQ / data produk.
 * 3. Bila tidak ada yang relevan -> "Maaf, saya belum dapat menjawab itu."
 */
class ManajerChatbotController extends Controller
{
    /** Pembayaran HANYA lewat transfer bank sesuai faktur: jawaban baku agar tidak berubah-ubah (model AI kecil sering mengarang). */
    private const POLA_PEMBAYARAN = ['bayar', 'pembayaran', 'midtrans', 'qris', 'virtual account', 'ewallet', 'e-wallet', 'kartu kredit', 'transfer', 'faktur', 'rekening'];
    private const JAWABAN_PEMBAYARAN = 'Pembayaran dilakukan lewat transfer bank sesuai faktur yang diterbitkan setelah harga dikonfirmasi. '
        .'Unggah bukti transfer di halaman pesanan untuk diverifikasi tim kami.';

    /** Harga tidak ditampilkan ke klien: pertanyaan harga dijawab baku (harga dikonfirmasi setelah pesanan diajukan). */
    private const POLA_HARGA = ['harga', 'biaya', 'tarif', 'rupiah', 'price', 'murah', 'diskon', 'nego'];

    private const SAPAAN = 'Halo! Ada yang bisa saya bantu soal seal tutup botol?';
    private const TIDAK_TAHU = 'Maaf, saya belum dapat menjawab itu.';
    private const PESAN_WA_HARGA = 'Halo ELID, saya ingin menanyakan harga seal tutup botol.';
    private const PESAN_WA_UMUM = 'Halo ELID, saya ingin bertanya tentang seal tutup botol.';
    private const MAKS_RIWAYAT = 30;

    private const KATA_UMUM = [
        'apa', 'apakah', 'yang', 'untuk', 'dan', 'atau', 'saja', 'ada', 'bisa', 'dengan', 'di', 'ke', 'dari',
        'saya', 'kami', 'mau', 'ingin', 'berapa', 'bagaimana', 'gimana', 'cara', 'ini', 'itu', 'tidak',
        'nya', 'pak', 'bu', 'kak', 'min', 'admin', 'tolong', 'mohon', 'info', 'tanya', 'dong', 'ya', 'kah',
        'seal', 'botol', 'tutup', 'elid', 'kalau', 'jika', 'gimana', 'kapan', 'sih', 'deh', 'apa', 'halo', 'hai', 'pakai', 'yang',
    ];

    /**
     * Pengetahuan dasar yang selalu tersedia (tanpa bergantung isi tabel FAQ).
     * Dipakai sebagai konteks tambahan untuk Ollama dan sebagai jawaban cadangan.
     * Format: [daftar potongan teks huruf kecil, jawaban]
     */
    private const PENGETAHUAN = [
        [['fungsi', 'kegunaan', 'manfaat', 'gunanya', 'untuk apa', 'buat apa'],
            'Seal tutup botol berfungsi menutup rapat mulut botol sehingga isi tidak bocor atau tumpah saat pengiriman, '
            .'terlindung dari debu dan kontaminasi, serta tetap segar lebih lama. Seal juga menjadi segel keaslian: '
            .'bila sudah terbuka, pembeli tahu kemasan pernah dibuka (tamper-evident).'],
        [['cara pesan', 'cara memesan', 'cara order', 'cara beli', 'bagaimana pesan', 'gimana pesan', 'cara checkout'],
            'Cara memesan: (1) buka menu Produk dan pilih produk (bahan, ukuran/diameter, warna), '
            .'(2) pilih metode penyegelan dan opsi cetak, isi jumlah minimal sesuai MOQ (unggah logo bila memilih cetak logo), lalu masukkan ke keranjang, (3) Checkout lalu konfirmasi pesanan, '
            .'surat pemesanan (PDF) dibuat otomatis, (4) tunggu penawaran harga dari tim kami; setelah harga ditetapkan, faktur diterbitkan, '
            .'(5) transfer bank sesuai faktur lalu unggah bukti transfer di halaman pesanan; pesanan diproses setelah pembayaran diverifikasi, lalu dikirim.'],
        [self::POLA_PEMBAYARAN, self::JAWABAN_PEMBAYARAN],
    ];

    private const SAPAAN_KATA = ['halo', 'hai', 'hi', 'hello', 'selamat', 'pagi', 'siang', 'sore', 'malam', 'assalamualaikum', 'permisi'];
    private const TERIMA_KASIH = ['terima kasih', 'makasih', 'thanks', 'thank you', 'terimakasih'];
    private const UJI_COBA = ['coba', 'tes', 'test', 'bisa ga', 'bisa gak', 'bisa nggak', 'bisa ngga', 'bisa kah', 'masih aktif', 'ada orang', 'online'];

    public function __construct(private Ollama $ollama)
    {
    }

    /** menggunakanChatbot(): tampilChatbot() */
    public function menggunakanChatbot()
    {
        return view('klien.chatbot', [
            'riwayat' => $this->riwayat(),
            'sapaan' => self::SAPAAN,
        ]);
    }

    /** kirimPertanyaan() -> tampilJawaban(). Dipanggil lewat fetch (JSON) maupun form biasa. */
    public function kirimPertanyaan(Request $request)
    {
        $data = $request->validate(['pertanyaan' => 'required|string|max:500'], [], ['pertanyaan' => 'Pertanyaan']);
        $pertanyaan = trim($data['pertanyaan']);

        $hasil = $this->mintaJawaban($pertanyaan);

        $riwayat = $this->riwayat();
        $riwayat[] = ['peran' => 'klien', 'teks' => $pertanyaan, 'jenis' => 'biasa'];
        $riwayat[] = ['peran' => 'bot', 'teks' => $hasil['jawaban'], 'jenis' => $hasil['jenis']];
        session(['chatbot' => array_slice($riwayat, -self::MAKS_RIWAYAT)]);

        if ($request->expectsJson()) {
            return response()->json($hasil);
        }

        return redirect()->route('chatbot');
    }

    public function reset()
    {
        session()->forget('chatbot');

        return redirect()->route('chatbot');
    }

    /* ---------------------------------------------------------------- */

    /** @return array{jawaban: string, jenis: string, sumber: string} */
    private function mintaJawaban(string $pertanyaan): array
    {
        // 0a) Pertanyaan harga: harga tidak ditampilkan, dijawab baku + arahan WhatsApp (tanpa lewat AI)
        if ($this->tanyaHarga($pertanyaan)) {
            return ['jawaban' => $this->jawabanHarga(), 'jenis' => 'biasa', 'sumber' => 'baku'];
        }

        // 0b) Pertanyaan singkat soal pembayaran: jawaban baku sesuai aplikasi (hanya transfer bank), tanpa lewat AI
        if ($this->tanyaPembayaran($pertanyaan)) {
            return ['jawaban' => self::JAWABAN_PEMBAYARAN, 'jenis' => 'biasa', 'sumber' => 'baku'];
        }

        // 1) AI (Ollama): kirim SELURUH FAQ aktif + produk aktif sebagai konteks (bukan hasil saringan kata kunci),
        //    ditambah riwayat percakapan. Jadi AI yang memahami maksud pertanyaan, termasuk kalimat bebas.
        if ($this->ollama->aktif()) {
            $jawaban = $this->ollama->kirimPrompt(
                $this->susunPrompt($pertanyaan, Faq::aktif()->get(), Produk::aktif()->orderBy('ukuran_mm')->get()),
                'Anda adalah Asisten ELID, layanan pelanggan PT Elid Inti Kemasan (produsen seal tutup botol untuk klien perusahaan). '
                .'Jawab dalam Bahasa Indonesia yang ramah dan singkat (maksimal 5 kalimat). '
                .'Sumber utama: KONTEKS (FAQ, produk, pengetahuan dasar). Untuk pertanyaan umum seputar seal tutup botol, kemasan, '
                .'bahan, fungsi, atau cara kerjanya, Anda BOLEH menjawab dengan pengetahuan umum yang benar. '
                .'Pahami maksud pertanyaan walau kalimatnya tidak baku atau typo. '
                .'Layanan ini khusus B2B (tidak melayani eceran); jumlah pesanan minimal sebesar MOQ. '
                .'JANGAN menyebut harga, tarif, biaya, atau hitungan total dalam bentuk apa pun. Jika ditanya harga, jawab bahwa harga dikonfirmasi tim kami '
                .'setelah pesanan diajukan (klien membuat pesanan lalu menunggu penawaran), atau klien dapat menghubungi WhatsApp kami. '
                .'Jangan mengarang stok atau kebijakan perusahaan yang tidak ada di konteks. '
                .'Pembayaran HANYA lewat transfer bank sesuai faktur yang diterbitkan setelah harga dikonfirmasi; bukti transfer diunggah di halaman pesanan untuk diverifikasi tim kami. '
                .'JANGAN menyebut Midtrans, virtual account, e-wallet, QRIS, kartu kredit, atau nama bank dan nomor rekening tertentu. '
                .'Sapaan, basa-basi, dan tes ("coba bisa ga") dibalas ramah dengan menawarkan bantuan. '
                .'Hanya bila pertanyaan sama sekali tidak berkaitan dengan seal/kemasan/pemesanan, atau menyangkut data perusahaan yang tidak ada di konteks, '
                .'balas persis: "'.self::TIDAK_TAHU.'"'
            );

            if ($jawaban) {
                // Dianggap "tidak tahu" hanya bila jawaban pendek yang memang berisi kalimat itu
                // (model sering menambah kalimat lain; jangan membuang jawaban yang sebenarnya berguna).
                $tidakTahu = mb_strlen($jawaban) <= mb_strlen(self::TIDAK_TAHU) + 40
                    && Str::contains(Str::lower($jawaban), Str::lower(rtrim(self::TIDAK_TAHU, '.')));

                if (! $tidakTahu) {
                    return ['jawaban' => $jawaban, 'jenis' => 'biasa', 'sumber' => 'ollama'];
                }
                // Ollama menjawab "tidak tahu": coba dulu cadangan lokal di bawah sebelum menyerah.
            }
        }

        // 2) Cadangan tanpa AI (Ollama mati / gagal / tidak tahu): sapaan, pengetahuan dasar, FAQ & produk
        if ($umum = $this->jawabanUmum($pertanyaan)) {
            return ['jawaban' => $umum, 'jenis' => 'biasa', 'sumber' => 'umum'];
        }

        ['faq' => $faq, 'produk' => $produk, 'cocokUkuran' => $cocokUkuran] = $this->cariFAQProduk($pertanyaan);

        if ($cocokUkuran && $produk->isNotEmpty()) {
            return ['jawaban' => $this->jawabanProduk($produk), 'jenis' => 'biasa', 'sumber' => 'produk'];
        }
        if ($faq->isNotEmpty()) {
            return ['jawaban' => $faq->first()->jawaban, 'jenis' => 'biasa', 'sumber' => 'faq'];
        }
        if ($produk->isNotEmpty()) {
            return ['jawaban' => $this->jawabanProduk($produk), 'jenis' => 'biasa', 'sumber' => 'produk'];
        }

        return ['jawaban' => $this->jawabanTidakTahu(), 'jenis' => 'tidak_tahu', 'sumber' => '-'];
    }

    /** Pertanyaan soal harga (maks. 20 kata) */
    private function tanyaHarga(string $pertanyaan): bool
    {
        $q = ' '.trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\- ]+/', ' ', Str::lower($pertanyaan)))).' ';

        return str_word_count($q) <= 20
            && collect(self::POLA_HARGA)->contains(fn ($k) => Str::contains($q, $k));
    }

    private function jawabanHarga(): string
    {
        return 'Harga dikonfirmasi tim kami setelah pesanan diajukan. Anda dapat membuat pesanan lalu menunggu penawaran, '
            .'atau tanya langsung via WhatsApp: '.WhatsApp::tautan(self::PESAN_WA_HARGA);
    }

    private function jawabanTidakTahu(): string
    {
        return self::TIDAK_TAHU.' Silakan tanya langsung via WhatsApp: '.WhatsApp::tautan(self::PESAN_WA_UMUM);
    }

    /** Pertanyaan pendek (maks. 8 kata) yang menyangkut cara/metode pembayaran */
    private function tanyaPembayaran(string $pertanyaan): bool
    {
        $q = ' '.trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9\- ]+/', ' ', Str::lower($pertanyaan)))).' ';

        // pertanyaan yang juga menyangkut topik lain (pengiriman, harga, komplain, dst.) diserahkan ke jalur biasa
        $topikLain = ['kirim', 'resi', 'harga', 'moq', 'ukuran', 'komplain', 'rusak', 'batal', 'kapan', 'lama', 'refund', 'gagal', 'status', 'expired'];

        return str_word_count($q) <= 8
            && collect(self::POLA_PEMBAYARAN)->contains(fn ($k) => Str::contains($q, $k))
            && ! collect($topikLain)->contains(fn ($k) => Str::contains($q, $k));
    }

    /** Sapaan, tes, terima kasih, dan pengetahuan dasar (tanpa AI). */
    private function jawabanUmum(string $pertanyaan): ?string
    {
        $q = ' '.trim(preg_replace('/[^a-z0-9 ]+/', ' ', Str::lower($pertanyaan))).' ';
        $q = preg_replace('/\s+/', ' ', $q);
        $mengandung = fn (array $daftar) => collect($daftar)->contains(fn ($k) => Str::contains($q, ' '.trim($k).' ') || (str_contains($k, ' ') && Str::contains($q, trim($k))));

        // Pengetahuan dasar lebih diutamakan: pertanyaan konkret dijawab dulu
        foreach (self::PENGETAHUAN as [$pola, $jawab]) {
            if (collect($pola)->contains(fn ($k) => Str::contains($q, trim($k)))) {
                return $jawab;
            }
        }
        if ($mengandung(self::TERIMA_KASIH)) {
            return 'Sama-sama! Kabari saya bila ada pertanyaan lain soal seal tutup botol.';
        }
        if ($mengandung(self::UJI_COBA) && str_word_count($q) <= 5) {
            return 'Bisa, saya siap membantu! Tanyakan soal bahan, ukuran, cara memesan, pembayaran, atau pengiriman seal.';
        }
        if ($mengandung(self::SAPAAN_KATA) && str_word_count($q) <= 4) {
            return self::SAPAAN;
        }

        return null;
    }

    /**
     * cariFAQProduk(): pencarian sederhana berbasis kata kunci.
     *
     * @return array{faq: Collection, produk: Collection, cocokUkuran: bool}
     */
    private function cariFAQProduk(string $pertanyaan): array
    {
        $kata = $this->kataPenting($pertanyaan);
        $angka = collect($kata)->filter(fn ($k) => is_numeric(str_replace(',', '.', $k)))
            ->map(fn ($k) => (float) str_replace(',', '.', $k))->values();

        // --- FAQ: skor kata kunci (bobot 3) + pertanyaan (bobot 1)
        $faq = Faq::aktif()->get()->map(function (Faq $f) use ($kata) {
            $kunci = collect(explode(',', Str::lower((string) $f->kata_kunci)))->map(fn ($k) => trim($k))->filter();
            $tanya = Str::lower($f->pertanyaan.' '.$f->kategori_faq);
            $jawab = Str::lower($f->jawaban);
            $skor = 0;
            foreach ($kata as $k) {
                foreach (array_unique([$k, $this->akarKata($k)]) as $v) {
                    if (strlen($v) < 3 && ! is_numeric($v)) {
                        continue;
                    }
                    if ($kunci->contains(fn ($kk) => $kk === $v || Str::contains($kk, $v) || (strlen($kk) >= 4 && Str::contains($v, $kk)))) {
                        $skor += 3;
                        break;
                    } elseif (Str::contains($tanya, $v)) {
                        $skor += 2;
                        break;
                    } elseif (Str::contains($jawab, $v)) {
                        $skor += 1;
                        break;
                    }
                }
            }
            $f->skor = $skor;

            return $f;
        })->filter(fn ($f) => $f->skor >= 1)->sortByDesc('skor')->take(3)->values();

        // --- Produk: cocok dengan ukuran (angka mm) atau nama bahan/warna/produk
        $produk = Produk::aktif()->get()
            ->filter(function (Produk $p) use ($kata, $angka) {
                if ($angka->contains(fn ($a) => abs($a - $p->ukuran_mm) < 0.01)) {
                    return true;
                }
                $teks = Str::lower($p->nama_produk.' '.$p->bahan.' '.$p->warna);
                $cocok = collect($kata)->filter(fn ($k) => strlen($k) >= 4 && ! is_numeric($k) && Str::contains($teks, $k))->count();
                $tanyaHarga = collect($kata)->contains(fn ($k) => in_array($k, ['produk', 'katalog', 'jenis', 'tersedia', 'grosir', 'beli'], true));

                return ($cocok >= 1 || $tanyaHarga) && $angka->isEmpty();
            })->take(6)->values();

        return ['faq' => $faq, 'produk' => $produk, 'cocokUkuran' => $angka->isNotEmpty() && $produk->isNotEmpty()];
    }

    /** Pangkas imbuhan sederhana: memesan -> pesan, dikirim -> kirim, pembayaran -> bayar. */
    private function akarKata(string $k): string
    {
        if (preg_match('/^(mem|pem)(.+)$/', $k, $m) && ! preg_match('/^(mem|pem)[bfpv]/', $k)) {
            $akar = 'p'.$m[2]; // memesan -> pesan, pemesanan -> pesanan (huruf p luruh)
        } else {
            $akar = preg_replace('/^(memper|member|mempe|meng|meny|men|mem|me|peng|peny|pen|pem|pe|ber|ter|di|ke|se)/', '', $k);
        }
        $akar = preg_replace('/(kan|an|nya|lah|kah|i)$/', '', $akar);

        return strlen($akar) >= 3 ? $akar : $k;
    }

    private function kataPenting(string $teks): array
    {
        $teks = Str::lower($teks);
        $teks = preg_replace('/(\d+)\s*mm/', '$1', $teks);
        $kata = preg_split('/[^a-z0-9,\.]+/', $teks, -1, PREG_SPLIT_NO_EMPTY);

        return collect($kata)
            ->map(fn ($k) => trim($k, '.,'))
            ->filter(fn ($k) => $k !== '' && ! in_array($k, self::KATA_UMUM, true) && (strlen($k) >= 2 || is_numeric($k)))
            ->unique()->values()->all();
    }

    private function susunPrompt(string $pertanyaan, Collection $faq, Collection $produk): string
    {
        $konteks = "KONTEKS FAQ:\n";
        foreach ($faq as $f) {
            $konteks .= "- T: {$f->pertanyaan}\n  J: {$f->jawaban}\n";
        }
        $konteks .= "\nPENGETAHUAN DASAR:\n";
        foreach (self::PENGETAHUAN as [, $jawab]) {
            $konteks .= '- '.$jawab."\n";
        }
        // Metode penyegelan & opsi cetak tidak melekat pada produk: klien memilihnya sendiri saat memesan
        $konteks .= "\nPILIHAN SAAT MEMESAN (berlaku untuk semua produk, dipilih klien):\n";
        $konteks .= '- Metode penyegelan: '.(\App\Models\MetodePenyegelan::orderBy('nama_metode')->pluck('nama_metode')->join(', ') ?: '-')."\n";
        $konteks .= '- Opsi cetak: '.(\App\Models\OpsiCetak::orderBy('nama_opsi')->pluck('nama_opsi')->join(', ') ?: '-')."\n";
        $konteks .= "\nKONTEKS PRODUK (produk = bahan + ukuran + warna):\n";
        foreach ($produk as $p) {
            $konteks .= '- '.$this->barisProduk($p)."\n";
        }

        $riwayat = collect($this->riwayat())->filter(fn ($r) => ($r['jenis'] ?? 'biasa') === 'biasa')->take(-6)
            ->map(fn ($r) => ($r['peran'] === 'klien' ? 'Klien' : 'Asisten').': '.$r['teks'])->join("\n");
        if ($riwayat !== '') {
            $konteks .= "\nRIWAYAT PERCAKAPAN:\n".$riwayat."\n";
        }

        return $konteks."\nPERTANYAAN KLIEN: ".$pertanyaan."\nJAWABAN:";
    }

    private function jawabanProduk(Collection $produk): string
    {
        $baris = $produk->take(4)->map(fn ($p) => '• '.$this->barisProduk($p))->join("\n");

        return "Berikut produk yang sesuai:\n".$baris."\nBuka menu Produk untuk melihat detail dan memesan.";
    }

    private function barisProduk(Produk $p): string
    {
        return sprintf(
            '%s — MOQ %s pcs, %s',
            $p->nama_produk,
            number_format($p->moq, 0, ',', '.'),
            strtolower($p->stok_label)
        );
    }

    private function riwayat(): array
    {
        return session('chatbot', []);
    }
}
