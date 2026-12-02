@extends('layouts.klien')
@section('title', 'Asisten Segel Prima')

@section('content')
    <div class="chat-halaman">
        <div class="chat-intro">
            <h1>Ada pertanyaan soal seal?</h1>
            <p>Tanya bahan, ukuran, atau cara memesan. Jawaban diambil dari FAQ dan data produk Segel Prima.</p>
            <img src="{{ asset('images/seal.svg') }}" alt="">
        </div>

        <div class="chat-box">
            <div class="chat-kepala">
                <span class="ikon">E</span>
                <div>
                    <strong>Asisten Segel Prima</strong>
                    <small>Menjawab dari FAQ dan data produk</small>
                </div>
                <form method="POST" action="{{ route('chatbot.reset') }}">
                    @csrf
                    <button type="submit" title="Hapus riwayat percakapan">Mulai ulang</button>
                </form>
            </div>

            <div class="chat-isi" id="chatIsi">
                <div class="gelembung bot">{{ $sapaan }}</div>
                @foreach ($riwayat as $r)
                    @if ($r['peran'] === 'klien')
                        <div class="gelembung klien">{{ $r['teks'] }}</div>
                    @elseif ($r['jenis'] === 'tidak_tahu')
                        <div class="gelembung tidak_tahu">{{ \App\Services\WhatsApp::jadikanTautan($r['teks']) }}</div>
                    @else
                        <div class="gelembung bot">{{ \App\Services\WhatsApp::jadikanTautan($r['teks']) }}</div>
                    @endif
                @endforeach
            </div>

            <div class="chat-form">
                <form method="POST" action="{{ route('chatbot.kirim') }}" id="chatForm">
                    @csrf
                    <input type="text" name="pertanyaan" maxlength="500" placeholder="Ketik pertanyaan Anda…" autocomplete="off" required>
                    <button type="submit" aria-label="Kirim">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="#fff"><path d="M4 12l16-8-6 16-2-6z"/></svg>
                    </button>
                </form>
            </div>

            <div class="chat-wa">
                <a href="{{ \App\Services\WhatsApp::tautan('Halo Segel Prima, saya ingin bertanya tentang seal tutup botol.') }}" class="btn btn-wa btn-block btn-sm" target="_blank" rel="noopener">Tanya info lebih lanjut via WhatsApp</a>
            </div>
        </div>
    </div>
@endsection
