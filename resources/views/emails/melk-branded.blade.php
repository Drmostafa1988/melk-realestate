<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F6F6EE;font-family:'Cairo','Segoe UI',Tahoma,Arial,sans-serif;color:#1D4230;-webkit-font-smoothing:antialiased;">
    @if(!empty($preheader))
        <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;font-size:1px;line-height:1px;">
            {{ $preheader }}
        </div>
    @endif

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F6F6EE;padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:620px;background-color:#FFFFFF;border-radius:20px;overflow:hidden;border:1px solid #DEE1D0;box-shadow:0 12px 32px rgba(18,65,45,0.08);">
                    {{-- Executive Branded Text Header (Melk Emerald + Pistachio — Zero Laravel Leakage) --}}
                    <tr>
                        <td style="background-color:#12412D;padding:28px 32px;text-align:{{ $isRtl ? 'right' : 'left' }};border-bottom:4px solid #D7ECA7;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td style="text-align:{{ $isRtl ? 'right' : 'left' }};">
                                        <div style="font-size:26px;font-weight:900;color:#FFFFFF;letter-spacing:-0.3px;line-height:1.1;">
                                            {{ $isRtl ? 'مِلك' : 'MELK' }}
                                        </div>
                                        <div style="margin-top:5px;font-size:12px;font-weight:700;color:#D7ECA7;">
                                            {{ $brandTagline }}
                                        </div>
                                    </td>
                                    <td style="text-align:{{ $isRtl ? 'left' : 'right' }};vertical-align:middle;">
                                        <span style="display:inline-block;padding:6px 12px;border-radius:999px;background-color:rgba(215,236,167,0.16);border:1px solid rgba(215,236,167,0.35);color:#D7ECA7;font-size:11px;font-weight:800;">
                                            {{ $isRtl ? 'التملك بسعر التكلفة' : 'Build-at-Cost Ownership' }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Main Message Body --}}
                    <tr>
                        <td style="padding:32px 32px 24px 32px;text-align:{{ $isRtl ? 'right' : 'left' }};direction:{{ $isRtl ? 'rtl' : 'ltr' }};">
                            {!! $bodyHtml !!}

                            @if(!empty($ctaLabel) && !empty($ctaUrl))
                                <div style="margin-top:26px;margin-bottom:8px;text-align:{{ $isRtl ? 'right' : 'left' }};">
                                    <a href="{{ $ctaUrl }}" target="_blank" rel="noopener noreferrer" style="display:inline-block;background-color:#12412D;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:800;padding:13px 26px;border-radius:12px;border:1px solid #0D3122;">
                                        {{ $ctaLabel }}
                                    </a>
                                </div>
                            @endif
                        </td>
                    </tr>

                    {{-- Warm Cream Corporate Footer --}}
                    <tr>
                        <td style="background-color:#FAFAF6;padding:22px 32px;border-top:1px solid #EDEFE4;text-align:{{ $isRtl ? 'right' : 'left' }};direction:{{ $isRtl ? 'rtl' : 'ltr' }};">
                            <div style="font-size:13px;font-weight:800;color:#12412D;margin-bottom:6px;">
                                {{ $brandName }}
                            </div>
                            <div style="font-size:12px;color:#526258;line-height:1.7;">
                                @if(!empty($contactAddress))
                                    <div>{{ $contactAddress }}</div>
                                @endif
                                <div>
                                    @if(!empty($contactPhone))
                                        <span>{{ $isRtl ? 'هاتف:' : 'Phone:' }} <span dir="ltr">{{ $contactPhone }}</span></span>
                                    @endif
                                    @if(!empty($contactPhone) && !empty($contactEmail))
                                        <span> &nbsp;•&nbsp; </span>
                                    @endif
                                    @if(!empty($contactEmail))
                                        <span>{{ $contactEmail }}</span>
                                    @endif
                                </div>
                            </div>
                            <div style="margin-top:12px;padding-top:10px;border-top:1px solid #E5EFE4;font-size:11px;color:#6E7D73;">
                                © {{ date('Y') }} {{ $brandName }} — {{ $isRtl ? 'جميع الحقوق محفوظة.' : 'All rights reserved.' }}
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
