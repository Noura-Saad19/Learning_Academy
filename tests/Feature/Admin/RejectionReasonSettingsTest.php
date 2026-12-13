<?php

namespace Tests\Feature\Admin;

use App\Models\RejectionReason;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RejectionReasonSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_start_with_bilingual_reasons_and_require_both_languages(): void
    {
        $this->signInAsAdmin();
        $url = route('admin.reasons.index');
        $this->get($url)->assertOk()
            ->assertSee('The course is full')->assertSee('الكورس مكتمل');
        $this->from($url)->post($url, ['text_en' => str_repeat('a', 256)])
            ->assertRedirect($url)->assertSessionHasErrors(['text_en', 'text_ar']);
        $this->assertSame(3, RejectionReason::count());
    }

    public function test_an_admin_can_add_edit_move_and_remove_reasons(): void
    {
        $this->signInAsAdmin();
        $url = route('admin.reasons.index');
        $this->post($url, ['text_en' => 'Enrollment is closed', 'text_ar' => 'أُغلق التسجيل'])->assertRedirect($url);
        $reason = RejectionReason::where('text_en', 'Enrollment is closed')->firstOrFail();
        $this->get(route('admin.reasons.edit', $reason->id))->assertOk()->assertSee('Enrollment is closed');
        $this->post(route('admin.reasons.update', $reason->id), ['text_en' => 'Intake is closed', 'text_ar' => 'أُغلق التسجيل لهذه الدفعة'])
            ->assertRedirect($url);
        $this->assertSame('Intake is closed', $reason->fresh()->text_en);

        $move = route('admin.reasons.move', $reason->id);
        $this->post($move, ['direction' => 'sideways'])->assertSessionHasErrors('direction');
        $this->post($move, ['direction' => 'up'])->assertRedirect($url);
        $this->post($move, ['direction' => 'up'])->assertRedirect($url);
        $this->assertSame([1, $reason->id, 2, 3], RejectionReason::ordered()->pluck('id')->all());
        $this->post($move, ['direction' => 'down'])->assertRedirect($url);
        $this->assertSame([1, 2, $reason->id, 3], RejectionReason::ordered()->pluck('id')->all());
        $this->assertSame([1, 2, $reason->id, 3], array_keys(RejectionReason::options()));

        $delete = route('admin.reasons.delete', $reason->id);
        $this->get($delete)->assertStatus(405);
        $this->post($delete)->assertRedirect($url);
        $this->assertSoftDeleted('rejection_reasons', ['id' => $reason->id]);
        $this->assertSame([1, 2, 3], array_keys(RejectionReason::options()));
    }

    public function test_a_student_cannot_view_or_mutate_the_list(): void
    {
        $this->actingAs(Student::factory()->create(), 'student');
        $this->get(route('admin.reasons.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.reasons.delete', 1))->assertRedirect(route('admin.login'));
        $this->assertNotNull(RejectionReason::find(1));
    }
}
