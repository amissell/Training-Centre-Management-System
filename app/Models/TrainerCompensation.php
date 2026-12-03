<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainerCompensation extends Model
{
    protected $table = 'trainer_compensations';

    protected $fillable = [
        'training_session_id', 'trainer_id', 'agreement_id', 'method', 'actual_minutes', 'student_count',
        'student_count_basis', 'hourly_rate', 'per_student_rate', 'per_session_rate', 'earned_amount',
        'currency_code', 'status', 'calculated_at', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'actual_minutes' => 'integer', 'student_count' => 'integer',
            'hourly_rate' => 'decimal:2', 'per_student_rate' => 'decimal:2',
            'per_session_rate' => 'decimal:2', 'earned_amount' => 'decimal:2',
            'calculated_at' => 'datetime', 'approved_at' => 'datetime',
        ];
    }

    public function trainingSession(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function agreement(): BelongsTo
    {
        return $this->belongsTo(TrainerCompensationAgreement::class, 'agreement_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(TrainerCompensationAdjustment::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(TrainerPaymentAllocation::class);
    }
}
