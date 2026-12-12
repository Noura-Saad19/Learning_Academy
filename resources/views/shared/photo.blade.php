{{--
    A person's photo, or their initials when the file is not there.

    The stored name can point at a file that was never written, or one that has
    since been deleted, and an <img> for a missing file paints a broken picture
    with the alt text inside it. Every surface that shows a trainer's face uses
    this, so a missing file reads as a person instead of an error.

    photo      the stored file name, or null
    name       the person's name, for the initials and for the alt text
    directory  the folder under public/uploads (default: trainers)
    class      classes for the element, image or initials alike
    decorative true when the name is printed next to it, so the picture is not
               announced twice
--}}
@php
    $photoDirectory = $directory ?? 'trainers';
    $photoFile = $photo ?? null;
    $photoName = (string) ($name ?? '');
    $photoExists = $photoFile !== null && $photoFile !== ''
        && is_file(public_path('uploads/'.$photoDirectory.'/'.$photoFile));
    $photoInitials = '';

    foreach (array_slice(preg_split('/\s+/', trim($photoName)), 0, 2) as $photoPart) {
        $photoInitials .= mb_substr($photoPart, 0, 1);
    }

    $photoInitials = mb_strtoupper($photoInitials);
    $photoClass = $class ?? 'avatar';
    $photoDecorative = $decorative ?? false;
@endphp
@if ($photoExists)
    <img class="{{ $photoClass }}" src="{{ asset('uploads/'.$photoDirectory.'/'.rawurlencode($photoFile)) }}"
         alt="{{ $photoDecorative ? '' : $photoName }}"
         @isset($width) width="{{ $width }}" @endisset
         @isset($height) height="{{ $height }}" @endisset>
@else
    <span class="{{ $photoClass }}" @if($photoDecorative) aria-hidden="true" @else role="img" aria-label="{{ $photoName }}" @endif>{{ $photoInitials }}</span>
@endif
