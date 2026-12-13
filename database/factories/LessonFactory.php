<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

class LessonFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Lesson::class;

    /**
     * A text lesson, because it is the one kind that needs no file: a test that
     * wants an upload makes one with a real file, so the content check is the
     * thing under test rather than something the factory talked its way past.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'course_id' => Course::factory(),
            'title' => $this->faker->sentence(3),
            'description' => null,
            'position' => 1,
            'visibility' => Lesson::VISIBILITY_PUBLISHED,
            'kind' => Lesson::KIND_TEXT,
            'body' => $this->faker->paragraph,
        ];
    }

    public function draft()
    {
        return $this->state(fn () => ['visibility' => Lesson::VISIBILITY_DRAFT]);
    }

    public function preview()
    {
        return $this->state(fn () => ['visibility' => Lesson::VISIBILITY_PREVIEW]);
    }

    public function external()
    {
        return $this->state(fn () => [
            'kind' => Lesson::KIND_EXTERNAL,
            'body' => null,
            'external_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);
    }
}
