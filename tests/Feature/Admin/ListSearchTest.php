<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_searches_work_as_ordinary_get_requests(): void
    {
        $this->signInAsAdmin();

        foreach ([
            ['cats', Category::class, 'cats'],
            ['trainers', Trainer::class, 'trainers'],
            ['courses', Course::class, 'courses'],
            ['students', Student::class, 'students'],
        ] as [$section, $model, $collection]) {
            $first = $model::factory()->create(['name' => 'Needle One']);
            $model::factory()->create(['name' => 'Unrelated']);
            $last = $model::factory()->create(['name' => 'Needle Two']);

            $response = $this->get(route('admin.'.$section.'.index', ['q' => 'Needle']));
            $response->assertOk()->assertSee('data-list-form', false)->assertSee('js/list-search.js', false);
            $response->assertViewHas($collection, fn ($rows) => $rows->modelKeys() === [$last->id, $first->id]);
        }
    }

    public function test_student_search_stays_inside_the_pending_scope_and_keeps_its_total(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create();
        $pending = Student::factory()->create(['email' => 'match-first@example.test']);
        $otherPending = Student::factory()->create(['email' => 'different@example.test']);
        $approved = Student::factory()->create(['email' => 'match-second@example.test']);
        $pending->courses()->attach($course->id, ['status' => 'pending']);
        $otherPending->courses()->attach($course->id, ['status' => 'pending']);
        $approved->courses()->attach($course->id, ['status' => 'approve']);

        $this->get(route('admin.students.index', ['pending' => 1, 'q' => 'match']))
            ->assertOk()
            ->assertViewHas('scopeCount', 2)
            ->assertViewHas('students', fn ($rows) => $rows->modelKeys() === [$pending->id]);
    }

    public function test_management_search_treats_percent_as_literal_text(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => '100% hands-on']);
        Category::factory()->create(['name' => 'Theory']);

        $this->get(route('admin.cats.index', ['q' => '%']))
            ->assertOk()
            ->assertViewHas('cats', fn ($rows) => $rows->modelKeys() === [$category->id]);
    }

    public function test_the_list_script_searches_on_submit_and_not_while_typing(): void
    {
        $script = file_get_contents(public_path('js/list-search.js'));

        $this->assertStringContainsString("form.addEventListener('submit'", $script);
        $this->assertStringContainsString("form.addEventListener('change'", $script);
        $this->assertStringNotContainsString("addEventListener('input'", $script);
        $this->assertStringNotContainsString('setTimeout', $script);
    }

    public function test_the_search_button_shows_the_word_in_the_page_language(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('<button class="btn btn-primary filter-control" type="submit">Search</button>', false);

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('filter-control" type="submit">بحث</button>', false);
    }
}
