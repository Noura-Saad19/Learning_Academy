

<!-- footer part start-->
<footer class="footer-area ">
    <div class="container">
        <div class="row justify-content-between">
            <div class="col-sm-6 col-md-4 col-xl-3">
                <div class="single-footer-widget footer_1">
                    <a class="footer-brand" href="{{route('front.homepage')}}">
                        @if ($set->hasOwnLogo())
                            <img src="{{asset('/uploads/settings/'.$set->logo)}}" alt="{{ \App\Support\Academy::name() }}">
                        @else
                            <span class="brand-monogram" aria-hidden="true">{{ \App\Support\Academy::initials(1) }}</span>
                            <span class="footer-brand-name">{{ \App\Support\Academy::name() }}</span>
                        @endif
                    </a>
                    <p>{{ __('front.footer.about', ['academy' => \App\Support\Academy::name()]) }}</p>
                    <p>{{ __('front.footer.hours_label') }} {{ \App\Support\Academy::workingHours() }}</p>
                    <p class="footer-legal">
                        <a href="{{ route('front.legal.privacy') }}">{{ __('front.legal.privacy_title') }}</a>
                        &middot;
                        <a href="{{ route('front.legal.terms') }}">{{ __('front.legal.terms_title') }}</a>
                    </p>
                </div>
            </div>
            <div class="col-sm-6 col-md-4 col-xl-4">
                <div class="single-footer-widget footer_2 ">
                    <h4>{{ __('front.footer.newsletter_title') }}</h4>
                    <p class="pb-4">{{ __('front.footer.newsletter_desc') }}</p>
                    {{-- posted without leaving the page (public/front/js/form-ajax.js) --}}
                    <form action="{{route('front.message.newsletter')}}" method="post"
                          data-ajax-form data-ajax-notice="newsletter-notice" data-ajax-reset
                          data-msg-failed="{{ __('front.footer.newsletter_failed') }}">
                        @csrf
                        @php
                            // The box posts as "email", the same field name the
                            // login and the profile forms use, so its own
                            // failures are only shown when this form is what
                            // failed. Otherwise an error from another form on
                            // the page would appear under the newsletter too.
                            $newsletterFailed = url()->previous() === route('front.message.newsletter');
                        @endphp
                        <div class="form-group">
                            <label for="newsletter-email">{{ __('front.footer.newsletter_email') }} <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group mb-3">
                                <input type="email" name="email" id="newsletter-email"
                                       class="form-control @if($newsletterFailed) @error('email') is-invalid @enderror @endif"
                                       value="{{ $newsletterFailed ? old('email') : '' }}" maxlength="191" autocomplete="email"
                                       placeholder="name@example.com" aria-required="true" required aria-describedby="newsletter-email-error">
                                <div class="input-group-append">
                                    <button class="btn btn_1" type="submit" aria-label="{{ __('front.footer.newsletter_subscribe') }}">
                                        <i class="ti-angle-right" aria-hidden="true"></i></button>
                                </div>
                            </div>
                            <div class="invalid-feedback d-block" id="newsletter-email-error" data-error-for="email">@if($newsletterFailed) @error('email'){{ implode(' ', $errors->get('email')) }}@enderror @endif</div>
                        </div>
                    </form>
                    <p id="newsletter-notice" class="small mb-0" role="status" aria-live="polite"></p>
                    <div class="social_icon">
                        <a href="{{$set->fb}}"> <i class="ti-facebook"></i> </a>
                        <a href="{{$set->twitter}}"> <i class="ti-twitter-alt"></i> </a>
                        <a href="{{$set->insta}}"> <i class="ti-instagram"></i> </a>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 col-md-4">
                <div class="single-footer-widget footer_2">
                    <h4>{{ __('front.footer.contact_us') }}</h4>
                    <div class="contact_info">
                        {{-- Each value is marked dir="auto" and isolated: the address is
                             a Latin run inside an Arabic line, and without this the
                             number at its head is reordered to the end as soon as the
                             line wraps on a narrow screen, which reads as a different
                             address. The same guard on the phone and the address keeps
                             them in order at every width. --}}
                        <p><span> {{ __('front.footer.address') }}</span> <span dir="auto" style="unicode-bidi: isolate;">{{ $set->city ? $set->address.', '.$set->city : $set->address }}</span></p>
                        <p><span> {{ __('front.footer.phone') }}</span> <span dir="auto" style="unicode-bidi: isolate;">{{$set->phone}}</span></p>
                        <p><span> {{ __('front.footer.email') }} </span><span dir="auto" style="unicode-bidi: isolate;">{{$set->email}}</span> </p>
                    </div>
                </div>
            </div>
        </div>

    </div>
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-12">
                <div class="copyright_part_text text-center">
                    <div class="row">
                        <div class="col-lg-12">
                            <p class="footer-text m-0"><!-- Link back to Colorlib can't be removed. Template is licensed under CC BY 3.0. -->
                                @if (app()->getLocale() === 'ar')
                                    {{-- Arabic reads as one sentence with the name inside it: the
                                         template's own line is English word order, and putting the
                                         Arabic half-sentence in front of a hardcoded "by" is what
                                         made it read as broken. The attribution itself stays. --}}
                                    {{ __('front.footer.copyright') }} &copy;<script>document.write(new Date().getFullYear());</script> {{ __('front.footer.rights') }} | {{ __('front.footer.template_credit_prefix') }}<a href="https://colorlib.com" target="_blank">Colorlib</a>
                                @else
                                    {{ __('front.footer.copyright') }} &copy;<script>document.write(new Date().getFullYear());</script> {{ __('front.footer.rights') }} | {{ __('front.footer.template_by') }} <i class="ti-heart" aria-hidden="true"></i> by <a href="https://colorlib.com" target="_blank">Colorlib</a>
                                @endif
                                <!-- Link back to Colorlib can't be removed. Template is licensed under CC BY 3.0. --></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>
