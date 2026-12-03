<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $isPaid ? 'Pembayaran diterima' : 'Waktu pembayaran habis' }} · Readora</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; box-sizing: border-box; background: {{ $isPaid ? 'linear-gradient(170deg, #0a7a54, #013d29)' : 'linear-gradient(170deg, #6b7280, #374151)' }}; color: #171717; font-family: system-ui, -apple-system, sans-serif; }
        main { width: 100%; max-width: 360px; padding: 32px 24px 24px; border-radius: 24px; background: #fff; text-align: center; box-sizing: border-box; }
        .icon { width: 64px; height: 64px; margin: 0 auto 16px; border-radius: 50%; display: grid; place-items: center; background: {{ $isPaid ? '#e6f2ed' : '#f1f2f6' }}; color: {{ $isPaid ? '#016040' : '#374151' }}; font-size: 30px; }
        h1 { margin: 0 0 8px; font-size: 21px; }
        p { margin: 0 0 22px; color: #636363; font-size: 14px; line-height: 1.55; }
        a.button { display: block; padding: 14px; border-radius: 999px; background: {{ $isPaid ? '#016040' : '#374151' }}; color: #fff; font-weight: 600; text-decoration: none; }
        small { display: block; margin-top: 14px; color: #8a8a8a; font-size: 12px; line-height: 1.5; }
    </style>
</head>
<body>
    <main>
        <div class="icon" aria-hidden="true">{{ $isPaid ? '✓' : '⏱' }}</div>
        @if ($isPaid)
            <h1>Pembayaran diterima</h1>
            <p>Terima kasih. Kembali ke aplikasi untuk melanjutkan.</p>
        @else
            <h1>Waktu pembayaran habis</h1>
            <p>Link pembayaran ini sudah tidak berlaku. Kamu bisa memilih paket lagi dari aplikasi.</p>
        @endif
        <a class="button" href="{{ $appLink }}">Kembali ke aplikasi</a>
        <small>Kalau tombol tidak membuka Readora, tutup halaman ini dengan tombol di kiri atas.</small>
    </main>
</body>
</html>
