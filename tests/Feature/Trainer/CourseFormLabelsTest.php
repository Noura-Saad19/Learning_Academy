<?php

namespace Tests\Feature\Trainer;

use App\Models\Category;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The trainer's course form says what the page says.
 *
 * The field is labelled "One line about the course" and "What the course
 * covers"; the refusal used to name the column behind them ("The small
 * description field is required"), which is a field the trainer cannot see.
 */
class CourseFormLabelsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'workspace-pass-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();

        $trainer = Trainer::factory()->create();
        $trainer->email = 'hala.mansour@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])
            ->assertRedirect('/trainer');
    }

    public function test_a_missing_description_is_named_the_way_the_form_names_it(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);

        $this->from(route('trainer.courses.create'))
            ->post(route('trainer.courses.store'), [
                'name' => 'Laravel For Beginners',
                'category_id' => $category->id,
                'language' => 'en',
            ])
            ->assertSessionHasErrors(['small_desc', 'desc']);

        $this->assertSame(
            'One line about the course is required.',
            session('errors')->first('small_desc')
        );
        $this->assertSame(
            'What the course covers is required.',
            session('errors')->first('desc')
        );
    }

    public function test_the_other_rules_name_the_field_the_same_way(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);

        $this->from(route('trainer.courses.create'))
            ->post(route('trainer.courses.store'), [
                'name' => 'Laravel For Beginners',
                'small_desc' => str_repeat('a', 200),
                'desc' => 'Routing, controllers and views.',
                'category_id' => $category->id,
                'language' => 'en',
            ])
            ->assertSessionHasErrors('small_desc');

        $this->assertStringContainsString(
            'one line about the course',
            session('errors')->first('small_desc')
        );
    }
}
