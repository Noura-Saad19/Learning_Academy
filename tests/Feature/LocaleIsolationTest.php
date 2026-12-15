<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\Admin;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * One browser, two tabs, two languages.
 *
 * نورا hit this: signed in as admin in one tab and as a student in another, she
 * switched the dashboard to Arabic and the student's language changed with it.
 * The cause was one session key and one cookie for the whole browser, and a
 * switcher that wrote the new language onto every signed-in account.
 *
 * These tests hold the fix: each area remembers its own language, a switch
 * writes only the account of the area it was clicked in, and the language saved
 * on an account beats a stale cookie.
 */
class LocaleIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $locale = 'en'): Admin
    {
        return Admin::factory()->create(['locale' => $locale]);
    }

    private function student(string $locale = 'en'): Student
    {
        return Student::factory()->create(['locale' => $locale, 'email_verified_at' => now()]);
    }

    public function test_switching_language_as_an_admin_does_not_touch_the_student_account(): void
    {
        $admin = $this->admin('en');
        $student = $this->student('en');

        // The two tabs: the same browser, signed in as both.
        $this->actingAs($admin, 'admin')->actingAs($student, 'student');

        $this->from(route('admin.home'))
            ->get(route('language.switch', 'ar'))
            ->assertRedirect(route('admin.home'));

        $this->assertSame('ar', $admin->fresh()->locale);
        // The other account is exactly where it was.
        $this->assertSame('en', $student->fresh()->locale);

        // And only the dashboard's own session key was written.
        $this->assertSame('ar', session(SetLocale::sessionKey('admin')));
        $this->assertNull(session(SetLocale::sessionKey('student')));
    }

    public function test_switching_language_as_a_student_does_not_touch_the_admin_account(): void
    {
        $admin = $this->admin('en');
        $student = $this->student('en');

        $this->actingAs($admin, 'admin')->actingAs($student, 'student');

        $this->from(route('student.profile.edit'))
            ->get(route('language.switch', 'ar'))
            ->assertRedirect(route('student.profile.edit'));

        $this->assertSame('ar', $student->fresh()->locale);
        $this->assertSame('en', $admin->fresh()->locale);
        $this->assertSame('ar', session(SetLocale::sessionKey('student')));
        $this->assertNull(session(SetLocale::sessionKey('admin')));
    }

    public function test_the_language_saved_on_the_account_beats_a_stale_cookie(): void
    {
        $student = $this->student('ar');

        // The browser still carries the language it chose once, long ago.
        $this->actingAs($student, 'student')
            ->withUnencryptedCookie(SetLocale::COOKIE_NAME, 'en')
            ->get(route('student.profile.edit'))
            ->assertOk();

        $this->assertSame('ar', app()->getLocale());
    }

    public function test_each_area_keeps_its_own_language_in_one_session(): void
    {
        $admin = $this->admin('en');
        $student = $this->student('en');

        $this->actingAs($admin, 'admin')->actingAs($student, 'student')
            ->withSession([
                SetLocale::sessionKey('admin') => 'ar',
                SetLocale::sessionKey('student') => 'en',
            ]);

        $this->get(route('admin.home'))->assertOk();
        $this->assertSame('ar', app()->getLocale());

        $this->get(route('student.profile.edit'))->assertOk();
        $this->assertSame('en', app()->getLocale());
    }

    public function test_a_visitor_with_no_account_is_answered_from_the_cookie(): void
    {
        $this->withUnencryptedCookie(SetLocale::COOKIE_NAME, 'ar')
            ->get(route('front.legal.privacy'))
            ->assertOk();

        $this->assertSame('ar', app()->getLocale());
    }

    public function test_a_switch_in_the_dashboard_is_remembered_for_the_dashboard_only(): void
    {
        $admin = $this->admin('en');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.home'))
            ->get(route('language.switch', 'ar'));

        $this->get(route('admin.home'))->assertOk();
        $this->assertSame('ar', app()->getLocale());

        // The public pages are their own area, and nothing has been chosen there.
        $this->get(route('front.legal.privacy'))->assertOk();
        $this->assertSame('en', app()->getLocale());
    }
}
