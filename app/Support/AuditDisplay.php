<?php

namespace App\Support;

use App\Models\AuditEntry;
use App\Services\AuditLog;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * How one line of the audit log reads.
 *
 * The log stores keys, not sentences: "updated", "archived", "archived_at",
 * "pending". This class is the one place those keys become words in the
 * reader's language, and the one place that decides what to print for a value
 * the log only kept a marker for. A key with no sentence yet falls back to
 * itself, headline-cased, so a new action or a new column shows up as
 * something readable on the page rather than as a missing translation.
 */
class AuditDisplay
{
    /**
     * The action's name: "Edited", "Published a review", "Approved a request".
     */
    public static function action(string $action): string
    {
        return self::translate('admin.activity.actions.'.$action, Str::headline($action));
    }

    /**
     * The column's name: "Email address" rather than "email".
     */
    public static function field(string $field): string
    {
        return self::translate('admin.activity.fields.'.$field, Str::headline($field));
    }

    /**
     * A stored value as the page prints it.
     *
     * @param  mixed  $value
     */
    public static function value($value): string
    {
        if ($value === null) {
            return EmptyValue::DASH;
        }

        if (is_bool($value)) {
            return $value ? __('admin.activity.values.yes') : __('admin.activity.values.no');
        }

        $text = (string) $value;

        if (trim($text) === '') {
            return EmptyValue::DASH;
        }

        // A value the log refused to keep. The entry says the field changed and
        // the page says so too, without pretending it can show the two values.
        if ($text === AuditLog::HIDDEN) {
            return __('admin.activity.values.changed');
        }

        return self::translate('admin.activity.values.'.$text, $text);
    }

    /**
     * What the entry is about, as a name: "Nour Adel", "Academy settings".
     */
    public static function subject(AuditEntry $entry): string
    {
        if ($entry->subject_label !== null && trim($entry->subject_label) !== '') {
            return $entry->subject_label;
        }

        $type = (string) $entry->subject_type;
        $name = self::translate('admin.activity.subjects.'.$type, Str::headline($type));

        return $entry->subject_reference === null ? $name : $name.' '.$entry->subject_reference;
    }

    /**
     * The fields an entry moved, named, for the line that stays closed.
     *
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     */
    public static function summary(array $changes): string
    {
        if ($changes === []) {
            return '';
        }

        $names = array_map([self::class, 'field'], array_keys($changes));

        return implode(', ', $names);
    }

    private static function translate(string $key, string $fallback): string
    {
        return Lang::has($key) ? __($key) : $fallback;
    }
}
