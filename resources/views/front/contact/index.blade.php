
@extends('front.layout')

@section('title', 'Contact us')

@section('meta_description', __('front.meta.contact', ['academy' => \App\Support\Academy::name()]))

@section('styles')

    <style>
        iframe{
            width: 100%;
        }

        /* the theme's own .form-contact .form-control border is as specific as
           Bootstrap's .form-control.is-invalid and comes later, so a field the
           server refused needs this to show the red edge */
        .form-contact .form-control.is-invalid {
            border-color: #dc3545;
        }
    </style>
@endsection

@section('content')

    @include('front.inc.breadcrumb', [
        'heading' => __('front.contact.heading'),
        'crumbs' => [
            ['label' => __('front.contact.crumb_home'), 'url' => route('front.homepage')],
            ['label' => __('front.contact.heading')],
        ],
    ])

    <!-- ================ contact section start ================= -->
    <section class="contact-section section_padding">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    {{-- The academy pastes Google Maps' embed code into the
                         settings page. It is not printed as pasted: the address is
                         read out of it, held to Google Maps over https, and the
                         iframe is built here (App\Support\MapEmbed). --}}
                    {!! \App\Support\MapEmbed::render($set->map, __('front.contact.heading')) !!}

                </div>



            </div>


            <div class="row">
                <div class="col-12">
                    <h2 class="contact-title">{{ __('front.contact.title') }}</h2>
                </div>
                <div class="col-lg-8">
                    {{-- an answer that belongs to the whole form rather than one
                         field: an expired session, or too many requests --}}
                    @include('front.inc.errors', ['inline' => ['name','email','subject','message']])

                    {{-- posted without leaving the page (public/front/js/form-ajax.js);
                         without JavaScript the same form posts and comes back with
                         each error under its own field --}}
                    <form class="form-contact contact_form" action="{{route('front.message.contact')}}" method="post" id="contactForm" novalidate="novalidate"
                          data-ajax-form data-ajax-notice="contact-notice" data-ajax-reset
                          data-msg-failed="{{ __('front.contact.failed') }}"
                          data-msg-invalid="{{ __('front.contact.invalid') }}">
                        @csrf

                        <p class="small text-muted">{!! __('common.required_note', ['mark' => '<span class="text-danger" aria-hidden="true">*</span>']) !!}</p>

                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="name">{{ __('front.contact.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input class="form-control @error('name') is-invalid @enderror" name="name" id="name" placeholder="{{ __('placeholders.person_name') }}" type="text"
                                           value="{{old('name')}}" maxlength="191" autocomplete="name"
                                           aria-required="true" required aria-describedby="name-error">
                                    <div class="invalid-feedback d-block" id="name-error" data-error-for="name">@error('name'){{ implode(' ', $errors->get('name')) }}@enderror</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="email">{{ __('front.contact.email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input class="form-control @error('email') is-invalid @enderror" name="email" id="email" placeholder="{{ __('placeholders.email') }}" type="email"
                                           value="{{old('email')}}" maxlength="191" autocomplete="email"
                                           aria-required="true" required aria-describedby="email-error">
                                    <div class="invalid-feedback d-block" id="email-error" data-error-for="email">@error('email'){{ implode(' ', $errors->get('email')) }}@enderror</div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label for="subject">{{ __('front.contact.subject') }} <span class="text-muted">{{ __('common.optional') }}</span></label>
                                    <input class="form-control @error('subject') is-invalid @enderror" name="subject" id="subject" placeholder="{{ __('placeholders.contact_subject') }}" type="text"
                                           value="{{old('subject')}}" maxlength="191"
                                           aria-describedby="subject-error">
                                    <div class="invalid-feedback d-block" id="subject-error" data-error-for="subject">@error('subject'){{ implode(' ', $errors->get('subject')) }}@enderror</div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label for="message">{{ __('front.contact.message') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea class="form-control w-100 @error('message') is-invalid @enderror" name="message" id="message" placeholder="{{ __('placeholders.contact_message') }}"
                                              cols="30" rows="9" maxlength="10000"
                                              aria-required="true" required aria-describedby="message-error">{{old('message')}}</textarea>
                                    <div class="invalid-feedback d-block" id="message-error" data-error-for="message">@error('message'){{ implode(' ', $errors->get('message')) }}@enderror</div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mt-3">
                            <button type="submit" class="button button-contactForm btn_1">{{ __('front.contact.send') }}</button>
                        </div>
                    </form>
                    <p id="contact-notice" class="mb-0" role="status" aria-live="polite"></p>
                </div>
                <div class="col-lg-4">
                    <div class="media contact-info">
                        <span class="contact-info__icon"><i class="ti-home"></i></span>
                        <div class="media-body">
                            <h3>{{$set->city}}</h3>
                            <p>{{$set->address}}</p>
                        </div>
                    </div>
                    <div class="media contact-info">
                        <span class="contact-info__icon"><i class="ti-tablet"></i></span>
                        <div class="media-body">
                            <h3>{{$set->phone}}</h3>
                            <p>{{ \App\Support\Academy::workingHours() }}</p>
                            {{-- What the hours mean, said once where a visitor is
                                 deciding whether to write: they are the hours a
                                 person answers, not the hours the door is open. --}}
                            <p class="form-hint">{{ __('front.contact.hours_note') }}</p>
                        </div>
                    </div>
                    <div class="media contact-info">
                        <span class="contact-info__icon"><i class="ti-email"></i></span>
                        <div class="media-body">
                            <h3>{{$set->email}}</h3>
                            <p>{{ __('front.contact.anytime') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- ================ contact section end ================= -->



@endsection
