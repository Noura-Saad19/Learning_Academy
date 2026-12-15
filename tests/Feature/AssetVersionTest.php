<?php

namespace Tests\Feature;

use App\Support\Asset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A stylesheet's address changes when the stylesheet does.
 *
 * The point of the version is the case that bit: a sheet is fixed, deployed,
 * and a browser that already has the old one keeps it. These tests hold the two
 * halves of that - the address carries the file's own modification time, and a
 * path with nothing behind it still gives an address rather than an error.
 */
class AssetVersionTest extends TestCase
{
    use RefreshDatabase;

    private const FILE = 'css/__asset-version-test.css';

    protected function setUp(): void
    {
        parent::setUp();

        Asset::forget();
    }

    protected function tearDown(): void
    {
        @unlink(public_path(self::FILE));
        Asset::forget();

        parent::tearDown();
    }

    public function test_the_address_carries_the_files_own_modification_time(): void
    {
        file_put_contents(public_path(self::FILE), 'body{}');
        touch(public_path(self::FILE), 1700000000);

        Asset::forget();

        $this->assertSame(
            asset(self::FILE).'?v=1700000000',
            Asset::url(self::FILE)
        );
    }

    public function test_the_address_changes_when_the_file_changes_and_not_before(): void
    {
        file_put_contents(public_path(self::FILE), 'body{}');
        touch(public_path(self::FILE), 1700000000);
        Asset::forget();
        $before = Asset::url(self::FILE);

        // Asking twice is the same answer: a page that names a sheet in two
        // places does not produce two addresses.
        $this->assertSame($before, Asset::url(self::FILE));

        touch(public_path(self::FILE), 1700000100);
        Asset::forget();

        $this->assertNotSame($before, Asset::url(self::FILE));
        $this->assertStringEndsWith('?v=1700000100', Asset::url(self::FILE));
    }

    public function test_a_path_with_no_file_behind_it_is_still_an_address(): void
    {
        // A deployment that has not copied the sheet yet gets a 404 from the web
        // server either way; the page must not fail on the way there.
        $url = Asset::url('css/__not-a-real-sheet.css');

        $this->assertSame(asset('css/__not-a-real-sheet.css'), $url);
        $this->assertStringNotContainsString('?v=', $url);
    }

    public function test_a_rendered_page_asks_for_its_stylesheets_with_a_version(): void
    {
        $this->seed(\Database\Seeders\SettingSeeder::class);

        // A page that carries a stylesheet and needs nothing but the settings.
        $html = $this->get('/student/login')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/\.css\?v=\d+/', $html);
    }
}
