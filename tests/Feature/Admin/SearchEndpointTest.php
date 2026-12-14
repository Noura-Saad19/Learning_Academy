<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Course;
use App\Models\RejectionReason;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The endpoints behind the searchable selects.
 *
 * Each one answers a name and an id, is reached only by somebody who may read
 * that page, and is narrowed by the same scope the page uses: an archived course
 * is not offered for assignment, whatever is typed.
 */
class SearchEndpointTest extends TestCase
{
    use RefreshDatabase;

    private function labels(string $route, array $query = []): array
    {
        $url = route($route, $query);

        $response = $this->getJson($url)->assertOk();

        return array_column($response->json('results'), 'label');
    }

    public function test_a_guest_cannot_use_any_search_endpoint(): void
    {
        foreach (['courses', 'categories', 'trainers', 'specialities', 'admins', 'reasons'] as $endpoint) {
            $this->get(route('admin.search.'.$endpoint))->assertRedirect();
        }
    }

    public function test_courses_answers_names_and_leaves_out_archived_courses(): void
    {
        $this->signInAsAdmin();

        Course::factory()->create(['name' => 'Laravel From Scratch']);
        Course::factory()->create(['name' => 'Laravel Advanced']);
        $archived = Course::factory()->create(['name' => 'Laravel Retired']);
        $archived->forceFill(['archived_at' => now()])->save();

        $this->assertSame(
            ['Laravel Advanced', 'Laravel From Scratch'],
            $this->labels('admin.search.courses')
        );

        $this->assertSame(['Laravel Advanced'], $this->labels('admin.search.courses', ['q' => 'advanced']));
    }

    public function test_every_endpoint_answers_the_shape_the_component_reads(): void
    {
        $this->signInAsAdmin();

        Category::factory()->create(['name' => 'Design']);
        Trainer::factory()->create(['name' => 'Hala Mansour']);
        Admin::factory()->create(['username' => 'nadia']);
        Student::factory()->create(['speciality' => 'Backend']);
        RejectionReason::create([
            'text_en' => 'No places left this term',
            'text_ar' => 'لا مقاعد متاحة هذا الفصل',
            'position' => 1,
        ]);

        $expected = [
            'categories' => 'Design',
            'trainers' => 'Hala Mansour',
            'admins' => 'nadia',
            'specialities' => 'Backend',
            'reasons' => 'No places left this term',
        ];

        foreach ($expected as $endpoint => $label) {
            $results = $this->getJson(route('admin.search.'.$endpoint))->assertOk()->json('results');

            $this->assertContains($label, array_column($results, 'label'), $endpoint.' did not answer its own row.');

            foreach ($results as $row) {
                $this->assertSame(['value', 'label'], array_keys($row), $endpoint.' answered more than a value and a label.');
            }
        }
    }

    public function test_specialities_answers_what_the_records_say(): void
    {
        $this->signInAsAdmin();

        Student::factory()->create(['speciality' => 'Backend']);
        Student::factory()->create(['speciality' => 'Backend']);
        Student::factory()->create(['speciality' => 'Frontend']);
        Trainer::factory()->create(['speciality' => 'Data']);

        $this->assertSame(['Backend', 'Frontend'], $this->labels('admin.search.specialities'));
        $this->assertSame(['Data'], $this->labels('admin.search.specialities', ['from' => 'trainers']));
        $this->assertSame(['Backend'], $this->labels('admin.search.specialities', ['q' => 'back']));
    }
}
