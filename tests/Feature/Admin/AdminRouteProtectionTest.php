<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class AdminRouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every dashboard route, as a visitor who is not signed in.
     *
     * @return array<string, array{0: string}>
     */
    public static function dashboardRoutes(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'key numbers' => ['/dashboard/kpis'],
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
            'enrolment requests' => ['/dashboard/requests'],
            'student create form' => ['/dashboard/students/create'],
            'student edit form' => ['/dashboard/students/edit/1'],
            'student courses' => ['/dashboard/students/showCourses/1'],
            'add course form' => ['/dashboard/students/1/addCourse'],
            'academy settings' => ['/dashboard/settings/academy'],
            'rejection reasons' => ['/dashboard/settings/rejection-reasons'],
            'revenue' => ['/dashboard/revenue'],
            'coupons' => ['/dashboard/coupons'],
            'new coupon form' => ['/dashboard/coupons/create'],
        ];
    }

    /**
     * The routes that change something are POST only, so a guest is turned away
     * from a POST as well as from the pages.
     *
     * @return array<string, array{0: string}>
     */
    public static function stateChangingRoutes(): array
    {
        return [
            'logout' => ['/dashboard/logout'],
            'delete category' => ['/dashboard/cats/delete/1'],
            'delete trainer' => ['/dashboard/trainers/delete/1'],
            'delete course' => ['/dashboard/courses/delete/1'],
            'delete student' => ['/dashboard/students/delete/1'],
            'archive course' => ['/dashboard/courses/1/archive'],
            'unarchive course' => ['/dashboard/courses/1/unarchive'],
            'archive student' => ['/dashboard/students/1/archive'],
            'unarchive student' => ['/dashboard/students/1/unarchive'],
            'approve enrollment' => ['/dashboard/students/1/courses/1/approve'],
            'reject enrollment' => ['/dashboard/students/1/courses/1/reject'],
            'record a payment at the desk' => ['/dashboard/students/1/courses/1/payment'],
            'remove student from course' => ['/dashboard/students/1/courses/1/remove'],
            'save academy settings' => ['/dashboard/settings/academy'],
            'save a coupon' => ['/dashboard/coupons'],
            'stop a coupon' => ['/dashboard/coupons/1/toggle'],
            'delete a coupon' => ['/dashboard/coupons/1/delete'],
        ];
    }

    /**
     */
    #[DataProvider('stateChangingRoutes')]
    public function test_a_guest_cannot_post_to_a_state_changing_route(string $uri): void
    {
        $this->post($uri)->assertRedirect(route('admin.login'));
    }

    /**
     */
    #[DataProvider('dashboardRoutes')]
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

        foreach (['/dashboard', '/dashboard/cats', '/dashboard/trainers', '/dashboard/courses', '/dashboard/students', '/dashboard/revenue', '/dashboard/coupons'] as $uri) {
            $this->get($uri)->assertOk();
        }
    }
}
