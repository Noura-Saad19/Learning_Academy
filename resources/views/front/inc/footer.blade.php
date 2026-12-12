

<!-- footer part start-->
<footer class="footer-area ">
    <div class="container">
        <div class="row justify-content-between">
            <div class="col-sm-6 col-md-4 col-xl-3">
                <div class="single-footer-widget footer_1">
                    <a href="{{route('front.homepage')}}"> <img src="{{asset('/uploads/settings/'.$set->logo)}}" alt="Etrain"> </a>
                    <p>Learning Academy teaches short professional courses in Giza.
                        Browse the courses, read what each one covers, and request a place
                        on the one you want.</p>
                    <p>{{$set->work_hours}}</p>
                </div>
            </div>
            <div class="col-sm-6 col-md-4 col-xl-4">
                <div class="single-footer-widget footer_2 ">
                    <h4>Newsletter</h4>
                    <p class="pb-4">New courses and enrolment dates, straight to your inbox.</p>
                    {{-- posted without leaving the page (public/front/js/form-ajax.js) --}}
                    <form action="{{route('front.message.newsletter')}}" method="post"
                          data-ajax-form data-ajax-notice="newsletter-notice" data-ajax-reset
                          data-msg-failed="The subscription didn&#39;t go through. Try again.">
                        @csrf
                        <div class="form-group">
                            <label for="newsletter-email">Email address <span class="text-danger" aria-hidden="true">*</span></label>
                            <div class="input-group mb-3">
                                <input type="email" name="email" id="newsletter-email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       value="{{old('email')}}" maxlength="191" autocomplete="email"
                                       placeholder="name@example.com" aria-required="true" required aria-describedby="newsletter-email-error">
                                <div class="input-group-append">
                                    <button class="btn btn_1" type="submit" aria-label="Subscribe to the newsletter">
                                        <i class="ti-angle-right" aria-hidden="true"></i></button>
                                </div>
                            </div>
                            <div class="invalid-feedback d-block" id="newsletter-email-error" data-error-for="email">@error('email'){{$message}}@enderror</div>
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
                    <h4>Contact us</h4>
                    <div class="contact_info">
                        <p><span> Address :</span> {{$set->address .' , '. $set->city }}</p>
                        <p><span> Phone :</span> {{$set->phone}}</p>
                        <p><span> Email : </span>{{$set->email}} </p>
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
                                Copyright &copy;<script>document.write(new Date().getFullYear());</script> All rights reserved | This template is made with <i class="ti-heart" aria-hidden="true"></i> by <a href="https://colorlib.com" target="_blank">Colorlib</a>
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
<script src="{{asset('front/js/jquery-1.12.1.min.js')}}"></script>
<!-- popper js -->
<script src="{{asset('front/js/popper.min.js')}}"></script>
<!-- bootstrap js -->
<script src="{{asset('front/js/bootstrap.min.js')}}"></script>
<!-- easing js -->
<script src="{{asset('front/js/jquery.magnific-popup.js')}}"></script>
<!-- swiper js -->
<script src="{{asset('front/js/swiper.min.js')}}"></script>
<!-- swiper js -->
<script src="{{asset('front/js/masonry.pkgd.js')}}"></script>
<!-- particles js -->
<script src="{{asset('front/js/owl.carousel.min.js')}}"></script>
<script src="{{asset('front/js/jquery.nice-select.min.js')}}"></script>
<!-- swiper js -->
<script src="{{asset('front/js/slick.min.js')}}"></script>
<script src="{{asset('front/js/jquery.counterup.min.js')}}"></script>
<script src="{{asset('front/js/waypoints.min.js')}}"></script>
<!-- custom js -->
<script src="{{asset('front/js/custom.js')}}"></script>
<!-- forms that answer without reloading the page -->
<script src="{{asset('front/js/form-ajax.js')}}"></script>

@yield('scripts')

</body>
</html>
