<?php

namespace Tests\Feature\Admin;

use App\Models\Trainer;
use Database\Seeders\TrainerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A trainer whose photo file is not there shows their initials, not a broken
 * picture with the name written inside it.
 */
class TrainerPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_missing_photo_shows_the_initials(): void
    {
        $this->signInAsAdmin();
        Trainer::factory()->create(['name' => 'Mona Adel', 'img' => 'a-file-that-is-not-there.png']);

        $response = $this->get(route('admin.trainers.index'));
        $response->assertOk();
        $response->assertSee('avatar avatar--photo', false);
        $response->assertSee('MA');
        $response->assertDontSee('a-file-that-is-not-there.png', false);
        $response->assertDontSee('alt="Mona Adel"', false);
    }

    public function test_a_photo_that_exists_is_shown_as_a_picture(): void
    {
        $this->signInAsAdmin();
        Trainer::factory()->create(['name' => 'Peter Whitfield', 'img' => '5.png']);

        $response = $this->get(route('admin.trainers.index'));
        $response->assertOk();
        $response->assertSee('uploads/trainers/5.png', false);
        $response->assertSee('<img class="avatar avatar--photo"', false);
    }

    public function test_every_seeded_trainer_has_a_real_photo_file(): void
    {
        $this->seed(TrainerSeeder::class);

        $this->assertGreaterThan(0, Trainer::count());

        foreach (Trainer::all() as $trainer) {
            $this->assertTrue(
                is_file(public_path('uploads/trainers/'.$trainer->img)),
                "The seeded trainer {$trainer->name} points at {$trainer->img}, which is not a file."
            );
        }
    }

    public function test_the_trainers_own_profile_shows_initials_when_the_photo_is_missing(): void
    {
        $trainer = Trainer::factory()->create(['name' => 'Mona Adel', 'img' => 'gone.png']);
        $trainer->email = 'photo@example.test';
        $trainer->password = Hash::make('midnight-academy-472');
        $trainer->save();

        // the workspace guard wants a real sign-in, not just a session
        $this->post('/trainer/login', ['email' => 'photo@example.test', 'password' => 'midnight-academy-472'])
            ->assertRedirect('/trainer');

        $response = $this->get(route('trainer.profile.edit'));
        $response->assertOk();
        $response->assertSee('profile-photo', false);
        $response->assertSee('MA');
        $response->assertDontSee('gone.png', false);
    }

    public function test_the_edit_form_shows_the_words_instead_of_a_broken_frame(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create(['name' => 'Mona Adel', 'img' => 'gone.png']);

        $response = $this->get(route('admin.trainers.edit', $trainer->id));
        $response->assertOk();
        $response->assertSee('data-image-preview-empty', false);
        $response->assertDontSee('gone.png', false);
    }
}
