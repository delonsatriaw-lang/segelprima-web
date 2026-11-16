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

        initDropdown();
        initChatbot();
        initToast();
        initTabel();
        initNotifikasi();
    });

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
                opsi().forEach(function (o, i) {
                    if (adaPlaceholder(o)) return;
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
