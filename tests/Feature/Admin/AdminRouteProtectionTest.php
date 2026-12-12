<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every dashboard route, as a visitor who is not signed in.
     *
     * @return array<string, array{0: string}>
     */
    public function dashboardRoutes(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'logout' => ['/dashboard/logout'],
            'categories' => ['/dashboard/cats'],
            'category create form' => ['/dashboard/cats/create'],
            'category edit form' => ['/dashboard/cats/edit/1'],
            'trainers' => ['/dashboard/trainers'],
            'trainer create form' => ['/dashboard/trainers/create'],
            'trainer edit form' => ['/dashboard/trainers/edit/1'],
            'courses' => ['/dashboard/courses'],
            'course create form' => ['/dashboard/courses/create'],
            'course edit form' => ['/dashboard/courses/edit/1'],
            'students' => ['/dashboard/students'],
            'student create form' => ['/dashboard/students/create'],
            'student edit form' => ['/dashboard/students/edit/1'],
            'student courses' => ['/dashboard/students/showCourses/1'],
            'approve enrollment' => ['/dashboard/students/1/courses/1/approve'],
            'reject enrollment' => ['/dashboard/students/1/courses/1/reject'],
            'add course form' => ['/dashboard/students/1/addCourse'],
        ];
    }

    /**
     * @dataProvider dashboardRoutes
     */
    public function test_a_guest_is_sent_to_the_login_page(string $uri): void
    {
        $this->get($uri)->assertRedirect(route('admin.login'));
    }

    public function test_a_guest_cannot_post_to_a_dashboard_route(): void
    {
        $this->post('/dashboard/cats/store', ['name' => 'sneaky'])
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseMissing('categories', ['name' => 'sneaky']);
    }

    public function test_a_signed_in_admin_reaches_the_listing_pages(): void
    {
        $this->signInAsAdmin();

        foreach (['/dashboard', '/dashboard/cats', '/dashboard/trainers', '/dashboard/courses', '/dashboard/students'] as $uri) {
            $this->get($uri)->assertOk();
        }
    }
}
