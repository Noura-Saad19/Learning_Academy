{{--
    The demo way in.

    This form carries nothing: no address, no password, no hidden field. It
    posts the name of one area, and DemoLoginController signs in the account
    config/demo.php names for it. A visitor cannot choose an account by editing
    the page, and the page never holds a password.

    Expects: $role, $label, $buttonClass, and optionally $formClass.
--}}
<form method="post" action="{{ route('demo.login', $role) }}" class="{{ $formClass ?? '' }}">
    @csrf
    <button type="submit" class="{{ $buttonClass }}">{{ $label }}</button>
</form>
