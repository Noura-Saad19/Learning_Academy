<?php

namespace Tests\Feature\Trainer;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/**
 * What the site does with the bytes a trainer uploads.
 *
 * The rule under test is that the content decides: a file is what its bytes say
 * it is, it is stored under a name the server chose with an extension that came
 * from that reading, and nothing it leaves behind outlives the record that
 * pointed at it.
 */
class LessonUploadTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    /** The first bytes of any MP4: the size box, then the ftyp brand. */
    private const MP4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";

    /** The temporary files this test wrote, so none of them is left behind. */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('lessons');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    /**
     * An upload built from real bytes.
     *
     * Laravel's own UploadedFile::fake() cannot be used for these tests: its
     * getMimeType() answers from the file *name*, so a PDF named .mp4 would
     * pass a video check that the real request would refuse. The bytes are
     * written to a temporary file instead and read back by the server, which is
     * what happens to a real upload.
     */
    private function upload(string $name, string $bytes): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'lesson-upload');
        file_put_contents($path, $bytes);
        $this->tempFiles[] = $path;

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_a_video_is_stored_under_a_name_the_server_chose_and_typed_from_its_bytes(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/lessons', [
            'title' => 'The first hour',
            'kind' => Lesson::KIND_VIDEO,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'video' => $this->upload('الحصة الأولى.mp4', self::MP4.str_repeat("\0", 4096)),
        ])->assertRedirect('/trainer/courses/'.$course->id.'/lessons');

        $lesson = Lesson::sole();

        $this->assertSame('video/mp4', $lesson->content_mime);
        $this->assertSame('الحصة الأولى.mp4', $lesson->content_name);
        $this->assertSame(4096 + strlen(self::MP4), $lesson->content_size);
        // The name on the disk is the lesson, a random suffix and the extension
        // the server read: nothing of the client's name reaches the path.
        $this->assertMatchesRegularExpression('#^courses/'.$course->id.'/'.$lesson->id.'-[a-z0-9]{16}\.mp4$#', $lesson->content_path);
        Storage::disk('lessons')->assertExists($lesson->content_path);
        $this->assertStringNotContainsString('الحصة', $lesson->content_path);
    }

    public function test_a_pdf_renamed_as_a_video_is_refused_because_the_content_is_read(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/lessons', [
            'title' => 'Not a video',
            'kind' => Lesson::KIND_VIDEO,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'video' => $this->upload('lecture.mp4', $this->pdf()),
        ])->assertSessionHasErrors('video');

        $this->assertDatabaseCount('lessons', 0);
        $this->assertSame([], Storage::disk('lessons')->allFiles());
    }

    public function test_an_office_file_is_stored_as_the_office_format_it_really_is(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/lessons', [
            'title' => 'The worksheet',
            'kind' => Lesson::KIND_FILE,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'file' => $this->docx(),
        ])->assertRedirect('/trainer/courses/'.$course->id.'/lessons');

        $lesson = Lesson::sole();

        // The server reads every .docx as a zip; the archive is opened to find
        // out which of the three Office formats it is, and the name follows.
        $this->assertSame('application/vnd.openxmlformats-officedocument.wordprocessingml.document', $lesson->content_mime);
        $this->assertStringEndsWith('.docx', $lesson->content_path);
        Storage::disk('lessons')->assertExists($lesson->content_path);
    }

    public function test_the_size_cap_is_read_from_config(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        config(['lessons.max.file' => 1]);

        $this->post('/trainer/courses/'.$course->id.'/lessons', [
            'title' => 'Too heavy',
            'kind' => Lesson::KIND_FILE,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'file' => $this->upload('handout.pdf', $this->pdf().str_repeat(' ', 4096)),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('lessons', 0);
    }

    public function test_replacing_a_file_deletes_the_old_one(): void
    {
        [$trainer, $course] = $this->course();
        $lesson = $this->videoLesson($course);
        $old = $lesson->content_path;
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id, [
            'title' => 'The first hour, re-recorded',
            'kind' => Lesson::KIND_VIDEO,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'video' => $this->upload('again.mp4', self::MP4.str_repeat("\1", 2048)),
        ])->assertRedirect();

        $lesson->refresh();
        $this->assertNotSame($old, $lesson->content_path);
        Storage::disk('lessons')->assertMissing($old);
        Storage::disk('lessons')->assertExists($lesson->content_path);
    }

    public function test_a_lesson_that_becomes_notes_gives_its_file_up(): void
    {
        [$trainer, $course] = $this->course();
        $lesson = $this->videoLesson($course);
        $old = $lesson->content_path;
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id, [
            'title' => 'Now written down',
            'kind' => Lesson::KIND_TEXT,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'body' => 'The same lesson, in words.',
        ])->assertRedirect();

        $lesson->refresh();
        $this->assertNull($lesson->content_path);
        $this->assertNull($lesson->content_mime);
        Storage::disk('lessons')->assertMissing($old);
    }

    public function test_deleting_a_lesson_deletes_its_file(): void
    {
        [$trainer, $course] = $this->course();
        $lesson = $this->videoLesson($course);
        $path = $lesson->content_path;
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/delete')->assertRedirect();

        Storage::disk('lessons')->assertMissing($path);
        $this->assertSame([], Storage::disk('lessons')->allFiles());
    }

    public function test_deleting_a_course_deletes_the_files_of_its_lessons(): void
    {
        $this->seedSiteWideContent();
        $course = Course::factory()->create();
        $lesson = $this->videoLesson($course);
        $path = $lesson->content_path;

        $this->actingAs(Admin::factory()->create(), 'admin');
        $this->post('/dashboard/courses/delete/'.$course->id)->assertRedirect();

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
        $this->assertDatabaseCount('lessons', 0);
        Storage::disk('lessons')->assertMissing($path);
        $this->assertSame([], Storage::disk('lessons')->allFiles());
    }

    public function test_an_external_video_has_to_be_a_youtube_or_vimeo_address(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $rejected = [
            'https://videos.example.test/watch?v=dQw4w9WgXcQ',
            'javascript:alert(1)',
            'http://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://www.youtube.com/watch?v=',
        ];

        foreach ($rejected as $address) {
            $this->post('/trainer/courses/'.$course->id.'/lessons', [
                'title' => 'A link',
                'kind' => Lesson::KIND_EXTERNAL,
                'visibility' => Lesson::VISIBILITY_DRAFT,
                'external_url' => $address,
            ])->assertSessionHasErrors('external_url');
        }

        $this->assertDatabaseCount('lessons', 0);

        $this->post('/trainer/courses/'.$course->id.'/lessons', [
            'title' => 'A link that works',
            'kind' => Lesson::KIND_EXTERNAL,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'external_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ])->assertRedirect();

        $lesson = Lesson::sole();
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $lesson->embedUrl());

        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id, [
            'title' => 'A Vimeo link',
            'kind' => Lesson::KIND_EXTERNAL,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'external_url' => 'https://vimeo.com/76979871',
        ])->assertRedirect();

        $this->assertSame('https://player.vimeo.com/video/76979871', $lesson->fresh()->embedUrl());
    }

    public function test_the_lesson_disk_is_outside_the_public_directory(): void
    {
        $root = (string) config('filesystems.disks.lessons.root');

        $this->assertStringStartsWith(storage_path(), $root);
        $this->assertStringNotContainsString(public_path(), $root);
    }

    public function test_an_upload_kind_needs_its_file_but_an_edit_that_keeps_the_file_does_not(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/lessons', [
            'title' => 'No file at all',
            'kind' => Lesson::KIND_FILE,
            'visibility' => Lesson::VISIBILITY_DRAFT,
        ])->assertSessionHasErrors('file');

        $lesson = $this->videoLesson($course);

        $this->post('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id, [
            'title' => 'Renamed only',
            'kind' => Lesson::KIND_VIDEO,
            'visibility' => Lesson::VISIBILITY_DRAFT,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('Renamed only', $lesson->fresh()->title);
        Storage::disk('lessons')->assertExists($lesson->content_path);
    }

    /**
     * A course with a trainer who can sign in.
     *
     * @return array{0: Trainer, 1: Course}
     */
    private function course(): array
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return [$trainer, Course::factory()->for($trainer)->create()];
    }

    private function videoLesson(Course $course): Lesson
    {
        $lesson = Lesson::factory()->for($course)->create(['position' => 1, 'kind' => Lesson::KIND_VIDEO, 'body' => null]);

        Storage::disk('lessons')->put('courses/'.$course->id.'/'.$lesson->id.'-first.mp4', self::MP4);

        $lesson->forceFill([
            'content_path' => 'courses/'.$course->id.'/'.$lesson->id.'-first.mp4',
            'content_name' => 'first.mp4',
            'content_mime' => 'video/mp4',
            'content_size' => strlen(self::MP4),
        ])->save();

        return $lesson;
    }

    private function pdf(): string
    {
        return "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
    }

    private function docx(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'docx');

        $archive = new ZipArchive();
        $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $archive->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types/>');
        $archive->addFromString('word/document.xml', '<w:document/>');
        $archive->close();

        return new UploadedFile($path, 'worksheet.docx', null, null, true);
    }

    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');
    }
}
