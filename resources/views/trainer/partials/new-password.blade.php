<label for="password">New password</label>
<input id="password" name="password" placeholder="At least 12 characters" type="password" minlength="12" maxlength="72" autocomplete="new-password" required aria-describedby="password-hint" @error('password') aria-invalid="true" @enderror>
<span id="password-hint" class="field-hint">{{ \App\Support\TrainerPassword::HINT }}</span>
<label for="password_confirmation">Confirm new password</label>
<input id="password_confirmation" name="password_confirmation" placeholder="Type the password again" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
