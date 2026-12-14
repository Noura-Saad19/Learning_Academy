<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AuditEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/**
 * The one place the dashboard's audit log is written.
 *
 * Two kinds of change reach it. The ones that save a model arrive by themselves:
 * App\Observers\AuditObserver is attached to every model the dashboard edits, so
 * a screen added next year is recorded without anybody remembering to call
 * anything. The ones that do not save a model - a decision written straight into
 * the enrolment table - call record() from the service that makes them, which is
 * the only path to that table.
 *
 * Nothing is recorded unless an admin is signed in. A student registering, a
 * trainer editing their own profile and the payment gateway's callback all write
 * rows with no admin behind them, and this log is about the dashboard.
 *
 * It cannot be switched off. There is no setting, no configuration flag and no
 * guard column: if an admin did it, it is written. That is the point of the
 * thing, so the decision not to make it optional is deliberate.
 */
class AuditLog
{
    /**
     * What the log keeps in place of a value it must not store.
     *
     * A password change is recorded as a change and never as the two values:
     * the hash of a password is a credential, and a log that keeps credentials
     * is a liability rather than a record.
     */
    public const HIDDEN = '••••••';

    /**
     * Bookkeeping columns: they move on every write and say nothing about what
     * an admin did.
     */
    private const IGNORED_COLUMNS = ['id', 'created_at', 'updated_at', 'remember_token'];

    /**
     * Columns whose value is never stored.
     *
     * A password change is recorded as a change and never as the two values:
     * the hash of a password is a credential, and a log that keeps credentials
     * is a liability rather than a record. The file columns are kept out for a
     * different reason: the stored name of a photo is a generated string that
     * tells a reader nothing, while "the photo changed" is the fact worth
     * having.
     */
    private const HIDDEN_COLUMNS = ['password', 'img', 'logo', 'favicon'];

    /**
     * The longest value kept for one field. A course description can be
     * thousands of characters; the log needs to say what changed, not to keep a
     * second copy of it.
     */
    private const MAX_VALUE_LENGTH = 500;

    /**
     * The admin whose action this is, or null when nobody is signed in to the
     * dashboard.
     */
    public function actor(): ?Admin
    {
        $admin = auth('admin')->user();

        return $admin instanceof Admin ? $admin : null;
    }

    /**
     * Write one line of the record.
     *
     * Returns null when there is no admin behind the change: a caller that is
     * not the dashboard does not have to ask whether it should be recorded.
     *
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     */
    public function record(string $action, string $subjectType, ?int $subjectId, ?string $subjectLabel, array $changes = []): ?AuditEntry
    {
        $admin = $this->actor();

        if ($admin === null) {
            return null;
        }

        return AuditEntry::create([
            'admin_id' => $admin->getKey(),
            'admin_name' => $admin->username,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel,
            'changes' => $changes === [] ? null : $changes,
            'ip' => $this->ip(),
        ]);
    }

    /**
     * What one model changed, as field => [before, after].
     *
     * A created row lists what it was created with, a deleted row lists what
     * went, and an updated row lists only the fields that really moved, so the
     * page never says "email changed" about an email that was left alone.
     *
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public function changesFor(Model $model, string $event): array
    {
        if ($event === 'updated') {
            $changes = [];

            foreach ($model->getChanges() as $field => $new) {
                if (in_array($field, self::IGNORED_COLUMNS, true)) {
                    continue;
                }

                $old = $model->getOriginal($field);

                if ($this->same($old, $new)) {
                    continue;
                }

                $changes[$field] = [
                    'old' => $this->printable($field, $old),
                    'new' => $this->printable($field, $new),
                ];
            }

            return $changes;
        }

        // Created and deleted: the row's own values, on the side of the change
        // they belong to. A value that was never set is left out rather than
        // listed as empty on every single entry.
        $changes = [];

        foreach ($model->getAttributes() as $field => $value) {
            if (in_array($field, self::IGNORED_COLUMNS, true) || $this->empty($value)) {
                continue;
            }

            $changes[$field] = $event === 'created'
                ? ['old' => null, 'new' => $this->printable($field, $value)]
                : ['old' => $this->printable($field, $value), 'new' => null];
        }

        return $changes;
    }

    /**
     * One stored value, as the page will print it.
     *
     * @param  mixed  $value
     * @return mixed
     */
    private function printable(string $field, $value)
    {
        if (in_array($field, self::HIDDEN_COLUMNS, true)) {
            return self::HIDDEN;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_array($value)) {
            return Str::limit(json_encode($value, JSON_UNESCAPED_UNICODE), self::MAX_VALUE_LENGTH);
        }

        if (is_string($value)) {
            return Str::limit($value, self::MAX_VALUE_LENGTH);
        }

        return $value;
    }

    /**
     * Whether a value is one the record can skip on a created or deleted row.
     *
     * @param  mixed  $value
     */
    private function empty($value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    /**
     * Whether two stored values are the same change, so a cast that returns 1
     * and "1" is not written down as a change.
     *
     * @param  mixed  $old
     * @param  mixed  $new
     */
    private function same($old, $new): bool
    {
        if ($old === $new) {
            return true;
        }

        if ($old === null || $new === null) {
            return false;
        }

        return (string) $old === (string) $new;
    }

    /**
     * The address the change came from.
     */
    private function ip(): ?string
    {
        try {
            return request()->ip();
        } catch (Throwable $exception) {
            // A change made outside a request (a console command) has no
            // address. The entry is still worth writing without one.
            return null;
        }
    }
}
