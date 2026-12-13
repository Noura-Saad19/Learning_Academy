{{-- The dashboard's own bag: another area's failure is not this page's news. --}}
@if($errors->getBag('admin')->any())
    <ul class="list-unstyled alert alert-danger ">

        @foreach($errors->getBag('admin')->all() as $error)
            <li>{{$error}}</li>
        @endforeach
    </ul>


@endif
