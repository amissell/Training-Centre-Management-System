<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReportFilterRequest extends AdminFormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'report' => ['sometimes', 'required', Rule::in(['registrations', 'enrollments', 'revenue', 'outstanding', 'attendance', 'trainers'])],
            'from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['from', 'to'])) {
                return;
            }
            $from = $this->date('from');
            $to = $this->date('to');
            $today = now(config('app.timezone'));
            $from ??= $today->copy()->subMonths(11)->startOfMonth();
            $to ??= $today->copy()->endOfMonth();
            if ($from && $to && $to->lt($from)) {
                $validator->errors()->add('to', 'La date de fin doit être égale ou postérieure à la date de début.');
            } elseif ($from && $to && $from->diffInDays($to) > 365) {
                $validator->errors()->add('to', 'Choisissez une période de rapport d’un an maximum.');
            }
        }];
    }
}
