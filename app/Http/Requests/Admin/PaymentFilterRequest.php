<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PaymentFilterRequest extends AdminFormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'payment_method_id' => ['nullable', Rule::exists('payment_methods', 'id')],
            'q' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['from', 'to'])) {
                return;
            }

            if ($this->filled('from') && $this->filled('to') && $this->date('to')?->lt($this->date('from'))) {
                $validator->errors()->add('to', 'La date de fin doit être égale ou postérieure à la date de début.');
            }
        }];
    }
}
