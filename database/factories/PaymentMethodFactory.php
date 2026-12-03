<?php

namespace Database\Factories;

use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PaymentMethod> */
class PaymentMethodFactory extends Factory
{
    protected $model = PaymentMethod::class;

    public function definition(): array
    {
        $code = fake()->unique()->slug(2);

        return ['code' => $code, 'name' => ucwords(str_replace('-', ' ', $code)), 'is_active' => true];
    }
}
