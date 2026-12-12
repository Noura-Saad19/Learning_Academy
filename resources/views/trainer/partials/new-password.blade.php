<label for="password">{{ __('trainer.reset.new_password') }}</label>
<input id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required aria-describedby="password-hint" @error('password') aria-invalid="true" @enderror placeholder="At least 12 characters">
<span id="password-hint" class="field-hint">{{ \App\Support\TrainerPassword::HINT }}</span>
<label for="password_confirmation">{{ __('trainer.reset.confirm') }}</label>
<input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" required placeholder="Type the password again">
