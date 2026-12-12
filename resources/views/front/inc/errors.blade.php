{{-- Errors that belong to the whole form. A form whose fields show their own
     messages passes them as `inline`, so they are not said twice. --}}
@php
    $leftover = collect($errors->getMessages())->except($inline ?? [])->flatten();
@endphp
@if($leftover->isNotEmpty())
<ul class="list-unstyled alert alert-danger ">

    @foreach($leftover as $error)
        <li>{{$error}}</li>
    @endforeach
</ul>


@endif
