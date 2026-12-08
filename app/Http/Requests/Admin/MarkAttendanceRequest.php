<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class MarkAttendanceRequest extends AdminFormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'records' => ['required', 'array', 'min:1'],
            'records.*.status' => ['required', Rule::in(['present', 'absent', 'late'])],
            'records.*.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
