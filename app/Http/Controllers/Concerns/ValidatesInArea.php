<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Validation for the few forms that check their fields in the controller rather
 * than in a form request, so their messages land in the same area bag as every
 * other form in that area.
 */
trait ValidatesInArea
{
    /**
     * @return array<string, mixed> the validated input
     */
    protected function validateIn(string $area, Request $request, array $rules, array $messages = [], array $attributes = [])
    {
        $validator = Validator::make($request->all(), $rules, $messages, $attributes);

        if ($validator->fails()) {
            throw (new ValidationException($validator))->errorBag($area);
        }

        return $validator->validated();
    }
}
