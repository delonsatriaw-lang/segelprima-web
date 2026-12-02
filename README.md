# Segel Prima — Aplikasi Pemesanan B2B PT Segel Prima

Aplikasi pemesanan seal tutup botol untuk klien perusahaan, dibuat dengan **Laravel 12**, **HTML + CSS** (tanpa framework CSS)
dan **MySQL**. Struktur database mengikuti *Class Diagram* (10 tabel + 5 tabel pilihan spesifikasi) dan tampilan mengikuti rancangan UI Figma (34 layar).
Chatbot terhubung ke **Ollama** (opsional) sesuai «External Service» pada class diagram.

---

## 1. Kebutuhan

| Perangkat | Versi |
|---|---|
| PHP | 8.2 atau lebih baru (ekstensi: pdo_mysql, mbstring, gd, fileinfo, zip, dom) |
| Composer | 2.x |
| MySQL / MariaDB | MySQL 5.7+ / MariaDB 10.3+ (XAMPP / Laragon sudah cukup) |
| Ollama (opsional) | untuk jawaban chatbot berbasis AI — https://ollama.com |

> Folder `vendor/` **tidak disertakan** di zip. Folder ini dibuat otomatis oleh `composer install`.

## 2. Cara Menjalankan

```bash
composer install                 # 1. install library Laravel
# 2. buat database kosong bernama "segel_prima" di phpMyAdmin
php artisan migrate --seed       # 3. buat tabel + isi data contoh
php artisan storage:link         # 4. agar foto produk, surat pemesanan, faktur, bukti transfer, & file laporan bisa diakses
php artisan serve                # 5. jalankan, buka http://127.0.0.1:8000
```

Pengaturan database ada di file **`.env`** (`DB_DATABASE=segel_prima`, `DB_USERNAME=root`, `DB_PASSWORD=`).
Jika `.env` belum ada: salin `.env.example` menjadi `.env`, lalu `php artisan key:generate`.

Mengulang database dari awal: `php artisan migrate:fresh --seed`

Data awal hanya berisi admin, klien, master spesifikasi, produk, dan FAQ. **Pesanan, pembayaran, pengiriman, dan komplain dikosongkan** (terisi dari transaksi nyata).
Pada database yang sudah berisi transaksi, kosongkan tanpa mengulang database: `php artisan segelprima:kosongkan-transaksi` (data & berkas unggahan terkait pesanan, pembayaran, komplain dihapus; produk, klien, FAQ, dan laporan tidak disentuh).
Stok produk jadi (kolom `stok` pada produk) berkurang otomatis saat pesanan dibuat dan kembali saat Admin membatalkan pesanan; Admin mengisi ulang stok di menu Kelola Produk.
Produk dibentuk oleh **bahan + ukuran + warna** (satu kombinasi = satu produk) dan bernama otomatis, contoh `Aluminium foil 28 mm Abu-abu metalik`.
**Metode penyegelan dan opsi cetak dipilih klien** di halaman detail produk saat memesan; Admin hanya mengelola daftarnya (menu Metode Penyegelan & Opsi Cetak) dan FAQ/chatbot ikut menyesuaikan.
`php artisan migrate` memindahkan pilihan lama ke baris pesanan, menggabungkan produk kembar (dulu dibedakan opsi cetak), dan merapikan nama produk.
Foto produk bawaan ada di `database/seeders/foto-produk` (dipasang otomatis oleh seeder); gambar hero/login ada di `public/images`.

## 3. Akun Contoh

Semua login lewat satu halaman: **http://127.0.0.1:8000/login**

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | admin@segelprima.test | password123 |
| Klien (PT Sinar Botol Nusantara) | klien@segelprima.test | password123 |
| Klien lain | majukemasan@segelprima.test, tirtajaya@segelprima.test, udberkah@segelprima.test | password123 |

Klien baru juga bisa mendaftar sendiri di `/registrasi`.

## 4. Alur Aplikasi

