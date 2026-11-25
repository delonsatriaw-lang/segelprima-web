{{-- Pengingat verifikasi email: Klien belum bisa membuat pesanan sebelum emailnya diverifikasi --}}
@php $klienLogin = auth('klien')->user(); @endphp
@if ($klienLogin && ! $klienLogin->sudahVerifikasiEmail())
    <div class="alert alert-kuning" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px">
        <span>
            <strong>Email belum diverifikasi.</strong>
            Buka tautan verifikasi yang kami kirim ke <strong>{{ $klienLogin->email }}</strong> agar Anda dapat membuat pesanan.
        </span>
        <form method="POST" action="{{ route('verifikasi.kirim-ulang') }}" style="margin:0">
            @csrf
            <button type="submit" class="btn btn-outline btn-sm">Kirim ulang email verifikasi</button>
        </form>
    </div>
@endif
