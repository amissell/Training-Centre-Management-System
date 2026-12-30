<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TrainingGroupRequest extends AdminFormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $group = $this->route('id');
        $groupId = is_object($group) ? $group->id : $group;

        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('training_groups', 'code')->ignore($groupId)],
            'course_id' => ['required', Rule::exists('courses', 'id')->where('status', 'active')],
            'trainer_id' => ['required', Rule::exists('trainers', 'id')->where('status', 'active')],
            'capacity' => ['required', 'integer', 'min:1', 'max:65535'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d'],
            'status' => ['required', Rule::in(['planned', 'active', 'completed', 'cancelled'])],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $validator->errors()->hasAny(['start_date', 'end_date'])) {
                if ($this->date('end_date')?->lt($this->date('start_date'))) {
                    $validator->errors()->add('end_date', 'La date de fin doit être égale ou postérieure à la date de début.');
                }
            }
        }];
    }
}
