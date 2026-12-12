<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Http\Middleware\TrainerAuth;
use App\Models\Trainer;
use App\Support\TrainerPassword;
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

    public function update(Request $request)
    {
        $data = $request->validate([
            'id' => 'prohibited',
            'trainer_id' => 'prohibited',
            'email' => 'prohibited',
            'password' => 'prohibited',
            'remember_token' => 'prohibited',
            'name' => 'required|string|max:50',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/\A[0-9+(). \-]+\z/'],
            'speciality' => 'required|string|max:50',
            'photo' => 'nullable|file|image|mimes:jpeg,png|max:2048|dimensions:max_width=2048,max_height=2048',
        ]);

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

        return redirect()->route('trainer.profile.edit')->with('status', 'Your trainer profile has been saved.');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string|max:72',
            'password' => array_merge(TrainerPassword::rules(), ['different:current_password']),
        ]);

        $this->authorize('updatePassword', $request->user('trainer'));

        $id = $request->user('trainer')->id;
        $hash = DB::transaction(function () use ($id, $data) {
            $trainer = Trainer::lockForUpdate()->findOrFail($id);
            if (! $trainer->password || ! Hash::check($data['current_password'], $trainer->password)) {
                throw ValidationException::withMessages(['current_password' => 'That is not your current password.']);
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

        return redirect()->route('trainer.profile.edit')->with('status', 'Password changed. Other trainer sessions were signed out.');
    }

    private function storePhoto(UploadedFile $photo, int $trainerId): string
    {
        // Decode and re-encode bytes, never copy a client-supplied file into public/.
        if (! function_exists('imagecreatefromstring')) {
            throw new RuntimeException('The PHP GD extension is required for trainer photo uploads.');
        }
        $image = @imagecreatefromstring(file_get_contents($photo->getRealPath()));
        if ($image === false) {
            throw ValidationException::withMessages(['photo' => 'This image could not be opened. Try another JPEG or PNG.']);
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
