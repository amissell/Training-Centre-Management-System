<?php

namespace App\Models;

use Database\Factories\TrainerCompensationAgreementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainerCompensationAgreement extends Model
{
    /** @use HasFactory<TrainerCompensationAgreementFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'trainer_id', 'method', 'hourly_rate', 'per_student_rate', 'per_session_rate',
        'student_count_basis', 'currency_code', 'effective_from', 'effective_to', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'hourly_rate' => 'decimal:2', 'per_student_rate' => 'decimal:2', 'per_session_rate' => 'decimal:2',
            'effective_from' => 'date', 'effective_to' => 'date', 'created_at' => 'datetime',
        ];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function compensations(): HasMany
    {
        return $this->hasMany(TrainerCompensation::class, 'agreement_id');
    }
}
