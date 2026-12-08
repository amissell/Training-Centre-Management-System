<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class CourseRequest extends AdminFormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $course = $this->route('id');
        $courseId = is_object($course) ? $course->id : $course;

        return [
            'name' => ['required', 'string', 'max:160', Rule::unique('courses', 'name')->ignore($courseId)],
            'description' => ['nullable', 'string', 'max:10000'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:65535'],
            'default_price' => ['required', 'regex:/^(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,2})?$/'],
        ];
    }
}
