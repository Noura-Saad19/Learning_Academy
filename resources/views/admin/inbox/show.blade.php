@extends('admin.layout')

@section('content')
    <a class="btn btn-sm btn-outline-secondary mb-3" href="{{ route('admin.inbox.index') }}">{{ __('admin.inbox.back') }}</a>

    <div class="page-head">
        <div>
            <h1>{{ __('admin.inbox.thread_title', ['name' => $message->name]) }}</h1>
            <p class="page-sub">{{ __('admin.inbox.thread_note') }}</p>
        </div>
    </div>

    @if (session('status'))
        <p class="alert alert-success" role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $message_line)
                    <li>{{ $message_line }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel">
        <p class="text-muted small">
            {{ $student !== null ? __('admin.inbox.registered_student') : __('admin.inbox.not_registered') }}
        </p>

        @foreach ($thread as $entry)
            <div class="border-top py-3">
                <p class="mb-1"><strong>{{ $entry->subject ?: __('admin.inbox.no_subject') }}</strong></p>
                <p class="mb-1" style="white-space: pre-line;">{{ $entry->message }}</p>
                <p class="text-muted small mb-2">
                    <span dir="ltr">{{ $entry->email }}</span> &middot; {{ $entry->created_at?->translatedFormat('d M Y H:i') }}
                </p>

                @foreach ($entry->replies as $reply)
                    <div class="border-start ps-3 ms-1 mb-2">
                        <p class="mb-1" style="white-space: pre-line;">{{ $reply->body }}</p>
                        <p class="text-muted small mb-0">
                            {{ $reply->sent() ? __('admin.inbox.reply_hint') : __('admin.inbox.failed_title') }}
                            &middot; {{ $reply->created_at?->translatedFormat('d M Y H:i') }}
                            @if ($reply->admin !== null)
                                &middot; <bdi>{{ $reply->admin->name }}</bdi>
                            @endif
                        </p>
                        @if ($reply->failed())
                            <p class="alert alert-danger small mt-2 mb-0">
                                <strong>{{ __('admin.inbox.failed_title') }}</strong>
                                {{ __('admin.inbox.failed_note') }}
                                <span class="d-block" dir="ltr">{{ $reply->error }}</span>
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach

        <form class="mt-4" method="POST" action="{{ route('admin.inbox.reply', $message->id) }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="reply-body">{{ __('admin.inbox.reply') }}</label>
                <textarea class="form-control" id="reply-body" name="body" rows="5" maxlength="4000" required
                          aria-describedby="reply-hint">{{ old('body') }}</textarea>
                <p class="form-hint" id="reply-hint">{{ __('admin.inbox.reply_hint') }}</p>
            </div>
            <button class="btn btn-primary" type="submit">{{ __('admin.inbox.send') }}</button>
        </form>
    </section>
@endsection
