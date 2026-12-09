<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Produk;
use App\Services\Groq;
use App\Services\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * ManajerChatbot (class diagram): -modelFaq -modelProduk
 *   +menggunakanChatbot() +cariFAQProduk() +mintaJawaban()
 * Terhubung ke «External Service» Groq (App\Services\Groq).
 *
 * Alur jawaban:
 * 1. cariFAQProduk(): cari FAQ aktif & produk yang relevan dengan pertanyaan.
 * 2. mintaJawaban(): bila Groq aktif, FAQ/produk tadi dikirim sebagai konteks ke Groq.
 *    Bila Groq tidak aktif / gagal, jawaban disusun langsung dari FAQ / data produk.
 * 3. Bila tidak ada yang relevan -> "Maaf, saya belum dapat menjawab itu."
 */
class ManajerChatbotController extends Controller
{
    /** Pembayaran HANYA lewat transfer bank sesuai faktur: jawaban baku agar tidak berubah-ubah (model AI kecil sering mengarang). */
    private const POLA_PEMBAYARAN = ['bayar', 'pembayaran', 'midtrans', 'qris', 'virtual account', 'ewallet', 'e-wallet', 'kartu kredit', 'transfer', 'faktur', 'rekening', 'cod', 'cicil', 'cicilan', 'paylater', 'tempo'];
    private const JAWABAN_PEMBAYARAN = 'Pembayaran dilakukan lewat transfer bank sesuai faktur yang diterbitkan setelah harga dikonfirmasi. '
        .'Unggah bukti transfer di halaman pesanan untuk diverifikasi tim kami.';

    /** Harga tidak ditampilkan ke klien: pertanyaan harga dijawab baku (harga dikonfirmasi setelah pesanan diajukan). */
    private const POLA_HARGA = ['harga', 'biaya', 'tarif', 'rupiah', 'price', 'murah', 'diskon', 'nego'];

    /** Pertanyaan "cara/langkah/tutorial memesan" selalu dijawab dengan panduan pemesanan lengkap. */
    private const POLA_CARA = ['cara', 'langkah', 'tahap', 'tahapan', 'prosedur', 'alur', 'tutorial', 'panduan', 'petunjuk', 'proses', 'step', 'urutan',
        'sistem', 'mekanisme', 'skema', 'flow', 'bagaimana', 'bagaimanakah', 'gimana', 'gmn', 'gmana', 'gimna', 'how', 'caranya'];
    private const POLA_PESAN = ['pesan', 'memesan', 'pemesanan', 'pesanan', 'order', 'beli', 'membeli', 'pembelian', 'checkout'];
    /** Topik lain yang juga menyebut "pesan" (minimal pesanan, batal, status, kirim, bayar) tetap dijawab lewat jalur biasa. */
    private const BUKAN_CARA_PESAN = ['minimal', 'minimum', 'moq', 'batal', 'batalin', 'batalkan', 'membatalkan', 'pembatalan', 'cancel', 'komplain', 'lama', 'kapan', 'status', 'lacak', 'kirim', 'pengiriman', 'bayar', 'pembayaran', 'transfer', 'harga', 'biaya', 'refund', 'logo'];

    /**
     * Barang yang TIDAK dijual Segel Prima. Bila ditanyakan (tanpa menyebut seal), chatbot menjawab sopan bahwa Segel Prima hanya menjual seal tutup botol.
     * Kata ditulis dalam bentuk dasar; dicocokkan per kata utuh.
     */
    private const BUKAN_PRODUK = [
        // pakaian & aksesoris
        'baju', 'kaos', 'kaus', 'kemeja', 'celana', 'rok', 'jaket', 'hoodie', 'sweater', 'pakaian', 'seragam', 'dress', 'gamis', 'hijab', 'jilbab', 'kerudung',
        'sepatu', 'sandal', 'sendal', 'tas', 'dompet', 'topi', 'kacamata', 'perhiasan', 'cincin', 'kalung', 'emas',
        // makanan & minuman
        'makanan', 'minuman', 'snack', 'camilan', 'kue', 'roti', 'nasi', 'mie', 'kopi', 'teh', 'susu', 'jus', 'galon', 'beras', 'gula', 'minyak',
        // elektronik & kendaraan
        'smartphone', 'hp', 'handphone', 'ponsel', 'laptop', 'komputer', 'tablet', 'tv', 'televisi', 'kulkas', 'kipas', 'elektronik', 'charger', 'headset', 'motor', 'mobil', 'sepeda',
        // kebutuhan rumah & lainnya
        'obat', 'vitamin', 'kosmetik', 'skincare', 'parfum', 'sabun', 'sampo', 'shampo', 'detergen', 'mainan', 'buku', 'alat tulis', 'pulpen', 'furnitur', 'meja', 'kursi', 'lemari', 'kasur',
        'gelas', 'piring', 'mangkok', 'sendok', 'panci', 'kardus', 'karton', 'lakban', 'kresek', 'pulsa', 'tiket', 
    ];
    /** Isi yang biasa dikemas dalam botol/jar: seal JUSTRU cocok untuk botol berisi barang ini */
    private const ISI_BOTOL = ['makanan', 'minuman', 'snack', 'camilan', 'kopi', 'teh', 'susu', 'jus', 'galon', 'gula', 'minyak', 'madu', 'sirup', 'saus', 'sambal', 'kecap',
        'obat', 'vitamin', 'kosmetik', 'skincare', 'parfum', 'sabun', 'sampo', 'shampo', 'detergen'];

    /** Kata yang menandakan pertanyaan tetap tentang seal/kemasan (mis. "cocok untuk botol susu?") */
    private const KATA_SEAL = ['seal', 'segel', 'foil', 'liner', 'induction', 'induksi', 'pressure', 'pulp',
        'botol', 'tutup', 'kemasan', 'wadah', 'jar', 'toples', 'cocok', 'dipakai', 'digunakan', 'dipake'];

    private const KATA_SEAL_SAJA = ['seal', 'segel', 'foil', 'liner', 'induction', 'induksi', 'pressure', 'pulp'];

    private const SAPAAN = 'Halo! Ada yang bisa saya bantu soal seal tutup botol?';
    private const TIDAK_TAHU = 'Maaf, saya belum dapat menjawab itu.';
    private const PESAN_WA_HARGA = 'Halo Segel Prima, saya ingin menanyakan harga seal tutup botol.';
    private const PESAN_WA_UMUM = 'Halo Segel Prima, saya ingin bertanya tentang seal tutup botol.';
    private const MAKS_RIWAYAT = 30;

    private const KATA_UMUM = [
        'apa', 'apakah', 'yang', 'untuk', 'dan', 'atau', 'saja', 'ada', 'bisa', 'dengan', 'di', 'ke', 'dari',
        'saya', 'kami', 'mau', 'ingin', 'berapa', 'bagaimana', 'gimana', 'cara', 'ini', 'itu', 'tidak',
        'nya', 'pak', 'bu', 'kak', 'min', 'admin', 'tolong', 'mohon', 'info', 'tanya', 'dong', 'ya', 'kah',
        'seal', 'botol', 'tutup', 'segel', 'prima', 'kalau', 'jika', 'gimana', 'kapan', 'sih', 'deh', 'apa', 'halo', 'hai', 'pakai', 'yang',
    ];

    /**
     * Pengetahuan dasar yang selalu tersedia (tanpa bergantung isi tabel FAQ).
     * Dipakai sebagai konteks tambahan untuk Groq dan sebagai jawaban cadangan.
     * Format: [daftar potongan teks huruf kecil, jawaban]
     */
    /** Aturan komplain sesuai aplikasi: satu pesanan hanya dapat dikomplain satu kali */
    private const JAWABAN_KOMPLAIN = 'Komplain diajukan dari halaman detail pesanan (tombol "Ajukan komplain") atau menu Komplain, '
        .'dengan menuliskan masalahnya dan melampirkan foto bukti. Setiap pesanan hanya dapat diajukan komplain SATU KALI, '
        .'jadi pastikan semua masalah (mis. barang rusak, kurang, atau tidak sesuai) dituliskan sekaligus. '
        .'Admin akan meninjau lalu memproses atau menolak komplain beserta keterangannya. Komplain yang diproses diselesaikan dengan pengembalian dana (bukti transfer dapat dilihat di menu Komplain) atau pengiriman ulang barang pengganti; status dan keterangannya dapat dipantau di menu Komplain.';

    /** Kota/wilayah yang dilayani pengiriman (kurir internal Segel Prima) */
    private const WILAYAH_JABODETABEK = ['jabodetabek', 'jakarta', 'jkt', 'bogor', 'depok', 'tangerang', 'tangsel', 'bekasi', 'cikarang', 'cibubur', 'serpong', 'bsd', 'cileungsi', 'cibinong'];

    /**
     * Fakta layanan Segel Prima yang SELALU dikirim ke AI (sesuai aturan yang berlaku di aplikasi),
     * agar AI tidak mengarang dan dapat menjawab pertanyaan lanjutan apa pun tentang alur layanan.
     */
    private const FAKTA_LAYANAN = "FAKTA LAYANAN Segel Prima (benar dan berlaku; gunakan untuk menjawab):\n"
        ."- Klien: khusus perusahaan (B2B). Daftar akun dengan data perusahaan, NPWP/NIB, alamat lengkap + patokan, lalu WAJIB verifikasi email sebelum dapat memesan. Link reset password berlaku 60 menit.\n"
        ."- Produk: hanya seal tutup botol; produk = bahan + ukuran (diameter) + warna. Pilihan metode penyegelan dan opsi cetak mengikuti daftar pada bagian PILIHAN SAAT MEMESAN di bawah (logo PNG/JPG/JPEG maks. 2 MB). Jumlah pesanan minimal sesuai MOQ.\n"
        ."- Keranjang: klien mencentang produk yang ingin di-checkout; produk yang tidak dicentang tetap tersimpan di keranjang.\n"
        ."- Alur pesanan: Checkout & konfirmasi -> surat pemesanan (PDF) otomatis -> status Menunggu Harga (tim menetapkan harga sesuai keputusan Owner) -> faktur terbit, status Menunggu Pembayaran -> klien transfer bank sesuai faktur dan unggah bukti transfer (JPG/JPEG/PNG/PDF maks. 2 MB) -> Menunggu Verifikasi Pembayaran -> Diproses (bila bukti ditolak: Pembayaran Ditolak, klien unggah ulang bukti yang benar) -> Dikirim -> Diterima -> Selesai.\n"
        ."- Waktu: pesanan diproses sekitar 2-5 hari kerja setelah pembayaran diverifikasi, lalu dikirim.\n"
        ."- Pengiriman: HANYA melayani wilayah Jabodetabek (Jakarta, Bogor, Depok, Tangerang, Bekasi). Diantar langsung oleh kurir internal Segel Prima, tanpa ekspedisi dan tanpa nomor resi. Alamat di luar Jabodetabek belum dapat dilayani; untuk konsultasi, klien dapat menghubungi WhatsApp kami. Jangan menyebut tarif ongkos kirim; rincian biaya tercantum dalam faktur.\n"
        ."- Penerimaan: setelah barang sampai, klien menekan konfirmasi pesanan diterima di halaman pesanan (status menjadi Selesai). Bila tidak dikonfirmasi, pesanan otomatis Selesai 3 hari setelah barang diterima. Bila barang belum diterima atau bermasalah, ajukan komplain.\n"
        ."- Pembatalan: SEBELUM mengunggah bukti transfer (status Menunggu Harga, Menunggu Pembayaran, atau Pembayaran Ditolak) pesanan dapat dibatalkan tanpa biaya. SETELAH pembayaran diverifikasi (status Diproses, belum dikirim) pesanan dapat dibatalkan dengan pengembalian dana paling lambat 1x24 jam (klien menerima email). TIDAK dapat dibatalkan saat bukti transfer sedang diverifikasi (Menunggu Verifikasi Pembayaran) maupun setelah dikirim. Pembatalan lewat tombol Batalkan pesanan dengan alasan.\n"
        ."- Komplain: dari halaman detail pesanan atau menu Komplain, dengan bukti foto/berkas (JPG/JPEG/PNG/PDF maks. 5 MB). Setiap pesanan hanya dapat dikomplain SATU KALI. Status komplain: Diajukan -> Diproses (atau Ditolak) -> Selesai, beserta keterangan admin. Penyelesaian komplain yang diproses: pengembalian dana (refund, admin mengunggah bukti transfer) atau pengiriman ulang barang pengganti oleh kurir internal.\n"
        ."- Notifikasi: pemberitahuan di ikon lonceng (dikelompokkan per pesanan, dapat dihapus) dan email untuk perubahan status penting.\n"
        ."- Hapus akun: dari menu Akun dengan memasukkan kata sandi; hanya bisa bila tidak ada pesanan yang masih berjalan, pengembalian dana yang belum selesai, atau komplain yang belum selesai.\n"
        ."- Harga tidak ditampilkan di website; harga ditetapkan tim kami setelah pesanan diajukan.\n";

