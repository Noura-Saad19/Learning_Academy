{{-- The outcome of the last action, on every dashboard screen. A delete that
     was refused has to look refused, not like a button that did nothing. --}}
@if (session('admin_status'))
    <div class="alert alert-success" role="status">{{ session('admin_status') }}</div>
@endif

@if (session('admin_error'))
    <div class="alert alert-danger" role="alert">{{ session('admin_error') }}</div>
@endif

{{-- A screen whose fields show their own messages lists them in
     $inlineErrors (see the form views), so they are not said twice up here. --}}
@php
    $leftoverErrors = collect($errors->getBag('admin')->getMessages())->except($inlineErrors ?? [])->flatten();
@endphp
@if($leftoverErrors->isNotEmpty())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach($leftoverErrors as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