**Klien**
1. Registrasi / login → Beranda (produk populer) → Produk (filter bahan, ukuran, warna + pencarian).
2. Detail produk: pilih spesifikasi (bahan, ukuran, warna, metode penyegelan, opsi cetak) → sistem mencari produk dengan kombinasi tersebut.
3. Tambah ke keranjang (minimal MOQ). **Harga tidak ditampilkan ke Klien** (katalog, detail produk, keranjang, checkout, konfirmasi); MOQ tetap tampil.
4. Checkout → Periksa pesanan → Konfirmasi → nomor pesanan `SG-001`, status **Menunggu Harga**, dan **Surat Pemesanan (PDF)** `SP-SG-001` dibuat otomatis (tombol *Unduh Surat Pemesanan*).
5. Admin menetapkan harga → status **Menunggu Pembayaran**, Klien mendapat notifikasi, harga/total tampil, dan **Faktur (PDF)** `INV-SG-001` dapat diunduh.
6. Pembayaran: **Bayar via Transfer** → transfer ke rekening PT Segel Prima sesuai faktur → unggah bukti transfer (JPG/JPEG/PNG/PDF maks. 2 MB) → status **Menunggu Verifikasi Pembayaran**. Bila ditolak, alasan tampil di detail pesanan dan bukti dapat diunggah ulang.
7. Pesanan saya → detail pesanan & info pengiriman → **Konfirmasi penerimaan**.
8. Ajukan komplain (dengan bukti) → status komplain & tanggapan admin.
9. Chatbot "Asisten Segel Prima" (tombol bulat di kanan bawah) dan tombol **Tanya info lebih lanjut via WhatsApp** (footer, detail produk, detail pesanan, jendela chatbot).

**Admin**
1. Dashboard: pesanan baru, menunggu penawaran, menunggu verifikasi pembayaran, siap dikirim, komplain terbuka, penjualan bulan ini + grafik 6 bulan.
2. Kelola Produk (bahan, ukuran, warna, metode penyegelan, opsi cetak, harga per pcs, MOQ, foto, aktif/nonaktif).
   Kelima spesifikasi dipilih lewat **dropdown**. Isi dropdown dikelola di menu sidebar **Bahan**, **Ukuran**, **Warna**, **Metode Penyegelan**, dan **Opsi Cetak**
   (tambah / ubah / hapus). Contoh: ingin menambah bahan baru → buka menu *Bahan* → *+ Tambah data* → bahan itu langsung muncul di dropdown *Bahan* pada halaman Produk.
   Ukuran diurutkan dari kecil ke besar. Mengubah nama pilihan ikut memperbarui produk yang memakainya; pilihan yang masih dipakai produk tidak bisa dihapus.
3. Kelola Pesanan:
   - status *Menunggu Penawaran*: unduh surat pemesanan, isi **Harga per pcs (sesuai keputusan Owner)** tiap baris (isian awal = `produk.harga`, harga acuan internal) → simpan → faktur terbit;
   - status *Menunggu Verifikasi Pembayaran*: periksa bukti transfer → **Setujui pembayaran** (→ Diproses) atau **Tolak** dengan alasan (→ kembali Menunggu Pembayaran);
   - lalu Kelola Pengiriman (kurir internal Segel Prima, tanggal kirim).
4. Kelola Komplain (tanggapan + status) dan Kelola FAQ (sumber jawaban chatbot).
5. Laporan Penjualan: pilih periode & format (PDF/Excel) → laporan tersimpan di tabel `laporan_penjualan` → unduh PDF/Excel.

**Status pesanan otomatis:**
`Menunggu Penawaran` → (admin menetapkan harga, faktur terbit) `Menunggu Pembayaran` → (klien unggah bukti transfer) `Menunggu Verifikasi Pembayaran` → (admin menyetujui; bila ditolak kembali ke `Menunggu Pembayaran`) `Diproses` → (pengiriman disimpan) `Dikirim` → (klien konfirmasi) `Diterima` → (admin) `Selesai`.
Penjualan pada laporan = pesanan dengan status Diproses, Dikirim, Diterima, atau Selesai.

## 5. Chatbot & Ollama

Chatbot (`ManajerChatbotController`) bekerja dalam 2 lapis:

