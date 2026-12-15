<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The order the students, trainers and courses lists are read in.
 *
 * Each keeps the order it always had until the address names a column, and
 * then that column decides - ascending on a first click, descending on the
 * second. The photo columns and the actions hold no order, so they are not
 * offered.
 */
class PeopleAndCourseSortingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_students_list_keeps_its_own_order_until_a_column_is_named(): void
    {
        $this->signInAsAdmin();

        Student::factory()->create(['name' => 'Abeer Hassan']);
        Student::factory()->create(['name' => 'Zeinab Kamal']);

        // Newest first is the list's own order.
        $own = $this->get(route('admin.students.index'))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($own, 'Abeer Hassan'), mb_strpos($own, 'Zeinab Kamal'));

        $ascending = $this->get(route('admin.students.index', ['sort' => 'name']))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($ascending, 'Zeinab Kamal'), mb_strpos($ascending, 'Abeer Hassan'));
        $this->assertStringContainsString('aria-sort="ascending"', $ascending);

        $descending = $this->get(route('admin.students.index', ['sort' => 'name', 'dir' => 'desc']))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($descending, 'Abeer Hassan'), mb_strpos($descending, 'Zeinab Kamal'));
    }

    public function test_the_trainers_list_sorts_by_name(): void
    {
        $this->signInAsAdmin();

        Trainer::factory()->create(['name' => 'Abeer Hassan']);
        Trainer::factory()->create(['name' => 'Zeinab Kamal']);

        $ascending = $this->get(route('admin.trainers.index', ['sort' => 'name']))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($ascending, 'Zeinab Kamal'), mb_strpos($ascending, 'Abeer Hassan'));
        $this->assertStringContainsString('name="sort" value="name"', $ascending);
    }

    public function test_the_courses_list_sorts_by_price_and_seats(): void
    {
        $this->signInAsAdmin();

        Course::factory()->create(['name' => 'Cheap Course', 'price' => 100]);
        Course::factory()->create(['name' => 'Dear Course', 'price' => 900]);

        $byPrice = $this->get(route('admin.courses.index', ['sort' => 'price']))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($byPrice, 'Dear Course'), mb_strpos($byPrice, 'Cheap Course'));

        $byPriceDesc = $this->get(route('admin.courses.index', ['sort' => 'price', 'dir' => 'desc']))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($byPriceDesc, 'Cheap Course'), mb_strpos($byPriceDesc, 'Dear Course'));

        // Seats are the stored capacity, and the column is offered for it.
        $this->get(route('admin.courses.index', ['sort' => 'seats']))->assertOk()->assertSee('aria-sort="ascending"', false);
    }

    public function test_a_column_the_list_does_not_offer_is_ignored(): void
    {
        $this->signInAsAdmin();

        Student::factory()->create();

        $page = $this->get(route('admin.students.index', ['sort' => 'img']))->assertOk();

        $page->assertDontSee('aria-sort="ascending"', false);
        $page->assertDontSee('aria-sort="descending"', false);
    }
}
