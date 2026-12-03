<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrainerCompensationAdjustment extends Model
{
    public $timestamps = false;

    protected $fillable = ['trainer_compensation_id', 'trainer_id', 'currency_code', 'amount', 'reason', 'recorded_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'created_at' => 'datetime'];
    }

    public function compensation(): BelongsTo
    {
        return $this->belongsTo(TrainerCompensation::class, 'trainer_compensation_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }
}
