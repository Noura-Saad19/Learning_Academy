<?php

namespace App\Http\Requests\Admin;

use App\Rules\UniqueDisplayName;
use App\Support\BilingualName;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The category form, which the create and the edit page both post to.
 *
 * One class for the two, so the rules cannot drift apart.
 */
class CategoryRequest extends FormRequest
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
        $rules = BilingualName::rules(20);

        // Two categories with one name are one category the catalogue shows
        // twice, and nothing later can tell them apart: the courses in each are
        // split between two rows a reader reads as the same. The check hangs on
        // whichever name was actually written - a form filled in Arabic alone
        // carries nothing in the plain column, and a rule on an empty field is
        // skipped.
        $rules[$this->writtenNameField()][] = new UniqueDisplayName(
            'categories',
            $this->input('name_ar'),
            $this->editingId(),
            [],
            false,
            'admin.cats.name_taken'
        );

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return BilingualName::messages();
    }

    /**
     * The name field this submission actually carries.
     */
    private function writtenNameField(): string
    {
        return trim((string) $this->input('name')) === '' ? 'name_ar' : 'name';
    }

    /**
     * The category this form is editing, which is allowed to keep its own name.
     */
    private function editingId(): ?int
    {
        $id = (int) $this->input('id');

        return $this->routeIs('admin.cats.update') && $id > 0 ? $id : null;
    }
}
