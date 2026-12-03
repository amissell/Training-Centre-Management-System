<?php

namespace App\Models;

use Database\Factories\TrainingGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingGroup extends Model
{
    /** @use HasFactory<TrainingGroupFactory> */
    use HasFactory;

    protected $fillable = ['code', 'course_id', 'trainer_id', 'capacity', 'start_date', 'end_date', 'status'];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'start_date' => 'date', 'end_date' => 'date'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'enrollments')
            ->withPivot(['id', 'agreed_price', 'currency_code', 'status', 'enrolled_at'])
            ->withTimestamps();
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }
}
