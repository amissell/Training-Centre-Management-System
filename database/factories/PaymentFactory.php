<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'payment_method_id' => PaymentMethod::factory(),
            'receipt_number' => (string) Str::uuid(),
            'amount' => '300.00',
            'currency_code' => 'MAD',
            'paid_at' => now(),
        ];
    }
}
