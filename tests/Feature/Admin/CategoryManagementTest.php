<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_category_list_shows_every_category(): void
    {
        $this->signInAsAdmin();
        Category::factory()->create(['name' => 'programming']);
        Category::factory()->create(['name' => 'english']);

        $response = $this->get(route('admin.cats.index'));

        $response->assertOk();
        $response->assertSee('programming');
        $response->assertSee('english');
    }

    public function test_an_admin_creates_a_category(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.cats.store'), ['name' => 'design']);

        $response->assertRedirect(route('admin.cats.index'));
        $this->assertDatabaseHas('categories', ['name' => 'design']);
    }

    public function test_a_category_needs_a_name(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.cats.store'), ['name' => '']);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_a_category_name_cannot_be_longer_than_twenty_characters(): void
    {
        $this->signInAsAdmin();

        $response = $this->post(route('admin.cats.store'), ['name' => str_repeat('a', 21)]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_the_edit_form_is_filled_with_the_category(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => 'medical']);

        $response = $this->get(route('admin.cats.edit', $category->id));

        $response->assertOk();
        $response->assertSee('medical');
    }

    public function test_the_list_carries_the_two_forms_in_modals(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => 'medical']);

        $response = $this->get(route('admin.cats.index'));

        $response->assertOk();
        // One box for adding and one for renaming, on the list itself, instead
        // of a screen each.
        $response->assertSee('id="category-create"', false);
        $response->assertSee('id="category-edit"', false);
        $response->assertSee(route('admin.cats.store'), false);
        $response->assertSee(route('admin.cats.update'), false);
        // The row's Edit button carries the category it is for.
        $response->assertSee('data-category-id="'.$category->id.'"', false);
        $response->assertSee('data-category-name="medical"', false);
        $response->assertDontSee(route('admin.cats.create'), false);
    }

    public function test_the_add_address_opens_the_list_with_the_add_form_up(): void
    {
        $this->signInAsAdmin();

        $response = $this->get(route('admin.cats.create'));

        $response->assertOk();
        $response->assertSee('id="category-create"', false);
        $response->assertSee('data-open-now', false);
    }

    public function test_a_refused_name_comes_back_into_the_form_with_what_was_typed(): void
    {
        $this->signInAsAdmin();

        $response = $this->from(route('admin.cats.index'))->post(route('admin.cats.store'), [
            'form' => 'create',
            'name' => str_repeat('a', 21),
        ]);

        $response->assertRedirect(route('admin.cats.index'));

        $page = $this->get(route('admin.cats.index'));
        $page->assertOk();
        $page->assertSee('data-open-now', false);
        $page->assertSee(str_repeat('a', 21), false);
        $page->assertSee(__('validation.max.string', ['attribute' => 'name', 'max' => 20]), false);
    }

    public function test_an_admin_renames_a_category(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => 'programing']);

        $response = $this->post(route('admin.cats.update'), [
            'id' => $category->id,
            'name' => 'programming',
        ]);

        $response->assertRedirect(route('admin.cats.index'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'programming']);
    }

    public function test_a_rename_still_needs_a_name(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => 'programming']);

        $response = $this->post(route('admin.cats.update'), ['id' => $category->id, 'name' => '']);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'programming']);
    }

    public function test_renaming_a_category_that_does_not_exist_is_not_found(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.cats.update'), ['id' => 999, 'name' => 'ghost'])->assertNotFound();
    }

    public function test_an_admin_deletes_a_category(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create();

        $response = $this->from(route('admin.cats.index'))->post(route('admin.cats.delete', $category->id));

        $response->assertRedirect(route('admin.cats.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_a_category_that_still_has_courses_is_not_deleted(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => 'English']);
        Course::factory()->create(['category_id' => $category->id]);

        $response = $this->followingRedirects()
            ->from(route('admin.cats.index'))
            ->post(route('admin.cats.delete', $category->id));

        $response->assertOk();
        $response->assertSee('English still has 1 course. Move it to another category first, then delete the category.');
        $response->assertDontSee('SQLSTATE');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_the_refusal_counts_every_course_in_the_category(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create(['name' => 'English']);
        Course::factory()->count(6)->create(['category_id' => $category->id]);

        $response = $this->followingRedirects()
            ->from(route('admin.cats.index'))
            ->post(route('admin.cats.delete', $category->id));

        $response->assertOk();
        $response->assertSee('English still has 6 courses. Move them to another category first, then delete the category.');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
