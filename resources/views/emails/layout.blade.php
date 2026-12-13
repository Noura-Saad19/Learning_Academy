@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';

    // Every place that is not symmetrical is written out for the direction the
    // message is going in: mail clients drop style sheets and cannot be relied
    // on for logical properties, so "start" and "end" are decided here.
    $align = $isRtl ? 'right' : 'left';

    $brand = \App\Support\Academy::mailFromName();

    // Absolute, and built from the configured origin: a mail client has no page
    // to resolve a relative path against, and asset() would answer with
    // whatever host the request that sent the message happened to arrive on.
    // The academy's own mark, never the one the theme ships with: until a logo
    // is uploaded the masthead carries the name instead.
    $logoUrl = $set->hasOwnLogo()
        ? rtrim(config('app.url'), '/').'/uploads/settings/'.$set->logo
        : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Ask the client not to invert the colours of a light message in dark mode. --}}
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title')</title>
</head>
{{--
    One shell for every message the academy sends.

    Everything is inline and laid out in tables, because that is all a mail
    client is guaranteed to honour: no style sheet, no web font, and no image
    besides the logo. Tahoma carries Arabic on every client; the site's own
    font is a web font and would arrive as something else entirely.
--}}
<body dir="{{ $isRtl ? 'rtl' : 'ltr' }}" style="margin: 0; padding: 0; width: 100%; background-color: #f9f9ff; font-family: Tahoma, Verdana, Arial, Helvetica, sans-serif; font-size: 15px; line-height: 1.7; color: #333333; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; background-color: #f9f9ff; border-collapse: collapse;">
    <tr>
        <td align="center" style="padding: 24px 12px;">

            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #ffffff; border: 1px solid #edeff2; border-collapse: collapse;">

                {{-- The masthead: the academy's mark on white, the way the site header shows it. --}}
                <tr>
                    <td align="{{ $align }}" style="padding: 22px 28px; background-color: #ffffff;">
                        @if($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $brand }}" width="165" height="47" style="display: block; width: 165px; height: 47px; border: 0; outline: none; text-decoration: none;">
                        @else
                            {{-- No logo of the academy's own yet: the name carries the identity. --}}
                            <span style="font-size: 20px; font-weight: bold; color: #0c2e60;">{{ $brand }}</span>
                        @endif
                    </td>
                </tr>

                {{-- The theme's orange, as a rule under the masthead. --}}
                <tr>
                    <td style="height: 4px; line-height: 4px; font-size: 0; background-color: #ff663b;">&nbsp;</td>
                </tr>

                <tr>
                    <td style="padding: 30px 28px 28px; font-family: Tahoma, Verdana, Arial, Helvetica, sans-serif; font-size: 15px; line-height: 1.7; color: #333333; text-align: {{ $align }};">
                        @hasSection('heading')
                            <h1 style="margin: 0 0 18px; font-family: Tahoma, Verdana, Arial, Helvetica, sans-serif; font-size: 20px; line-height: 1.4; font-weight: bold; color: #0c2e60;">@yield('heading')</h1>
                        @endif

                        @yield('content')
                    </td>
                </tr>

                {{-- Who sent it, how to reach them, and why it arrived. --}}
                <tr>
                    <td style="padding: 22px 28px 24px; background-color: #f9f9ff; border-top: 1px solid #edeff2; font-family: Tahoma, Verdana, Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.6; color: #666666; text-align: {{ $align }};">
                        <p style="margin: 0 0 10px; font-size: 14px; font-weight: bold; color: #0c2e60;">{{ $brand }}</p>

                        {{-- Each row is two cells, a label and its value, rather than
                             a label and a colon: a colon after an Arabic word sits on
                             its left with a gap the width of the glyph's own bearing,
                             which reads as a stray space, and no font can be relied on
                             to draw it tight. The cells also put the label on the side
                             the message reads from without any mirroring of our own.

                             Each value is marked dir="auto": an English address or a
                             phone number inside an Arabic line would otherwise have its
                             own numbers and words reordered by the bidi rules. --}}
                        @if($set->address || $set->phone || $set->email)
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width: 100%; border-collapse: collapse;">
                                @if($set->address)
                                    <tr>
                                        <td style="padding: 0 0 4px; color: #777777; white-space: nowrap; vertical-align: top;">{{ rtrim(__('front.footer.address'), ':') }}</td>
                                        <td style="padding: 0 0 4px; padding-{{ $isRtl ? 'right' : 'left' }}: 8px; vertical-align: top;"><span dir="auto" style="unicode-bidi: isolate;">{{ $set->address }}@if($set->city), {{ $set->city }}@endif</span></td>
                                    </tr>
                                @endif

                                @if($set->phone)
                                    <tr>
                                        <td style="padding: 0 0 4px; color: #777777; white-space: nowrap; vertical-align: top;">{{ rtrim(__('front.footer.phone'), ':') }}</td>
                                        <td style="padding: 0 0 4px; padding-{{ $isRtl ? 'right' : 'left' }}: 8px; vertical-align: top;"><a href="tel:{{ $set->phone }}" dir="auto" style="color: #666666; text-decoration: none; unicode-bidi: isolate;">{{ $set->phone }}</a></td>
                                    </tr>
                                @endif

                                @if($set->email)
                                    <tr>
                                        <td style="padding: 0 0 4px; color: #777777; white-space: nowrap; vertical-align: top;">{{ rtrim(__('front.footer.email'), ':') }}</td>
                                        <td style="padding: 0 0 4px; padding-{{ $isRtl ? 'right' : 'left' }}: 8px; vertical-align: top;"><a href="mailto:{{ $set->email }}" dir="auto" style="color: #0c2e60; text-decoration: underline; unicode-bidi: isolate;">{{ $set->email }}</a></td>
                                    </tr>
                                @endif
                            </table>
                        @endif

                        @hasSection('reason')
                            <p style="margin: 14px 0 0; font-size: 12px; line-height: 1.6; color: #777777;">@yield('reason')</p>
                        @endif
                    </td>
                </tr>

                {{-- The navy closes the message, the way the theme's own footer does. --}}
                <tr>
                    <td style="padding: 12px 28px; background-color: #0c2e60; font-family: Tahoma, Verdana, Arial, Helvetica, sans-serif; font-size: 12px; line-height: 1.5; color: #ffffff; text-align: center;">
                        {{ __('front.footer.copyright') }} <span dir="ltr" style="unicode-bidi: isolate;">&copy; {{ now()->year }} {{ $brand }}.</span> {{ __('front.footer.rights') }}
                    </td>
                </tr>

            </table>

        </td>
    </tr>
</table>
</body>
</html>
