/* Script kecil: menu, dropdown akun, dropdown pilihan (select kustom), nama berkas upload, chatbot */
(function () {
    // Toggle elemen (menu mobile, sidebar admin, dropdown akun, form tambah data)
    document.addEventListener('click', function (e) {
        var t = e.target.closest('[data-toggle]');
        if (t) {
            e.preventDefault();
            var el = document.querySelector(t.getAttribute('data-toggle'));
            if (el) el.classList.toggle(el.dataset.kelas || 'open');
            return;
        }
        // tutup dropdown bila klik di luar
        document.querySelectorAll('.dropdown.open').forEach(function (d) {
            if (!d.parentElement.contains(e.target)) d.classList.remove('open');
        });
        // tutup sidebar admin (tampilan HP) bila mengetuk di luar sidebar
        var sb = document.querySelector('.sidebar.open');
        if (sb && !sb.contains(e.target)) sb.classList.remove('open');
    });

    document.addEventListener('DOMContentLoaded', function () {
        // Tampilkan nama berkas yang dipilih
        document.querySelectorAll('.upload input[type=file]').forEach(function (input) {
            input.addEventListener('change', function () {
                var label = input.closest('.upload').querySelector('.nama-berkas');
                if (label) label.textContent = input.files.length ? input.files[0].name : '';
            });
        });

        // Ganti spesifikasi produk -> kirim form otomatis
        document.querySelectorAll('[data-auto-submit]').forEach(function (el) {
            el.addEventListener('change', function () { el.form.submit(); });
        });

        initMatikanIsiOtomatis();
        initFormProduk();
        initPilihFile();
        initValidasiForm();
        initKonfirmasi();
        initDropdown();
        initChatbot();
        initToast();
        initTabel();
        initNotifikasi();
    });



    /* =====================================================================
     * Matikan kotak "Saved info / isi otomatis" bawaan browser pada form isian.
     * Tampilan kotak itu milik browser dan tidak bisa diubah, jadi dimatikan.
     * Browser Chromium (Chrome/Edge) mengabaikan autocomplete="off" pada kolom nama/alamat/telepon,
     * tetapi berhenti menawarkan isi otomatis bila nilai autocomplete-nya tidak dikenali.
     * Form MASUK (login) tidak diubah agar pengelola kata sandi browser tetap bisa dipakai.
     * ===================================================================== */
    function initMatikanIsiOtomatis() {
        document.querySelectorAll('form').forEach(function (form) {
            if (form.hasAttribute('data-isi-otomatis')) return;
            var sandi = form.querySelectorAll('input[type=password]');
            var formLogin = sandi.length === 1 && !form.querySelector('[name=password_confirmation]') && !form.querySelector('[name=token]');
            if (formLogin) return;

            form.setAttribute('autocomplete', 'off');
            form.querySelectorAll('input, textarea, select').forEach(function (el) {
                var tipe = (el.type || '').toLowerCase();
                if (['hidden', 'file', 'submit', 'button', 'checkbox', 'radio', 'range', 'color'].indexOf(tipe) >= 0) return;
                if (el.hasAttribute('data-isi-otomatis')) return;
                // kata sandi baru: cegah saran isi otomatis; kolom lain: nilai unik yang tidak dikenali browser
                el.setAttribute('autocomplete', tipe === 'password' ? 'new-password' : 'sp-' + (el.name || el.id || 'isian').replace(/[^a-z0-9_-]/gi, ''));
            });
        });
    }

    /* =====================================================================
     * Tombol pilih file bergaya website (pengganti "Choose File / No file chosen")
     * Semua <input type=file> di luar kotak .upload dibungkus otomatis.
     * ===================================================================== */
    /**
     * Form produk (admin): nama otomatis mengikuti bahan/ukuran/warna (sama dengan Produk::namaBaku di server)
     * dan pratinjau foto sebelum disimpan.
     */
    function initFormProduk() {
        var nama = document.querySelector('[data-nama-otomatis]');
        if (nama) {
            var form = nama.form;
            var ambil = function (n) { var el = form.querySelector('[name=' + n + ']'); return el ? el.value.replace(/\s+/g, ' ').trim() : ''; };
            var besar = function (t) { return t ? t.charAt(0).toUpperCase() + t.slice(1) : ''; };
            var susun = function () {
                var b = ambil('bahan'), u = ambil('ukuran_mm'), w = ambil('warna');
                if (!b || !u || !w) return;
                var d = (Math.round(parseFloat(u) * 100) / 100).toString().replace('.', ',');
                nama.value = ('Seal ' + besar(b) + ' ' + d + ' mm ' + besar(w)).slice(0, 100);
            };
            ['bahan', 'ukuran_mm', 'warna'].forEach(function (n) {
                var el = form.querySelector('[name=' + n + ']');
                if (el) el.addEventListener('change', susun);
            });
            susun();
        }

        var img = document.querySelector('[data-pratinjau-foto]');
        if (img) {
            var input = img.parentNode.querySelector('input[type=file]');
            var url = null;
            if (input) input.addEventListener('change', function () {
                if (url) { URL.revokeObjectURL(url); url = null; }
                var f = input.files && input.files[0];
                if (f && /^image\//.test(f.type)) { url = URL.createObjectURL(f); img.src = url; }
                else img.src = img.getAttribute('data-awal');
            });
        }
    }

    function initPilihFile() {
        document.querySelectorAll('input[type=file]').forEach(function (input) {
            if (input.closest('.upload') || input.closest('.pilih-file')) return;

            var bungkus = document.createElement('label');
            bungkus.className = 'pilih-file' + (input.dataset.ukuran === 'kecil' || input.closest('form[style*="display:flex"]') ? ' kecil' : '');
            input.parentNode.insertBefore(bungkus, input);
            bungkus.appendChild(input);

            var tombol = document.createElement('span');
            tombol.className = 'pilih-file-tombol';
            tombol.textContent = input.multiple ? 'Pilih file' : 'Pilih file';
            var nama = document.createElement('span');
            nama.className = 'pilih-file-nama';
            nama.textContent = 'Belum ada file dipilih';
            bungkus.appendChild(tombol);
            bungkus.appendChild(nama);

            input.addEventListener('change', function () {
                var ada = input.files && input.files.length;
                nama.textContent = ada ? input.files[0].name : 'Belum ada file dipilih';
                bungkus.classList.toggle('terisi', !!ada);
            });
        });
    }

    /* =====================================================================
     * Validasi form dengan pesan bergaya website (pengganti balon bawaan browser
     * seperti "Please fill out this field" / "Please select a file").
     * Validasi server (Laravel) tetap berjalan seperti biasa.
     * ===================================================================== */
    function pesanValidasi(el) {
        var v = el.validity;
        var tipe = (el.type || '').toLowerCase();
        if (v.valueMissing) {
            if (tipe === 'file') return 'Pilih file terlebih dahulu.';
            if (tipe === 'checkbox') return 'Centang kotak ini untuk melanjutkan.';
            if (tipe === 'radio' || el.tagName === 'SELECT') return 'Pilih salah satu terlebih dahulu.';
            return 'Kolom ini wajib diisi.';
        }
        if (v.typeMismatch) {
            if (tipe === 'email') return 'Format email tidak valid. Contoh: nama@perusahaan.co.id';
            if (tipe === 'url') return 'Format alamat tautan tidak valid.';
            return 'Format isian tidak sesuai.';
        }
        if (v.tooShort) return 'Minimal ' + el.minLength + ' karakter (saat ini ' + el.value.length + ').';
        if (v.tooLong) return 'Maksimal ' + el.maxLength + ' karakter.';
        if (v.rangeUnderflow) return 'Nilai minimal ' + Number(el.min).toLocaleString('id-ID') + '.';
        if (v.rangeOverflow) return 'Nilai maksimal ' + Number(el.max).toLocaleString('id-ID') + '.';
        if (v.stepMismatch) return 'Isi dengan kelipatan ' + el.step + '.';
        if (v.badInput) return tipe === 'number' ? 'Isi dengan angka.' : 'Isian tidak valid.';
        if (v.patternMismatch) return el.title || 'Format isian tidak sesuai.';
        return 'Isian tidak valid.';
    }

    function tempatPesan(el) {
        return el.closest('.upload') || el.closest('.pilih-file') || el;
    }

    function hapusPesan(el) {
        el.classList.remove('isian-salah');
        var tempat = tempatPesan(el);
        tempat.classList.remove('isian-salah');
        var lama = tempat.parentNode && tempat.parentNode.querySelector('[data-error-js="' + (el.name || el.id) + '"]');
        if (lama) lama.remove();
    }

    function tampilPesan(el, teks) {
        hapusPesan(el);
        var tempat = tempatPesan(el);
        el.classList.add('isian-salah');
        tempat.classList.add('isian-salah');
        var div = document.createElement('div');
        div.className = 'error error-js';
        div.setAttribute('data-error-js', el.name || el.id);
        div.textContent = teks;
        tempat.insertAdjacentElement('afterend', div);
    }

    function validasiForm(form) {
        var pertama = null;
        var sudah = {};
        Array.prototype.forEach.call(form.elements, function (el) {
            if (!el.willValidate || el.type === 'submit' || el.type === 'button') return;
            if (el.type === 'radio') {
                if (sudah[el.name]) return;
                sudah[el.name] = true;
            }
            if (el.checkValidity()) { hapusPesan(el); return; }
            tampilPesan(el, pesanValidasi(el));
            if (!pertama) pertama = el;
        });
        if (pertama) {
            var sasaran = tempatPesan(pertama);
            sasaran.scrollIntoView({ behavior: 'smooth', block: 'center' });
            if (pertama.type !== 'file' && pertama.offsetParent !== null) setTimeout(function () { pertama.focus({ preventScroll: true }); }, 250);
            return false;
        }
        return true;
    }

    function initValidasiForm() {
        document.querySelectorAll('form').forEach(function (f) {
            if (!f.hasAttribute('data-validasi-browser')) f.setAttribute('novalidate', '');
        });
        // pesan hilang begitu kolom diperbaiki
        ['input', 'change'].forEach(function (jenis) {
            document.addEventListener(jenis, function (e) {
                var el = e.target;
                if (!el.form || !el.form.hasAttribute('novalidate') || !el.willValidate) return;
                if (el.checkValidity()) hapusPesan(el);
            });
        });
    }

    /* =====================================================================
     * Kotak konfirmasi bergaya website (pengganti confirm() bawaan browser).
     * Pakai: <form data-konfirmasi="Pesan..." data-konfirmasi-judul="Judul?" data-konfirmasi-tombol="Ya, simpan" data-konfirmasi-bahaya>
     *        atau pada tombol submit: <button data-konfirmasi="...">
     * ===================================================================== */
    function bukaKonfirmasi(opsi, lanjut) {
        var latar = document.createElement('div');
        latar.className = 'modal-latar modal-konfirmasi';
        latar.setAttribute('role', 'dialog');
        latar.setAttribute('aria-modal', 'true');

        var kotak = document.createElement('div');
        kotak.className = 'modal-kotak';
        var judul = document.createElement('h2');
        judul.textContent = opsi.judul || 'Lanjutkan?';
        var pesan = document.createElement('p');
        pesan.textContent = opsi.pesan || '';
        var tombol = document.createElement('div');
        tombol.className = 'dua-tombol';
        var batal = document.createElement('button');
        batal.type = 'button';
        batal.className = 'btn btn-outline';
        batal.textContent = 'Batal';
        var ya = document.createElement('button');
        ya.type = 'button';
        ya.className = 'btn ' + (opsi.bahaya ? 'btn-danger' : 'btn-primary');
        ya.textContent = opsi.tombol || 'Ya, lanjutkan';

        tombol.appendChild(batal);
        tombol.appendChild(ya);
        kotak.appendChild(judul);
        kotak.appendChild(pesan);
        kotak.appendChild(tombol);
        latar.appendChild(kotak);
        document.body.appendChild(latar);
        document.body.classList.add('modal-terbuka');
        setTimeout(function () { ya.focus(); }, 30);

        function tutup() {
            latar.remove();
            document.body.classList.remove('modal-terbuka');
            document.removeEventListener('keydown', tombolEsc);
        }
        function tombolEsc(e) { if (e.key === 'Escape') tutup(); }
        document.addEventListener('keydown', tombolEsc);
        batal.addEventListener('click', tutup);
        latar.addEventListener('click', function (e) { if (e.target === latar) tutup(); });
        ya.addEventListener('click', function () {
            ya.disabled = true;
            tutup();
            lanjut();
        });
    }

    function opsiDari(el) {
        return {
            pesan: el.getAttribute('data-konfirmasi'),
            judul: el.getAttribute('data-konfirmasi-judul'),
            tombol: el.getAttribute('data-konfirmasi-tombol'),
            bahaya: el.hasAttribute('data-konfirmasi-bahaya'),
        };
    }

    function initKonfirmasi() {
        var tombolTerakhir = null;
        document.addEventListener('click', function (e) {
            var b = e.target.closest('button[type=submit], input[type=submit], button:not([type])');
            if (b && b.form) tombolTerakhir = b;
        }, true);

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (form.dataset.sudahDikonfirmasi === '1') return;

            // 1) validasi isian dulu
            if (form.hasAttribute('novalidate') && !form.hasAttribute('data-tanpa-validasi') && !validasiForm(form)) {
                e.preventDefault();
                return;
            }

            // 2) konfirmasi (dari tombol yang diklik, atau dari form)
            var sumber = (tombolTerakhir && tombolTerakhir.form === form && tombolTerakhir.hasAttribute('data-konfirmasi')) ? tombolTerakhir
                : (form.hasAttribute('data-konfirmasi') ? form : null);
            if (!sumber) return;

            e.preventDefault();
            var tombol = tombolTerakhir && tombolTerakhir.form === form ? tombolTerakhir : null;
            bukaKonfirmasi(opsiDari(sumber), function () {
                form.dataset.sudahDikonfirmasi = '1';
                if (form.requestSubmit) form.requestSubmit(tombol || undefined); else form.submit();
            });
        });
    }

    /* Notifikasi pop-up: hilang otomatis (lebih lama bila ada rincian), bisa ditutup manual */
    function pasangToast(toast) {
        var timer;
        function tutup() {
            clearTimeout(timer);
            toast.classList.add('keluar');
            setTimeout(function () { toast.remove(); }, 260);
        }
        function jadwalkan() {
            timer = setTimeout(tutup, toast.querySelector('ul') ? 12000 : 6000);
        }
        var x = toast.querySelector('[data-toast-tutup]');
        if (x) x.addEventListener('click', function (e) { e.stopPropagation(); tutup(); });
        toast.addEventListener('mouseenter', function () { clearTimeout(timer); });
        toast.addEventListener('mouseleave', jadwalkan);
        jadwalkan();
    }

    function initToast() {
        document.querySelectorAll('[data-toast]').forEach(pasangToast);
    }

    /* Tabel -> kartu di HP: salin teks <th> ke atribut data-label tiap <td> (dipakai CSS pada layar kecil) */
    function initTabel() {
        document.querySelectorAll('table.tabel').forEach(function (tabel) {
            var judul = Array.prototype.map.call(tabel.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
            if (!judul.length) return;
            tabel.classList.add('tabel-kartu');
            tabel.querySelectorAll('tbody tr').forEach(function (tr) {
                Array.prototype.forEach.call(tr.children, function (td, i) {
                    if (td.tagName !== 'TD' || td.colSpan > 1) return;
                    td.setAttribute('data-label', judul[i] || '');
                });
            });
        });
    }

    /* Notifikasi langsung: tanya server tiap beberapa detik; bila ada yang baru -> pop-up, angka & isi lonceng ikut diperbarui */
    function initNotifikasi() {
        var lonceng = document.querySelector('[data-notif]');
        if (!lonceng || !lonceng.dataset.cek) return;

        var url = lonceng.dataset.cek;
        var terakhir = parseInt(lonceng.dataset.terakhir || '0', 10) || 0;
        var badge = lonceng.querySelector('[data-notif-jumlah]');
        var daftar = lonceng.querySelector('[data-notif-daftar]');
        var semua = lonceng.querySelector('[data-notif-semua]');
        var judulAwal = document.title.replace(/^\(\d+\+?\)\s*/, '');
        var meta = document.querySelector('meta[name="csrf-token"]');
        var csrf = meta ? meta.getAttribute('content') : '';
        var berhenti = false;
        var sedangCek = false;
        var JEDA = 15000;

        var IKON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7"/><path d="M10 20a2 2 0 0 0 4 0"/></svg>';
        var PERINGATAN = ['pembayaran_gagal', 'pembatalan_pesanan', 'akun_dihapus'];

        function bukaNotifikasi(alamat) {
            // alamat /baca memakai POST: tandai dibaca lalu diarahkan ke halaman tujuan
            var f = document.createElement('form');
            f.method = 'POST';
            f.action = alamat;
            var t = document.createElement('input');
            t.type = 'hidden'; t.name = '_token'; t.value = csrf;
            f.appendChild(t);
            document.body.appendChild(f);
            f.submit();
        }

        function bungkusToast() {
            var wrap = document.querySelector('.toast-wrap');
            if (!wrap) {
                wrap = document.createElement('div');
                wrap.className = 'toast-wrap';
                wrap.setAttribute('aria-live', 'polite');
                document.body.appendChild(wrap);
            }
            return wrap;
        }

        function tampilToast(n) {
            var toast = document.createElement('div');
            toast.className = 'toast klik ' + (PERINGATAN.indexOf(n.jenis) >= 0 ? 'toast-peringatan' : 'toast-sukses');
            toast.setAttribute('role', 'status');

            var ikon = document.createElement('div');
            ikon.className = 'toast-ikon';
            ikon.setAttribute('aria-hidden', 'true');
            ikon.innerHTML = IKON; // konstanta, bukan data dari server

            var isi = document.createElement('div');
            isi.className = 'toast-isi';
            var judul = document.createElement('strong');
            judul.textContent = n.judul;
            var pesan = document.createElement('p');
            pesan.textContent = n.pesan;
            isi.appendChild(judul);
            isi.appendChild(pesan);
            isi.addEventListener('click', function () { bukaNotifikasi(n.baca); });

            var tutup = document.createElement('button');
            tutup.type = 'button';
            tutup.className = 'toast-tutup';
            tutup.setAttribute('data-toast-tutup', '');
            tutup.setAttribute('aria-label', 'Tutup notifikasi');
            tutup.textContent = '×';

            toast.appendChild(ikon);
            toast.appendChild(isi);
            toast.appendChild(tutup);
            bungkusToast().appendChild(toast);
            pasangToast(toast);
        }

        function perbarui(data) {
            var jumlah = data.jumlah || 0;
            if (badge) {
                badge.textContent = jumlah > 99 ? '99+' : String(jumlah);
                badge.hidden = jumlah <= 0;
            }
            if (semua) semua.hidden = jumlah <= 0;
            if (daftar) {
                daftar.innerHTML = data.daftar || '<div class="notif-kosong">Belum ada notifikasi.</div>'; // HTML dirender server (Blade, sudah di-escape)
            }
            document.title = (jumlah > 0 ? '(' + (jumlah > 99 ? '99+' : jumlah) + ') ' : '') + judulAwal;
            perbaruiLencana(data.lencana);
        }

        /* Angka penanda di menu samping Admin (jumlah pekerjaan yang menunggu), ikut diperbarui tanpa reload */
        function perbaruiLencana(peta) {
            if (!peta) return;
            Object.keys(peta).forEach(function (rute) {
                var el = document.querySelector('[data-lencana="' + rute + '"]');
                if (!el) return;
                var n = peta[rute] || 0;
                el.textContent = n > 99 ? '99+' : String(n);
                el.hidden = n <= 0;
            });
            document.querySelectorAll('[data-lencana-grup]').forEach(function (g) {
                var grup = g.closest('details');
                var total = 0;
                if (grup) grup.querySelectorAll('[data-lencana]').forEach(function (e) { total += peta[e.getAttribute('data-lencana')] || 0; });
                g.textContent = total > 99 ? '99+' : String(total);
                g.hidden = total <= 0;
            });
        }

        function cek() {
            if (berhenti || sedangCek || document.hidden) return;
            sedangCek = true;
            fetch(url + '?sesudah=' + terakhir, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (r) {
                    // sesi habis -> server mengarahkan ke halaman login (bukan JSON): berhenti bertanya
                    if (!r.ok || r.redirected) { berhenti = true; return null; }
                    return r.json();
                })
                .then(function (data) {
                    if (!data) return;
                    (data.baru || []).slice(0, 3).forEach(tampilToast);
                    if (data.terakhir > terakhir) terakhir = data.terakhir;
                    perbarui(data);
                })
                .catch(function () { /* jaringan putus sebentar: coba lagi pada putaran berikutnya */ })
                .then(function () { sedangCek = false; });
        }

        setInterval(cek, JEDA);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) cek(); });
    }

    /* Dropdown kustom: <select> asli tetap dipakai (nilai, validasi, kirim form), hanya tampilannya diganti */
    function initDropdown() {
        var PANAH = '<svg class="panah" viewBox="0 0 10 10" aria-hidden="true"><path d="M1 3h8L5 8z" fill="#1F3D2F"/></svg>';
        var terbuka = null; // {wrap, menu, tutup}

        function tutupSemua() { if (terbuka) terbuka.tutup(); }
        document.addEventListener('click', function (e) {
            if (terbuka && !terbuka.wrap.contains(e.target) && !terbuka.menu.contains(e.target)) tutupSemua();
        });
        window.addEventListener('resize', tutupSemua);
        window.addEventListener('scroll', function (e) {
            if (terbuka && !terbuka.menu.contains(e.target)) tutupSemua();
        }, true);

        document.querySelectorAll('select').forEach(function (select) {
            if (select.multiple || select.size > 1 || select.dataset.native !== undefined) return;

            var wrap = document.createElement('div');
            wrap.className = 'pilih';
            if (select.style.width) { wrap.style.width = select.style.width; select.style.width = ''; }
            select.parentNode.insertBefore(wrap, select);
            wrap.appendChild(select);
            select.classList.add('pilih-asli');
            select.tabIndex = -1;

            var tombol = document.createElement('button');
            tombol.type = 'button';
            tombol.className = 'pilih-tombol';
            tombol.setAttribute('aria-haspopup', 'listbox');
            tombol.setAttribute('aria-expanded', 'false');
            tombol.innerHTML = '<span class="teks"></span>' + PANAH;
            wrap.appendChild(tombol);
            var teks = tombol.querySelector('.teks');

            var menu = document.createElement('ul');
            menu.className = 'pilih-menu';
            menu.setAttribute('role', 'listbox');
            menu.hidden = true;
            var aktif = -1;

            function opsi() { return Array.prototype.slice.call(select.options); }
            function adaPlaceholder(o) { return o.disabled && o.value === ''; }

            function segarkanTombol() {
                var o = select.options[select.selectedIndex];
                var kosong = !o || adaPlaceholder(o);
                teks.textContent = o ? o.textContent.trim() : '';
                teks.classList.toggle('kosong', kosong);
                wrap.classList.toggle('mati', select.disabled);
                tombol.disabled = select.disabled;
            }

            function isiMenu() {
                menu.innerHTML = '';
                var grupTerakhir = null;
                opsi().forEach(function (o, i) {
                    if (adaPlaceholder(o)) return;
                    // <optgroup>: tampilkan judul kelompok (tidak bisa dipilih)
                    var grup = o.parentNode && o.parentNode.tagName === 'OPTGROUP' ? o.parentNode : null;
                    if (grup && grup !== grupTerakhir) {
                        var judul = document.createElement('li');
                        judul.className = 'mati grup';
                        judul.setAttribute('role', 'presentation');
                        judul.textContent = grup.label;
                        menu.appendChild(judul);
                    }
                    grupTerakhir = grup;
                    var li = document.createElement('li');
                    li.setAttribute('role', 'option');
                    li.dataset.i = i;
                    li.textContent = o.textContent.trim();
                    if (o.disabled) li.className = 'mati';
                    if (i === select.selectedIndex) li.classList.add('dipilih');
                    menu.appendChild(li);
                });
            }

            function sorot(li) {
                var semua = menu.querySelectorAll('li');
                semua.forEach(function (x) { x.classList.remove('aktif'); });
                if (li) { li.classList.add('aktif'); li.scrollIntoView({ block: 'nearest' }); aktif = +li.dataset.i; }
            }

            function posisi() {
                var r = tombol.getBoundingClientRect();
                menu.style.minWidth = r.width + 'px';
                menu.style.left = r.left + 'px';
                var tinggi = Math.min(menu.scrollHeight, 260);
                var bawah = window.innerHeight - r.bottom;
                if (bawah < tinggi + 12 && r.top > bawah) {
                    menu.style.top = 'auto';
                    menu.style.bottom = (window.innerHeight - r.top + 6) + 'px';
                } else {
                    menu.style.bottom = 'auto';
                    menu.style.top = (r.bottom + 6) + 'px';
                }
            }

            function tutup() {
                menu.hidden = true;
                wrap.classList.remove('buka');
                tombol.setAttribute('aria-expanded', 'false');
                if (menu.parentNode === document.body) document.body.removeChild(menu);
                if (terbuka && terbuka.menu === menu) terbuka = null;
            }

            function buka() {
                if (select.disabled) return;
                tutupSemua();
                isiMenu();
                document.body.appendChild(menu);
                menu.hidden = false;
                wrap.classList.add('buka');
                tombol.setAttribute('aria-expanded', 'true');
                posisi();
                terbuka = { wrap: wrap, menu: menu, tutup: tutup };
                sorot(menu.querySelector('li.dipilih') || menu.querySelector('li:not(.mati)'));
            }

            function pilih(i) {
                var o = select.options[i];
                if (!o || o.disabled) return;
                var berubah = select.selectedIndex !== i;
                select.selectedIndex = i;
                segarkanTombol();
                tutup();
                tombol.focus();
                if (berubah) select.dispatchEvent(new Event('change', { bubbles: true }));
            }

            function geser(arah) {
                var li = Array.prototype.slice.call(menu.querySelectorAll('li:not(.mati)'));
                if (!li.length) return;
                var sekarang = li.findIndex(function (x) { return +x.dataset.i === aktif; });
                var baru = sekarang < 0 ? (arah > 0 ? 0 : li.length - 1) : Math.max(0, Math.min(li.length - 1, sekarang + arah));
                sorot(li[baru]);
            }

            tombol.addEventListener('click', function () { menu.hidden ? buka() : tutup(); });
            tombol.addEventListener('keydown', function (e) {
                var terbukaIni = !menu.hidden;
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (!terbukaIni) buka(); else geser(e.key === 'ArrowDown' ? 1 : -1);
                } else if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    if (!terbukaIni) buka();
                    else { var li = menu.querySelector('li.aktif'); if (li) pilih(+li.dataset.i); }
                } else if (e.key === 'Escape' && terbukaIni) {
                    e.preventDefault(); tutup();
                } else if (e.key === 'Tab' && terbukaIni) {
                    tutup();
                } else if ((e.key === 'Home' || e.key === 'End') && terbukaIni) {
                    e.preventDefault();
                    var semua = menu.querySelectorAll('li:not(.mati)');
                    if (semua.length) sorot(semua[e.key === 'Home' ? 0 : semua.length - 1]);
                } else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                    // ketik huruf/angka untuk melompat ke pilihan yang diawali karakter tsb
                    var huruf = e.key.toLowerCase();
                    var cocok = opsi().findIndex(function (o, i) { return !o.disabled && i > select.selectedIndex && o.textContent.trim().toLowerCase().indexOf(huruf) === 0; });
                    if (cocok < 0) cocok = opsi().findIndex(function (o) { return !o.disabled && o.textContent.trim().toLowerCase().indexOf(huruf) === 0; });
                    if (cocok >= 0) {
                        if (terbukaIni) { isiMenu(); sorot(menu.querySelector('li[data-i="' + cocok + '"]')); }
                        else pilih(cocok);
                    }
                }
            });

            menu.addEventListener('mousedown', function (e) { e.preventDefault(); });
            menu.addEventListener('click', function (e) {
                var li = e.target.closest('li');
                if (li && !li.classList.contains('mati')) pilih(+li.dataset.i);
            });
            menu.addEventListener('mousemove', function (e) {
                var li = e.target.closest('li');
                if (li && !li.classList.contains('mati')) sorot(li);
            });

            // klik <label for=...> memfokuskan select asli -> arahkan ke tombol
            select.addEventListener('focus', function () { tombol.focus(); });
            // validasi bawaan browser (required) -> tampilkan tombol bermasalah
            select.addEventListener('invalid', function () { tombol.focus(); });
            if (select.form) select.form.addEventListener('reset', function () { setTimeout(segarkanTombol, 0); });
            select.addEventListener('change', segarkanTombol);

            segarkanTombol();
        });
    }

    function initChatbot() {
        var form = document.getElementById('chatForm');
        var isi = document.getElementById('chatIsi');
        if (!form || !isi) return;

        var gulir = function () { isi.scrollTop = isi.scrollHeight; };
        gulir();

        // Isi gelembung dengan teks biasa; alamat http(s) (mis. tautan WhatsApp) dijadikan tautan yang dapat diklik.
        // Memakai node DOM (bukan innerHTML) sehingga isi jawaban tetap aman.
        var isiTeks = function (el, teks) {
            var pola = /https?:\/\/[^\s<>"]+/g;
            var akhir = 0;
            var m;
            while ((m = pola.exec(teks)) !== null) {
                var url = m[0];
                var sisa = '';
                var tanda = url.match(/[.,;:!?)]+$/);
                if (tanda) {
                    sisa = tanda[0];
                    url = url.slice(0, url.length - sisa.length);
                }
                if (m.index > akhir) el.appendChild(document.createTextNode(teks.slice(akhir, m.index)));
                var a = document.createElement('a');
                a.href = url;
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
                a.textContent = url;
                el.appendChild(a);
                if (sisa) el.appendChild(document.createTextNode(sisa));
                akhir = m.index + m[0].length;
            }
            if (akhir < teks.length) el.appendChild(document.createTextNode(teks.slice(akhir)));
        };

        var tambah = function (teks, kelas) {
            var div = document.createElement('div');
            div.className = 'gelembung ' + kelas;
            isiTeks(div, teks);
            isi.appendChild(div);
            gulir();
            return div;
        };

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            // kolom dikosongkan setelah terkirim; jangan sampai validasi form umum menampilkan "wajib diisi"
            e.stopPropagation();
            var input = form.querySelector('input[name=pertanyaan]');
            var pertanyaan = input.value.trim();
            if (!pertanyaan) return;

            tambah(pertanyaan, 'klien');
            input.value = '';
            var memuat = tambah('Asisten sedang mengetik…', 'bot memuat');

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('input[name=_token]').value
                },
                body: JSON.stringify({ pertanyaan: pertanyaan })
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    memuat.remove();
                    if (data.jenis === 'tidak_tahu') {
                        // jawaban sudah memuat arahan + tautan WhatsApp dari server
                        tambah(data.jawaban, 'tidak_tahu');
                    } else {
                        tambah(data.jawaban || 'Maaf, terjadi kesalahan.', 'bot');
                    }
                })
                .catch(function () {
                    memuat.remove();
                    tambah('Maaf, koneksi bermasalah. Coba lagi.', 'tidak_tahu');
                });
        });
    }
})();

