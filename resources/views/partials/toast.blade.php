@php $n = session('notifikasi'); @endphp
@if (is_array($n) && ! empty($n['judul']))
    <div class="toast-wrap" aria-live="polite">
        <div class="toast toast-{{ $n['tipe'] ?? 'sukses' }}" role="status" data-toast>
            <div class="toast-ikon" aria-hidden="true">{{ ($n['tipe'] ?? 'sukses') === 'sukses' ? '✓' : 'i' }}</div>
            <div class="toast-isi">
                <strong>{{ $n['judul'] }}</strong>
                @if (! empty($n['pesan']))
                    <p>{{ $n['pesan'] }}</p>
                @endif
                @if (! empty($n['rincian']))
                    <ul>
                        @foreach ($n['rincian'] as $baris)
                            <li>{{ $baris }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <button type="button" class="toast-tutup" data-toast-tutup aria-label="Tutup notifikasi">×</button>
        </div>
    </div>
@endif
