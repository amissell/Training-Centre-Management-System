<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ClassroomRequest extends AdminFormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $classroom = $this->route('id');
        $classroomId = is_object($classroom) ? $classroom->id : $classroom;

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('classrooms', 'name')->ignore($classroomId)],
            'code' => ['required', 'string', 'max:40', Rule::unique('classrooms', 'code')->ignore($classroomId)],
            'capacity' => ['required', 'integer', 'min:1', 'max:65535'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