1. **AI (Ollama) — utama.** Seluruh FAQ aktif + seluruh produk aktif + riwayat percakapan dikirim ke model AI lokal, sehingga
   pertanyaan dengan kalimat bebas ("bagaimana cara memesan?") tetap dipahami. Chatbot **tidak menyebut harga**: pertanyaan harga dijawab baku (harga dikonfirmasi setelah pesanan diajukan + tautan WhatsApp).
2. **Cadangan tanpa AI** — bila Ollama mati/gagal, jawaban dicari dari FAQ (kata kunci, pertanyaan, isi jawaban, dengan penanganan
   imbuhan seperti memesan→pesan) dan data produk. Bila tidak ada: *"Maaf, saya belum dapat menjawab itu."* disertai tautan WhatsApp (tautan dapat diklik di jendela chatbot).

Menyiapkan Ollama (sekali saja):
```bash
ollama pull llama3.2      # unduh model (~2 GB)
ollama serve              # biasanya sudah berjalan otomatis; tes di browser: http://127.0.0.1:11434
```
`.env` (sudah terisi bawaan): `OLLAMA_ENABLED=true`, `OLLAMA_ENDPOINT=http://127.0.0.1:11434`, `OLLAMA_MODEL=llama3.2`, `OLLAMA_TIMEOUT=120`.
Setelah mengubah `.env` jalankan `php artisan config:clear`. Pertanyaan pertama bisa lambat (model dimuat ke memori).
Jika chatbot hanya menjawab "belum dapat menjawab", jalankan `php artisan chatbot:tes` untuk mengecek Ollama, lalu lihat `storage/logs/laravel.log`.
Jika FAQ baru (fungsi seal, cara memesan) belum muncul di database lama, tambahkan lewat menu admin **FAQ** atau jalankan `php artisan migrate:fresh --seed`.
Agar chatbot makin pintar, tambahkan entri di menu admin **FAQ**.

## 5b. Pembayaran transfer bank, faktur, dan WhatsApp

Pembayaran memakai **transfer bank + unggah bukti transfer**, diverifikasi manual oleh Admin (tidak ada payment gateway/virtual account).
Integrasi Midtrans sudah dihapus (service, route, view, webhook, konfigurasi, perintah `midtrans:tes`, dan kolom `midtrans_*` pada tabel `pembayaran`).

Isi di `.env` (dibaca lewat `config/services.php`), lalu `php artisan config:clear`:
```
BANK_NAMA="Nama Bank"
BANK_NOMOR_REKENING="1234567890"
BANK_ATAS_NAMA="PT Segel Prima"
WHATSAPP_NUMBER="628123456789"      # format 62xxxxxxxxxx
```
Rekening dicetak pada faktur dan tampil di halaman pembayaran Klien. Selama `WHATSAPP_NUMBER` masih placeholder, tombol WhatsApp membuka WhatsApp tanpa nomor tujuan.

Berkas PDF dibuat dengan Barryvdh DomPDF di `storage/app/public`: `surat-pemesanan/` (tanpa harga), `faktur/`, dan bukti transfer di `bukti-transfer/`.
Nama berkas surat/faktur memuat kode acak agar tidak dapat ditebak lewat URL `/storage/...`; unduh lewat route aplikasi (Klien hanya pesanannya sendiri).
Kolom baru tabel `pesanan`: `file_surat`, `tanggal_penawaran`, `nomor_faktur`, `file_faktur`, `tanggal_faktur`, `bukti_transfer`, `tanggal_bukti_transfer`, `catatan_verifikasi`; `detail_pesanan.harga_satuan` boleh kosong sampai Admin menetapkan harga.
Setelah memperbarui kode: `php artisan migrate` (migration `000029` skema, `000030` FAQ).
Pesanan lama berstatus *Menunggu Pembayaran* yang dibuat sebelum alur ini tidak punya faktur; selesaikan/batalkan atau buat ulang.

## 6. Pemetaan Class Diagram → Kode

