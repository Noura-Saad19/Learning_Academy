<?php

namespace App\Observers;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Lesson;
use App\Models\RejectionReason;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\WaitingListEntry;
use App\Services\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Turns a model being saved or deleted into a line of the audit log.
 *
 * This is the half of the record that nobody has to remember. A dashboard
 * screen that creates, edits or deletes one of the models listed in
 * App\Providers\AuditServiceProvider is recorded by existing, and the test
 * beside this code fails when a model is added to the project without being
 * classified as either recorded or deliberately not recorded. That is why the
 * record is not written in the controllers: a controller is exactly the thing
 * that gets written next year without this call in it.
 *
 * The other half - the changes that are not a model being saved - is recorded
 * where the change is made. Removing an enrolment deletes a pivot row, and a
 * pivot row is not a model, so that line is written by the service that does
 * it.
 */
class AuditObserver
{
    /**
     * What each recorded model is called in the log's subject filter.
     *
     * A model that is not listed still gets recorded: it falls back to its own
     * class name, which is a poor filter label but an honest record.
     */
    private const SUBJECT_TYPES = [
        Student::class => 'student',
        Trainer::class => 'trainer',
        Course::class => 'course',
        Category::class => 'category',
        Coupon::class => 'coupon',
        Lesson::class => 'lesson',
        Review::class => 'review',
        RejectionReason::class => 'rejection_reason',
        Setting::class => 'settings',
        Admin::class => 'admin',
        // A removal is about the student who was taken off the course, which is
        // the record an admin looks for afterwards.
        EnrollmentRemoval::class => 'student',
        // Offering a place or taking someone off a queue is about the student
        // waiting for it, which is the record an admin looks for afterwards.
        WaitingListEntry::class => 'student',
    ];

    /**
     * @var \App\Services\AuditLog
     */
    private $log;

    public function __construct(AuditLog $log)
    {
        $this->log = $log;
    }

    public function created(Model $model): void
    {
        $this->write($model, 'created');
    }

    public function updated(Model $model): void
    {
        $this->write($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $this->write($model, 'deleted');
    }

    /**
     * One line for one change, or nothing at all.
     */
    private function write(Model $model, string $event): void
    {
        // Nobody from the dashboard is behind this write, so there is nothing
        // to record here: the student's own pages, the trainer's workspace and
        // the gateway's callback all save models too.
        if ($this->log->actor() === null) {
            return;
        }

        $changes = $this->changes($model, $event);

        // A save that moved no field that is worth writing down (an ordering
        // change on the rejection reasons) is not an event.
        if ($event === 'updated' && $changes === []) {
            return;
        }

        $action = $this->action($model, $event, $changes);

        $this->log->record(
            $action,
            $this->subjectType($model),
            $this->subjectId($model),
            $this->subjectLabel($model),
            $this->keep($action, $changes)
        );
    }

    /**
     * The field-by-field change, with the two records that are not simply "the
     * row as it was" handled on their own.
     *
     * @return array<string, array{old: mixed, new: mixed}>
     */
    private function changes(Model $model, string $event): array
    {
        if ($model instanceof EnrollmentRemoval && $event === 'created') {
            // What is worth keeping about a removal is the course that was
            // given up and the state the enrolment was in when it went. The
            // student's name and address are on the removal itself and in the
            // entry's subject, and repeating them here would print the same
            // thing twice.
            return [
                'course' => ['old' => null, 'new' => $model->course_name],
                'status' => ['old' => $model->status_at_removal, 'new' => null],
            ];
        }

        $changes = $this->log->changesFor($model, $event);

        if ($model instanceof RejectionReason && array_keys($changes) === ['position']) {
            // Reordering the list of reasons moves a number and nothing else.
            // It is not a change to what a reason says, and a line for it on
            // every reason would bury the lines that matter.
            return [];
        }

        return $changes;
    }

    /**
     * The action's own name, where the event alone would be too vague.
     *
     * Archiving a course and publishing a review are both "an update" to the
     * database and are two different things to read in a log, so the change
     * decides what the line is called.
     *
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     */
    private function action(Model $model, string $event, array $changes): string
    {
        // A removal row is written only when an enrolment ends, so the row's
        // own existence is the action.
        if ($model instanceof EnrollmentRemoval && $event === 'created') {
            return 'enrollment_removed';
        }

        if ($event !== 'updated') {
            return $event;
        }

        if ($model instanceof Review && isset($changes['status'])) {
            return $changes['status']['new'] === Review::PUBLISHED ? 'review_published' : 'review_rejected';
        }

        if ($model instanceof Admin && isset($changes['password'])) {
            return 'password_changed';
        }

        if (array_key_exists('archived_at', $changes)) {
            return $changes['archived_at']['new'] === null ? 'unarchived' : 'archived';
        }

        return 'updated';
    }

    /**
     * What the entry keeps once the action has said what happened.
     *
     * An archive is the archived_at column and nothing else, a published review
     * is its status and nothing else: the rest of the row did not move, and the
     * entry reads better without it.
     *
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     * @return array<string, array{old: mixed, new: mixed}>
     */
    private function keep(string $action, array $changes): array
    {
        $only = [
            'archived' => 'archived_at',
            'unarchived' => 'archived_at',
            'review_published' => 'status',
            'review_rejected' => 'status',
            'password_changed' => 'password',
        ];

        if (isset($only[$action], $changes[$only[$action]])) {
            return [$only[$action] => $changes[$only[$action]]];
        }

        return $changes;
    }

    private function subjectType(Model $model): string
    {
        return self::SUBJECT_TYPES[get_class($model)] ?? Str::snake(class_basename($model));
    }

    private function subjectId(Model $model): ?int
    {
        if ($model instanceof EnrollmentRemoval) {
            return $model->student_id === null ? null : (int) $model->student_id;
        }

        return $model->getKey() === null ? null : (int) $model->getKey();
    }

    /**
     * What the record was called, copied in so the page prints it without
     * loading the record, and keeps printing it after the record is deleted.
     *
     * The settings row and a review have no name of their own; the page names
     * those by their type instead.
     */
    private function subjectLabel(Model $model): ?string
    {
        if ($model instanceof EnrollmentRemoval) {
            return $model->student_name;
        }

        if ($model instanceof Student || $model instanceof Trainer || $model instanceof Course || $model instanceof Category) {
            return $model->name;
        }

        if ($model instanceof Admin) {
            return $model->username;
        }

        if ($model instanceof RejectionReason) {
            return $model->textFor(app()->getLocale());
        }

        if ($model instanceof WaitingListEntry) {
            return optional($model->student)->name;
        }

        if ($model instanceof Review) {
            return optional($model->student)->name;
        }

        return null;
    }
}
