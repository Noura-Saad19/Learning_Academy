<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Asking for the confirmation link again. The password is asked for so the link
 * only goes to an address the visitor controls.
 */
class ResendVerificationRequest extends FormRequest
{
    /**
     * The student area's own bag. One session holds every area's errors, and a
     * named bag is what keeps a trainer's failed sign-in from printing on a
     * student page.
     */
    protected $errorBag = 'student';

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
            'email' => 'required|email|max:191',
            'password' => 'required|string',
        ];
    }
}