| Class diagram | File Laravel |
|---|---|
| Admin, Klien, Produk, Pesanan, Detail_Pesanan, Pembayaran, Pengiriman, Komplain, FAQ, Laporan_Penjualan | `app/Models/*.php` + `database/migrations/*` |
| ManajerKlien (registrasi, login, logout) | `ManajerKlienController` |
| ManajerAdmin (tampilDashboard) | `ManajerAdminController` |
| ManajerProduk (tampilKatalog, filterProduk, pilihSpesifikasi, mengelolaProduk) | `ManajerProdukController` |
| Pilihan spesifikasi (Bahan, Ukuran, Warna, Metode Penyegelan, Opsi Cetak) | `ManajerSpesifikasiController` + `app/Models/{Bahan,Ukuran,Warna,MetodePenyegelan,OpsiCetak}.php` |
| ManajerPesanan (membuatPesanan, hitungHarga, tetapkanHarga, menerimaPesanan, mengelolaPesanan) | `ManajerPesananController` |
| ManajerPembayaran (melakukanPembayaran, validasiBukti, verifikasi/tolak bukti transfer) | `ManajerPembayaranController` |
| Surat pemesanan & faktur (PDF) | `app/Services/DokumenPesanan.php`, `resources/views/pdf/*` |
| Tautan WhatsApp | `app/Services/WhatsApp.php` |
| ManajerPengiriman (mengelolaPengiriman) | `ManajerPengirimanController` |
| ManajerKomplain (mengajukanKomplain, mengelolaKomplain) | `ManajerKomplainController` |
| ManajerFAQ (mengelolaFAQ) | `ManajerFAQController` |
| ManajerChatbot (menggunakanChatbot, cariFAQProduk, mintaJawaban) | `ManajerChatbotController` |
| ManajerLaporan (membuatLaporanPenjualan, unduhLaporan) | `ManajerLaporanController` |
| «External Service» Ollama (kirimPrompt, kembalikanJawaban) | `app/Services/Ollama.php` |
| Menu* (MenuProduk, MenuPemesanan, MenuKelolaProduk, …) | `resources/views/klien/*`, `resources/views/admin/*`, `resources/views/auth/*` |
| MenuPemesanan `-keranjang: list` | `app/Services/Keranjang.php` (disimpan di session) |

Catatan tipe data: kolom uang (`harga`, `harga_satuan`, `jumlah_bayar`, `total_penjualan`)
memakai `DECIMAL(15,2)` di MySQL (lebih tepat untuk uang dibanding FLOAT), dan dibaca sebagai float di model.

## 7. Struktur Folder

```
app/Http/Controllers/   → Controller (nama mengikuti class "Manajer..." di class diagram)
app/Models/             → 15 model Eloquent
app/Services/           → Keranjang (session) & Ollama (chatbot AI)
database/migrations/    → 10 tabel + 5 tabel pilihan spesifikasi
database/seeders/       → data contoh
database/segel_prima.sql       → skema SQL (alternatif import phpMyAdmin / lampiran laporan)
public/css/style.css    → seluruh desain (HTML + CSS murni)
public/js/app.js        → script kecil (menu, upload, chatbot)
public/images/seal.svg  → ilustrasi seal Segel Prima (foto produk bawaan)
resources/views/        → tampilan Blade (auth, klien, admin)
routes/web.php          → daftar URL
lang/id/validation.php  → pesan validasi Bahasa Indonesia
```

## 8. Masalah yang Sering Muncul

- **Foto / bukti bayar / file laporan tidak tampil atau 404** → jalankan `php artisan storage:link`, dan pastikan `APP_URL` di `.env` sama dengan alamat di browser.
- **`Unknown database 'segel_prima'`** → buat dulu database `segel_prima` di phpMyAdmin.
- **Unduh PDF error `Class "Barryvdh\DomPDF\Facade\Pdf" not found`** → jalankan ulang `composer install`.
- **Upload gagal untuk file besar** → naikkan `upload_max_filesize` & `post_max_size` di `php.ini` (mis. 10M).


## Catatan Upgrade (database lama)

Fitur pilihan spesifikasi menambah 5 tabel baru (migrasi `2026_01_01_000017_create_master_spesifikasi_tables`).
Jika database Anda sudah berisi data, cukup jalankan `php artisan migrate` — daftar pilihan otomatis terisi dari nilai spesifikasi yang sudah dipakai produk, tanpa menghapus data apa pun.

## Catatan: Validasi, Ukuran (Diameter), dan Harga Grosir

