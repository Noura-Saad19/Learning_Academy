<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lessons: the part of a course a trainer teaches from and a student opens.
 *
 * A lesson carries exactly one piece of content, and `kind` says which of the
 * four it is. The columns for that content are separate rather than one
 * polymorphic pointer, because each kind is validated, stored and served in its
 * own way: an upload has a path on a private disk, a text lesson has a body, and
 * a lesson that points at YouTube or Vimeo has an address and no file at all.
 * Keeping them apart means a lesson can never hold a stale path from the kind it
 * used to be.
 *
 * `position` is the order the trainer sees and the student reads in. It is kept
 * dense, one to the number of lessons, by the code that writes it rather than by
 * a unique index: a swap of two neighbouring lessons would otherwise need a
 * third value to move through, and a delete would leave a gap the next reorder
 * has to guess about.
 */
class CreateLessonsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();

            // A course that goes takes its lessons with it. The files behind
            // them are removed by the course's own delete action; this is the
            // rows, which must never outlive the course they belong to.
            $table->unsignedBigInteger('course_id');
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');

            $table->string('title', 120);
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('position');

            // draft: the trainer's own notes. preview: published to the
            // enrolled, and its title shown on the public course page as a
            // taster. published: on the course for everyone enrolled.
            $table->string('visibility', 20)->default('draft');

            // video, file, text or external.
            $table->string('kind', 20);

            // The text of a text lesson.
            $table->text('body')->nullable();

            // An upload: where it sits on the private disk, the name it arrived
            // with (used when the student downloads it), what its bytes say it
            // is, and how large it is.
            $table->string('content_path', 255)->nullable();
            $table->string('content_name', 191)->nullable();
            $table->string('content_mime', 120)->nullable();
            $table->unsignedBigInteger('content_size')->nullable();

            // A lesson that points at YouTube or Vimeo instead of carrying a
            // file, which is what a course on a laptop with XAMPP's upload
            // limits needs for anything long.
            $table->string('external_url', 255)->nullable();

            $table->timestamps();

            // The one query every list makes: this course's lessons, in order.
            $table->index(['course_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('lessons');
    }
}
