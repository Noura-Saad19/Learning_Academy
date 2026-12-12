{{-- The outcome of the last action, on every dashboard screen. A delete that
     was refused has to look refused, not like a button that did nothing, and a
     form that came back with validation errors has to say which field it was. --}}
@if(session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
