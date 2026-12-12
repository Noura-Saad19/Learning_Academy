<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Who the dashboard answers to.
 *
 * The dashboard is behind the admin guard, and being signed in anywhere else is
 * not the same thing as being an admin. The other direction holds too: an admin
 * session opens nothing in the student or trainer area.
 */
class AdminAreaAccessTest extends TestCase
{
    use RefreshDatabase;

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }

    public function test_a_guest_is_sent_to_the_dashboard_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('admin.login'));
        $this->post('/dashboard/cats/store', ['name' => 'sneaky'])->assertRedirect(route('admin.login'));

        $this->assertDatabaseMissing('categories', ['name' => 'sneaky']);
    }

    public function test_a_student_session_does_not_open_the_dashboard(): void
    {
        $this->actingAs($this->student(), 'student');

        foreach (['/dashboard', '/dashboard/profile', '/dashboard/cats', '/dashboard/courses', '/dashboard/students'] as $uri) {
            $this->get($uri)->assertRedirect(route('admin.login'));
        }

        $this->post('/dashboard/cats/store', ['name' => 'sneaky'])->assertRedirect(route('admin.login'));
        $this->post('/dashboard/courses/1/archive')->assertRedirect(route('admin.login'));

        $this->assertDatabaseMissing('categories', ['name' => 'sneaky']);
    }

    public function test_a_trainer_session_does_not_open_the_dashboard(): void
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'coach@example.test';
        $trainer->password = Hash::make('midnight-academy-472');
        $trainer->save();

        $this->post('/trainer/login', [
            'email' => $trainer->email, 'password' => 'midnight-academy-472',
        ])->assertRedirect('/trainer');

        foreach (['/dashboard', '/dashboard/profile', '/dashboard/courses', '/dashboard/students'] as $uri) {
            $this->get($uri)->assertRedirect(route('admin.login'));
        }

        $this->post('/dashboard/cats/store', ['name' => 'sneaky'])->assertRedirect(route('admin.login'));

        $this->assertDatabaseMissing('categories', ['name' => 'sneaky']);
    }

    public function test_an_admin_session_opens_nothing_in_the_student_or_trainer_area(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get('/student/enrollments')->assertRedirect(route('student.login'));
        $this->post('/student/profile', ['name' => 'Sneaky', 'email' => 'sneaky@example.com'])
            ->assertRedirect(route('student.login'));

        $this->get('/trainer')->assertRedirect(route('trainer.login'));
        $this->patch('/trainer/profile', ['name' => 'Sneaky', 'speciality' => 'None'])
            ->assertRedirect(route('trainer.login'));
    }

    public function test_a_signed_in_admin_reaches_every_dashboard_page(): void
    {
        $admin = Admin::factory()->create();
        $category = Category::create(['name' => 'Design']);

        $this->actingAs($admin, 'admin');

        foreach ([
            '/dashboard',
            '/dashboard/profile',
            '/dashboard/cats',
            '/dashboard/cats/create',
            '/dashboard/cats/edit/'.$category->id,
            '/dashboard/trainers',
            '/dashboard/trainers/create',
            '/dashboard/courses',
            '/dashboard/courses/create',
            '/dashboard/students',
            '/dashboard/students/create',
            '/dashboard/requests',
            '/dashboard/reviews',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }
    }
}
