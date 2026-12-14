<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Lesson;
use App\Support\LessonFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Everything that changes a lesson, in one place.
 *
 * The trainer's pages and the dashboard both write lessons, and the two must
 * behave the same way: a lesson created here is created there, the order is kept
 * the same way, and a replaced file is cleaned up once and once only. The
 * controllers below this class decide who may do it; this decides what doing it
 * means.
 *
 * The order of the steps in every method is deliberate. The row is written
 * inside a transaction and the file is written inside it too, because the file's
 * name carries the lesson's id and its directory is the course's. A failure
 * after the file has been written removes it, so a refused save leaves neither a
 * row nor an orphan. The file a lesson used to point at is deleted only once the
 * row has stopped pointing at it, so a failed save never leaves a lesson with
 * nothing at all.
 */
class LessonWriter
{
    /**
     * Add a lesson to the end of a course.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(Course $course, array $data, ?UploadedFile $upload = null): Lesson
    {
        $lesson = new Lesson();
        $lesson->course_id = $course->id;
        $this->fill($lesson, $data);
        $lesson->position = Lesson::nextPosition($course->id);

        $stored = null;

        try {
            DB::transaction(function () use ($lesson, $upload, &$stored) {
                $lesson->save();

                if ($upload !== null) {
                    $stored = LessonFiles::store($upload, $lesson, $lesson->kind);
                    $lesson->forceFill($stored)->save();
                }
            });
        } catch (Throwable $exception) {
            if ($stored !== null) {
                LessonFiles::delete($stored['content_path']);
            }

            throw $exception;
        }

        return $lesson;
    }

    /**
     * Save an edit.
     *
     * A new upload replaces the old one; leaving the file field empty keeps the
     * file the lesson already has. Changing the kind away from an upload gives
     * the file up, because a text lesson that still owns a video is a file
     * nobody can reach.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Lesson $lesson, array $data, ?UploadedFile $upload = null): Lesson
    {
        $previous = $lesson->content_path;
        $stored = null;

        try {
            DB::transaction(function () use ($lesson, $data, $upload, &$stored) {
                $this->fill($lesson, $data);

                if ($upload !== null) {
                    $stored = LessonFiles::store($upload, $lesson, $lesson->kind);
                    $lesson->forceFill($stored);
                } elseif (! in_array($lesson->kind, Lesson::UPLOAD_KINDS, true)) {
                    $lesson->forceFill([
                        'content_path' => null,
                        'content_name' => null,
                        'content_mime' => null,
                        'content_size' => null,
                    ]);
                }

                $lesson->save();
            });
        } catch (Throwable $exception) {
            if ($stored !== null) {
                LessonFiles::delete($stored['content_path']);
            }

            throw $exception;
        }

        if ($previous !== null && $previous !== $lesson->content_path) {
            LessonFiles::delete($previous);
        }

        return $lesson;
    }

    /**
     * Delete a lesson, its file, and the hole it leaves in the order.
     */
    public function delete(Lesson $lesson): void
    {
        $path = $lesson->content_path;
        $courseId = (int) $lesson->course_id;

        DB::transaction(function () use ($lesson, $courseId) {
            $lesson->delete();
            Lesson::compact($courseId);
        });

        LessonFiles::delete($path);
    }

    /**
     * Move a lesson one place up or down, by swapping it with its neighbour.
     *
     * Answers false when there is no neighbour in that direction, which is what
     * the first and last lesson of a course get: the page says so instead of
     * pretending something moved.
     */
    public function move(Lesson $lesson, string $direction): bool
    {
        return DB::transaction(function () use ($lesson, $direction) {
            $neighbour = Lesson::query()
                ->where('course_id', $lesson->course_id)
                ->when($direction === 'up', function ($query) use ($lesson) {
                    $query->where('position', '<', $lesson->position)->orderByDesc('position')->orderByDesc('id');
                })
                ->when($direction === 'down', function ($query) use ($lesson) {
                    $query->where('position', '>', $lesson->position)->orderBy('position')->orderBy('id');
                })
                ->lockForUpdate()
                ->first();

            if ($neighbour === null) {
                return false;
            }

            // Two writes, not one: the positions are swapped between the rows,
            // and the ids are the only thing that tells them apart.
            $position = $lesson->position;
            $lesson->position = $neighbour->position;
            $neighbour->position = $position;

            $lesson->save();
            $neighbour->save();

            return true;
        });
    }

    /**
     * Put a lesson on the course, or take it back to the trainer's own desk.
     */
    public function setVisibility(Lesson $lesson, string $visibility): Lesson
    {
        $lesson->visibility = $visibility;
        $lesson->save();

        return $lesson;
    }

    /**
     * The fields every save writes, whatever the kind is.
     *
     * The content columns that do not belong to the chosen kind are emptied, so
     * a lesson that used to point at Vimeo and is now text carries no address,
     * and a lesson that became a video carries no body.
     *
     * @param  array<string, mixed>  $data
     */
    private function fill(Lesson $lesson, array $data): void
    {
        $lesson->title = $data['title'];
        $lesson->description = $data['description'] ?? null;
        $lesson->visibility = $data['visibility'];
        $lesson->kind = $data['kind'];
        $lesson->body = $lesson->kind === Lesson::KIND_TEXT ? ($data['body'] ?? null) : null;
        $lesson->external_url = $lesson->kind === Lesson::KIND_EXTERNAL ? ($data['external_url'] ?? null) : null;
    }
}
