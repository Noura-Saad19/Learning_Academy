
@extends('front.layout')

@section('title', 'Contact us')

@section('meta_description', 'Contact Learning Academy in Giza: our address, phone number and working hours, with a form to send us a message.')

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
        'heading' => 'Contact us',
        'crumbs' => [
            ['label' => 'Home', 'url' => route('front.homepage')],
            ['label' => 'Contact us'],
        ],
    ])

    <!-- ================ contact section start ================= -->
    <section class="contact-section section_padding">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    {!! $set->map  !!}

                </div>



            </div>


            <div class="row">
                <div class="col-12">
                    <h2 class="contact-title">Get in Touch</h2>
                </div>
                <div class="col-lg-8">
                    {{-- an answer that belongs to the whole form rather than one
                         field: an expired session, or too many requests --}}
                    @include('front.inc.errors')

                    {{-- posted without leaving the page (public/front/js/form-ajax.js);
                         without JavaScript the same form posts and comes back with
                         each error under its own field --}}
                    <form class="form-contact contact_form" action="{{route('front.message.contact')}}" method="post" id="contactForm" novalidate="novalidate"
                          data-ajax-form data-ajax-notice="contact-notice" data-ajax-reset
                          data-msg-failed="The message didn&#39;t go through. Try again."
                          data-msg-invalid="Please check the fields marked in red.">
                        @csrf

                        <p class="small text-muted">Fields marked <span class="text-danger" aria-hidden="true">*</span> are required.</p>

                        <div class="row">
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="name">Name <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input class="form-control @error('name') is-invalid @enderror" name="name" placeholder="e.g. Sara Ahmed" id="name" type="text"
                                           value="{{old('name')}}" maxlength="191" autocomplete="name"
                                           aria-required="true" required aria-describedby="name-error">
                                    <div class="invalid-feedback d-block" id="name-error" data-error-for="name">@error('name'){{$message}}@enderror</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="form-group">
                                    <label for="email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                                    <input class="form-control @error('email') is-invalid @enderror" name="email" placeholder="name@example.com" id="email" type="email"
                                           value="{{old('email')}}" maxlength="191" autocomplete="email"
                                           aria-required="true" required aria-describedby="email-error">
                                    <div class="invalid-feedback d-block" id="email-error" data-error-for="email">@error('email'){{$message}}@enderror</div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label for="subject">Subject <span class="text-muted">(optional)</span></label>
                                    <input class="form-control @error('subject') is-invalid @enderror" name="subject" placeholder="e.g. Question about a course" id="subject" type="text"
                                           value="{{old('subject')}}" maxlength="191"
                                           aria-describedby="subject-error">
                                    <div class="invalid-feedback d-block" id="subject-error" data-error-for="subject">@error('subject'){{$message}}@enderror</div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-group">
                                    <label for="message">Message <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea class="form-control w-100 @error('message') is-invalid @enderror" name="message" placeholder="Tell us how we can help, for example which course you are interested in." id="message"
                                              cols="30" rows="9" maxlength="10000"
                                              aria-required="true" required aria-describedby="message-error">{{old('message')}}</textarea>
                                    <div class="invalid-feedback d-block" id="message-error" data-error-for="message">@error('message'){{$message}}@enderror</div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mt-3">
                            <button type="submit" class="button button-contactForm btn_1">Send Message</button>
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
                            <p>{{$set->work_hours}}</p>
                        </div>
                    </div>
                    <div class="media contact-info">
                        <span class="contact-info__icon"><i class="ti-email"></i></span>
                        <div class="media-body">
                            <h3>{{$set->email}}</h3>
                            <p>Send us your query anytime!</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- ================ contact section end ================= -->



@endsection
