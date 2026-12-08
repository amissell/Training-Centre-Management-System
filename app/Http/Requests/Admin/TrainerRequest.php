<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class TrainerRequest extends AdminFormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $trainer = $this->route('id');
        $trainerId = is_object($trainer) ? $trainer->id : $trainer;

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('trainers', 'email')->ignore($trainerId)],
            'phone' => ['required', 'string', 'max:32'],
            'specialty' => ['required', 'string', 'max:150'],
            'biography' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
