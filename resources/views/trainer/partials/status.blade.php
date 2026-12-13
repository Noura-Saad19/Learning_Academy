@if(session('trainer_status'))
    <p class="notice" role="status">{{ session('trainer_status') }}</p>
@endif
@php
    // Errors with a field under them are shown there, not in this box.
    $inline = $inlineFields ?? [];
    $summary = $errors->getBag('trainer')->toArray();
    foreach ($inline as $field) {
        unset($summary[$field]);
    }
@endphp
@if(! empty($summary))
    <div class="notice notice-error" role="alert">
        <strong>{{ __('trainer.status.check') }}</strong>
        <ul>
            @foreach($summary as $messages)
                @foreach($messages as $message)
                    <li>{{ $message }}</li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