**Ukuran = diameter seal (mm).** Klien tidak mengetik dimensi bebas; ukuran hanya dipilih dari daftar ukuran standar yang diinput Admin di menu **Ukuran**.

**Validasi**
- *Pilihan spesifikasi* (opsi cetak, ukuran/diameter, warna, metode penyegelan, bahan): server hanya menerima nilai yang terdaftar di tabel master
  (`bahan`, `ukuran`, `warna`, `metode_penyegelan`, `opsi_cetak`). Nilai di luar daftar ditolak dengan pesan. Berlaku di halaman klien (`pilihSpesifikasi`) dan form produk Admin.
- *Jumlah pesanan*: wajib diisi, bilangan bulat, lebih dari nol, dan minimal sesuai MOQ. Kosong, nol, negatif, desimal, atau huruf ditolak dengan pesan yang menjelaskan perbaikannya.
- *Input diameter oleh Admin* (menu Ukuran): wajib angka 1-999 mm dengan maksimal 2 angka di belakang titik desimal (cocok dengan `DECIMAL(8,2)`).
  Nilai yang tidak presisi (mis. `28.123`, `28,5`, `1e2`, huruf) **ditolak**, tidak dibulatkan diam-diam. Diameter yang sama tidak boleh didaftarkan dua kali.

**Harga.** Sistem ini khusus B2B, sehingga hanya ada satu harga per pcs untuk setiap produk (tidak ada harga eceran). Besarnya harga **ditetapkan Owner**; Admin hanya menginput nilainya di menu **Produk**.
Nilainya disimpan di tabel `produk` (kolom `harga`).
`produk.harga` hanya **harga acuan internal Admin** dan tidak pernah tampil ke Klien. Saat pesanan dibuat `detail_pesanan.harga_satuan` masih kosong; Admin mengisinya per baris (isian awal = harga acuan, boleh diubah) sesuai keputusan Owner, sehingga riwayat harga tidak berubah bila harga produk diperbarui.
**MOQ** = jumlah minimum yang boleh dipesan.

## Catatan: Jawaban Chatbot untuk Pembayaran

Pembayaran hanya lewat **transfer bank sesuai faktur**. Pertanyaan singkat tentang pembayaran dijawab langsung dengan jawaban baku (tidak lewat model AI, karena model kecil sering mengarang bank atau metode bayar),
dan FAQ "Metode bayar apa saja?" serta "Bagaimana cara memesan?" disamakan dengan alur aplikasi.
Untuk database lama jalankan `php artisan migrate` (migrasi `000030` memperbarui FAQ tersebut dan menonaktifkan FAQ lama yang masih menyebut Midtrans/pembayaran online atau nominal harga). Pertanyaan harga dijawab baku: harga dikonfirmasi setelah pesanan diajukan, atau tanya via WhatsApp.

## Catatan: Unggah Logo (Opsi Cetak Logo) dan FAQ Ukuran Otomatis

**Unggah logo.** Produk dengan opsi cetak berisi kata "logo" (mis. *Cetak logo 1 warna*) mewajibkan klien mengunggah logo (PNG/JPG/JPEG, maks. 2 MB) di halaman Detail Produk.
Logo disimpan di `storage/app/public/logo-pesanan` (pastikan `php artisan storage:link` sudah dijalankan) dan tercatat di kolom `detail_pesanan.file_logo`.
Klien dapat mengganti logo di halaman Keranjang; pesanan tidak dapat dilanjutkan sebelum logo diunggah. Admin melihat dan mengunduh logo di menu Pesanan (detail pesanan).
Varian logo tersedia untuk semua ukuran foil. Untuk database lama jalankan `php artisan migrate` (migrasi `000019` menambah kolom, `000020` membuat varian logo yang belum ada).

**FAQ ukuran otomatis.** FAQ "Ukuran apa yang tersedia?" disusun dari tabel `ukuran` dan diperbarui otomatis setiap Admin menambah, mengubah, atau menghapus ukuran (`App\Services\FaqOtomatis`), sehingga jawaban chatbot selalu mengikuti daftar ukuran terbaru.
Jawaban FAQ ini tidak perlu diedit manual (akan ditimpa saat ukuran berubah).


## Riwayat pesanan tidak ikut berubah saat produk diedit

