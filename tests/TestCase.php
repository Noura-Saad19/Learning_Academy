<?php

namespace Tests;

use App\Models\Admin;
use Database\Seeders\SettingSeeder;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Put the whole site in one language.
     *
     * Each area remembers its own language, so a test that simply needs the
     * pages in Arabic sets all four keys at once. The isolation between areas
     * has its own tests; this is not one of them.
     */
    protected function withLocale(string $locale)
    {
        $session = [];

        foreach (\App\Http\Middleware\SetLocale::AREAS as $area) {
            $session[\App\Http\Middleware\SetLocale::sessionKey($area)] = $locale;
        }

        return $this->withSession($session);
    }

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
     * Answer the breach-password service without leaving the machine. Pass a
     * body to make it answer with that reply instead of an empty one.
     */
    protected function fakeBreachService(string $body = ''): void
    {
        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response($body, 200),
        ]);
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
        $files = [];

        // Uploads land under public/, but a stale copy can still sit beside the
        // project root from the days when the path was relative.
        foreach ([public_path('uploads'), base_path('uploads')] as $directory) {
            if (File::isDirectory($directory)) {
                $files = array_merge($files, array_values(File::allFiles($directory, true)));
            }
        }

        return $files;
    }
}
