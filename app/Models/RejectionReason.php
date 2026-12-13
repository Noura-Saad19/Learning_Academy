<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Why a request is refused, as the academy words it.
 *
 * The admin owns these rows: both languages, an order, and a soft delete so a
 * decision that already points at one keeps pointing at it. An enrolment keeps
 * its own snapshot of the words it was refused with, so editing or deleting a
 * reason here never changes what a student was told last year.
 */
class RejectionReason extends Model
{
    use SoftDeletes;

    protected $fillable = ['text_en', 'text_ar', 'position'];

    /**
     * A text field can send any bytes at all, and the column is utf8mb4.
     */
    public const OTHER = 'other';

    public const MAX_LENGTH = 255;

    public function scopeOrdered($query)
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /**
     * What this reason says to a reader in the current language.
     */
    public function textFor(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return $locale === 'ar' ? $this->text_ar : $this->text_en;
    }

    /**
     * The picker's choices: every live reason, in the admin's order.
     *
     * @return array<int, string>
     */
    public static function options(): array
    {
        return static::ordered()
            ->get(['id', 'text_en', 'text_ar'])
            ->mapWithKeys(function (self $reason) {
                return [$reason->id => $reason->textFor()];
            })
            ->all();
    }

    /**
     * The next free place in the list, so a new reason lands at the end.
     */
    public static function nextPosition(): int
    {
        return (int) static::withTrashed()->max('position') + 1;
    }

    /**
     * What a reader sees for a stored reason: the snapshot in their language,
     * the other language when that one is empty, or the sentence somebody
     * typed when the reason never came from this list.
     */
    public static function labelFor(?string $en, ?string $ar, ?string $text = null): ?string
    {
        if ($en !== null || $ar !== null) {
            return app()->getLocale() === 'ar' ? ($ar ?? $en) : ($en ?? $ar);
        }

        return $text === null || $text === '' ? null : $text;
    }

    /**
     * What to store for what a picker sent back: a snapshot of the chosen row,
     * or the sentence somebody typed, or nothing at all.
     *
     * @param  mixed  $id
     * @param  mixed  $text
     * @return array{id: int|null, en: string|null, ar: string|null, text: string|null}|null
     */
    public static function resolve($id, $text = null): ?array
    {
        if ((is_int($id) || is_string($id)) && preg_match('/^[1-9][0-9]{0,17}$/D', (string) $id)) {
            $reason = static::lockForUpdate()->find((int) $id);

            if ($reason !== null) {
                return [
                    'id' => $reason->id,
                    'en' => $reason->text_en,
                    'ar' => $reason->text_ar,
                    'text' => null,
                ];
            }
        }

        $text = $id === self::OTHER ? self::clean($text) : null;

        return $text === null ? null : ['id' => null, 'en' => null, 'ar' => null, 'text' => $text];
    }

    /**
     * A written reason in the shape the column takes, or null when blank.
     *
     * @param  mixed  $value
     */
    public static function clean($value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '' || ! mb_check_encoding($value, 'UTF-8')) {
            return null;
        }

        $value = preg_replace('/^\s+|\s+$/u', '', $value) ?? $value;

        return $value !== '' && mb_strlen($value) <= self::MAX_LENGTH ? $value : null;
    }
}
