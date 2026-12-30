<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TrainingSessionRequest extends AdminFormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'training_group_id' => ['required', Rule::exists('training_groups', 'id')->whereIn('status', ['planned', 'active'])],
            'classroom_id' => ['required', Rule::exists('classrooms', 'id')->where('status', 'active')],
            'starts_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\\TH:i'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['starts_at', 'ends_at'])) {
                return;
            }

            if ($this->date('ends_at')?->lte($this->date('starts_at'))) {
                $validator->errors()->add('ends_at', 'L’heure de fin doit être postérieure à l’heure de début.');
            }
        }];
    }
}
