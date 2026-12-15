@php($academy = \App\Support\Academy::name())
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head><meta charset="utf-8"><title>{{ $academy }}</title></head>
<body style="font-family: system-ui, sans-serif; line-height: 1.6;">
    <p>{{ $academy }}</p>
    {{-- What the academy wrote, exactly: no template between the words and the reader. --}}
    <div style="white-space: pre-line;">{{ $reply->body }}</div>
    <hr>
    <p style="color: #667; font-size: 13px;">
        {{ __('emails.contact_reply.original', ['subject' => $original->subject ?: __('admin.inbox.no_subject')]) }}
    </p>
    <blockquote style="color: #667; font-size: 13px; white-space: pre-line;">{{ $original->message }}</blockquote>
    {{-- The address was typed into a public form, so the person reading this
         may not be the person who wrote. Say so, plainly, and give them the
         way out. --}}
    <p style="color: #667; font-size: 13px;">{{ __('emails.contact_reply.not_yours') }}</p>
</body>
</html>
