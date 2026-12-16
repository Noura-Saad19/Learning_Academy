<?php

namespace App\Http\Requests\Admin;

use App\Models\Course;
use App\Rules\PriceWithinCategoryRange;
use App\Rules\UniqueDisplayName;
use App\Support\BilingualName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The course form, which the create and the edit page both post to.
 *
 * The rules, the messages and the field names both forms use, so the two can
 * never drift apart. A new course has to bring a picture; the edit form keeps
 * the one the record already has when the field is left empty.
 */
class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = BilingualName::rules(50);

        // A trainer's own courses: two rows with one name are one course the
        // workspace and the catalogue show twice, and the requests, the money
        // and the reviews end up split between them. Across trainers the name
        // is free to repeat - two people may each teach "English A1" - so the
        // check is scoped to the trainer the form names.
        $rules[trim((string) $this->input('name')) === '' ? 'name_ar' : 'name'][] = new UniqueDisplayName(
            'courses',
            $this->input('name_ar'),
            $this->editingId(),
            ['trainer_id' => (int) $this->input('trainer_id')],
            true,
            'admin.courses.name_taken'
        );

        return $rules + [
            'price' => [
                'required', 'integer', 'min:0', 'max:'.Course::PRICE_MAX,
                // The trainer sets the price; the category sets the range it may
                // fall in. Checked here rather than in the page, so a form edited
                // in the browser is held to the same range.
                new PriceWithinCategoryRange($this->input('category_id')),
            ],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:'.Course::CAPACITY_MAX],
            // How much of a lesson's video a student must watch before the
            // "mark as complete" button works. A percentage; 0 turns it off.
            // Optional on the form: a form that does not carry the field - the
            // trainer's course form, for one - leaves the course's own number
            // alone, and a new course starts at the column's default.
            'completion_threshold' => ['nullable', 'integer', 'min:0', 'max:100'],
            'small_desc' => 'required|string|max:191',
            'desc' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'trainer_id' => 'required|exists:trainers,id',
            'language' => ['required', Rule::in(array_keys(Course::LANGUAGES))],
            // The content decides what the file is and what it is stored as:
            // the MIME type is read from the bytes, never from the name the
            // browser sent, and PhotoUpload names the file from that same
            // reading.
            // The content decides what the file is and what it is stored as:
            // the MIME type is read from the bytes, never from the name the
            // browser sent, and PhotoUpload names the file from that same
            // reading. The size and the dimensions are the course photo's own
            // limits (Course::IMAGE_*), the same ones the trainer's form uses.
            'img' => ($this->routeIs('admin.courses.update') ? 'nullable' : 'required')
                .'|image|mimetypes:image/jpeg,image/png'
                .'|max:'.Course::IMAGE_MAX_KB
                .'|dimensions:max_width='.Course::IMAGE_MAX_EDGE.',max_height='.Course::IMAGE_MAX_EDGE,
            // Ticking the remove box is a request in its own right, and a
            // new upload beside it still wins.
            'remove_img' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return BilingualName::messages() + [
            'price.integer' => 'The price has to be a whole number of dollars, with no cents.',
            'price.min' => 'The price cannot be negative.',
            'price.max' => 'The price cannot be more than '.number_format(Course::PRICE_MAX).'.',
            'completion_threshold.integer' => 'The watch threshold is a whole percentage between 0 and 100.',
            'completion_threshold.min' => 'The watch threshold is a whole percentage between 0 and 100.',
            'completion_threshold.max' => 'The watch threshold is a whole percentage between 0 and 100.',
            'capacity.integer' => 'The capacity has to be a whole number of students, with no decimals.',
            'capacity.min' => 'A course that has a capacity takes at least one student. Leave it empty for no limit.',
            'capacity.max' => 'The capacity cannot be more than '.number_format(Course::CAPACITY_MAX).'.',
            'img.max' => __('courses.image_too_large', ['max' => number_format(Course::IMAGE_MAX_KB / 1024, 1)]),
            'img.dimensions' => __('courses.image_too_wide', ['max' => number_format(Course::IMAGE_MAX_EDGE)]),
            'img.image' => __('courses.image_not_a_photo'),
            'img.mimetypes' => __('courses.image_not_a_photo'),
        ];
    }

    /**
     * The course this form is editing, which is allowed to keep its own name.
     */
    private function editingId(): ?int
    {
        $id = (int) $this->input('id');

        return $this->routeIs('admin.courses.update') && $id > 0 ? $id : null;
    }

    /**
     * The names the messages use for the fields whose form label is not the
     * column name.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'small_desc' => 'small description',
            'desc' => 'description',
            'category_id' => 'category',
            'trainer_id' => 'trainer',
            'img' => 'image',
        ];
    }
}
