{{--
    One template for every Readora email. Tables and inline styles, so it looks the same in Gmail,
    Outlook, and phone mail apps. The content comes from App\Notifications\Concerns\BuildsBrandedMail.
--}}
@php
    $tones = [
        'success' => ['#e6f2ed', '#016040'],
        'warning' => ['#fff4e5', '#b45309'],
        'danger' => ['#fdecea', '#b42318'],
    ];
    $font = "'Poppins', 'Segoe UI', Helvetica, Arial, sans-serif";
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <title>{{ $email['title'] }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fa;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $email['preheader'] }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fa;">
        <tr>
            <td align="center" style="padding:28px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:22px;overflow:hidden;font-family:{{ $font }};color:#0e1b16;">
                    <tr><td style="height:6px;background:#016040;background-image:linear-gradient(90deg,#016040,#2f9d73);font-size:0;line-height:0;">&nbsp;</td></tr>
                    <tr>
                        <td style="padding:26px 32px 0;">
                            <img src="{{ $email['logo_url'] }}" alt="Readora" height="44" style="display:block;height:44px;width:auto;border:0;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:22px 32px 30px;">
                            @if ($email['badge'])
                                <span style="display:inline-block;background:{{ $tones[$email['badge']['tone']][0] }};color:{{ $tones[$email['badge']['tone']][1] }};font-size:12px;font-weight:600;padding:5px 12px;border-radius:999px;margin-bottom:14px;">{{ $email['badge']['text'] }}</span>
                            @endif

                            <h1 style="margin:0 0 10px;font-size:22px;line-height:1.3;font-weight:700;color:#0e1b16;">{{ $email['title'] }}</h1>

                            @foreach ($email['paragraphs'] as $paragraph)
                                <p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#3d4b45;">{{ $paragraph }}</p>
                            @endforeach

                            @if ($email['plan'])
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#016040;border-radius:18px;margin:4px 0 14px;">
                                    <tr>
                                        <td style="padding:18px 20px;color:#ffffff;">
                                            <div style="font-size:12px;opacity:.8;">{{ $email['plan']['label'] }}</div>
                                            <div style="font-size:18px;font-weight:700;">{{ $email['plan']['name'] }}</div>
                                            <div style="font-size:12px;opacity:.8;">{{ $email['plan']['until'] }}</div>
                                        </td>
                                        <td align="right" style="padding:18px 20px;">
                                            <div style="display:inline-block;background:#1a7354;border-radius:12px;padding:8px 14px;text-align:center;color:#ffffff;font-size:11px;">
                                                <div style="font-size:22px;font-weight:700;line-height:1.1;">{{ $email['plan']['days'] }}</div>
                                                {{ $email['plan']['days_label'] }}
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @if ($email['stats'] !== [])
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;">
                                    <tr>
                                        @foreach ($email['stats'] as $stat)
                                            <td width="{{ floor(100 / count($email['stats'])) }}%" style="padding:{{ $loop->first ? '0 5px 0 0' : ($loop->last ? '0 0 0 5px' : '0 5px') }};">
                                                <div style="background:#f7f8fd;border-radius:14px;padding:14px 8px;text-align:center;">
                                                    <div style="font-size:20px;font-weight:700;color:#016040;">{{ $stat['value'] }}</div>
                                                    <div style="font-size:11.5px;color:#56665f;">{{ $stat['label'] }}</div>
                                                </div>
                                            </td>
                                        @endforeach
                                    </tr>
                                </table>
                            @endif

                            @if ($email['device'])
                                <div style="background:#f7f8fd;border-radius:16px;padding:16px 18px;margin:4px 0 18px;">
                                    <div style="font-size:14px;font-weight:600;color:#0e1b16;">{{ $email['device']['name'] }}</div>
                                    <div style="font-size:12.5px;color:#56665f;">{{ $email['device']['detail'] }}</div>
                                </div>
                            @endif

                            @if ($email['rows'] !== [])
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f8fd;border-radius:16px;margin:4px 0 18px;">
                                    <tr>
                                        <td style="padding:10px 18px;">
                                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                                @foreach ($email['rows'] as $row)
                                                    <tr>
                                                        <td style="padding:6px 0;font-size:13.5px;color:#3d4b45;">{{ $row['label'] }}</td>
                                                        <td align="right" style="padding:6px 0;font-size:13.5px;font-weight:600;color:{{ ($row['tone'] ?? null) === 'danger' ? '#b42318' : '#0e1b16' }};">{{ $row['value'] }}</td>
                                                    </tr>
                                                @endforeach
                                                @if ($email['total'])
                                                    <tr>
                                                        <td style="padding:12px 0 6px;border-top:1px dashed #d5dbe3;font-size:15px;color:#3d4b45;">{{ $email['total']['label'] }}</td>
                                                        <td align="right" style="padding:12px 0 6px;border-top:1px dashed #d5dbe3;font-size:17px;font-weight:700;color:{{ $email['total']['highlight'] ? '#016040' : '#0e1b16' }};">{{ $email['total']['value'] }}</td>
                                                    </tr>
                                                @endif
                                            </table>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @foreach ($email['closing'] as $paragraph)
                                <p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#3d4b45;">{{ $paragraph }}</p>
                            @endforeach

                            @php($isDanger = $email['button']['tone'] === 'danger')
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 16px;">
                                <tr>
                                    <td style="border-radius:999px;background:{{ $isDanger ? '#ffffff' : '#016040' }};{{ $isDanger ? 'border:1.5px solid #f3b8b2;' : '' }}">
                                        <a href="{{ $email['button']['url'] }}" target="_blank" style="display:inline-block;padding:13px 26px;font-size:14px;font-weight:600;color:{{ $isDanger ? '#b42318' : '#ffffff' }};text-decoration:none;border-radius:999px;">{{ $email['button']['label'] }}</a>
                                    </td>
                                </tr>
                            </table>

                            @if ($email['note'])
                                <p style="margin:0 0 12px;font-size:12.5px;line-height:1.6;color:#7a8781;">{{ $email['note'] }}</p>
                            @endif

                            <p style="margin:0;font-size:11.5px;line-height:1.6;color:#8a968f;word-break:break-all;">
                                {{ __('emails.footer.button_fallback') }}<br>
                                <a href="{{ $email['button']['url'] }}" style="color:#56665f;">{{ $email['button']['url'] }}</a>
                            </p>
                        </td>
                    </tr>
                </table>

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;font-family:{{ $font }};">
                    <tr>
                        <td align="center" style="padding:18px 24px 8px;font-size:11.5px;line-height:1.7;color:#8a968f;">
                            {{ $email['reason'] }}<br>
                            @foreach ($email['links'] as $link)
                                <a href="{{ $link['url'] }}" style="color:#56665f;">{{ $link['label'] }}</a>@if (! $loop->last) &middot; @endif
                            @endforeach
                            <br>&copy; {{ now()->year }} Readora &middot; {{ __('emails.footer.tagline') }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