    private const PENGETAHUAN = [
        [['fungsi', 'kegunaan', 'manfaat', 'gunanya', 'untuk apa', 'buat apa'],
            'Seal tutup botol berfungsi menutup rapat mulut botol sehingga isi tidak bocor atau tumpah saat pengiriman, '
            .'terlindung dari debu dan kontaminasi, serta tetap segar lebih lama. Seal juga menjadi segel keaslian: '
            .'bila sudah terbuka, pembeli tahu kemasan pernah dibuka (tamper-evident).'],
        [['cara pesan', 'cara memesan', 'cara order', 'cara beli', 'bagaimana pesan', 'gimana pesan', 'cara checkout'],
            'Cara memesan: (1) buka menu Produk dan pilih produk (bahan, ukuran/diameter, warna), '
            .'(2) pilih metode penyegelan dan opsi cetak, isi jumlah minimal sesuai MOQ (unggah logo bila memilih cetak logo), lalu masukkan ke keranjang, (3) Checkout lalu konfirmasi pesanan, '
            .'surat pemesanan (PDF) dibuat otomatis, (4) tunggu harga dari tim kami; setelah harga ditetapkan, faktur diterbitkan, '
            .'(5) transfer bank sesuai faktur lalu unggah bukti transfer di halaman pesanan; pesanan diproses setelah pembayaran diverifikasi, lalu dikirim.'],
        [self::POLA_PEMBAYARAN, self::JAWABAN_PEMBAYARAN],
        [['komplain', 'komplen', 'complain', 'keluhan', 'klaim', 'retur'], self::JAWABAN_KOMPLAIN],
    ];

    private const SAPAAN_KATA = ['halo', 'hai', 'hi', 'hello', 'selamat', 'pagi', 'siang', 'sore', 'malam', 'assalamualaikum', 'permisi'];
    private const TERIMA_KASIH = ['terima kasih', 'makasih', 'thanks', 'thank you', 'terimakasih'];
    private const UJI_COBA = ['coba', 'tes', 'test', 'bisa ga', 'bisa gak', 'bisa nggak', 'bisa ngga', 'bisa kah', 'masih aktif', 'ada orang', 'online'];

    public function __construct(private Groq $groq)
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
        // Beri ruang untuk menunggu AI (batas waktu Groq sendiri lebih pendek, lalu jatuh ke jawaban cadangan)
        @set_time_limit(90);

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


    /* ======================= BAHASA INGGRIS ======================= */

    /** Kata khas bahasa Inggris & Indonesia untuk menebak bahasa pertanyaan */
    private const KATA_INGGRIS = [
        // Kata fungsi bahasa Inggris. Kata serapan yang lazim dipakai dalam bahasa Indonesia (order, cancel, refund, password, checkout, size, delivery)
        // sengaja TIDAK dimasukkan, agar "mau cancel order" tetap dianggap bahasa Indonesia.
        'what', 'whats', 'how', 'is', 'are', 'do', 'does', 'did', 'can', 'could', 'would', 'will', 'the', 'you', 'your', 'i', 'im', 'my', 'me', 'we', 'our',
        'which', 'where', 'when', 'why', 'who', 'much', 'many', 'please', 'thanks', 'thank', 'hello', 'hey', 'have', 'has', 'there', 'any',
        'sell', 'buy', 'price', 'cost', 'shipping', 'color', 'colour', 'material', 'materials', 'forgot', 'about', 'for', 'of', 'to', 'it', 'a', 'an', 'want', 'need',
    ];
    private const KATA_INDONESIA = [
        'apa', 'apakah', 'bagaimana', 'gimana', 'gmn', 'berapa', 'saya', 'aku', 'kami', 'yang', 'ada', 'bisa', 'tidak', 'ga', 'gak', 'nggak', 'dong',
        'ya', 'kak', 'min', 'mau', 'ingin', 'pesan', 'pesanan', 'harga', 'kirim', 'bayar', 'dan', 'atau', 'untuk', 'dengan', 'kalau', 'sudah', 'belum',
        'jual', 'tolong', 'mohon', 'halo', 'terima', 'kasih', 'makasih', 'cara', 'ukuran', 'bahan', 'warna', 'selain', 'lain', 'nya', 'sih', 'kah',
    ];

    /** Terjemahan nama pilihan produk yang tersimpan dalam bahasa Indonesia */
    private const TERJEMAHAN = [
        'kertas pulp board' => 'pulp board paper', 'plastik' => 'plastic', 'aluminium foil' => 'aluminium foil',
        'abu-abu metalik' => 'metallic grey', 'abu-abu' => 'grey', 'putih' => 'white', 'hitam' => 'black', 'emas' => 'gold', 'perak' => 'silver',
        'polos' => 'plain (no print)', 'cetak logo 1 warna' => '1-color logo print',
    ];

    private function bahasaInggris(string $pertanyaan): bool
    {
        $kata = array_filter(explode(' ', trim($this->normal($pertanyaan))));
        $en = count(array_intersect($kata, self::KATA_INGGRIS));
        $id = count(array_intersect($kata, self::KATA_INDONESIA));

        return $en >= 1 && $en > $id;
    }

    private function inggris(string $nama): string
    {
        return self::TERJEMAHAN[Str::lower(trim($nama))] ?? $nama;
    }

