{{-- Mail programs ignore stylesheets and modern layout, so: tables and inline styles. --}}
<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }}</title>
</head>

<body style="margin:0;padding:0;background:#F4F1EA;color:#2B2B2B;font-family:Arial,Helvetica,sans-serif;font-size:17px;line-height:1.5">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td style="background:#1F4E5A;border-bottom:4px solid #E8772E;padding:10px 20px;color:#FFFFFF" align="center">
                {{-- PNG: mail programs do not show SVG. The alt text stays readable when images are blocked. --}}
                <img src="{{ asset('icons/kettenblatt-logo-dark.png') }}" alt="{{ config('shop.name') }}" width="300" height="80" style="display:block;border:0;color:#FFFFFF;font-size:22px;font-weight:bold">
            </td>
        </tr>
        <tr>
            <td align="center" style="padding:24px 12px">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#FFFFFF;border:1px solid #D8D3C8;border-radius:14px">
                    <tr>
                        <td style="padding:24px 20px">
                            <h1 style="margin:0 0 4px;font-size:25px;line-height:1.25;color:#1F4E5A">{{ $heading }}</h1>
                            <p style="margin:0 0 20px;font-size:16px;color:#4A4A4A">{{ $bikeName }} · Ticket {{ $ticketNumber }}</p>
                            <p style="margin:0 0 14px">Guten Tag {{ $customerName }},</p>
                            @foreach ($paragraphs as $paragraph)
                            <p style="margin:0 0 14px">{{ $paragraph }}</p>
                            @endforeach
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:6px 0 22px">
                                @foreach ($rows as [$label, $value])
                                <tr>
                                    @if ($loop->last)
                                    <td valign="top" style="padding:9px 12px 9px 0;border-top:1px solid #D8D3C8;font-weight:bold">{{ $label }}</td>
                                    <td valign="top" align="right" style="padding:9px 0;border-top:1px solid #D8D3C8;font-weight:bold">{{ $value }}</td>
                                    @else
                                    <td valign="top" style="padding:9px 12px 9px 0;border-top:1px solid #D8D3C8">{{ $label }}</td>
                                    <td valign="top" align="right" style="padding:9px 0;border-top:1px solid #D8D3C8">{{ $value }}</td>
                                    @endif
                                </tr>
                                @endforeach
                            </table>
                            <a href="{{ $url }}" style="display:block;padding:15px 20px;border-radius:10px;background:#1F4E5A;color:#FFFFFF;font-size:18px;font-weight:bold;text-align:center;text-decoration:none">{{ $button }}</a>
                            <p style="margin:18px 0 0;font-size:15px;color:#4A4A4A">Dieser Link ist persönlich für Sie. Bitte geben Sie ihn nicht weiter.</p>
                        </td>
                    </tr>
                </table>
                <p style="margin:20px 0 0;font-size:15px;color:#4A4A4A">
                    Fragen? Rufen Sie uns an: {{ config('shop.phone') }}<br>
                    {{ config('shop.legal_name') }}<br>
                    {{ config('shop.street') }}, {{ config('shop.postal_code') }} {{ config('shop.city') }}
                </p>
            </td>
        </tr>
    </table>
</body>

</html>