<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The privacy policy and the terms: public pages whose words come from the
 * academy's settings, in both languages, with a draft line only the academy sees.
 */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_pages_are_public_and_read_the_text_from_the_settings(): void
    {
        $this->settings();

        $this->get(route('front.legal.privacy'))
            ->assertOk()
            ->assertSee('Privacy policy')
            ->assertSee('Card payments are taken by Paymob')
            ->assertSee('Cookies and sessions');

        $this->get(route('front.legal.terms'))
            ->assertOk()
            ->assertSee('Terms of use')
            ->assertSee('Asking for a place is a request, not a purchase.')
            ->assertSee('Certificates');
    }

    public function test_the_arabic_page_prints_the_arabic_text(): void
    {
        $this->settings();

        $this->withSession(['locale' => 'ar'])->get(route('front.legal.privacy'))
            ->assertOk()
            ->assertSee('سياسة الخصوصية')
            ->assertSee('الدفع بالبطاقة تتولاه شركة')
            ->assertDontSee('Card payments are taken by Paymob');

        $this->withSession(['locale' => 'ar'])->get(route('front.legal.terms'))
            ->assertOk()
            ->assertSee('شروط الاستخدام')
            ->assertSee('طلب المقعد طلبٌ لا شراء.');
    }

    public function test_what_the_academy_writes_is_what_the_page_shows(): void
    {
        $settings = $this->settings();
        $settings->forceFill([
            'privacy_policy' => 'A sentence the academy wrote itself.',
            'privacy_policy_ar' => 'جملة كتبتها الأكاديمية بنفسها.',
        ])->save();

        $this->get(route('front.legal.privacy'))->assertOk()->assertSee('A sentence the academy wrote itself.');
        $this->withSession(['locale' => 'ar'])->get(route('front.legal.privacy'))->assertOk()->assertSee('جملة كتبتها الأكاديمية بنفسها.');
    }

    public function test_a_page_with_nothing_written_says_so_instead_of_showing_a_blank_sheet(): void
    {
        $this->settings()->forceFill(['terms' => null, 'terms_ar' => null])->save();

        $this->get(route('front.legal.terms'))->assertOk()->assertSee('This page has not been written yet.');
    }

    public function test_the_draft_line_is_for_the_academy_and_not_for_a_visitor(): void
    {
        $this->settings();

        $this->get(route('front.legal.privacy'))
            ->assertOk()
            ->assertDontSee('Draft for the academy to review.');

        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get(route('front.legal.privacy'))
            ->assertOk()
            ->assertSee('Draft for the academy to review.');
    }

    public function test_the_footer_links_to_both_pages(): void
    {
        $this->settings();

        $this->get(route('front.homepage'))
            ->assertOk()
            ->assertSee(route('front.legal.privacy'), false)
            ->assertSee(route('front.legal.terms'), false);
    }

    public function test_the_academy_writes_the_pages_from_the_settings_screen(): void
    {
        $this->settings();
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get(route('admin.settings.academy.edit'))
            ->assertOk()
            ->assertSee('Privacy policy and terms');

        $this->post(route('admin.settings.academy.update'), $this->form([
            'privacy_policy' => 'Edited by the academy.',
            'privacy_policy_ar' => 'عدّلتها الأكاديمية.',
            'terms' => 'The terms, edited.',
            'terms_ar' => 'الشروط، بعد التعديل.',
        ]))->assertSessionHasNoErrors();

        $this->get(route('front.legal.privacy'))->assertOk()->assertSee('Edited by the academy.');
        $this->withSession(['locale' => 'ar'])->get(route('front.legal.privacy'))->assertOk()->assertSee('عدّلتها الأكاديمية.');
        // The session still carries the Arabic choice, so the terms page is read
        // in Arabic too; both languages are saved in one save.
        $this->get(route('front.legal.terms'))->assertOk()->assertSee('الشروط، بعد التعديل.');
        $this->withSession(['locale' => 'en'])->get(route('front.legal.terms'))->assertOk()->assertSee('The terms, edited.');
    }

    /**
     * The settings form as it posts: every required field the screen sends.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Learning Academy',
            'city' => 'Cairo',
            'address' => 'Somewhere',
            'phone' => '01000000000',
            'work_hours' => '9 to 5',
            'work_hours_ar' => 'من ٩ إلى ٥',
            'email' => 'academy@example.test',
            'currency' => 'EGP',
            'seat_hold_hours' => 24,
            'link_hours' => 48,
            'lesson_video_max_mb' => 200,
            'lesson_file_max_mb' => 20,
            'lesson_file_extensions' => 'pdf,zip,doc,xls,ppt,docx,xlsx,pptx,rtf,txt,csv',
        ], $overrides);
    }

    public function test_the_footer_credit_reads_as_one_sentence_in_each_language(): void
    {
        $this->settings();

        // English keeps the template's own line, heart and "by" included.
        $this->withSession(['locale' => 'en'])->get(route('front.legal.privacy'))
            ->assertOk()
            ->assertSee('This template is made with', false)
            ->assertSee('by', false)
            ->assertSee('Colorlib', false);

        // Arabic reads as one sentence with the name inside it, and no stray
        // English "by" left in the middle of it.
        $response = $this->withSession(['locale' => 'ar'])->get(route('front.legal.privacy'))->assertOk();
        $response->assertSee('قالب الموقع من', false)
            ->assertSee('Colorlib', false)
            ->assertDontSee('قالب الموقع من إعداد', false);

        $this->assertStringNotContainsString('إعداد', $response->getContent());
    }

    private function settings(): Setting
    {
        $this->seedSiteWideContent();

        $settings = Setting::firstOrFail();

        $settings->forceFill([
            'privacy_policy' => "What we collect\n\nWhen you create an account we keep your name and your email address.\n\nPayments\n\nCard payments are taken by Paymob. We do not store your card.\n\nCookies and sessions\n\nA session cookie keeps you signed in.",
            'privacy_policy_ar' => "ما نجمعه\n\nعند إنشاء حساب نحفظ اسمك وبريدك.\n\nالمدفوعات\n\nالدفع بالبطاقة تتولاه شركة Paymob ولا نحفظ بطاقتك.",
            'terms' => "The academy\n\nThese terms cover this website.\n\nAsking for a place is a request, not a purchase.\n\nCertificates\n\nA certificate is issued when every lesson is complete.",
            'terms_ar' => "الأكاديمية\n\nتسري هذه الشروط على هذا الموقع.\n\nطلب المقعد طلبٌ لا شراء.\n\nالشهادات\n\nتُصدر الشهادة عند إتمام كل الدروس.",
        ])->save();

        return $settings;
    }
}
