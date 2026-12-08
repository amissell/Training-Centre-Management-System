<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;

class CompleteTrainingSessionRequest extends AdminFormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return ['actual_minutes' => ['required', 'integer', 'min:1', 'max:65535']];
    }
}
