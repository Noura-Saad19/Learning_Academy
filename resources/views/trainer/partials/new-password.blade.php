<label for="password">{{ __('trainer.reset.new_password') }}</label>
<input id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required aria-describedby="password-hint" @error('password', 'trainer') aria-invalid="true" @enderror placeholder="{{ __('placeholders.pw_min12') }}">
<span id="password-hint" class="field-hint">{{ __('trainer.reset.password_hint') }}</span>
<label for="password_confirmation">{{ __('trainer.reset.confirm') }}</label>
<input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" required placeholder="{{ __('placeholders.pw_again') }}">
