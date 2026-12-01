{{-- Isian nomor telepon dengan awalan +62 tetap; klien cukup mengetik mulai dari angka 8.
     Disimpan di server dalam format 08… (NomorTelepon::rapikan). Variabel: $nilai, $id (opsional), $name (opsional) --}}
@php
    $nama = $name ?? 'nomor_telepon';
    $angka = preg_replace('/\D+/', '', (string) old($nama, $nilai ?? ''));
    if (str_starts_with($angka, '62')) { $angka = substr($angka, 2); }
    $angka = ltrim($angka, '0');
@endphp
<div class="input-awalan">
    <span class="awalan" aria-hidden="true">+62</span>
    <input type="tel" id="{{ $id ?? $nama }}" name="{{ $nama }}" value="{{ $angka }}" placeholder="81234567890"
           inputmode="numeric" autocomplete="tel-national" maxlength="13" data-telepon62 required aria-label="Nomor telepon setelah +62">
</div>
