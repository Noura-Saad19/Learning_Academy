@extends('front.layout')

@section('title', $title)

@section('meta_description', __('front.legal.meta', ['academy' => \App\Support\Academy::name()]))

@section('content')
    @include('front.inc.breadcrumb', [
        'heading' => $title,
        'crumbs' => [['label' => $title]],
    ])

    <section class="section_padding">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    @if ($showDraftNotice)
                        {{-- The academy's own line, never a visitor's: the text is a
                             draft written from the code and wants a lawyer's read. --}}
                        <div class="alert alert-warning" role="status">
                            <strong>{{ __('front.legal.draft_title') }}</strong>
                            {{ __('front.legal.draft_body') }}
                            <a href="{{ route('admin.settings.academy.edit') }}">{{ __('front.legal.draft_link') }}</a>
                        </div>
                    @endif

                    @if (blank($body))
                        <p class="text-muted">{{ __('front.legal.empty') }}</p>
                    @else
                        <div class="legal-text" style="white-space: pre-line;">{{ $body }}</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
