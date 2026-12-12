<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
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
}
