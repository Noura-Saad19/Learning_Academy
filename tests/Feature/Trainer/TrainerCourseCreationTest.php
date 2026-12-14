<?php

namespace Tests\Feature\Trainer;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A trainer writes a course; the academy lets it out of the door.
 *
 * Three things are the academy's, not the form's: who teaches the course, what
 * it costs, and whether it is on the site. Until it is approved it is not on the
 * catalogue and takes no request.
 */
class TrainerCourseCreationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'workspace-pass-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function trainer(string $name = 'Hala Mansour'): Trainer
    {
        $trainer = Trainer::factory()->create(['name' => $name]);
        $trainer->email = strtolower(str_replace(' ', '.', $name)).'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();

        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])
            ->assertRedirect('/trainer');
    }

    private function submit(array $overrides = [])
    {
        $category = Category::factory()->create(['name' => 'Programming']);

        return $this->post(route('trainer.courses.store'), array_merge([
            'name' => 'Laravel For Beginners',
            'name_ar' => 'لارافيل للمبتدئين',
            'small_desc' => 'A first course in Laravel.',
            'desc' => 'Routing, controllers, views and a small project.',
            'category_id' => $category->id,
            'language' => 'en',
        ], $overrides));
    }

    public function test_a_trainer_writes_a_course_and_it_waits_for_the_academy(): void
    {
        $trainer = $this->trainer();
        $other = $this->trainer('Samir Adel');
        $this->signIn($trainer);

        $this->get(route('trainer.courses.create'))->assertOk()->assertSee(__('trainer.courses.create_title'));

        $this->submit([
            // the form cannot decide who teaches it, or what it costs
            'trainer_id' => $other->id,
            'price' => 9999,
        ])->assertRedirect();

        $course = Course::where('name', 'Laravel For Beginners')->firstOrFail();

        $this->assertSame($trainer->id, (int) $course->trainer_id);
        $this->assertSame(0, (int) $course->price);
        $this->assertNull($course->approved_at);
        $this->assertTrue($course->isPending());
        $this->assertSame('لارافيل للمبتدئين', $course->name_ar);

        // no photo was sent, and the course was still written
        $this->assertSame('', $course->img);
    }

    public function test_a_course_waiting_for_approval_is_off_the_catalogue_and_takes_no_request(): void
    {
        $trainer = $this->trainer();
        $this->signIn($trainer);
        $this->submit()->assertRedirect();

        $course = Course::where('name', 'Laravel For Beginners')->firstOrFail();

        $this->get(route('front.show', [$course->category_id, $course->id]))->assertNotFound();
        $this->get(route('front.courses.category', $course->category_id))->assertOk()->assertDontSee('Laravel For Beginners');

        // and a student asking for it is told the course is closed
        $student = \App\Models\Student::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id))
            ->assertRedirect();

        $this->assertSame(0, \DB::table('course_student')->where('course_id', $course->id)->count());
    }

    public function test_the_admin_queue_approves_it_and_sets_the_price(): void
    {
        $trainer = $this->trainer();
        $this->signIn($trainer);
        $this->submit()->assertRedirect();

        $course = Course::where('name', 'Laravel For Beginners')->firstOrFail();

        $admin = \App\Models\Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $this->get(route('admin.courses.pending'))
            ->assertOk()
            ->assertSee('Laravel For Beginners')
            ->assertSee(__('admin.courses.state_pending'));

        $this->post(route('admin.courses.approvePending', $course->id), ['price' => 1500])
            ->assertSessionHasNoErrors();

        $approved = $course->fresh();

        $this->assertSame(1500, (int) $approved->price);
        $this->assertNotNull($approved->approved_at);
        $this->assertFalse($approved->isPending());

        // on the site now
        $this->get(route('front.show', [$approved->category_id, $approved->id]))->assertOk();
    }

    public function test_a_course_archived_while_it_waits_cannot_be_approved_until_it_is_unarchived(): void
    {
        $trainer = $this->trainer();
        $this->signIn($trainer);
        $this->submit()->assertRedirect();

        $course = Course::where('name', 'Laravel For Beginners')->firstOrFail();
        $course->forceFill(['archived_at' => now()])->save();

        $admin = \App\Models\Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        // the queue names the state rather than pretending it is ordinary
        $this->get(route('admin.courses.pending'))
            ->assertOk()
            ->assertSee(__('admin.courses.state_pending_archived'));

        $this->from(route('admin.courses.pending'))
            ->post(route('admin.courses.approvePending', $course->id), ['price' => 1500])
            ->assertSessionHasErrors('price');

        $this->assertNull($course->fresh()->approved_at);

        // unarchiving is the way forward
        $this->post(route('admin.courses.unarchive', $course->id))->assertRedirect();
        $this->post(route('admin.courses.approvePending', $course->id), ['price' => 1500])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($course->fresh()->approved_at);
    }
}
