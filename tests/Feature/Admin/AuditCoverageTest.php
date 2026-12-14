<?php

namespace Tests\Feature\Admin;

use App\Providers\AuditServiceProvider;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The question the audit log has to answer about the future: will the next
 * screen be recorded?
 *
 * It is answered by the two lists in AuditServiceProvider, and these tests keep
 * them honest. A model added to app/Models without being classified fails the
 * first test, so the decision is made when the model is written rather than
 * discovered later by an admin looking for a change that was never recorded.
 */
class AuditCoverageTest extends TestCase
{
    public function test_every_model_is_either_recorded_or_named_as_not_recorded(): void
    {
        $undecided = [];

        foreach (File::files(app_path('Models')) as $file) {
            $class = 'App\\Models\\'.$file->getBasename('.php');

            if (! class_exists($class)) {
                continue;
            }

            if (in_array($class, AuditServiceProvider::audited(), true)) {
                continue;
            }

            if (array_key_exists($class, AuditServiceProvider::notAudited())) {
                continue;
            }

            $undecided[] = $class;
        }

        $this->assertSame([], $undecided, 'These models are in neither list in AuditServiceProvider: '
            .implode(', ', $undecided)
            .'. Record the model, or say in notAudited() why its changes are not the dashboard\'s.');
    }

    public function test_a_model_is_not_in_both_lists(): void
    {
        $both = array_intersect(
            AuditServiceProvider::audited(),
            array_keys(AuditServiceProvider::notAudited())
        );

        $this->assertSame([], array_values($both));
    }

    public function test_every_model_in_either_list_exists(): void
    {
        foreach (AuditServiceProvider::audited() as $model) {
            $this->assertTrue(class_exists($model), $model.' is recorded but does not exist.');
        }

        foreach (array_keys(AuditServiceProvider::notAudited()) as $model) {
            $this->assertTrue(class_exists($model), $model.' is listed as not recorded but does not exist.');
        }
    }

    public function test_every_recorded_model_has_its_observer_registered(): void
    {
        foreach (AuditServiceProvider::audited() as $model) {
            foreach (['created', 'updated', 'deleted'] as $event) {
                $this->assertTrue(
                    $model::getEventDispatcher()->hasListeners('eloquent.'.$event.': '.$model),
                    $model.' is listed as recorded but nothing listens for its '.$event.' event.'
                );
            }
        }
    }
}
