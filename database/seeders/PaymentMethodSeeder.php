<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'cash', 'name' => 'Cash'],
            ['code' => 'bank_transfer', 'name' => 'Bank transfer'],
            ['code' => 'other', 'name' => 'Other'],
        ] as $method) {
            PaymentMethod::query()->updateOrCreate(['code' => $method['code']], $method + ['is_active' => true]);
        }
    }
}