Baris pesanan (`detail_pesanan`) menyimpan salinan `nama_produk`, `bahan`, `ukuran_mm`, `warna`, dan `foto_produk` saat pesanan dibuat. Admin boleh mengubah spesifikasi produk kapan saja tanpa mengubah pesanan yang sudah masuk. Untuk database lama jalankan `php artisan migrate` (migrasi `000025`; baris lama disalin dari data produk saat ini, jadi pesanan yang sudah telanjur berubah perlu dikoreksi manual).


## 5. Catatan Deploy (Railway) & Fitur Tambahan

- **Error `Field 'id_xxx' doesn't have a default value`** berarti kolom ID tabel di database Railway tidak AUTO_INCREMENT
  (biasanya karena tabel dipindah lewat DBeaver Data Transfer). Jalankan `database/perbaiki-auto-increment.sql` di DBeaver
  (Alt+X). Tabel `notifikasi` ikut diperbaiki, sehingga notifikasi kembali muncul.
- Agar kegagalan tersembunyi (mis. gagal menyimpan notifikasi) terlihat di log Railway, set variabel `LOG_CHANNEL=stderr`.
- **Notifikasi langsung**: lonceng (klien & admin) memeriksa notifikasi baru tiap 15 detik; notifikasi baru muncul sebagai pop-up
  tanpa memuat ulang halaman. Admin juga diberi tahu saat klien baru mendaftar, komplain baru diajukan, dan pesanan diselesaikan klien.
- **Hapus akun (klien)**: menu *Akun saya* -> *Hapus akun saya*. Wajib kata sandi. Belum pernah memesan -> dihapus permanen;
  punya riwayat pesanan -> tidak bisa masuk lagi, email dilepas, data transaksi tetap disimpan. Diblokir selama ada pesanan berjalan,
  pengembalian dana tertunda, atau komplain terbuka.
- Tampilan HP: tabel menjadi kartu, panel notifikasi selebar layar, kolom samping menjadi satu kolom.

## 6. Email ke Klien (Brevo)

Email dikirim ke alamat email akun Klien (tidak ada email untuk Admin, karena Admin memakai notifikasi di web):

| Kejadian | Email | Lampiran |
|---|---|---|
| Pesanan dibuat | Pesanan berhasil dibuat | Surat Pemesanan (PDF) |
| Admin menetapkan harga | Faktur & rekening tujuan | Faktur (PDF) |
| Bukti transfer disetujui | Pembayaran dikonfirmasi (status Diproses) | - |
| Bukti transfer ditolak | Alasan penolakan + tautan unggah ulang (status **Pembayaran Ditolak**) | - |
| Data pengiriman disimpan | Pesanan sedang dikirim | - |
| Pesanan ditandai sampai | Pesanan sudah sampai | - |
| Dana pesanan batal dikembalikan | Dana sudah dikembalikan | - |
| Komplain diajukan / dibalas | Konfirmasi komplain / isi tanggapan admin | - |
| Registrasi | Tautan verifikasi email (24 jam) | - |
| Lupa password | Tautan atur ulang kata sandi (60 menit) | - |

- Klien baru boleh login, tetapi **checkout dikunci sampai email diverifikasi** (ada tombol *Kirim ulang email verifikasi*). Klien lama otomatis dianggap terverifikasi.
- Gagal kirim email tidak menggagalkan proses (pesanan/pembayaran/komplain tetap tersimpan); errornya dicatat dengan awalan `[EMAIL GAGAL]` di log.
- Kode: `app/Services/EmailKlien.php` (isi tiap email), `app/Mail/PesanEmail.php` + `resources/views/emails/` (template), `app/Mail/Transport/BrevoTransport.php` (kirim lewat API Brevo tanpa package tambahan).

**Variabel Railway:** `MAIL_MAILER=brevo`, `BREVO_API_KEY=...`, `MAIL_FROM_ADDRESS=` (email pengirim yang sudah diverifikasi di Brevo), `MAIL_FROM_NAME`, dan `APP_URL=https://<domain-railway>`.
Setelah deploy jalankan `php artisan migrate` (migrasi `000032` status Pembayaran Ditolak, `000033` verifikasi email & tabel reset password).
