<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\Trainer;
use App\Support\Branding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The academy's own mark, wherever the application draws one.
 *
 * The favicon column ships holding the theme's icon, so a site that never
 * uploaded anything still had a tab icon that belonged to somebody else, and
 * the dashboard and the trainer workspace drew a lettered badge even after the
 * academy uploaded its logo.
 */
class BrandingIconTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_tab_icon_falls_back_from_favicon_to_logo_to_the_shipped_file(): void
    {
        $settings = Setting::first();

        // nothing uploaded: the file the project ships
        $settings->update(['favicon' => '', 'logo' => '']);
        $this->assertSame(asset(Branding::SHIPPED_ICON), $this->iconOnTheHomepage());

        // a logo but no favicon: the logo is the icon
        $logo = $this->store('academy-logo.png');
        $settings->update(['logo' => $logo]);
        $this->assertSame(asset('uploads/settings/'.$logo), $this->iconOnTheHomepage());

        // an uploaded favicon wins over the logo
        $favicon = $this->store('favicon-upload.png');
        $settings->update(['favicon' => $favicon]);
        $this->assertSame(asset('uploads/settings/'.$favicon), $this->iconOnTheHomepage());
    }

    public function test_the_theme_icon_is_never_offered_as_the_academys_logo(): void
    {
        // the column ships holding the theme's own file
        Setting::first()->update(['logo' => Setting::SHIPPED_LOGO]);

        $this->assertNull(Branding::logoUrl());
        $this->assertFalse(Branding::hasLogo());
    }

    public function test_every_layout_links_the_same_icon(): void
    {
        $logo = $this->store('academy-logo.png');
        Setting::first()->update(['logo' => $logo, 'favicon' => '']);

        $icon = asset('uploads/settings/'.$logo);

        // the three layouts that draw a header: the site, the dashboard and the
        // trainer workspace
        $this->get(route('front.homepage'))->assertOk()->assertSee('<link rel="icon" href="'.$icon.'"', false);

        $this->signInAsAdmin();
        $this->get(route('admin.home'))->assertOk()->assertSee('<link rel="icon" href="'.$icon.'"', false);
        auth('admin')->logout();

        $this->signInAsTrainer();
        $this->get(route('trainer.dashboard'))->assertOk()->assertSee('<link rel="icon" href="'.$icon.'"', false);
    }

    public function test_the_dashboard_and_the_workspace_draw_the_uploaded_logo_instead_of_the_badge(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.home'))->assertOk()
            ->assertSee('class="brand-mark"', false);

        $logo = $this->store('academy-logo.png');
        Setting::first()->update(['logo' => $logo]);

        $this->get(route('admin.home'))->assertOk()
            ->assertSee('class="brand-logo"', false)
            ->assertSee('src="'.asset('uploads/settings/'.$logo).'"', false)
            ->assertSee('alt="'.Setting::first()->name.'"', false)
            ->assertDontSee('class="brand-mark"', false);

        auth('admin')->logout();

        $this->signInAsTrainer();

        $this->get(route('trainer.dashboard'))->assertOk()
            ->assertSee('class="brand-logo"', false)
            ->assertSee('src="'.asset('uploads/settings/'.$logo).'"', false)
            ->assertDontSee('class="brand-mark"', false);
    }

    /**
     * A trainer signed in the way the workspace signs one in: the guard alone is
     * not enough, the login route sets the session the middleware reads.
     */
    private function signInAsTrainer(): void
    {
        \Illuminate\Support\Facades\Auth::forgetGuards();

        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = \Illuminate\Support\Facades\Hash::make('midnight-academy-472');
        $trainer->save();

        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => 'midnight-academy-472'])
            ->assertRedirect('/trainer');
    }

    /**
     * The icon the homepage's header links, read from the page itself: the
     * settings row is read once per request, so each step asks a fresh page.
     */
    private function iconOnTheHomepage(): string
    {
        $html = $this->get(route('front.homepage'))->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<link rel="icon" href="([^"]+)"/', $html, $matches), 'The page links no icon.');

        return $matches[1];
    }

    private function store(string $name): string
    {
        File::ensureDirectoryExists(public_path('uploads/settings'));
        File::put(public_path('uploads/settings/'.$name), 'x');

        return $name;
    }
}
