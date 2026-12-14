<?php

namespace App\Http\Requests\Admin;

use App\Models\Course;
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
        return [
            'name' => 'required|string|max:50',
            // Optional, and empty means the course keeps one name in both
            // languages.
            'name_ar' => 'nullable|string|max:50',
            'price' => ['required', 'integer', 'min:0', 'max:'.Course::PRICE_MAX],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:'.Course::CAPACITY_MAX],
            'small_desc' => 'required|string|max:191',
            'desc' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'trainer_id' => 'required|exists:trainers,id',
            'language' => ['required', Rule::in(array_keys(Course::LANGUAGES))],
            // The content decides what the file is and what it is stored as:
            // the MIME type is read from the bytes, never from the name the
            // browser sent, and PhotoUpload names the file from that same
            // reading.
            'img' => ($this->routeIs('admin.courses.update') ? 'nullable' : 'required').'|image|mimetypes:image/jpeg,image/png',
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
        return [
            'price.integer' => 'The price has to be a whole number of dollars, with no cents.',
            'price.min' => 'The price cannot be negative.',
            'price.max' => 'The price cannot be more than '.number_format(Course::PRICE_MAX).'.',
            'capacity.integer' => 'The capacity has to be a whole number of students, with no decimals.',
            'capacity.min' => 'A course that has a capacity takes at least one student. Leave it empty for no limit.',
            'capacity.max' => 'The capacity cannot be more than '.number_format(Course::CAPACITY_MAX).'.',
        ];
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
