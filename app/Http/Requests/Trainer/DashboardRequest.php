<?php

namespace App\Http\Requests\Trainer;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The two page numbers the dashboard's lists are read with. A page past the end
 * is not an error and is handled by the controller; a page that is not a number
 * at all is.
 */
class DashboardRequest extends FormRequest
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
            'course_page' => 'sometimes|integer|min:1|max:1000000',
            'request_page' => 'sometimes|integer|min:1|max:1000000',
        ];
    }
}
