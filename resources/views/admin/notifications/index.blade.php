@extends('admin.layout')

@section('content')

    <div class="page-head">
        <div>
            <h1>{{ __('notifications.page.title') }}</h1>
            <p class="page-sub">{{ __('notifications.page.intro') }}</p>
        </div>
    </div>

    @include('notifications.list')

@endsection
