<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Http\Middleware\TrainerAuth;
use App\Http\Requests\Trainer\ChangePasswordRequest;
use App\Http\Requests\Trainer\UpdateProfileRequest;
use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $trainer = $request->user('trainer');
        $this->authorize('view', $trainer);

        return view('trainer.profile', ['trainer' => $trainer]);
    }

    public function update(UpdateProfileRequest $request)
    {
        $data = $request->validated();

        $trainer = $request->user('trainer');
        $this->authorize('update', $trainer);

        $newPhoto = isset($data['photo']) ? $this->storePhoto($data['photo'], $trainer->id) : null;
        unset($data['photo']);

        try {
            $oldPhoto = DB::transaction(function () use ($trainer, $data, $newPhoto) {
                $record = Trainer::lockForUpdate()->findOrFail($trainer->id);
                $previous = $record->img;
                $record->fill($data);
                if ($newPhoto !== null) {
                    $record->img = $newPhoto;
                }
                $record->save();

                return $previous;
            }, 3);
        } catch (Throwable $exception) {
            if ($newPhoto !== null) {
                Storage::disk('uploads')->delete('trainers/'.$newPhoto);
            }
            throw $exception;
        }

        // Legacy assets may be shared. Only remove a generated file for this trainer.
        if ($newPhoto && preg_match('/\Atrainer-'.(int) $trainer->id.'-[a-f0-9-]{36}\.jpg\z/', (string) $oldPhoto)
            && ! Trainer::where('img', $oldPhoto)->exists()) {
            Storage::disk('uploads')->delete('trainers/'.$oldPhoto);
        }

        return redirect()->route('trainer.profile.edit')->with('trainer_status', __('trainer.flash.profile_saved'));
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        $data = $request->validated();

        $this->authorize('updatePassword', $request->user('trainer'));

        $id = $request->user('trainer')->id;
        $hash = DB::transaction(function () use ($id, $data) {
            $trainer = Trainer::lockForUpdate()->findOrFail($id);
            if (! $trainer->password || ! Hash::check($data['current_password'], $trainer->password)) {
                throw (ValidationException::withMessages(['current_password' => 'That is not your current password.']))->errorBag('trainer');
            }

            $trainer->password = Hash::make($data['password']);
            $trainer->setRememberToken(Str::random(60));
            $trainer->save();
            Password::broker('trainers')->deleteToken($trainer);

            return $trainer->password;
        }, 3);

        // Keep only this session valid, and rotate its identifier and CSRF token.
        $request->session()->regenerate(true);
        $request->session()->put('trainer.password_fingerprint', TrainerAuth::fingerprint($hash));

        return redirect()->route('trainer.profile.edit')->with('trainer_status', __('trainer.flash.password_changed'));
    }

    private function storePhoto(UploadedFile $photo, int $trainerId): string
    {
        // Decode and re-encode bytes, never copy a client-supplied file into public/.
        if (! function_exists('imagecreatefromstring')) {
            throw new RuntimeException('The PHP GD extension is required for trainer photo uploads.');
        }
        $image = @imagecreatefromstring(file_get_contents($photo->getRealPath()));
        if ($image === false) {
            throw (ValidationException::withMessages(['photo' => 'This image could not be opened. Try another JPEG or PNG.']))->errorBag('trainer');
        }

        ob_start();
        try {
            $encoded = imagejpeg($image, null, 88);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($image);
        }

        $name = 'trainer-'.$trainerId.'-'.Str::uuid().'.jpg';
        if (! $encoded || ! is_string($bytes) || $bytes === '' || ! Storage::disk('uploads')->put('trainers/'.$name, $bytes)) {
            throw new RuntimeException('Could not store trainer photo.');
        }

        return $name;
    }
}
