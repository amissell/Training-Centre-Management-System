<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class CreateEnrollmentRequest extends AdminFormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'student_id' => [
                'required',
                Rule::exists('students', 'id')->where('status', 'active'),
                Rule::unique('enrollments', 'student_id')->where('training_group_id', $this->input('training_group_id')),
            ],
            'training_group_id' => ['required', Rule::exists('training_groups', 'id')->whereIn('status', ['planned', 'active'])],
            'status' => ['required', Rule::in(['pending', 'active'])],
        ];
    }
}
