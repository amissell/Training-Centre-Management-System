<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainerPaymentAllocation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'trainer_payment_id', 'trainer_compensation_id', 'trainer_id', 'currency_code',
        'operation', 'amount', 'idempotency_key', 'reverses_allocation_id',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'created_at' => 'datetime'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(TrainerPayment::class, 'trainer_payment_id');
    }

    public function compensation(): BelongsTo
    {
        return $this->belongsTo(TrainerCompensation::class, 'trainer_compensation_id');
    }

    public function reverses(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_allocation_id');
    }
}
