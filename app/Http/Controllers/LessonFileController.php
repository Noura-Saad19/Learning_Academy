<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Support\LessonAccess;
use App\Support\LessonFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The only way to a lesson's bytes.
 *
 * A lesson's video or handout sits on a private disk, so nothing is served by
 * the web server and there is no address that works without this check. Two
 * questions are asked here, one per audience: a student's place on the course
 * has to be approved, and a trainer has to be the one who wrote the lesson (or
 * the admin). Both answers come from the same code the pages use, so a link that
 * a page hides is a link that returns 403 here rather than a file.
 *
 * The response is a file response rather than a hand-rolled read: it carries the
 * type the server read out of the bytes, the name the file arrived with, and the
 * byte ranges a browser needs to scrub through a video. It is deliberately not
 * cached by anything in front of it.
 */
class LessonFileController extends Controller
{
    /**
     * The types a browser is allowed to render in place. Everything else is
     * handed over as a download, which is what keeps a stored .html or .svg
     * from ever running on this site's address.
     */
    private const INLINE = ['application/pdf'];

    /**
     * A student's copy of a lesson, while their place on the course is approved.
     */
    public function student(Request $request, int $lesson)
    {
        $student = auth('student')->user();
        $model = Lesson::findOrFail($lesson);

        $refusal = LessonAccess::refusal($student, $model);

        // The sentence is built only when there is something to refuse with:
        // abort_if() would build it either way.
        if ($refusal !== null) {
            abort(LessonAccess::statusFor($refusal), LessonAccess::message($refusal));
        }

        return $this->stream($request, $model);
    }

    /**
     * The trainer who wrote the lesson, and the admin. The same question the
     * edit page asks, so a trainer can check what they uploaded before publishing
     * it and nobody else can.
     */
    public function staff(Request $request, int $lesson)
    {
        $model = Lesson::findOrFail($lesson);

        abort_unless(Gate::allows('manage', $model), 404);

        return $this->stream($request, $model);
    }

    private function stream(Request $request, Lesson $lesson)
    {
        if (! $lesson->hasUpload() || ! LessonFiles::exists($lesson->content_path)) {
            abort(404);
        }

        $mime = (string) $lesson->content_mime;
        $inline = ! $request->boolean('download')
            && (str_starts_with($mime, 'video/') || in_array($mime, self::INLINE, true));

        $name = (string) $lesson->content_name;

        // The plain name is what an old browser reads and the encoded one is
        // what every current one uses; the encoded form is what carries an
        // Arabic file name without turning it into question marks.
        $plain = preg_replace('/[^\x20-\x7E]/', '_', $name);
        $disposition = ($inline ? 'inline' : 'attachment')
            .'; filename="'.$plain.'"; filename*=UTF-8\'\''.rawurlencode($name);

        $response = response()->file(LessonFiles::path($lesson->content_path), [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition,
            // The type is the one the server read, so a browser must not second
            // guess it back into something executable.
            'X-Content-Type-Options' => 'nosniff',
            'Accept-Ranges' => 'bytes',
            // Paid content is not a public asset: no shared cache may keep a
            // copy, and the browser may not keep one after the session ends.
            'Cache-Control' => 'no-store, max-age=0',
        ]);

        // A file response is public by default, which is the opposite of what
        // paid content needs: it is marked private, and told not to be stored at
        // all, so neither a shared cache nor the browser keeps a copy.
        $response->setPrivate();

        return $response;
    }
}
