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
    });

    /* Notifikasi pop-up admin: hilang otomatis (lebih lama bila ada rincian), bisa ditutup manual */
    function initToast() {
        document.querySelectorAll('[data-toast]').forEach(function (toast) {
            var timer;
            function tutup() {
                clearTimeout(timer);
                toast.classList.add('keluar');
                setTimeout(function () { toast.remove(); }, 260);
            }
            function jadwalkan() {
                timer = setTimeout(tutup, toast.querySelector('ul') ? 12000 : 6000);
            }
            toast.querySelector('[data-toast-tutup]').addEventListener('click', tutup);
            toast.addEventListener('mouseenter', function () { clearTimeout(timer); });
            toast.addEventListener('mouseleave', jadwalkan);
            jadwalkan();
        });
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
