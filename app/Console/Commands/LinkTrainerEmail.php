<?php

namespace App\Console\Commands;

use App\Models\Trainer;
use App\Support\LocalTrainerDemo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class LinkTrainerEmail extends Command
{
    protected $signature = 'academy:trainer-email {trainer : Existing trainer ID} {email : Confirmed trainer address}';

    protected $description = 'Link an existing trainer to their confirmed email without setting a default password';

    public function handle(): int
    {
        $id = $this->argument('trainer');
        $email = Str::lower(trim($this->argument('email')));
        $validation = Validator::make(['id' => $id, 'email' => $email], [
            'id' => 'required|integer|min:1',
            'email' => 'required|string|email|max:191',
        ]);

        if ($validation->fails()) {
            $this->error($validation->errors()->first());

            return 1;
        }

        if (LocalTrainerDemo::isDemoEmail($email)) {
            $this->error('This email is reserved for the local demo trainer.');

            return 1;
        }

        return DB::transaction(function () use ($id, $email) {
            $trainer = Trainer::lockForUpdate()->find($id);
            if (! $trainer) {
                $this->error('No trainer exists with that ID.');

                return 1;
            }

            if ($trainer->email && $trainer->email !== $email) {
                $this->error('This trainer already has an email. Address changes require a separate verified recovery process.');

                return 1;
            }

            if (Trainer::where('email', $email)->whereKeyNot($id)->exists()) {
                $this->error('This email is already linked to another trainer.');

                return 1;
            }

            if (! $trainer->email) {
                // Don't inherit a token if the same address was on a deleted record.
                $trainer->email = $email;
                $trainer->save();
                Password::broker('trainers')->deleteToken($trainer);
            }

            $this->info('Email linked. The trainer can set their password at /trainer/forgot-password. No email was sent.');

            return 0;
        });
    }
}