    /** @return array{jawaban: string, jenis: string, sumber: string} */
    private function jawabanInggris(string $pertanyaan): array
    {
        $q = $this->normal($pertanyaan);
        $ada = fn (array $daftar) => $this->adaKata($q, $daftar) !== null;
        $wa = WhatsApp::tautan('Hello Segel Prima, I would like to ask about bottle cap seals.');
        $baku = fn (string $teks) => ['jawaban' => $teks, 'jenis' => 'biasa', 'sumber' => 'baku'];
        $sebutSeal = $ada(['seal', 'seals', 'liner', 'liners', 'foil', 'induction', 'pressure', 'pulp']);
        $tanyaHarga = $ada(['price', 'prices', 'pricing', 'cost', 'costs', 'how much', 'discount', 'cheap', 'quote', 'quotation', 'rate']);
        $daftar = fn ($koleksi) => $koleksi->map(fn ($n) => $this->inggris($n))->unique()->values()
            ->pipe(fn ($c) => $c->count() > 1 ? $c->slice(0, -1)->join(', ').' and '.$c->last() : $c->join(''));
        $ukuran = Produk::aktif()->orderBy('ukuran_mm')->pluck('ukuran_mm')->map(fn ($u) => rtrim(rtrim(number_format((float) $u, 2, '.', ''), '0'), '.'))->unique()->values();

        // Barang lain (bukan seal)
        $bukan = ['clothes', 'clothing', 't shirts', 't shirt', 'tshirt', 'shirt', 'shirts', 'pants', 'jeans', 'jacket', 'dress', 'shoes', 'shoe', 'sandals', 'bag', 'bags', 'hat',
            'watch', 'jewelry', 'food', 'foods', 'snack', 'snacks', 'drink', 'drinks', 'beverage', 'coffee', 'tea', 'milk', 'juice', 'rice', 'cake', 'bread',
            'phone', 'phones', 'smartphone', 'hp', 'handphone', 'ponsel', 'laptop', 'laptops', 'computer', 'tv', 'electronics', 'car', 'cars', 'motorcycle', 'bike', 'medicine', 'cosmetics',
            'skincare', 'perfume', 'soap', 'shampoo', 'toys', 'toy', 'books', 'book', 'furniture', 'chair', 'table', 'glass', 'plates', 'cardboard', 'boxes'];
        $tanyaKeamanan = $ada(['safe', 'food grade', 'food safe', 'halal', 'certified', 'certificate', 'certification', 'toxic', 'bpom', 'fda']);
        if ($tanyaKeamanan) {
            return $baku('Seals protect bottle contents from leaks and contamination. For detailed material specifications or certifications, please contact our team via WhatsApp: '.$wa);
        }
        if (! $sebutSeal && ! $ada(['bottle', 'bottles', 'cap', 'caps', 'jar', 'container', 'packaging', 'suitable', 'fit', 'use']) && ($barang = $this->adaKata($q, $bukan))) {
            $barang = ['t shirt' => 't-shirts', 't shirts' => 't-shirts', 'tshirt' => 't-shirts', 'shirt' => 'shirts', 'shoe' => 'shoes', 'bag' => 'bags', 'phone' => 'phones', 'laptop' => 'laptops', 'car' => 'cars', 'toy' => 'toys', 'book' => 'books', 'snack' => 'snacks', 'drink' => 'drinks'][$barang] ?? $barang;

            return $baku('Sorry, Segel Prima does not sell '.$barang.'. PT Segel Prima only supplies bottle cap seals'
                .($this->daftarBahan('and') !== '' ? ' ('.\Illuminate\Support\Str::lower($this->daftarBahan('and')).')' : '')
                .' for companies\' packaging needs. Is there anything I can help you with about bottle cap seals?');
        }
        if (! $sebutSeal && $ada(['bottle', 'bottles', 'cap', 'caps', 'lid', 'lids']) && $ada(['sell', 'selling', 'buy', 'price', 'supply', 'produce', 'have'])) {
            return $baku('Sorry, Segel Prima does not sell bottles or bottle caps. We only supply seals, the thin sealing layer placed under the bottle cap'
                .($this->daftarBahan('and') !== '' ? ' ('.\Illuminate\Support\Str::lower($this->daftarBahan('and')).')' : '')
                .'. Is there anything I can help you with about seals?');
        }
        if ($ada(['other', 'else', 'besides', 'apart from', 'what do you sell', 'what products', 'which products', 'product range', 'catalog', 'catalogue'])
            && ! $ada(['size', 'sizes', 'color', 'colors', 'colour', 'colours', 'material', 'materials', 'method', 'methods', 'logo', 'payment', 'pay',
                'ship', 'shipping', 'deliver', 'delivery', 'city', 'cities', 'country', 'countries', 'area', 'areas', 'island', 'courier'])) {
            return $baku('Segel Prima only sells bottle cap seals; we have no other products. Seals are available in '.$daftar(\App\Models\Bahan::where('tersedia', true)->orderBy('nama_bahan')->pluck('nama_bahan'))
                .($ukuran->isNotEmpty() ? ', in diameters of '.$ukuran->join(', ').' mm,' : ',')
                .($this->daftarMetode('or') !== '' ? ' with '.\Illuminate\Support\Str::lower($this->daftarMetode('or')).' methods,' : '')
                .($this->daftarOpsiCetak('or') !== '' ? ' '.\Illuminate\Support\Str::lower($this->daftarOpsiCetak('or')).',' : '')
                .' See all options in the Products menu.');
        }

        // Sapaan & terima kasih
        if ($ada(['thank', 'thanks', 'thx', 'thank you'])) {
            return $baku('You\'re welcome! Let me know if you have any other questions about bottle cap seals.');
        }
        if ($ada(['hello', 'hi', 'hey', 'good morning', 'good afternoon', 'good evening']) && str_word_count($q) <= 4) {
            return $baku('Hello! How can I help you with bottle cap seals today?');
        }

        // Akun
        if ($ada(['forgot', 'forget', 'reset', 'lost']) && $ada(['password', 'account', 'login'])) {
            return $baku('Click "Lupa password?" (Forgot password) on the login page and enter your account email. We will send you a link to create a new password '
                .'(valid for 60 minutes). Please also check your Spam folder.');
        }
        if ($ada(['verify', 'verification', 'confirm', 'confirmation', 'activate', 'activation']) && $ada(['email', 'account', 'link'])) {
            return $baku('After registering, we send a verification link to your email (valid for 24 hours). If it has not arrived, check your Spam folder, '
                .'or log in and click "Kirim ulang email verifikasi" (Resend verification email) on the yellow notice at the top of the page. '
                .'Your email must be verified before you can place an order.');
        }
        if ($ada(['register', 'registration', 'sign up', 'signup', 'create an account', 'create account', 'open an account'])) {
            return $baku('Click "Daftar" (Register) on the login page, fill in your company details (company name, NPWP/NIB, contact person, phone number, email, address) '
                .'and a password. Then open the verification link we send to your email so you can place orders.');
        }
        if ($ada(['login', 'log in', 'signin', 'sign in', 'logon']) || ($ada(['access', 'enter']) && $ada(['account']))) {
            if ($ada(['cannot', 'cant', 'can not', 'unable', 'failed', 'fail', 'error', 'wrong', 'why', 'problem'])) {
                return $baku('If you cannot log in: (1) make sure your email and password are correct (passwords are case-sensitive); '
                    .'(2) if you forgot your password, click "Lupa password?" (Forgot password) on the login page to create a new one; '
                    .'(3) if you do not have an account yet, click "Daftar" (Register) first. If the problem continues, contact us via WhatsApp: '.$wa);
            }

            return $baku('To log in, click "Masuk" (Log in) at the top right, enter the email and password you used when registering, then click the Masuk button. '
                .'If you forgot your password, click "Lupa password?" (Forgot password). If you do not have an account yet, click "Daftar" (Register) first.');
        }
        if ($ada(['rejected', 'declined', 'refused']) && $ada(['payment', 'transfer', 'proof'])) {
            return $baku('If your transfer proof is rejected, the order status becomes "Pembayaran Ditolak" (Payment Rejected). The admin\'s reason is shown on the order detail page '
                .'and sent to your email. Please check your transfer (the amount must match the invoice) and upload a correct transfer proof again from the order detail page. '
                .'You can also cancel the order if you no longer need it.');
        }
        if ($ada(['checkout', 'order']) && $ada(['cannot', 'cant', 'can not', 'unable', 'failed', 'fail', 'error', 'why'])) {
            return $baku('An order may not go through because: (1) your account email is not verified yet; (2) your cart is empty; (3) the quantity is below the product\'s MOQ; '
                .'(4) you chose a logo print but have not uploaded the logo file. If the problem continues, contact us via WhatsApp: '.$wa);
        }

        // Pembatalan & refund
        if ($ada(['cancel', 'cancellation', 'canceled', 'cancelled', 'refund', 'money back'])) {
            return $baku('An order can be cancelled as long as it has not been shipped: open "Pesanan Saya" (My Orders), choose the order, click "Batalkan pesanan" (Cancel order) '
                .'and give a reason. If you have already paid, our team will refund you within 24 hours of the cancellation, and you will receive an email once the refund is done.');
        }

        // Harga & pembayaran
        if ($tanyaHarga) {
            return $baku('Prices are confirmed by our team after you submit an order. You can place an order and wait for our price quotation, '
                .'or ask us directly via WhatsApp: '.WhatsApp::tautan('Hello Segel Prima, I would like to ask about bottle cap seal prices.'));
        }
        if ($ada(['pay', 'payment', 'payments', 'transfer', 'invoice', 'cod', 'cash on delivery', 'installment', 'installments', 'credit card', 'qris', 'e-wallet', 'ewallet', 'paypal'])) {
            $lain = $ada(['cod', 'cash on delivery', 'installment', 'installments', 'credit card', 'qris', 'e-wallet', 'ewallet', 'paypal'])
                ? ' Other payment methods (such as COD, installments, credit cards, or e-wallets) are not available at the moment.' : '';

            return $baku('Payment is made by bank transfer according to the invoice issued after the price is confirmed. Upload your transfer proof on the order page '
                .'so our team can verify it.'.$lain);
        }

        // Cara memesan
        if ($ada(['how', 'steps', 'step', 'process', 'procedure', 'guide', 'tutorial', 'flow', 'system']) && $ada(['order', 'ordering', 'buy', 'buying', 'purchase', 'checkout', 'place an order'])
            && ! $ada(['minimum', 'moq', 'long', 'when', 'track', 'status', 'cancel', 'pay', 'payment', 'ship', 'shipping', 'delivery'])) {
            return $baku("Here is how to order seals at Segel Prima:\n"
                ."1. Log in or register, then verify your email.\n"
                ."2. Open the Products menu and choose a product by material, size (diameter), and color.\n"
                ."3. Choose the sealing method and print option. If you choose a logo print, upload your logo file.\n"
                ."4. Enter the quantity (at least the MOQ), then click Add to Cart.\n"
                ."5. Open the Cart, click Checkout, check the shipping address, and confirm the order. An order letter (PDF) is created automatically and sent to your email.\n"
                ."6. Wait for our price quotation. Once the price is set, the invoice is sent to your email and shown on the order page.\n"
                ."7. Transfer the invoice total, then upload the transfer proof on the order detail page.\n"
                ."8. After the payment is verified, your order is processed and delivered by Segel Prima's in-house courier. Confirm receipt once it arrives.");
        }

        // Pengiriman
        if ($ada(['tracking', 'tracking number', 'courier', 'expedition', 'logistics', 'carrier', 'dhl', 'fedex', 'jne'])) {
            return $baku('Orders are delivered directly by Segel Prima\'s in-house courier, so there is no third-party courier or tracking number. '
                .'You can see the delivery status on the "Pesanan Saya" (My Orders) page, and we email you when the order is shipped and when it has arrived.');
        }
        if ($ada(['status', 'track', 'where is my order', 'not arrived', 'not received', 'late', 'delayed'])) {
            return $baku('You can check your order status in "Pesanan Saya" (My Orders) by opening the order detail. We also email you whenever an important status changes. '
                .'If your order is late, please contact us via WhatsApp: '.$wa);
        }
        if ($ada(['outside', 'other city', 'other cities', 'abroad', 'international', 'overseas', 'area', 'region', 'coverage', 'deliver to', 'ship to', 'send to', 'shipping area', 'jabodetabek', 'jakarta'])) {
            return $baku('We currently deliver only within Jabodetabek (Jakarta, Bogor, Depok, Tangerang, Bekasi), directly by Segel Prima\'s in-house courier, without a third-party courier or tracking number. '
                .'Orders are processed in about 2-5 working days after the payment is verified. For needs outside Jabodetabek, please consult us via WhatsApp: '.$wa);
        }
        if ($ada(['how long', 'delivery time', 'shipping time', 'lead time', 'production time', 'when will', 'days'])) {
            return $baku('Orders are processed within 2–5 working days after the payment is received, then delivered directly by Segel Prima\'s in-house courier.');
        }

        // MOQ
        $angkaPcs = preg_match('/ (\d+) ?(pcs|pc|pieces|piece|units|unit) /', $q, $mPcs) ? (int) $mPcs[1] : null;
        if ($ada(['minimum', 'moq', 'min order', 'retail', 'small quantity', 'least']) || $angkaPcs !== null) {
            $moq = (int) (Produk::aktif()->min('moq') ?: 100);
            $awal = $angkaPcs !== null && $angkaPcs < $moq ? 'Sorry, an order of '.number_format($angkaPcs).' pcs is below the minimum order quantity. ' : '';

            return $baku($awal.'The minimum order quantity (MOQ) starts from '.number_format($moq).' pcs per product; the exact number is shown on each product page. '
                .'Segel Prima serves business (B2B) orders and does not sell at retail.');
        }

        // Ukuran
        if ($ada(['size', 'sizes', 'diameter', 'mm', 'dimension', 'dimensions'])) {
            if (preg_match('/ (\d+(?:\.\d+)?) ?(mm)? /', $q, $mUk) && $ukuran->isNotEmpty() && ! $ukuran->contains(fn ($u) => abs((float) $u - (float) $mUk[1]) < 0.01)) {
                return $baku('Sorry, the '.$mUk[1].' mm size is not available. Available sizes: '.$ukuran->join(', ').' mm. For a custom size, contact us via WhatsApp: '.$wa);
            }

            return $baku('Available sizes (diameter): '.$ukuran->join(', ').' mm. Choose the size that matches the diameter of your bottle opening.');
        }

        // Bahan, warna, logo, metode, opsi cetak
        if ($ada(['material', 'materials', 'made of', 'type', 'types'])) {
            return $baku($this->daftarBahan('and') === ''
                ? 'No seal material option is available at the moment. Please contact us via WhatsApp: '.$wa
                : 'Available seal materials: '.$this->daftarBahan('and').'. Choose the material that suits your product in the Products menu.');
        }
        if ($ada(['color', 'colors', 'colour', 'colours'])) {
            return $baku($this->daftarWarna('and') === ''
                ? 'No seal color option is available at the moment. Please contact us via WhatsApp: '.$wa
                : 'Available seal colors: '.$this->daftarWarna('and').'. For a custom color, contact us via WhatsApp: '.$wa);
        }
        if ($ada(['logo', 'print', 'printing', 'brand', 'branding', 'custom print'])) {
            return $baku('Yes. Choose the "Cetak logo 1 warna" (1-color logo print) option on the product page, then upload your logo file (PNG, JPG, or JPEG, max 2 MB) '
                .'before adding it to the cart. Print options available: '.$this->daftarOpsiCetak('and').'.');
        }
        if ($ada(['difference', 'different', 'compare', 'vs', 'versus', 'method', 'methods', 'induction', 'pressure', 'sealing'])) {
            return $baku('Sealing methods available: '.($this->daftarMetode('and') ?: '-').'. Induction sealing is bonded with an induction machine so the seal is very tight and leak-proof, '
                .'while pressure sensitive only needs to be pressed by the bottle cap without a machine. You choose the method when ordering on the product page.');
        }

        // Komplain
        if ($ada(['complaint', 'complain', 'damaged', 'broken', 'defect', 'defective', 'missing', 'wrong', 'return'])) {
            return $baku('Submit a complaint from the order detail page and attach a photo as proof. Our admin will review it and either reject it or process it with a refund (with transfer proof) '
                .'or a replacement shipment, and you will receive an email at each step.');
        }

        // Kontak, alamat, jam operasional (sebelum "what is" agar "what is your whatsapp number" tidak tertukar)
        if ($ada(['address', 'location', 'office', 'factory', 'whatsapp', 'phone', 'contact', 'call', 'opening hours', 'business hours', 'open', 'customer service'])) {
            return $baku('For our address, business hours, or to talk directly with the Segel Prima team, please contact us via WhatsApp: '.$wa);
        }

        // Pengertian / fungsi seal
        if ($ada(['what is', 'whats', 'meaning', 'define', 'function', 'purpose', 'used for', 'benefit', 'benefits', 'why'])) {
            return $baku('A bottle cap seal is a thin sealing layer'
                .($this->daftarBahan('or') !== '' ? ' ('.\Illuminate\Support\Str::lower($this->daftarBahan('or')).')' : '')
                .' placed under the bottle cap to close the bottle opening tightly. '
                .'It keeps the contents from leaking, protects them from contamination, and acts as a tamper-evident seal because it breaks once the bottle has been opened.');
        }

        // Lainnya
        if ($ada(['stock', 'in stock', 'ready', 'availability'])) {
            return $baku('Stock availability for each product is shown on its product page in the Products menu.');
        }
        if ($ada(['sample', 'samples', 'custom', 'customize', 'customise', 'special'])) {
            return $baku('For samples or special specifications (size, color, or material outside the available options), please discuss directly with our team via WhatsApp: '.$wa);
        }
        if ($ada(['suitable', 'compatible', 'fit', 'fits', 'work with', 'use for', 'glass', 'plastic bottle'])) {
            return $baku('Seals can be used for both plastic and glass bottles. Choose the size that matches your bottle opening, then choose induction sealing '
                .'(requires an induction machine, very tight and leak-proof) or pressure sensitive (pressed by the cap, no machine needed). '
                .'For special needs, contact us via WhatsApp: '.$wa);
        }

        return ['jawaban' => 'Sorry, I cannot answer that yet. I can help with seal products, how to order, payment, shipping, and complaints. '
            .'For other questions, please contact us via WhatsApp: '.$wa, 'jenis' => 'tidak_tahu', 'sumber' => '-'];
    }

