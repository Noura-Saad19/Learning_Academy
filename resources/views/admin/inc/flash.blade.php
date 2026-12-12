{{-- The outcome of the last action, on every dashboard screen. A delete that
     was refused has to look refused, not like a button that did nothing. --}}
@if (session('status'))
    <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif
