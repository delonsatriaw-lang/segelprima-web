<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subjek }}</title>
</head>
<body style="margin:0;padding:0;background:#DCE6DA;font-family:Arial,Helvetica,sans-serif;color:#1B2A22">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#DCE6DA;padding:24px 12px">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#F2EEE1;border-radius:12px;overflow:hidden">
                <tr>
                    <td style="background:#1F3D2F;padding:20px 28px;color:#ffffff">
                        <span style="display:inline-block;width:32px;height:32px;line-height:32px;border-radius:50%;background:#8FD0BC;color:#1F3D2F;text-align:center;font-weight:bold;margin-right:8px">S</span>
                        <span style="font-size:20px;font-weight:bold;letter-spacing:1px;vertical-align:middle">Segel Prima</span>
                        <div style="font-size:12px;color:#C9E3D9;margin-top:4px">Pemesanan seal tutup botol</div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px">
                        <h1 style="font-size:20px;margin:0 0 16px;color:#1F3D2F">{{ $judul }}</h1>
                        <p style="font-size:14px;line-height:1.6;margin:0 0 12px">{{ $sapaan }}</p>

                        @foreach ($paragraf as $p)
                            <p style="font-size:14px;line-height:1.6;margin:0 0 12px">{{ $p }}</p>
                        @endforeach

                        @if ($kotak)
                            <div style="background:#E6E0CC;border-left:4px solid #3E7C6E;padding:12px 16px;margin:16px 0;font-size:14px;line-height:1.6;white-space:pre-line">{{ $kotak }}</div>
                        @endif

                        @if ($rincian)
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0;font-size:14px;border-collapse:collapse">
                                @foreach ($rincian as $label => $nilai)
                                    <tr>
                                        <td style="padding:8px 0;border-bottom:1px solid #CFC8B2;color:#6B766F;width:42%;vertical-align:top">{{ $label }}</td>
                                        <td style="padding:8px 0;border-bottom:1px solid #CFC8B2;font-weight:bold;vertical-align:top">{{ $nilai }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        @if ($tombol)
                            <p style="margin:24px 0">
                                <a href="{{ $tombol['url'] }}" style="display:inline-block;background:#3E7C6E;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:8px;font-size:14px;font-weight:bold">{{ $tombol['label'] }}</a>
                            </p>
                            <p style="font-size:12px;color:#6B766F;line-height:1.5;margin:0 0 12px">Jika tombol tidak bisa diklik, salin tautan ini ke browser:<br>
                                <a href="{{ $tombol['url'] }}" style="color:#3E7C6E;word-break:break-all">{{ $tombol['url'] }}</a></p>
                        @endif

                        @if ($lampiran)
                            <p style="font-size:13px;color:#6B766F;margin:16px 0 0">Lampiran: {{ collect($lampiran)->pluck('nama')->join(', ') }}</p>
                        @endif

                        @if ($catatanBawah)
                            <p style="font-size:13px;color:#6B766F;line-height:1.5;margin:16px 0 0">{{ $catatanBawah }}</p>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 28px;background:#E6E0CC;font-size:12px;color:#6B766F;line-height:1.5">
                        Email ini dikirim otomatis oleh sistem pemesanan Segel Prima, mohon tidak membalas email ini.<br>
                        &copy; {{ date('Y') }} PT Segel Prima
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
