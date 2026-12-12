<?php

namespace Tests\Feature\Student;

use Database\Seeders\DemoStudentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoStudentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_reseeding_keeps_a_signed_in_demo_student_session_open(): void
    {
        $this->seed();

        $this->post(route('student.doLogin'), [
            'email' => DemoStudentSeeder::EMAIL,
            'password' => DemoStudentSeeder::PASSWORD,
        ])->assertRedirect(route('student.enrollments'));

        $passwordHash = DB::table('students')
            ->where('email', DemoStudentSeeder::EMAIL)
            ->value('password');

        $this->seed();

        $this->assertSame(
            $passwordHash,
            DB::table('students')->where('email', DemoStudentSeeder::EMAIL)->value('password')
        );

        $this->get(route('student.enrollments'))->assertOk();
        $this->assertAuthenticated('student');
    }
}
