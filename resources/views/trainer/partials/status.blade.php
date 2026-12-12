@if(session('status'))
    <p class="notice" role="status">{{ session('status') }}</p>
@endif
@if($errors->any())
    <div class="notice notice-error" role="alert">
        <strong>{{ __('trainer.status.check') }}</strong>
        <ul>
            @foreach($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
