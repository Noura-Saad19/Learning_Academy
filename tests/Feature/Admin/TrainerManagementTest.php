<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TrainerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_trainer_list_shows_every_trainer(): void
    {
        $this->signInAsAdmin();
        Trainer::factory()->create(['name' => 'Yahia Srour']);

        $response = $this->get(route('admin.trainers.index'));

        $response->assertOk();
        $response->assertSee('Yahia Srour');
    }

    public function test_an_admin_creates_a_trainer_with_a_photo(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.trainers.store'), [
            'name' => 'Mohamed Ahmed',
            'phone' => '01000000000',
            'speciality' => 'Web Development',
            'img' => UploadedFile::fake()->image('trainer.png'),
        ]);

        $response->assertRedirect(route('admin.trainers.index'));

        $trainer = Trainer::where('name', 'Mohamed Ahmed')->firstOrFail();
        // a name of its own, so a second upload in the same second cannot
        // land on this file
        $this->assertMatchesRegularExpression('/^\d{14}-[a-z0-9]{12}\.png$/', $trainer->img);
        $this->assertFileExists(public_path('uploads/trainers/'.$trainer->img));
    }

    public function test_a_trainer_needs_a_name_and_a_speciality(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.trainers.store'), [
            'name' => '',
            'speciality' => '',
            'img' => UploadedFile::fake()->image('trainer.png'),
        ]);

        $response->assertSessionHasErrorsIn('admin', ['name', 'speciality']);
        $this->assertDatabaseCount('trainers', 0);
    }

    public function test_a_trainer_needs_a_photo(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.trainers.store'), [
            'name' => 'Ahmed Fathy',
            'speciality' => 'Doctor',
        ]);

        $response->assertSessionHasErrorsIn('admin', 'img');
        $this->assertDatabaseCount('trainers', 0);
    }

    public function test_a_trainer_photo_has_to_be_an_image(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.trainers.store'), [
            'name' => 'Ahmed Fathy',
            'speciality' => 'Doctor',
            'img' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
        ]);

        $response->assertSessionHasErrorsIn('admin', 'img');
        $this->assertDatabaseCount('trainers', 0);
    }

    public function test_editing_a_trainer_without_a_new_photo_keeps_the_old_one(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create(['name' => 'Old Name', 'img' => '3.png']);

        $response = $this->post(route('admin.trainers.update'), [
            'id' => $trainer->id,
            'name' => 'New Name',
            'speciality' => 'Dentist',
        ]);

        $response->assertRedirect(route('admin.trainers.index'));
        $this->assertDatabaseHas('trainers', [
            'id' => $trainer->id,
            'name' => 'New Name',
            'speciality' => 'Dentist',
            'img' => '3.png',
        ]);
    }

    public function test_an_admin_deletes_a_trainer(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create(['img' => 'nonexistent-photo.png']);

        $response = $this->from(route('admin.trainers.index'))->post(route('admin.trainers.delete', $trainer->id));

        $response->assertRedirect(route('admin.trainers.index'));
        $this->assertDatabaseMissing('trainers', ['id' => $trainer->id]);
    }

    public function test_the_edit_form_is_filled_with_the_trainer(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create([
            'name' => 'Yahia Srour',
            'img' => 'nonexistent-photo.png',
        ]);

        $response = $this->get(route('admin.trainers.edit', $trainer->id));

        $response->assertOk();
        $response->assertSee('Yahia Srour');
    }

    public function test_a_trainer_who_still_teaches_courses_is_not_deleted(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create(['name' => 'Robert Hayes']);
        Course::factory()->count(3)->create(['trainer_id' => $trainer->id]);

        $response = $this->followingRedirects()
            ->from(route('admin.trainers.index'))
            ->post(route('admin.trainers.delete', $trainer->id));

        $response->assertOk();
        $response->assertSee('Robert Hayes still teaches 3 courses. Move them to another trainer first, then delete the trainer.');
        $response->assertDontSee('SQLSTATE');
        $this->assertDatabaseHas('trainers', ['id' => $trainer->id]);
    }
}
