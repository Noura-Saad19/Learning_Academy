<?php

namespace Tests\Feature\Trainer;

use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The trainer's own search box.
 *
 * The workspace filter asks this endpoint, and the answer is the signed-in
 * trainer's courses and nothing else: ownership comes from the session, never
 * from the address bar.
 */
class TrainerSearchTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'workspace-pass-472';

    /**
     * A trainer who has signed in the way the workspace expects, so the
     * session carries the fingerprint the middleware checks.
     */
    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();

        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])
            ->assertRedirect('/trainer');
    }

    private function trainer(string $name): Trainer
    {
        $trainer = Trainer::factory()->create(['name' => $name]);
        $trainer->email = strtolower(str_replace(' ', '.', $name)).'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }

    public function test_a_trainer_searches_only_their_own_courses(): void
    {
        $trainer = $this->trainer('Hala Mansour');
        $other = $this->trainer('Samir Adel');

        Course::factory()->create(['name' => 'Laravel From Scratch', 'trainer_id' => $trainer->id]);
        Course::factory()->create(['name' => 'Laravel Advanced', 'trainer_id' => $trainer->id]);
        Course::factory()->create(['name' => 'Laravel For Another Trainer', 'trainer_id' => $other->id]);

        $this->signIn($trainer);

        $labels = array_column($this->getJson(route('trainer.search.courses'))->assertOk()->json('results'), 'label');

        $this->assertSame(['Laravel Advanced', 'Laravel From Scratch'], $labels);

        $narrowed = array_column(
            $this->getJson(route('trainer.search.courses', ['q' => 'advanced']))->assertOk()->json('results'),
            'label'
        );

        $this->assertSame(['Laravel Advanced'], $narrowed);
    }

    public function test_a_guest_gets_no_answer(): void
    {
        $this->get(route('trainer.search.courses'))->assertRedirect();
    }
}
