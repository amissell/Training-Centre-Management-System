<?php

namespace App\Http\Requests\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DashboardFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_admin && $user->is_active;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $validated = $validator->safe()->all();
            $today = CarbonImmutable::now(config('app.timezone'));
            $from = isset($validated['from'])
                ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['from'], config('app.timezone'))
                : $today->subMonths(11)->startOfMonth();
            $to = isset($validated['to'])
                ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['to'], config('app.timezone'))
                : $today->endOfMonth();

            if ($to->lessThan($from)) {
                $validator->errors()->add('to', 'La date de fin doit être égale ou postérieure à la date de début.');
            } elseif ($from->diffInDays($to) > 365) {
                $validator->errors()->add('to', 'Choisissez une période de rapport d’un an maximum.');
            }
        }];
    }
}
