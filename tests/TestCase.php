<?php

namespace Tests;

use App\Models\Admin;
use Database\Seeders\SettingSeeder;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Files that already existed in the upload directory before the test ran,
     * so anything the test adds can be removed again.
     *
     * @var array<int, string>
     */
    protected $uploadsBeforeTest = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploadsBeforeTest = $this->uploadedFiles();
    }

    protected function tearDown(): void
    {
        foreach (array_diff($this->uploadedFiles(), $this->uploadsBeforeTest) as $file) {
            File::delete($file);
        }

        parent::tearDown();
    }

    /**
     * Sign in to the dashboard with an admin account.
     */
    protected function signInAsAdmin(?Admin $admin = null): Admin
    {
        $admin = $admin ?? Admin::factory()->create();

        $this->actingAs($admin, 'admin');

        return $admin;
    }

    /**
     * The front pages read the site settings and the homepage banner straight
     * from the database, so every front-end test needs those rows.
     */
    protected function seedSiteWideContent(): void
    {
        $this->seed(SettingSeeder::class);
        $this->seed(SiteContentSeeder::class);
    }

    /**
     * Every file currently under the upload directory.
     *
     * @return array<int, string>
     */
    protected function uploadedFiles(): array
    {
        $directory = base_path('uploads');

        if (! File::isDirectory($directory)) {
            return [];
        }

        return array_values(File::allFiles($directory, true));
    }
}
