{{-- The outcome of the last action, on every dashboard screen. A delete that
     was refused has to look refused, not like a button that did nothing. --}}
@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

{{-- Something that went through and still needs saying: a payout larger than
     the balance was recorded, and the balance it left behind is the point. --}}
@if (session('warning'))
    <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-danger" role="alert">
        {{ session('error') }}
        @if (session('unfinished_students'))
            {{-- The refusal names the students, and each name is a way to their
                 page: the admin's next step is on that page, not on this one. --}}
            <ul class="mb-0 mt-2">
                @foreach (session('unfinished_students') as $unfinished)
                    <li><a href="{{ $unfinished['url'] }}">{{ $unfinished['name'] }}</a></li>
                @endforeach
            </ul>
        @endif
    </div>
@endif

{{-- A screen whose fields show their own messages lists them in
     $inlineErrors (see the form views), so they are not said twice up here. --}}
@php
    $leftoverErrors = collect($errors->getMessages())->except($inlineErrors ?? [])->flatten();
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
