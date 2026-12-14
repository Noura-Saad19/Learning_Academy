<?php

namespace App\Models;

use App\Support\ExternalVideo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One lesson of one course: its place in the order, who may see it, and the one
 * piece of content it carries.
 *
 * The lesson knows what it is made of but not who may open it. That question is
 * asked of App\Policies\LessonPolicy for the trainer and the admin, and of
 * App\Support\LessonAccess for a student, because a student's answer depends on
 * their enrolment rather than on their role.
 */
class Lesson extends Model
{
    use HasFactory;

    /** The content kinds a lesson can hold. */
    public const KIND_VIDEO = 'video';
    public const KIND_FILE = 'file';
    public const KIND_TEXT = 'text';
    public const KIND_EXTERNAL = 'external';

    public const KINDS = [self::KIND_VIDEO, self::KIND_FILE, self::KIND_TEXT, self::KIND_EXTERNAL];

    /** The uploads a lesson can carry: the two kinds that put bytes on the disk. */
    public const UPLOAD_KINDS = [self::KIND_VIDEO, self::KIND_FILE];

    /**
     * Who can see a lesson, in the order the three states sit in.
     *
     * draft      the trainer's own working copy: not on the student's page, not
     *            counted on the public one.
     * preview    on the course for every enrolled student, and its title shown
     *            on the public course page as a taster. Its content still needs
     *            an approved enrolment.
     * published  on the course for every enrolled student. The public page
     *            counts it and does not name it.
     */
    public const VISIBILITY_DRAFT = 'draft';
    public const VISIBILITY_PREVIEW = 'preview';
    public const VISIBILITY_PUBLISHED = 'published';

    public const VISIBILITIES = [self::VISIBILITY_DRAFT, self::VISIBILITY_PREVIEW, self::VISIBILITY_PUBLISHED];

    /** The states a student's course page shows. */
    public const VISIBLE_TO_STUDENTS = [self::VISIBILITY_PREVIEW, self::VISIBILITY_PUBLISHED];

    public const TITLE_MAX = 120;
    public const DESCRIPTION_MAX = 500;
    public const BODY_MAX = 20000;
    public const URL_MAX = 255;

    protected $guarded = ['id'];

    protected $casts = [
        'position' => 'integer',
        'content_size' => 'integer',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function progress()
    {
        return $this->hasMany(LessonProgress::class);
    }

    /**
     * The order a course reads in: the position the trainer arranged, with the
     * id as the tie-break so two lessons written in the same breath still have
     * one order rather than whichever the database returns first.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('position')->orderBy('id');
    }

    /**
     * The lessons a student on the course sees. A draft is the trainer's own
     * copy and is not one of them.
     */
    public function scopeVisibleToStudents($query)
    {
        return $query->whereIn('visibility', self::VISIBLE_TO_STUDENTS);
    }

    /**
     * The lessons the public course page may name: the ones the trainer marked
     * as a taster.
     */
    public function scopePreview($query)
    {
        return $query->where('visibility', self::VISIBILITY_PREVIEW);
    }

    public function isVisibleToStudents(): bool
    {
        return in_array($this->visibility, self::VISIBLE_TO_STUDENTS, true);
    }

    public function isDraft(): bool
    {
        return $this->visibility === self::VISIBILITY_DRAFT;
    }

    /**
     * Whether this lesson's content is a file on the private disk, and so has to
     * be read through the authorised route rather than rendered on the page.
     */
    public function hasUpload(): bool
    {
        return in_array($this->kind, self::UPLOAD_KINDS, true) && (string) $this->content_path !== '';
    }

    /**
     * The embed address for a lesson that points at YouTube or Vimeo, or null
     * when it points nowhere the site recognises.
     *
     * The address is worked out from the stored URL every time it is shown
     * rather than stored, so a link the site no longer understands stops
     * rendering instead of putting an old string into an iframe.
     */
    public function embedUrl(): ?string
    {
        if ($this->kind !== self::KIND_EXTERNAL) {
            return null;
        }

        $video = ExternalVideo::parse($this->external_url);

        return $video === null ? null : $video['embed'];
    }

    /**
     * The position a new lesson takes: after everything already on the course.
     */
    public static function nextPosition(int $courseId): int
    {
        $last = self::query()->where('course_id', $courseId)->max('position');

        return ((int) $last) + 1;
    }

    /**
     * Renumber a course's lessons one to the count, in their current order.
     *
     * Deleting a lesson leaves a hole in the numbering. Nothing breaks without
     * it, but the trainer's list shows the numbers and a list that reads 1, 2, 4
     * looks like a lesson is missing. The query builder is used so that closing
     * the hole does not look like an edit: the rows' updated_at stays where it
     * was.
     */
    public static function compact(int $courseId): void
    {
        $ids = self::query()
            ->where('course_id', $courseId)
            ->orderBy('position')->orderBy('id')
            ->pluck('id');

        foreach ($ids as $index => $id) {
            $position = $index + 1;

            $row = self::query()->whereKey($id);
            if ((int) $row->value('position') !== $position) {
                $row->update(['position' => $position]);
            }
        }
    }

    /**
     * The label a page prints for this lesson's kind.
     */
    public function kindLabel(): string
    {
        return __('common.lesson_kind.'.$this->kind);
    }

    /**
     * The label a page prints for this lesson's visibility.
     */
    public function visibilityLabel(): string
    {
        return __('common.lesson_visibility.'.$this->visibility);
    }
}
