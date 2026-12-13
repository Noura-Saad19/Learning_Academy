<?php

namespace App\Http\Requests\Front;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The filter bar on a category page. Each answer is optional; one that is given
 * has to name something the catalog really holds.
 */
class CourseFilterRequest extends FormRequest
{
    /**
     * The front area's own bag, so a form here never reads another area's errors.
     */
    protected $errorBag = 'front';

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
            'q' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer|exists:categories,id',
            'trainer_id' => 'nullable|integer|exists:trainers,id',
            'language' => ['nullable', Rule::in(array_keys(Course::LANGUAGES))],
        ];
    }
}