/* =====================================================================
 * Isian formulir klien:
 *  - Nomor telepon dengan awalan +62 tetap ([data-telepon62])
 *  - Pilihan NPWP / NIB; NPWP diisi lewat 15 kotak berformat 00.000.000.0-000.000
 *  - Saran wilayah Jabodetabek saat mengetik alamat ([data-saran-alamat]),
 *    sumber data: /data/wilayah-jabodetabek.json (kode wilayah Kemendagri)
 * ===================================================================== */
(function () {
    'use strict';

    /* ---------- Telepon +62: hanya angka, tanpa 0 / 62 di depan ---------- */
    document.addEventListener('input', function (e) {
        var el = e.target;
        if (!el.matches || !el.matches('[data-telepon62]')) return;
        var d = el.value.replace(/\D+/g, '');
        if (d.indexOf('62') === 0 && d.length > 10) d = d.slice(2);
        d = d.replace(/^0+/, '').slice(0, 13);
        if (el.value !== d) el.value = d;
    });

    /* ---------- NPWP / NIB ---------- */
    function aturIdentitas(select) {
        var form = select.form || document;
        form.querySelectorAll('[data-isian-identitas]').forEach(function (blok) {
            var aktif = blok.getAttribute('data-isian-identitas') === select.value;
            blok.hidden = !aktif;
            blok.querySelectorAll('input[name]').forEach(function (i) { i.disabled = !aktif; });
        });
    }
    document.querySelectorAll('select[data-pilih-identitas]').forEach(function (s) {
        aturIdentitas(s);
        s.addEventListener('change', function () {
            aturIdentitas(s);
            var blok = (s.form || document).querySelector('[data-isian-identitas="' + s.value + '"]');
            var pertama = blok && blok.querySelector('input:not([type=hidden])');
            if (pertama) setTimeout(function () { pertama.focus(); }, 50);
        });
    });
    document.querySelectorAll('input[name="npwp_nib"][inputmode="numeric"]').forEach(function (nib) {
        nib.addEventListener('input', function () { nib.value = nib.value.replace(/\D+/g, '').slice(0, 13); });
    });

    document.querySelectorAll('[data-npwp-kotak]').forEach(function (wadah) {
        var kotak = Array.prototype.slice.call(wadah.querySelectorAll('input'));
        var nilai = wadah.parentNode.querySelector('[data-npwp-nilai]');
        function simpan() { if (nilai) nilai.value = kotak.map(function (k) { return k.value; }).join(''); }
        function isiDari(i, teks) {
            var d = teks.replace(/\D+/g, '').split('');
            for (var j = i; j < kotak.length && d.length; j++) kotak[j].value = d.shift();
            simpan();
            var berikut = kotak.find(function (k) { return k.value === ''; });
            (berikut || kotak[kotak.length - 1]).focus();
        }
        if (nilai && nilai.value) isiDari(0, nilai.value);
        kotak.forEach(function (k, i) {
            k.addEventListener('input', function () {
                // Ketikan cepat / tempel / keyboard HP bisa memasukkan beberapa digit sekaligus: bagikan ke kotak berikutnya
                if (k.value.replace(/\D/g, '').length > 1) { var t = k.value; k.value = ''; isiDari(i, t); return; }
                k.value = k.value.replace(/\D/g, '').slice(0, 1);
                simpan();
                if (k.value && kotak[i + 1]) kotak[i + 1].focus();
            });
            k.addEventListener('keydown', function (e) {
                if (e.key === 'Backspace' && !k.value && kotak[i - 1]) { kotak[i - 1].value = ''; kotak[i - 1].focus(); simpan(); e.preventDefault(); }
                else if (e.key === 'ArrowLeft' && kotak[i - 1]) { kotak[i - 1].focus(); e.preventDefault(); }
                else if (e.key === 'ArrowRight' && kotak[i + 1]) { kotak[i + 1].focus(); e.preventDefault(); }
            });
            k.addEventListener('paste', function (e) {
                var t = (e.clipboardData || window.clipboardData).getData('text');
                if (t) { e.preventDefault(); isiDari(i, t); }
            });
            k.addEventListener('focus', function () { k.select(); });
        });
    });

    /* ---------- Saran alamat (wilayah Jabodetabek) ---------- */
    var dataWilayah = null, memuatWilayah = null;
    function muatWilayah() {
        if (dataWilayah) return Promise.resolve(dataWilayah);
        if (!memuatWilayah) {
            memuatWilayah = fetch('/data/wilayah-jabodetabek.json', { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    d.forEach(function (w) { w._n = w.n.toLowerCase(); w._c = (w.c || '').toLowerCase(); w._w = w.w.toLowerCase(); });
                    dataWilayah = d;
                    return d;
                })
                .catch(function () { memuatWilayah = null; return []; });
        }
        return memuatWilayah;
    }
    function cariWilayah(data, kata) {
        var hasil = [];
        data.forEach(function (w) {
            var skor = -1;
            if (w._n.indexOf(kata) === 0) skor = 0;
            else if (w._n.indexOf(' ' + kata) !== -1) skor = 1;
            else if (w._c.indexOf(kata) === 0) skor = 2;
            else if (w._w.replace(/^(kab\. |kota )/, '').indexOf(kata) === 0) skor = 3;
            if (skor >= 0) hasil.push({ w: w, s: skor + (w.t === 'Kecamatan' ? 0.5 : 0) });
        });
        hasil.sort(function (a, b) { return a.s - b.s || a.w.n.localeCompare(b.w.n); });
        return hasil.slice(0, 8).map(function (h) { return h.w; });
    }
    function teksWilayah(w) {
        var awal = w.t === 'Kecamatan' ? 'Kec. ' + w.n : (w.t === 'Kelurahan' ? 'Kel. ' : 'Desa ') + w.n + ', Kec. ' + w.c;
        return awal + ', ' + w.w + ', ' + w.p;
    }
    function escapeHtml(s) { return s.replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

    document.querySelectorAll('input[data-saran-alamat]').forEach(function (input) {
        var wadah = document.createElement('div');
        wadah.className = 'saran-alamat-wadah';
        input.parentNode.insertBefore(wadah, input);
        wadah.appendChild(input);
        var daftar = document.createElement('ul');
        daftar.className = 'saran-alamat';
        daftar.setAttribute('role', 'listbox');
        daftar.hidden = true;
        wadah.appendChild(daftar);
        var saran = [], sorot = -1, potongan = null;

        function tutup() { daftar.hidden = true; sorot = -1; }
        function tandai(i) {
            sorot = i;
            Array.prototype.forEach.call(daftar.children, function (li, j) { li.classList.toggle('sorot', j === i); });
        }
        function pilih(i) {
            var w = saran[i];
            if (!w || !potongan) return;
            var depan = input.value.slice(0, potongan.awal).replace(/\s+$/, '');
            if (depan && !/,$/.test(depan)) depan += ',';
            input.value = (depan ? depan + ' ' : '') + teksWilayah(w);
            tutup();
            input.focus();
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
        function perbarui() {
            var v = input.value;
            var segmen = v.slice(v.lastIndexOf(',') + 1);
            var awalSegmen = v.length - segmen.length;
            var kata = segmen.replace(/^\s+/, '').split(/\s+/).filter(Boolean);
            if (!kata.length || segmen.replace(/\s/g, '').length < 3) { tutup(); return; }
            muatWilayah().then(function (data) {
                if (input.value !== v) return;
                // coba 3, 2, lalu 1 kata terakhir agar "Jl. Mangga No. 3 jela" tetap menemukan "Jelambar"
                for (var n = Math.min(3, kata.length); n >= 1; n--) {
                    var cari = kata.slice(-n).join(' ').toLowerCase().replace(/^(kel\.?|kelurahan|desa|kec\.?|kecamatan)\s*/, '');
                    if (cari.length < 3) continue;
                    var h = cariWilayah(data, cari);
                    if (h.length) {
                        saran = h;
                        var akhirKata = v.lastIndexOf(kata[kata.length - n], v.length);
                        potongan = { awal: n === kata.length ? awalSegmen : Math.max(awalSegmen, akhirKata) };
                        daftar.innerHTML = h.map(function (w, i) {
                            var ket = w.t === 'Kecamatan' ? 'Kecamatan · ' + w.w : w.t + ' · Kec. ' + w.c + ', ' + w.w;
                            return '<li role="option" data-i="' + i + '"><strong>' + escapeHtml(w.n) + '</strong><span>' + escapeHtml(ket) + '</span></li>';
                        }).join('');
                        daftar.hidden = false;
                        tandai(-1);
                        return;
                    }
                }
                tutup();
            });
        }

        input.addEventListener('input', function (e) { if (e.isTrusted !== false) perbarui(); });
        input.addEventListener('focus', function () { muatWilayah(); });
        input.addEventListener('keydown', function (e) {
            if (daftar.hidden) return;
            if (e.key === 'ArrowDown') { tandai(Math.min(sorot + 1, saran.length - 1)); e.preventDefault(); }
            else if (e.key === 'ArrowUp') { tandai(Math.max(sorot - 1, 0)); e.preventDefault(); }
            else if (e.key === 'Enter' && sorot >= 0) { pilih(sorot); e.preventDefault(); }
            else if (e.key === 'Escape') { tutup(); }
        });
        input.addEventListener('blur', function () { setTimeout(tutup, 150); });
        daftar.addEventListener('mousedown', function (e) {
            var li = e.target.closest('li');
            if (li) { e.preventDefault(); pilih(+li.getAttribute('data-i')); }
        });
    });
})();
