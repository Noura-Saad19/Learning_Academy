<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainerPermission;
use App\Support\LocalTrainerDemo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoTrainerSeeder extends Seeder
{
    // A published fixture, never a password for a real account. It has to pass
    // the site's own policy (PasswordPolicy: twelve characters, mixed case, a
    // number and a symbol) so a demo account looks like an account somebody
    // could have made on the form.
    public const PASSWORD = 'DemoAcademy-2026!';

    public function run(): void
    {
        if (! LocalTrainerDemo::enabled()) {
            return;
        }

        DB::transaction(function () {
            // The reserved email identifies a separate fixture, never an
            // existing trainer with the same name. Don't reset a saved hash.
            $trainer = Trainer::where('email', LocalTrainerDemo::EMAIL)->first();
            if ($trainer) {
                return;
            }

            $trainer = new Trainer(['name' => 'Demo Trainer', 'speciality' => 'Web Development', 'img' => '6.png']);
            $trainer->email = LocalTrainerDemo::EMAIL;
            $trainer->password = Hash::make(self::PASSWORD);
            $trainer->save();

            // The demo is where the roster's Remove button is meant to be
            // seen working, so the one trainer this seeder creates holds the
            // ability. No other seeded trainer is granted anything.
            $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);

            $category = Category::firstOrCreate(['name' => 'Programming']);
            $course = $trainer->courses()->create([
                'category_id' => $category->id,
                'name' => 'Trainer Demo Workshop',
                'language' => Course::DEFAULT_LANGUAGE,
                'small_desc' => 'A local example course for trying the trainer workspace.',
                'desc' => 'Review a sample enrollment request and open the roster to see an approved student.',
                'price' => 0,
                'img' => '11.png',
            ]);

            foreach (['pending' => 'Demo Pending Student', 'approve' => 'Demo Enrolled Student'] as $status => $name) {
                $email = 'trainer-demo-'.$status.'@learningacademy.test';
                // Never attach an already-existing student record to the fixture.
                if (Student::where('email', $email)->exists()) {
                    continue;
                }

                $student = Student::create(['email' => $email, 'name' => $name]);
                $course->students()->attach($student->id, ['status' => $status, 'created_at' => now(), 'updated_at' => now()]);
            }
        }, 3);
    }
}
