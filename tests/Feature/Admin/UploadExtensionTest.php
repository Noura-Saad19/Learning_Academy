<?php

namespace Tests\Feature\Admin;

use App\Models\Trainer;
use App\Support\PhotoUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * A photo is written under the extension its bytes have, not the one its name
 * has.
 *
 * The upload rules refuse php, php3, php4, php5, phtml and phar by file name and
 * nothing else, so a name ending .pht or .php7 used to reach the upload
 * directory as it came, inside the directory the web server serves.
 */
class UploadExtensionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Extensions a web server may hand to PHP. The site must never write a file
     * into public/uploads under one of them.
     */
    private const RUNNABLE = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phar'];

    /**
     * A real 1x1 PNG, so the image rule accepts it without the GD extension.
     */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    /**
     * A real PNG whose name says it is something the web server would run.
     */
    private function photoNamed(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload').'.png';
        file_put_contents($path, base64_decode(self::PNG));

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    public function test_a_photo_is_stored_under_the_extension_its_bytes_have(): void
    {
        $stored = PhotoUpload::store($this->photoNamed('holiday.pht'), 'trainers');

        $this->assertStringEndsWith('.png', $stored, 'the stored name should come from the bytes, not from the upload name');
        $this->assertFileExists(public_path('uploads/trainers/'.$stored));
        $this->assertSame(
            base64_decode(self::PNG),
            file_get_contents(public_path('uploads/trainers/'.$stored)),
            'the stored file should still be the bytes that were uploaded'
        );
    }

    public function test_a_name_the_web_server_could_run_never_reaches_the_upload_directory(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.trainers.store'), [
            'name' => 'Hassan Ali',
            'speciality' => 'Laravel',
            'img' => $this->photoNamed('photo.pht'),
        ])->assertSessionHasNoErrors();

        $trainer = Trainer::where('name', 'Hassan Ali')->firstOrFail();

        $this->assertStringEndsWith('.png', $trainer->img);
        $this->assertFileExists(public_path('uploads/trainers/'.$trainer->img));

        foreach (File::files(public_path('uploads/trainers')) as $file) {
            $this->assertNotContains(
                strtolower($file->getExtension()),
                self::RUNNABLE,
                $file->getFilename().' was written into the upload directory under an extension the web server may run.'
            );
        }
    }
}
