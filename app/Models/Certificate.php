<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One certificate: a student finished a course, and this is the row that says
 * so and the code that lets anybody check it.
 *
 * The three facts on the paper (the student's name, the course's title and the
 * number of lessons) are copied here when the certificate is issued and are
 * never read from the student or the course again. What the paper said when it
 * was handed over is what it says now.
 */
class Certificate extends Model
{
    use HasFactory;

    /** The certificate is the current one for what it covers. */
    public const STATE_VALID = 'valid';

    /** The student took a lesson back, so the course is no longer finished. */
    public const STATE_WITHDRAWN = 'withdrawn';

    /** The course grew, the student finished the longer course, and a newer
     *  certificate took over. This one still describes what it certified. */
    public const STATE_SUPERSEDED = 'superseded';

    /**
     * The letters a serial is drawn from: no 0 or O, no 1, I or L. A code is
     * read off paper and typed back in by a person, so the alphabet must not
     * contain two characters that look the same.
     */
    public const SERIAL_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    /** Twelve letters from that alphabet, printed in three groups of four. */
    public const SERIAL_LENGTH = 12;

    protected $guarded = ['id'];

    protected $casts = [
        'lessons_count' => 'integer',
        'issued_at' => 'datetime',
        'withdrawn_at' => 'datetime',
        'superseded_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Whether this certificate still stands for the course it names.
     */
    public function stands(): bool
    {
        return $this->withdrawn_at === null && $this->superseded_at === null;
    }

    public function isWithdrawn(): bool
    {
        return $this->withdrawn_at !== null;
    }

    public function isSuperseded(): bool
    {
        return $this->superseded_at !== null;
    }

    public function state(): string
    {
        if ($this->isWithdrawn()) {
            return self::STATE_WITHDRAWN;
        }

        if ($this->isSuperseded()) {
            return self::STATE_SUPERSEDED;
        }

        return self::STATE_VALID;
    }

    /**
     * The serial as a person reads it: 7K3M-9QXF-2BWT.
     */
    public function code(): string
    {
        return self::format((string) $this->serial);
    }

    /**
     * A typed code, reduced to the form the serial column holds. Anything that
     * is not a letter or a digit is dropped, so the dashes are optional and a
     * code copied out of an email still finds its certificate.
     */
    public static function normalise(?string $code): string
    {
        return mb_strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    /**
     * A serial, printed in groups of four so it can be read aloud or copied
     * without losing a character.
     */
    public static function format(string $serial): string
    {
        return implode('-', str_split($serial, 4));
    }

    /**
     * The name the downloaded file carries: the code, so two certificates never
     * land in a downloads folder under the same name.
     */
    public function filename(): string
    {
        return 'certificate-'.$this->code().'.pdf';
    }

    /**
     * How many lessons the course has now, against the number this certificate
     * covered. A course that has grown since it was issued says so on the
     * verification page, because a verifier deserves to know that the certificate
     * is honest about the course as it stood.
     */
    public function currentLessonCount(): int
    {
        if ($this->course === null) {
            return $this->lessons_count;
        }

        return $this->course->visibleLessons()->count();
    }

    public function courseHasGrown(): bool
    {
        return $this->currentLessonCount() > $this->lessons_count;
    }
}
