<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\DB;

/**
 * A category or a course whose name is already taken.
 *
 * Both tables carry a plain name and an Arabic one, and a record may be written
 * in either language: the plain column is filled from the Arabic name when that
 * is all that was typed. So the check compares both names against both columns,
 * ignoring case and surrounding spaces, which is what makes "Programming" and
 * "programming " the same name.
 *
 * A course is unique within its trainer, not across the whole academy: two
 * trainers may each teach a course called "English A1", and refusing the second
 * one would be refusing a course that is not a duplicate of anything.
 */
class UniqueDisplayName implements Rule
{
    /** @var string */
    private $table;

    /** @var string|null */
    private $other;

    /** @var int|null */
    private $ignoreId;

    /** @var array<string, mixed> */
    private $within;

    /** @var bool */
    private $ignoreArchived;

    /** @var string */
    private $message;

    /**
     * @param  string  $table  the table the name has to be free in
     * @param  string|null  $other  the second name on the same form, if the form has one
     * @param  int|null  $ignoreId  the row being edited, which may keep its own name
     * @param  array<string, mixed>  $within  columns the check is limited to, e.g. one trainer's courses
     * @param  bool  $ignoreArchived  leave rows that are off the site out of the check
     */
    public function __construct(
        string $table,
        ?string $other = null,
        ?int $ignoreId = null,
        array $within = [],
        bool $ignoreArchived = false,
        string $message = 'validation.name_taken'
    ) {
        $this->table = $table;
        $this->other = $other;
        $this->ignoreId = $ignoreId;
        $this->within = $within;
        $this->ignoreArchived = $ignoreArchived;
        $this->message = $message;
    }

    public function passes($attribute, $value): bool
    {
        $names = [];

        foreach ([$value, $this->other] as $candidate) {
            $candidate = trim((string) $candidate);

            if ($candidate !== '') {
                $names[mb_strtolower($candidate)] = $candidate;
            }
        }

        if ($names === []) {
            return true;
        }

        $query = DB::table($this->table);

        foreach ($this->within as $column => $expected) {
            $query->where($column, $expected);
        }

        if ($this->ignoreId !== null) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if ($this->ignoreArchived) {
            $query->whereNull('archived_at');
        }

        $query->where(function ($matches) use ($names) {
            foreach (array_keys($names) as $name) {
                $matches->orWhereRaw('lower(name) = ?', [$name])
                    ->orWhereRaw('lower(name_ar) = ?', [$name]);
            }
        });

        return ! $query->exists();
    }

    public function message(): string
    {
        return __($this->message);
    }
}
