<?php

namespace App\Models;

use Database\Factories\TrainerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trainer extends Model
{
    /** @use HasFactory<TrainerFactory> */
    use HasFactory;

    protected $fillable = ['first_name', 'last_name', 'email', 'phone', 'specialty', 'biography', 'status'];

    public function trainingGroups(): HasMany
    {
        return $this->hasMany(TrainingGroup::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }

    public function compensationAgreements(): HasMany
    {
        return $this->hasMany(TrainerCompensationAgreement::class);
    }

    public function compensations(): HasMany
    {
        return $this->hasMany(TrainerCompensation::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TrainerPayment::class);
    }
}