<!-- footer part end-->
{{-- a field the server refused keeps its red edge: the theme's own
     .footer-area .form-control border is as specific as Bootstrap's
     .form-control.is-invalid and loads later --}}
<style>
    .footer-area .form-control.is-invalid {
        border-color: #dc3545;
    }
</style>

<!-- jquery plugins here-->
<!-- jquery -->
<script src="{{\App\Support\Asset::url('front/js/jquery-1.12.1.min.js')}}"></script>
<!-- popper js -->
<script src="{{\App\Support\Asset::url('front/js/popper.min.js')}}"></script>
<!-- bootstrap js -->
<script src="{{\App\Support\Asset::url('front/js/bootstrap.min.js')}}"></script>
<!-- easing js -->
<script src="{{\App\Support\Asset::url('front/js/jquery.magnific-popup.js')}}"></script>
<!-- swiper js -->
<script src="{{\App\Support\Asset::url('front/js/swiper.min.js')}}"></script>
<!-- swiper js -->
<script src="{{\App\Support\Asset::url('front/js/masonry.pkgd.js')}}"></script>
<!-- particles js -->
<script src="{{\App\Support\Asset::url('front/js/owl.carousel.min.js')}}"></script>
<script src="{{\App\Support\Asset::url('front/js/jquery.nice-select.min.js')}}"></script>
<!-- swiper js -->
<script src="{{\App\Support\Asset::url('front/js/slick.min.js')}}"></script>
<script src="{{\App\Support\Asset::url('front/js/jquery.counterup.min.js')}}"></script>
<script src="{{\App\Support\Asset::url('front/js/waypoints.min.js')}}"></script>
<!-- custom js -->
<script src="{{\App\Support\Asset::url('front/js/custom.js')}}"></script>
<!-- forms that answer without reloading the page -->
<script src="{{\App\Support\Asset::url('front/js/form-ajax.js')}}"></script>

@yield('scripts')

</body>
</html>