    /* ---------------------------------------------------------------- */

    /** @return array{jawaban: string, jenis: string, sumber: string} */
    private function mintaJawaban(string $pertanyaan): array
    {
        // Jawaban baku sesuai aturan aplikasi (barang selain seal, akun, harga, pembayaran, cara pesan, bahasa Inggris, dst.)
        $baku = $this->jawabanBaku($pertanyaan);

        // 1) AI aktif: jawaban baku TIDAK langsung dikirim, tetapi dijadikan "informasi resmi" untuk AI,
        //    sehingga AI menjawab tepat sesuai maksud pertanyaan (mis. "cocok buat sepatu?") tanpa melanggar aturan aplikasi.
        //    Bila AI gagal / tidak tahu, jawaban baku dipakai sebagai cadangan.
        if ($this->groq->aktif()) {
            $acuan = ($baku && $baku['jenis'] !== 'tidak_tahu') ? $baku['jawaban'] : null;
            if ($hasil = $this->jawabanAi($pertanyaan, $acuan)) {
                return $hasil;
            }
        }

        if ($baku) {
            return $baku;
        }

        // 2) Cadangan tanpa AI (Groq mati / gagal / tidak tahu): sapaan, pengetahuan dasar, FAQ & produk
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

    /**
     * Topik yang sering ditanyakan klien, dicocokkan dengan kata kunci (urutan menentukan prioritas).
     * Jawaban disusun sesuai alur aplikasi Segel Prima agar tidak tertukar dengan FAQ lain.
     */
    private function jawabanNiat(string $pertanyaan): ?string
    {
        $q = $this->normal($pertanyaan);
        $ada = fn (array $daftar) => $this->adaKata($q, $daftar) !== null;
        $wa = fn (string $pesan = self::PESAN_WA_UMUM) => WhatsApp::tautan($pesan);
        $sebutSeal = $ada(self::KATA_SEAL_SAJA);
        $tanyaHarga = $ada(self::POLA_HARGA);

        // Menjual botol / tutup botol (bukan seal)
        if (! $sebutSeal && $ada(['botol', 'tutup']) && $ada(['jual', 'menjual', 'jualan', 'beli', 'harga', 'sedia', 'menyediakan', 'produksi'])) {
            return 'Mohon maaf, Segel Prima tidak menjual botol maupun tutup botolnya. Kami hanya menyediakan seal, yaitu lapisan segel '
                .'yang dipasang di bawah tutup botol'
                .($this->daftarBahan() !== '' ? ' (bahan '.\Illuminate\Support\Str::lower($this->daftarBahan()).')' : '')
                .'. Ada yang bisa saya bantu seputar seal?';
        }

        // Minta daftar produk satu per satu ("sebutkan semua produknya", "list setiap produk", "produknya apa saja?")
        if ($ada(['sebutkan', 'sebutin', 'daftar', 'list', 'semua', 'setiap', 'masing masing', 'satu satu', 'satu per satu', 'per produk', 'rinci', 'rincian', 'lengkap', 'apa saja', 'apa aja', 'katalog'])
            && $ada(['produk', 'seal', 'barang', 'varian', 'jenis', 'item', 'katalog'])
            && ! $ada(['bahan', 'ukuran', 'diameter', 'warna', 'metode', 'penyegelan', 'opsi', 'cetak', 'logo', 'pembayaran', 'bayar', 'kirim', 'pengiriman', 'pesanan saya', 'komplain', 'selain', 'lain', 'lainnya'])) {
            return $this->jawabanDaftarProduk();
        }

        // Produk lain selain seal / Segel Prima menjual apa saja
        if ($ada(['selain', 'lain', 'lainnya', 'apa saja', 'apa aja', 'jual apa', 'menjual apa', 'produk apa', 'barang apa'])
            && $ada(['produk', 'jual', 'menjual', 'jualan', 'barang', 'sedia', 'menyediakan', 'tersedia'])
            && ! $ada(['bahan', 'ukuran', 'diameter', 'warna', 'metode', 'penyegelan', 'opsi', 'cetak', 'logo', 'pembayaran', 'bayar', 'kirim', 'pengiriman'])) {
            $pilihan = $this->ringkasanPilihan();

            return 'Segel Prima hanya menjual seal tutup botol, tidak ada produk lain.'
                .($pilihan !== '' ? ' Seal tersedia dalam '.$pilihan.'.' : '')
                .($this->daftarMetode('atau') !== '' ? ' Metode penyegelan: '.Str::lower($this->daftarMetode('atau')).'.' : '')
                .($this->daftarOpsiCetak('atau') !== '' ? ' Opsi cetak: '.Str::lower($this->daftarOpsiCetak('atau')).'.' : '')
                .' Lihat semua pilihan di menu Produk.';
        }

        // Komplain: berapa kali / cara mengajukan (satu pesanan hanya boleh dikomplain satu kali)
        if ($ada(['komplain', 'komplen', 'complain', 'keluhan', 'klaim', 'retur'])) {
            if ($ada(['berapa kali', 'brp kali', 'lagi', 'ulang', 'kedua', 'dua kali', '2 kali', 'lebih dari', 'berkali', 'sekali', 'beberapa kali', 'tambah', 'batas'])) {
                return 'Setiap pesanan hanya dapat diajukan komplain satu kali, apa pun hasilnya (diproses, selesai, atau ditolak). '
                    .'Karena itu, tuliskan semua masalah pada pesanan tersebut sekaligus dan lampirkan foto buktinya. '
                    .'Bila ada pesanan lain yang bermasalah, komplain dapat diajukan terpisah untuk pesanan itu. '
                    .'Status dan tanggapan admin dapat dipantau di menu Komplain.';
            }
            if ($ada(['cara', 'bagaimana', 'gimana', 'ajukan', 'mengajukan', 'buat', 'bikin', 'kirim', 'rusak', 'kurang', 'cacat', 'salah'])) {
                return self::JAWABAN_KOMPLAIN;
            }
        }

        // Akun
        if ($ada(['lupa', 'reset', 'atur ulang']) && $ada(['password', 'sandi', 'kata sandi', 'akun', 'login', 'masuk'])) {
            return 'Klik "Lupa password?" di halaman Masuk, lalu isi email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru '
                .'(berlaku 60 menit). Periksa juga folder Spam bila email belum terlihat.';
        }
        if ($ada(['email', 'surel']) && $ada(['tidak masuk', 'belum masuk', 'ga masuk', 'gak masuk', 'nggak masuk', 'tidak sampai', 'belum sampai',
            'tidak terima', 'belum terima', 'tidak dapat', 'belum dapat', 'tidak ada', 'belum ada']) && ! $ada(['verifikasi', 'konfirmasi', 'aktivasi'])) {
            return 'Email dari Segel Prima (verifikasi akun, surat pemesanan, faktur, status pesanan, dan balasan komplain) dikirim ke email yang terdaftar di akun Anda. '
                .'Bila belum terlihat, periksa folder Spam/Promosi dan pastikan alamat email di akun sudah benar. Untuk email verifikasi, masuk ke akun lalu klik '
                .'"Kirim ulang email verifikasi". Semua informasi pesanan juga tetap dapat dilihat di menu Pesanan Saya.';
        }
        if ($ada(['kapan', 'berapa lama', 'estimasi']) && $ada(['barang', 'pesanan', 'paket', 'seal', 'order'])
            && $ada(['sampai', 'datang', 'masuk', 'tiba', 'dikirim', 'diterima', 'diantar', 'kirim'])) {
            $faqKirim = Faq::aktif()->where('kategori_faq', 'Pengiriman')->value('jawaban')
                ?: 'Pesanan diproses setelah pembayaran diterima, lalu diantar langsung oleh kurir internal Segel Prima.';

            return $faqKirim.' Status terbaru pesanan dapat dilihat di menu Pesanan Saya, dan kami mengirim email saat pesanan dikirim dan saat sudah sampai.';
        }
        if ($ada(['verifikasi', 'konfirmasi', 'aktivasi']) && $ada(['email', 'akun', 'tautan', 'link'])) {
            return 'Setelah mendaftar, kami mengirim tautan verifikasi ke email Anda (berlaku 24 jam). Bila belum masuk, periksa folder Spam/Promosi, '
                .'atau masuk ke akun lalu klik "Kirim ulang email verifikasi" pada pemberitahuan kuning di bagian atas halaman. '
                .'Email perlu diverifikasi sebelum Anda dapat membuat pesanan.';
        }
        if ($ada(['daftar', 'mendaftar', 'registrasi', 'register', 'buat akun', 'bikin akun', 'sign up', 'signup'])) {
            return 'Klik "Daftar" di halaman Masuk, lalu isi data perusahaan (nama perusahaan, NPWP/NIB, contact person, nomor telepon, email, alamat) '
                .'dan kata sandi. Setelah itu buka tautan verifikasi yang kami kirim ke email Anda agar dapat membuat pesanan.';
        }
        if ($ada(['ditolak', 'tolak', 'penolakan', 'tidak diterima']) && $ada(['bayar', 'pembayaran', 'bukti', 'transfer'])) {
            return 'Bila bukti transfer ditolak, status pesanan menjadi "Pembayaran Ditolak". Alasan penolakan dari admin tertera di halaman detail pesanan '
                .'dan juga dikirim ke email Anda. Periksa kembali transfer Anda (misalnya nominal harus sesuai faktur), lalu unggah ulang bukti transfer '
                .'yang benar dari halaman detail pesanan. Bila tidak jadi memesan, pesanan juga dapat dibatalkan.';
        }
        if ($ada(['sampel', 'sample', 'contoh produk', 'contoh barang', 'custom', 'kustom', 'khusus']) && ! $ada(['logo'])) {
            return 'Untuk permintaan sampel atau spesifikasi khusus (ukuran, warna, atau bahan di luar pilihan yang tersedia), '
                .'silakan diskusikan langsung dengan tim kami via WhatsApp: '.$wa();
        }
        // Masuk / login akun
        $kataLogin = $ada(['login', 'log in', 'signin', 'sign in', 'logon']);
        $masukAkun = $ada(['masuk']) && ($ada(['akun', 'account', 'halaman masuk']) || $ada(self::POLA_CARA) || $ada(['tidak bisa', 'gak bisa', 'ga bisa', 'nggak bisa', 'gagal', 'kenapa']))
            && ! $ada(['email', 'pesanan', 'barang', 'paket', 'dana', 'uang', 'notifikasi', 'keranjang']);
        if ($kataLogin || $masukAkun) {
            if ($ada(['tidak bisa', 'gak bisa', 'ga bisa', 'nggak bisa', 'gagal', 'kenapa', 'salah', 'error', 'tidak dapat'])) {
                return 'Bila belum bisa masuk: (1) pastikan email dan kata sandi sudah benar (perhatikan huruf besar/kecil); '
                    .'(2) bila lupa kata sandi, klik "Lupa password?" di halaman Masuk untuk membuat kata sandi baru; '
                    .'(3) bila belum punya akun, klik "Daftar" terlebih dahulu. Bila masih terkendala, hubungi kami via WhatsApp: '.$wa();
            }

            return 'Cara masuk ke akun: klik "Masuk" di pojok kanan atas, isi email dan kata sandi yang Anda pakai saat mendaftar, lalu klik tombol Masuk. '
                .'Bila lupa kata sandi, klik "Lupa password?" di halaman Masuk. Bila belum punya akun, klik "Daftar" terlebih dahulu.';
        }
        if ($ada(['checkout', 'pesan', 'memesan', 'order']) && $ada(['tidak bisa', 'belum bisa', 'gak bisa', 'ga bisa', 'nggak bisa', 'gagal', 'kenapa', 'error', 'tidak dapat'])) {
            return 'Beberapa hal yang membuat pesanan belum bisa dibuat: (1) email akun belum diverifikasi, klik "Kirim ulang email verifikasi" bila perlu; '
                .'(2) keranjang masih kosong; (3) jumlah pesanan kurang dari MOQ produk; (4) memilih cetak logo tetapi belum mengunggah file logo. '
                .'Bila masih terkendala, hubungi kami via WhatsApp: '.$wa();
        }

        // Pembatalan & pengembalian dana
        if ($ada(['batal', 'batalin', 'batalkan', 'dibatalin', 'membatalkan', 'pembatalan', 'dibatalkan', 'cancel', 'gajadi', 'ga jadi', 'gak jadi', 'tidak jadi', 'nggak jadi', 'refund', 'uang kembali', 'dana kembali', 'dikembalikan', 'pengembalian dana'])) {
            return 'Buka Pesanan Saya, pilih pesanan, lalu klik "Batalkan pesanan" dan isi alasannya. Sebelum mengunggah bukti transfer, pesanan dapat dibatalkan tanpa biaya. '
                .'Setelah pembayaran diverifikasi (status Diproses, belum dikirim), pesanan dapat dibatalkan dengan pengembalian dana paling lambat 1×24 jam, dan Anda akan menerima email. '
                .'Pesanan tidak dapat dibatalkan saat bukti transfer sedang diverifikasi, maupun setelah pesanan dikirim.';
        }

        // Status, resi, kurir, wilayah
        if ($ada(['resi', 'nomor resi', 'no resi', 'ekspedisi', 'kurir', 'jne', 'jnt', 'j t', 'sicepat', 'anteraja', 'pos indonesia', 'gojek', 'grab'])) {
            return 'Pesanan diantar langsung oleh kurir internal Segel Prima, sehingga tidak menggunakan ekspedisi dan tidak ada nomor resi. '
                .'Status pengiriman dapat dilihat di halaman Pesanan Saya, dan kami mengirim email saat pesanan dikirim dan saat pesanan sudah sampai.';
        }
        $kotaLain = $ada(['bandung', 'surabaya', 'semarang', 'yogyakarta', 'jogja', 'solo', 'malang', 'medan', 'makassar', 'bali', 'denpasar', 'palembang',
            'cirebon', 'serang', 'cilegon', 'karawang', 'purwakarta', 'sukabumi', 'lampung', 'batam', 'pekanbaru', 'balikpapan', 'pontianak', 'manado']);
        $tanyaKirim = $ada(['kirim', 'dikirim', 'pengiriman', 'antar', 'diantar', 'ongkir', 'ongkos kirim', 'sampai', 'nyampe', 'jangkauan', 'wilayah', 'daerah', 'area', 'cakupan', 'melayani', 'luar kota', 'luar pulau', 'luar jawa', 'luar negeri', 'seluruh indonesia', 'kota mana']);
        if ($tanyaKirim && ($kotaLain || $ada(self::WILAYAH_JABODETABEK) || $ada(['luar kota', 'luar pulau', 'luar jawa', 'luar negeri', 'seluruh indonesia', 'jangkauan', 'wilayah', 'daerah', 'area', 'cakupan', 'kota mana', 'melayani', 'bisa kirim', 'kirim ke', 'ke mana', 'kemana', 'mana aja', 'mana saja']))) {
            $awal = $kotaLain
                ? 'Mohon maaf, saat ini pengiriman belum menjangkau '.Str::title($kotaLain).'. '
                : ($ada(self::WILAYAH_JABODETABEK) ? 'Bisa, wilayah tersebut termasuk area pengiriman kami. ' : '');

            return $awal.'Pengiriman Segel Prima hanya melayani wilayah Jabodetabek (Jakarta, Bogor, Depok, Tangerang, Bekasi) dan diantar langsung oleh kurir internal Segel Prima, '
                .'tanpa ekspedisi dan tanpa nomor resi. Pesanan diproses sekitar 2-5 hari kerja setelah pembayaran diverifikasi. '
                .'Untuk kebutuhan di luar Jabodetabek, silakan konsultasikan via WhatsApp: '.$wa();
        }
        if ($ada(['ongkir', 'ongkos kirim', 'biaya kirim', 'biaya pengiriman', 'gratis ongkir', 'free ongkir'])) {
            return 'Pengiriman di wilayah Jabodetabek dilakukan oleh kurir internal Segel Prima. Rincian biaya pesanan tercantum dalam faktur setelah harga ditetapkan tim kami. '
                .'Untuk pertanyaan biaya lebih lanjut, hubungi kami via WhatsApp: '.$wa();
        }
        if ($ada(['berapa lama', 'kapan sampai', 'kapan dikirim', 'lama pengiriman', 'lama kirim', 'estimasi', 'berapa hari'])
            && ! $ada(['verifikasi', 'refund', 'dana', 'bayar', 'pembayaran', 'penawaran', 'harga', 'komplain', 'tanggapan', 'email', 'reset'])) {
            return 'Pesanan diproses sekitar 2-5 hari kerja setelah pembayaran diverifikasi, lalu diantar langsung oleh kurir internal Segel Prima ke alamat Anda di Jabodetabek. '
                .'Status pesanan dapat dipantau di menu Pesanan, dan kami mengirim email saat pesanan dikirim dan saat sudah sampai.';
        }
        if ($ada(['sudah sampai', 'udah sampai', 'sudah datang', 'udah datang', 'konfirmasi terima', 'konfirmasi penerimaan', 'pesanan diterima', 'selesai otomatis', 'tandai selesai'])) {
            return 'Setelah barang sampai, buka halaman detail pesanan lalu konfirmasi bahwa pesanan sudah diterima; status akan menjadi Selesai. '
                .'Bila tidak dikonfirmasi, pesanan otomatis Selesai 3 hari setelah barang diterima. Bila barang bermasalah, ajukan komplain dari halaman detail pesanan.';
        }
        if ($ada(['status', 'lacak', 'melacak', 'tracking', 'track', 'belum sampai', 'belum datang', 'belum diterima', 'sampai mana', 'dimana pesanan', 'posisi'])) {
            return 'Status pesanan dapat dilihat di menu Pesanan Saya: pilih pesanan untuk melihat detailnya '
                .'(Menunggu Harga, Menunggu Pembayaran, Menunggu Verifikasi Pembayaran, Pembayaran Ditolak, Diproses, Dikirim, Diterima, Selesai). '
                .'Kami juga mengirim email setiap kali status penting berubah. Bila pesanan terlambat, hubungi kami via WhatsApp: '.$wa();
        }

        // MOQ / eceran
        $angkaPcs = preg_match('/ (\d+) ?(pcs|pc|biji|buah|lembar) /', $q, $mPcs) ? (int) $mPcs[1] : null;
        if ($ada(['minimal', 'minimum', 'moq', 'eceran', 'ecer', 'satuan', 'paling sedikit', 'sedikit']) || ($angkaPcs !== null && ! $tanyaHarga)) {
            $moq = (int) (Produk::aktif()->min('moq') ?: 100);
            $awal = $angkaPcs !== null && $angkaPcs < $moq
                ? 'Mohon maaf, pesanan '.number_format($angkaPcs, 0, ',', '.').' pcs belum memenuhi minimal pemesanan. '
                : '';

            return $awal.'Minimal pemesanan (MOQ) mulai '.number_format($moq, 0, ',', '.').' pcs per produk; angka pastinya tertera di halaman detail produk. '
                .'Segel Prima melayani pemesanan untuk perusahaan (B2B) dan tidak melayani pembelian eceran.';
        }

        // Ukuran tertentu (mis. "ada ukuran 50 mm?")
        if (! $tanyaHarga && preg_match('/ (\d+(?:[.,]\d+)?) ?(mm|milimeter)? /', $q, $mUk) && $ada(['ukuran', 'diameter', 'mm', 'milimeter'])) {
            $nilai = (float) str_replace(',', '.', $mUk[1]);
            $tersedia = Produk::aktif()->orderBy('ukuran_mm')->pluck('ukuran_mm')->map(fn ($u) => (float) $u)->unique()->values();
            $daftar = $tersedia->map(fn ($u) => rtrim(rtrim(number_format($u, 2, ',', ''), '0'), ','))->join(', ');
            if ($tersedia->isNotEmpty() && ! $tersedia->contains(fn ($u) => abs($u - $nilai) < 0.01)) {
                return 'Mohon maaf, ukuran '.rtrim(rtrim(number_format($nilai, 2, ',', ''), '0'), ',').' mm belum tersedia. '
                    .'Ukuran yang tersedia saat ini: '.$daftar.' mm. Untuk kebutuhan ukuran khusus, hubungi kami via WhatsApp: '.$wa();
            }
        }

        // Logo
        if ($ada(['logo', 'desain', 'design']) && $ada(['format', 'file', 'jenis file', 'png', 'jpg', 'jpeg', 'pdf', 'cdr', 'ai', 'ukuran file', 'resolusi'])) {
            return 'File logo dapat diunggah dalam format PNG, JPG, atau JPEG dengan ukuran maksimal 2 MB, saat memilih opsi "Cetak logo 1 warna" '
                .'di halaman detail produk (sebelum menambahkan ke keranjang).';
        }

        // Metode penyegelan & opsi cetak yang tersedia
        if ($ada(['metode', 'penyegelan']) && ! $ada(['beda', 'perbedaan', 'bedanya', 'dibanding', 'vs'])) {
            $metode = $this->daftarMetode();
            if ($metode === '') {
                return 'Saat ini belum ada metode penyegelan yang terdaftar. Silakan hubungi kami via WhatsApp: '.$wa();
            }

            return 'Metode penyegelan yang tersedia: '.$metode.'. Induction sealing direkatkan dengan mesin induksi sehingga sangat rapat, '
                .'sedangkan pressure sensitive cukup ditekan oleh tutup botol tanpa mesin. Anda memilihnya sendiri saat memesan di halaman detail produk.';
        }

        // Daftar bahan, warna, ukuran, dan opsi cetak yang tersedia: dijawab langsung dari data master
        $tanyaDaftar = $ada(['apa saja', 'apa aja', 'apa yang', 'ada apa', 'tersedia', 'pilihan', 'daftar', 'list', 'macam', 'jenis', 'varian', 'sedia', 'punya'])
            || count(array_filter(explode(' ', trim($q)))) <= 5;
        $topikLainnya = $tanyaHarga || $ada(['stok', 'stock', 'sisa', 'habis', 'kosong', 'aman', 'food grade', 'foodgrade', 'halal', 'bpom',
            'sertifikat', 'sertifikasi', 'beracun', 'pesanan saya', 'komplain', 'kirim', 'pengiriman', 'bayar', 'pembayaran', 'batal', 'refund']);
        if ($tanyaDaftar && ! $topikLainnya && $ada(['bahan', 'material'])) {
            $bahan = $this->daftarBahan();

            return $bahan === ''
                ? 'Saat ini belum ada pilihan bahan yang dapat dipesan. Silakan hubungi kami via WhatsApp: '.$wa()
                : 'Bahan seal yang tersedia: '.$bahan.'. Pilih bahan yang sesuai kebutuhan produk Anda di menu Produk.';
        }
        if ($tanyaDaftar && ! $topikLainnya && $ada(['warna', 'color', 'colour']) && ! $ada(['logo', 'cetak'])) {
            $warna = $this->daftarWarna();

            return $warna === ''
                ? 'Saat ini belum ada pilihan warna yang dapat dipesan. Silakan hubungi kami via WhatsApp: '.$wa()
                : 'Warna seal yang tersedia: '.$warna.'. Untuk warna khusus, hubungi kami via WhatsApp: '.$wa();
        }
        if ($tanyaDaftar && ! $topikLainnya && ! preg_match('/\d/', $q) && $ada(['ukuran', 'diameter', 'milimeter'])) {
            $ukuranAda = $this->daftarUkuran();

            return $ukuranAda === ''
                ? 'Saat ini belum ada pilihan ukuran yang dapat dipesan. Silakan hubungi kami via WhatsApp: '.$wa()
                : 'Ukuran (diameter) seal yang tersedia: '.$ukuranAda.' mm. Pilih ukuran yang sesuai dengan diameter mulut botol Anda.';
        }
        if ($tanyaDaftar && ! $topikLainnya && $ada(['opsi cetak', 'pilihan cetak', 'cetak'])) {
            $opsi = $this->daftarOpsiCetak();

            return $opsi === ''
                ? 'Saat ini belum ada pilihan opsi cetak yang terdaftar. Silakan hubungi kami via WhatsApp: '.$wa()
                : 'Opsi cetak yang tersedia: '.$opsi.'. Untuk opsi berlogo, unggah berkas logo (PNG, JPG, atau JPEG, maksimal 2 MB) di halaman detail produk.';
        }

        // Pengertian seal
        if ($ada(['apa itu', 'pengertian', 'arti', 'artinya', 'maksud', 'definisi']) && ($sebutSeal || $ada(['segel']))) {
            return 'Seal tutup botol adalah lapisan segel tipis'
                .($this->daftarBahan('atau') !== '' ? ' ('.Str::lower($this->daftarBahan('atau')).')' : '')
                .' yang dipasang di bawah tutup botol '
                .'untuk menutup rapat mulut botol. Seal menjaga isi agar tidak bocor, terlindung dari kontaminasi, dan menjadi tanda keaslian '
                .'karena akan rusak bila botol pernah dibuka.';
        }

        // Stok: jawab dengan data stok sebenarnya dari database
        if ($ada(['stok', 'stock', 'ready', 'persediaan', 'out of stock', 'sold out', 'kehabisan'])
            || ($ada(['habis', 'kosong', 'sisa', 'tersisa']) && ($sebutSeal || $ada(['barang', 'produk', 'ukuran', 'warna', 'bahan'])))) {
            return $this->jawabanStok($pertanyaan);
        }

        // Keamanan bahan / sertifikasi (tidak mengarang klaim)
        if ($ada(['aman', 'food grade', 'foodgrade', 'higienis', 'bpom', 'halal', 'sertifikat', 'sertifikasi', 'beracun'])) {
            return 'Seal berfungsi melindungi isi botol dari kebocoran dan kontaminasi. Untuk informasi detail mengenai spesifikasi atau sertifikasi bahan, '
                .'silakan hubungi tim kami via WhatsApp: '.$wa();
        }

        // Kecocokan dengan jenis botol: bila AI aktif, biarkan AI menjawab sesuai isi botol yang ditanyakan (madu, minyak, dll.)
        $untukBotol = $sebutSeal && $ada(['untuk', 'buat']) && $ada(['botol', 'jar', 'toples', 'wadah']);
        if (! $this->groq->aktif() && ! $tanyaHarga && ($untukBotol || ($ada(['cocok', 'dipakai', 'digunakan', 'dipake', 'bisa untuk', 'bisa buat', 'bisa dipakai']) && $ada(['botol', 'jar', 'toples', 'wadah', 'kemasan', 'kaca', 'plastik'])))) {
            return 'Seal dapat dipakai untuk botol plastik maupun kaca. Pilih ukuran sesuai diameter mulut botol Anda, lalu pilih metode penyegelan: '
                .'induction sealing (memerlukan mesin induksi, segel sangat rapat dan tahan bocor) atau pressure sensitive (cukup ditekan oleh tutup, tanpa mesin). '
                .'Untuk konsultasi kebutuhan khusus, hubungi kami via WhatsApp: '.$wa();
        }

        // Kontak, alamat, jam operasional
        if ($ada(['alamat', 'lokasi', 'kantor', 'pabrik', 'gudang', 'whatsapp', 'wa', 'telepon', 'telpon', 'nomor telepon', 'kontak', 'hubungi', 'cs', 'customer service', 'jam operasional', 'jam kerja', 'jam buka', 'buka jam', 'operasional'])) {
            return 'Untuk alamat, jam operasional, atau berbicara langsung dengan tim Segel Prima, silakan hubungi kami via WhatsApp: '.$wa();
        }

        return null;
    }

    /** Huruf kecil, hanya huruf/angka/spasi, diapit spasi agar mudah dicocokkan per kata utuh */
    private function normal(string $teks): string
    {
        $teks = preg_replace('/[^a-z0-9 ]+/', ' ', str_replace(["'", '’', '`'], '', Str::lower($teks)));
        // Huruf yang diulang karena gaya mengetik: "gimanaa" -> "gimana", "pesannn" -> "pesan", "dongggg" -> "dong"
        $teks = preg_replace('/([aiueo])\1+\b/', '$1', $teks);
        $teks = preg_replace('/([a-z])\1{2,}/', '$1', $teks);

        return ' '.trim(preg_replace('/\s+/', ' ', $teks)).' ';
    }

    /** Mengandung salah satu kata (utuh, boleh berimbuhan -nya/-an/-kah, mis. "bajunya", "pemesanannya") */
    private function adaKata(string $q, array $daftar): ?string
    {
        foreach ($daftar as $k) {
            if (preg_match('/ '.preg_quote($k, '/').'(nya|an|kah|lah|mu|ku)? /', $q)) {
                return $k;
            }
        }

        return null;
    }

    /** Barang selain seal yang ditanyakan (null bila pertanyaan tetap seputar seal / tidak menyebut barang lain) */
    private function barangBukanSeal(string $pertanyaan): ?string
    {
        $q = $this->normal($pertanyaan);

        if ($this->adaKata($q, self::KATA_SEAL)) {
            return null; // mis. "seal untuk botol minuman" tetap pertanyaan tentang seal
        }

        return $this->adaKata($q, self::BUKAN_PRODUK);
    }

    /** "cocok untuk ...?", "bisa dipakai buat ...?", "seal untuk ...?" */
    private function tanyaKecocokan(string $pertanyaan): bool
    {
        return $this->adaKata($this->normal($pertanyaan), ['cocok', 'bisa untuk', 'bisa buat', 'bisa dipakai', 'bisa dipake', 'dipakai', 'dipake', 'digunakan',
            'pakai', 'pake', 'untuk', 'buat', 'kegunaan', 'fungsi', 'tutup']) !== null;
    }

    private function jawabanTidakCocok(string $barang): string
    {
        return 'Seal Segel Prima dirancang khusus untuk menyegel mulut botol atau wadah (dipasang di bawah tutup botol agar isi tidak bocor dan tetap higienis), '
            .'jadi tidak cocok dan tidak dirancang untuk '.$barang.'. Seal dapat dipakai untuk botol atau jar berisi apa pun, misalnya madu, minyak, '
            .'minuman, obat, atau kosmetik, selama ukurannya sesuai diameter mulut botol. Ada kemasan botol yang ingin Anda segel?';
    }

    /** Semua produk aktif disebut satu per satu (nama = bahan + ukuran + warna), beserta MOQ dan stok terkini */
    private function jawabanDaftarProduk(): string
    {
        $produk = Produk::aktif()->orderBy('bahan')->orderBy('ukuran_mm')->orderBy('warna')->get();
        if ($produk->isEmpty()) {
            return 'Saat ini belum ada produk aktif di katalog.';
        }

        $baris = $produk->values()->map(fn ($p, $i) => ($i + 1).'. '.$this->barisProduk($p))->join("\n");

        return 'Berikut seluruh produk seal Segel Prima saat ini ('.$produk->count()." produk):\n".$baris
            ."\nSetiap produk dapat dipesan dengan metode penyegelan ".Str::lower($this->daftarMetode('atau') ?: '-')
            .' dan opsi cetak '.Str::lower($this->daftarOpsiCetak('atau') ?: '-').". Detailnya ada di menu Produk.";
    }

    private function jawabanCocokIsi(string $isi): string
    {
        return 'Bisa. Seal Segel Prima dapat dipakai untuk botol atau jar berisi '.$isi.', selama ukuran seal sesuai diameter mulut botolnya. '
            .'Untuk isi cair atau berminyak, seal aluminium foil dengan metode induction sealing paling rapat dan tahan bocor; '
            .'pressure sensitive lebih praktis karena tidak memerlukan mesin. Pilih ukuran dan bahan di menu Produk.';
    }

    private function jawabanBukanProduk(string $barang): string
    {
        return 'Mohon maaf, Segel Prima tidak menjual '.$barang.'. PT Segel Prima hanya menyediakan seal tutup botol'
            .($this->daftarBahan() !== '' ? ' (bahan '.Str::lower($this->daftarBahan()).')' : '')
            .' untuk kebutuhan kemasan perusahaan. '
            .'Ada yang bisa saya bantu seputar seal tutup botol, misalnya bahan, ukuran, atau cara memesan?';
    }

    /** "Bagaimana cara pesan?", "langkah pemesanannya bagaimana?", "tutorial order" */
    private function tanyaCaraPesan(string $pertanyaan): bool
    {
        $q = $this->normal($pertanyaan);

        return $this->adaKata($q, self::POLA_CARA) !== null
            && $this->adaKata($q, self::POLA_PESAN) !== null
            && $this->adaKata($q, self::BUKAN_CARA_PESAN) === null;
    }

    private function jawabanCaraPesan(): string
    {
        return "Berikut langkah-langkah memesan seal di Segel Prima:\n"
            ."1. Masuk atau daftar akun, lalu verifikasi email Anda.\n"
            ."2. Buka menu Produk dan pilih produk sesuai bahan, ukuran (diameter), dan warna.\n"
            ."3. Pilih metode penyegelan dan opsi cetak. Bila memilih cetak logo, unggah file logo Anda.\n"
            ."4. Isi jumlah pesanan (minimal sesuai MOQ), lalu klik Tambah ke Keranjang.\n"
            ."5. Buka Keranjang, klik Checkout, periksa alamat pengiriman, lalu konfirmasi pesanan. Surat pemesanan (PDF) dibuat otomatis dan dikirim ke email Anda.\n"
            ."6. Tunggu harga dari tim kami. Setelah harga ditetapkan, faktur dikirim ke email dan tampil di halaman pesanan.\n"
            ."7. Transfer sesuai total faktur, lalu unggah bukti transfer di halaman detail pesanan.\n"
            ."8. Setelah pembayaran diverifikasi, pesanan diproses dan dikirim oleh kurir internal Segel Prima. Konfirmasi penerimaan setelah barang sampai.";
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
        return 'Harga dikonfirmasi tim kami setelah pesanan diajukan. Anda dapat membuat pesanan lalu menunggu harga ditetapkan, '
            .'atau tanya langsung via WhatsApp: '.WhatsApp::tautan(self::PESAN_WA_HARGA);
    }

    /** Pertanyaan tidak jelas / tidak bisa dijawab: tanyakan balik maksud klien dan tawarkan bantuan */
    private function jawabanTidakTahu(): string
    {
        return 'Maaf, saya belum menangkap maksud Anda. Boleh dijelaskan sedikit lebih detail? '
            .'Saya bisa membantu misalnya soal ukuran, bahan, dan stok seal, cara memesan, status pesanan, pembayaran, pengiriman, atau komplain. '
            .'Untuk hal lain, Anda juga dapat menghubungi kami via WhatsApp: '.WhatsApp::tautan(self::PESAN_WA_UMUM);
    }

    /**
     * Data stok sebenarnya. Bila pertanyaan menyebut produk/ukuran/bahan/warna tertentu, hanya produk itu yang dibahas;
     * bila tidak, ringkasan semua produk aktif (yang habis, yang di bawah MOQ, dan yang tersedia).
     */
    private function jawabanStok(string $pertanyaan): string
    {
        $cari = $this->cariFAQProduk($pertanyaan);
        $produk = $cari['produk']->isNotEmpty() ? $cari['produk'] : Produk::aktif()->orderBy('ukuran_mm')->get();
        if ($produk->isEmpty()) {
            return 'Saat ini belum ada produk aktif di katalog. Silakan hubungi kami via WhatsApp: '.WhatsApp::tautan(self::PESAN_WA_UMUM);
        }

        $fmt = fn ($p) => $p->nama_produk.' ('.number_format($p->stok, 0, ',', '.').' pcs)';
        $habis = $produk->filter(fn ($p) => $p->stok <= 0);
        $kurang = $produk->filter(fn ($p) => $p->stok > 0 && ! $p->bisaDipesan());
        $siap = $produk->filter(fn ($p) => $p->bisaDipesan());

        $teks = 'Data stok saat ini: ';
        $teks .= $habis->isNotEmpty()
            ? 'stok habis untuk '.$habis->pluck('nama_produk')->join(', ', ' dan ').'. '
            : ($cari['produk']->isNotEmpty() ? '' : 'tidak ada produk yang stoknya habis. ');
        if ($kurang->isNotEmpty()) {
            $teks .= 'Stok di bawah MOQ (belum dapat dipesan): '.$kurang->map($fmt)->join(', ').'. ';
        }
        if ($siap->isNotEmpty()) {
            $teks .= 'Tersedia: '.$siap->map($fmt)->join(', ').'. ';
        }

        return trim($teks).' Stok dapat berubah sewaktu-waktu; jumlah pasti dikonfirmasi tim kami saat menetapkan harga.';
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

    /**
     * Jawaban baku berbasis aturan (tanpa AI). Dipakai sebagai acuan AI dan sebagai cadangan bila AI tidak tersedia.
     *
     * @return array{jawaban: string, jenis: string, sumber: string}|null
     */
    private function jawabanBaku(string $pertanyaan): ?array
    {
        // Pertanyaan berbahasa Inggris dijawab dalam bahasa Inggris
        if ($this->bahasaInggris($pertanyaan)) {
            return $this->jawabanInggris($pertanyaan);
        }

        // Menanyakan barang yang tidak dijual Segel Prima (mis. "berapa harga baju?") atau
        // apakah seal cocok dipakai untuk benda itu (mis. "cocok buat sepatu?")
        // Menanyakan kecocokan seal: untuk isi botol (minyak, madu, obat) -> cocok; untuk benda lain (sepatu, baju) -> tidak cocok
        $q = $this->normal($pertanyaan);
        if ($this->tanyaKecocokan($pertanyaan) && ! $this->tanyaHarga($pertanyaan)) {
            if (($isi = $this->adaKata($q, self::ISI_BOTOL)) && ! $this->adaKata($q, ['jual', 'menjual', 'jualan', 'beli', 'sedia', 'menyediakan'])) {
                return ['jawaban' => $this->jawabanCocokIsi($isi), 'jenis' => 'biasa', 'sumber' => 'baku'];
            }
            $benda = $this->adaKata($q, array_values(array_diff(self::BUKAN_PRODUK, self::ISI_BOTOL)));
            if ($benda && ($this->adaKata($q, self::KATA_SEAL) || $this->barangBukanSeal($pertanyaan))) {
                return ['jawaban' => $this->jawabanTidakCocok($benda), 'jenis' => 'biasa', 'sumber' => 'baku'];
            }
        }

        // "Segel Prima tidak menjual X" hanya bila klien memang ingin membeli / menanyakan harga atau ketersediaan X.
        // "cara bikin sepatu", "resep kue", dll. adalah pertanyaan di luar topik: diserahkan ke AI (dijawab sopan sesuai cakupan).
        $niatBeli = $this->adaKata($q, ['jual', 'menjual', 'jualan', 'beli', 'membeli', 'harga', 'berapa', 'sedia', 'menyediakan', 'tersedia', 'ada',
            'punya', 'pesan', 'memesan', 'order', 'stok', 'ready', 'produksi', 'memproduksi', 'bikin', 'buat', 'membuat', 'terima'])
            && ! $this->adaKata($q, ['cara', 'caranya', 'bagaimana', 'gimana', 'gmn', 'tutorial', 'resep', 'tips', 'langkah', 'belajar', 'how']);
        if ($niatBeli && ($barang = $this->barangBukanSeal($pertanyaan))) {
            $jawaban = $this->jawabanBukanProduk($barang);

            return ['jawaban' => $jawaban, 'jenis' => 'biasa', 'sumber' => 'baku'];
        }

        // Topik umum klien (daftar, lupa password, batal, resi, MOQ, ukuran, komplain, kontak, dst.)
        if ($niat = $this->jawabanNiat($pertanyaan)) {
            return ['jawaban' => $niat, 'jenis' => 'biasa', 'sumber' => 'baku'];
        }

        // Harga tidak ditampilkan: arahkan ke penawaran / WhatsApp
        if ($this->tanyaHarga($pertanyaan)) {
            return ['jawaban' => $this->jawabanHarga(), 'jenis' => 'biasa', 'sumber' => 'baku'];
        }

        // Pembayaran: hanya transfer bank sesuai faktur
        if ($this->tanyaPembayaran($pertanyaan)) {
            $metodeLain = $this->adaKata($this->normal($pertanyaan), ['cod', 'cicil', 'cicilan', 'paylater', 'tempo', 'qris', 'kartu kredit', 'ewallet', 'e wallet', 'gopay', 'ovo', 'dana', 'shopeepay', 'virtual account']);
            $label = ['cod' => 'COD (bayar di tempat)', 'cicil' => 'cicilan', 'qris' => 'QRIS', 'ovo' => 'OVO', 'dana' => 'DANA', 'gopay' => 'GoPay',
                'shopeepay' => 'ShopeePay', 'ewallet' => 'e-wallet', 'e wallet' => 'e-wallet', 'paylater' => 'PayLater', 'tempo' => 'tempo'][$metodeLain] ?? $metodeLain;
            $tambahan = $metodeLain ? ' Saat ini belum tersedia pembayaran '.$label.'.' : '';

            return ['jawaban' => self::JAWABAN_PEMBAYARAN.$tambahan, 'jenis' => 'biasa', 'sumber' => 'baku'];
        }

        // Cara / langkah / tutorial memesan
        if ($this->tanyaCaraPesan($pertanyaan)) {
            return ['jawaban' => $this->jawabanCaraPesan(), 'jenis' => 'biasa', 'sumber' => 'baku'];
        }

        return null;
    }

    /**
     * Minta jawaban ke model AI (Qwen di Groq). Prompt sengaja ringkas: FAQ yang relevan + ringkasan katalog,
     * karena model kecil di CPU butuh waktu sebanding panjang prompt. Null = AI gagal atau menjawab "tidak tahu".
     *
     * @return array{jawaban: string, jenis: string, sumber: string}|null
     */
    private function jawabanAi(string $pertanyaan, ?string $acuan = null): ?array
    {
            $relevan = $this->cariFAQProduk($pertanyaan);
            $jawaban = $this->groq->kirimPrompt(
                $this->susunPrompt($pertanyaan, $relevan['faq'], $relevan['produk'], $acuan),
                'Anda adalah Asisten Segel Prima, layanan pelanggan PT Segel Prima (produsen seal tutup botol untuk klien perusahaan). '
                .'Jawab dengan ramah dan singkat (maksimal 5 kalimat, kecuali menyampaikan langkah-langkah). '
                .'Bila ada INFORMASI RESMI di konteks, itu adalah aturan aplikasi Segel Prima yang WAJIB diikuti: pakai faktanya, jangan bertentangan, '
                .'tetapi sesuaikan kalimatnya agar benar-benar menjawab pertanyaan klien (jangan sekadar menyalin bila tidak nyambung). '
                .'SELALU jawab dalam bahasa yang sama dengan bahasa PERTANYAAN KLIEN, bahasa apa pun itu (Indonesia, Inggris, Jawa, Sunda, Mandarin, Jepang, Korea, Arab, Spanyol, dll.), '
                .'walaupun konteks di bawah ditulis dalam bahasa Indonesia; terjemahkan isi konteks bila perlu. '
                .'Kenali dulu bahasa pertanyaannya: pertanyaan berbahasa Spanyol dijawab dalam bahasa Spanyol, Jepang dalam bahasa Jepang, Jawa dalam bahasa Jawa, dan seterusnya. '
                .'JANGAN menjawab dalam bahasa Inggris kecuali pertanyaannya memang berbahasa Inggris. '
                .'Sumber utama: KONTEKS (FAQ, produk, pengetahuan dasar). Untuk pertanyaan umum seputar seal tutup botol, kemasan, '
                .'bahan, fungsi, atau cara kerjanya, Anda BOLEH menjawab dengan pengetahuan umum yang benar. '
                .'Pahami maksud pertanyaan walau kalimatnya tidak baku atau typo. '
                .'Layanan ini khusus B2B (tidak melayani eceran); jumlah pesanan minimal sebesar MOQ. '
                .'JANGAN menyebut harga, tarif, biaya, atau hitungan total dalam bentuk apa pun. Jika ditanya harga, jawab bahwa harga dikonfirmasi tim kami '
                .'setelah pesanan diajukan (klien membuat pesanan lalu menunggu harga ditetapkan), atau klien dapat menghubungi WhatsApp kami. '
                .'Jangan mengarang stok atau kebijakan perusahaan yang tidak ada di konteks. '
                .'Pembayaran HANYA lewat transfer bank sesuai faktur yang diterbitkan setelah harga dikonfirmasi; bukti transfer diunggah di halaman pesanan untuk diverifikasi tim kami. '
                .'JANGAN menyebut Midtrans, virtual account, e-wallet, QRIS, kartu kredit, atau nama bank dan nomor rekening tertentu. '
                .'Seal Segel Prima dapat dipakai untuk botol berisi apa pun (madu, minyak goreng, minuman, wine/anggur, obat, kosmetik, bahan kimia, dll.) '
                .'selama ukuran seal sesuai diameter mulut botol; pertanyaan seperti ini adalah pertanyaan tentang seal, bukan barang lain. '
                .'Aluminium foil dengan induction sealing paling rapat dan tahan bocor (cocok untuk cairan seperti madu dan minyak); pressure sensitive praktis tanpa mesin. '
                .'Segel Prima HANYA menjual seal tutup botol. Jika klien menanyakan barang lain (pakaian, makanan, elektronik, dll.), '
                .'minta maaf dengan sopan dan jelaskan bahwa Segel Prima tidak menjual barang tersebut, hanya seal tutup botol. '
                .'Sapaan, basa-basi, dan tes ("coba bisa ga") dibalas ramah dengan menawarkan bantuan. '
                .'Jika klien bertanya apakah seal bisa dipakai untuk benda selain botol/wadah (sepatu, baju, pintu, ponsel, dll.), jawab sopan bahwa seal Segel Prima '
                .'dirancang khusus untuk menyegel mulut botol/wadah sehingga tidak cocok untuk benda itu, lalu tawarkan bantuan seputar seal botol; JANGAN menjawab "tidak tahu". '
                .'Jika pesan klien tidak jelas, terlalu singkat, atau tidak bermakna (mis. "apasih", "hah", "terus?", "asdf", "?"), JANGAN menjawab "tidak tahu": '
                .'tanyakan dengan ramah apa maksudnya dan sebutkan beberapa contoh hal yang bisa dibantu (ukuran, bahan, stok, cara pesan, status pesanan, pembayaran, komplain). '
                .'Gunakan riwayat percakapan untuk memahami pesan lanjutan yang singkat. '
                .'Bila ditanya stok, sebutkan angkanya dari INFORMASI RESMI atau KONTEKS; jangan menyuruh klien mengecek sendiri. '
                .'Bila INFORMASI RESMI berupa daftar bernomor (mis. daftar produk atau langkah pemesanan), tampilkan SELURUH daftar apa adanya, satu item per baris, tanpa diringkas atau dikelompokkan. '
                .'Klien yang kesal, marah, atau mengeluh (mis. "emosi saya", "kecewa", "lama banget"): tunjukkan empati, minta maaf atas ketidaknyamanannya, '
                .'tanyakan kendalanya (mis. soal pesanan, pembayaran, atau pengiriman), dan sebutkan bahwa masalah pesanan dapat diajukan lewat menu Komplain atau WhatsApp kami. '
                .'Pertanyaan pengetahuan umum seputar seal (mis. "cara bikin seal", "seal terbuat dari apa") dijawab singkat dengan pengetahuan umum yang benar, '
                .'lalu sampaikan bahwa klien cukup memesan seal jadi di Segel Prima. '
                .'Pertanyaan apakah seal cocok untuk keperluan lain (mis. iklan, dekorasi): jelaskan fungsi seal sebenarnya; bila relevan sebutkan bahwa seal dapat dicetak logo 1 warna untuk branding kemasan. '
                .'Pertanyaan yang sama sekali di luar topik (mis. cara bikin iklan, cuaca, politik, PR sekolah): sampaikan dengan sopan bahwa Anda asisten khusus seputar seal tutup botol dan pemesanan di Segel Prima, '
                .'lalu tawarkan bantuan seputar itu; JANGAN berkata "belum menangkap maksud" bila maksudnya sebenarnya jelas. '
                .'Bila ditanya data perusahaan yang tidak ada di konteks, katakan Anda belum memiliki informasi tersebut dan sarankan menghubungi tim kami via WhatsApp. '
                .'Selalu berikan jawaban yang membantu; jangan pernah membalas hanya dengan kalimat "tidak tahu".'
            );

            if ($jawaban) {
                // Dianggap "tidak tahu" hanya bila jawaban pendek yang memang berisi kalimat itu
                // (model sering menambah kalimat lain; jangan membuang jawaban yang sebenarnya berguna).
                $tidakTahu = mb_strlen($jawaban) <= mb_strlen(self::TIDAK_TAHU) + 40
                    && Str::contains(Str::lower($jawaban), Str::lower(rtrim(self::TIDAK_TAHU, '.')));

                if (! $tidakTahu) {
                    return ['jawaban' => $jawaban, 'jenis' => 'biasa', 'sumber' => $this->groq->penyedia()];
                }
                // AI menjawab "tidak tahu": biarkan jawaban cadangan lokal mencoba dulu.
            }

        return null;
    }

    private function susunPrompt(string $pertanyaan, Collection $faq, Collection $produk, ?string $acuan = null): string
    {
        $konteks = self::FAKTA_LAYANAN."\n";
        if ($acuan) {
            $konteks .= "INFORMASI RESMI (aturan aplikasi Segel Prima untuk topik ini, wajib diikuti):\n".$acuan."\n\n";
        }
        if ($faq->isNotEmpty()) {
            $konteks .= "KONTEKS FAQ (paling relevan):\n";
            foreach ($faq as $f) {
                $konteks .= "- T: {$f->pertanyaan}\n  J: {$f->jawaban}\n";
            }
        }
        $konteks .= "\nPENGETAHUAN DASAR:\n";
        foreach (self::PENGETAHUAN as [, $jawab]) {
            $konteks .= '- '.$jawab."\n";
        }
        // Metode penyegelan & opsi cetak tidak melekat pada produk: klien memilihnya sendiri saat memesan
        $konteks .= "\nPILIHAN SAAT MEMESAN (berlaku untuk semua produk, dipilih klien):\n";
        $konteks .= '- Metode penyegelan: '.(\App\Models\MetodePenyegelan::orderBy('nama_metode')->pluck('nama_metode')->join(', ') ?: '-')."\n";
        $konteks .= '- Opsi cetak: '.(\App\Models\OpsiCetak::orderBy('nama_opsi')->pluck('nama_opsi')->join(', ') ?: '-')."\n";
        // Ringkasan katalog (bukan seluruh baris produk) agar prompt tetap pendek
        $aktif = Produk::aktif();
        $ukuran = (clone $aktif)->orderBy('ukuran_mm')->pluck('ukuran_mm')
            ->map(fn ($u) => rtrim(rtrim(number_format((float) $u, 2, '.', ''), '0'), '.'))->unique()->join(', ');
        $konteks .= "\nPILIHAN SPESIFIKASI TERDAFTAR (data master Admin; sebutkan daftar ini bila klien bertanya pilihan apa saja yang tersedia):\n";
        $konteks .= '- Bahan: '.($this->daftarBahan() ?: '-')."\n";
        $konteks .= '- Ukuran (diameter): '.($this->daftarUkuran() ?: '-')." mm\n";
        $konteks .= '- Warna: '.($this->daftarWarna() ?: '-')."\n";
        $konteks .= "\nKATALOG PRODUK AKTIF (kombinasi yang sudah ada barangnya; kombinasi di luar ini belum tersedia):\n";
        $konteks .= '- Bahan: '.((clone $aktif)->distinct()->orderBy('bahan')->pluck('bahan')->join(', ') ?: '-')."\n";
        $konteks .= '- Ukuran (diameter): '.($ukuran ?: '-')." mm\n";
        $konteks .= '- Warna: '.((clone $aktif)->distinct()->orderBy('warna')->pluck('warna')->join(', ') ?: '-')."\n";
        $konteks .= '- MOQ mulai '.number_format((int) ((clone $aktif)->min('moq') ?: 100), 0, ',', '.')." pcs\n";
        if ($produk->isNotEmpty()) {
            $konteks .= "PRODUK YANG DISEBUT KLIEN:\n";
            foreach ($produk->take(4) as $p) {
                $konteks .= '- '.$this->barisProduk($p)."\n";
            }
        }

        $riwayat = collect($this->riwayat())->filter(fn ($r) => ($r['jenis'] ?? 'biasa') === 'biasa')->take(-4)
            ->map(fn ($r) => ($r['peran'] === 'klien' ? 'Klien' : 'Asisten').': '.$r['teks'])->join("\n");
        if ($riwayat !== '') {
            $konteks .= "\nRIWAYAT PERCAKAPAN:\n".$riwayat."\n";
        }

        return $konteks."\nPERTANYAAN KLIEN: ".$pertanyaan
            ."\n(Jawab dalam bahasa yang sama dengan pertanyaan klien di atas.)\nJAWABAN:";
    }

    /* ---------- Daftar pilihan spesifikasi, selalu dibaca ulang dari data master ----------
       Dipakai agar jawaban chatbot langsung mengikuti data yang ditambah, diubah,
       atau dihapus Admin pada halaman Kelola Bahan, Ukuran, Warna, Metode Penyegelan,
       dan Opsi Cetak, tanpa ada daftar yang ditulis tetap di dalam kode. */

    /** Susun daftar menjadi kalimat, misalnya "a, b, dan c". Kosong bila tidak ada data. */
    private function rangkai($nilai, string $penutup = 'dan'): string
    {
        $nilai = collect($nilai)->map(fn ($v) => trim((string) $v))->filter()->values();
        if ($nilai->isEmpty()) {
            return '';
        }
        if ($nilai->count() === 1) {
            return (string) $nilai->first();
        }

        return $nilai->slice(0, -1)->join(', ').' '.$penutup.' '.$nilai->last();
    }

    private function daftarBahan(string $penutup = 'dan'): string
    {
        return $this->rangkai(\App\Models\Bahan::where('tersedia', true)->orderBy('nama_bahan')->pluck('nama_bahan'), $penutup);
    }

    private function daftarWarna(string $penutup = 'dan'): string
    {
        return $this->rangkai(\App\Models\Warna::where('tersedia', true)->orderBy('nama_warna')->pluck('nama_warna'), $penutup);
    }

    private function daftarUkuran(string $penutup = 'dan'): string
    {
        $nilai = \App\Models\Ukuran::where('tersedia', true)->orderBy('nilai_mm')->pluck('nilai_mm')
            ->map(fn ($u) => rtrim(rtrim(number_format((float) $u, 2, ',', ''), '0'), ','));

        return $this->rangkai($nilai, $penutup);
    }

    private function daftarMetode(string $penutup = 'dan'): string
    {
        return $this->rangkai(\App\Models\MetodePenyegelan::orderBy('nama_metode')->pluck('nama_metode'), $penutup);
    }

    private function daftarOpsiCetak(string $penutup = 'dan'): string
    {
        return $this->rangkai(\App\Models\OpsiCetak::orderBy('nama_opsi')->pluck('nama_opsi'), $penutup);
    }

    /** Kalimat "bahan X, ukuran Y mm, dan warna Z" untuk jawaban ringkas; bagian kosong dilewati. */
    private function ringkasanPilihan(): string
    {
        $bagian = [];
        if (($b = $this->daftarBahan()) !== '') {
            $bagian[] = 'bahan '.\Illuminate\Support\Str::lower($b);
        }
        if (($u = $this->daftarUkuran()) !== '') {
            $bagian[] = 'ukuran (diameter) '.$u.' mm';
        }
        if (($w = $this->daftarWarna()) !== '') {
            $bagian[] = 'warna '.\Illuminate\Support\Str::lower($w);
        }

        return $this->rangkai($bagian, 'serta');
    }

    private function jawabanProduk(Collection $produk): string
    {
        $baris = $produk->take(4)->map(fn ($p) => '• '.$this->barisProduk($p))->join("\n");

        return "Berikut produk yang sesuai:\n".$baris."\nBuka menu Produk untuk melihat detail dan memesan.";
    }

    private function barisProduk(Produk $p): string
    {
        return sprintf(
            '%s — %sMOQ %s pcs, %s',
            $p->nama_produk,
            $p->daftar_wadah ? 'cocok untuk '.lcfirst(implode(', ', $p->daftar_wadah)).'; ' : '',
            number_format($p->moq, 0, ',', '.'),
            strtolower($p->stok_label)
        );
    }

    private function riwayat(): array
    {
        return session('chatbot', []);
    }
}
