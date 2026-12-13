{{-- Errors that belong to the whole form. A form whose fields show their own
     messages passes them as `inline`, so they are not said twice.

     `area` says which area's bag this page is showing: the error bags are kept
     apart per area, so a trainer's failed sign-in cannot print its message on a
     student page. Without one, the default bag is used, which is what the
     framework fills for a form that names no area. --}}
@php
    $leftover = collect($errors->getBag($area ?? 'default')->getMessages())->except($inline ?? [])->flatten();
@endphp
@if($leftover->isNotEmpty())
<ul class="list-unstyled alert alert-danger ">

    @foreach($leftover as $error)
        <li>{{$error}}</li>
    @endforeach
</ul>


@endif
