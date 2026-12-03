<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email')->nullable()->index();
            $table->string('phone', 32);
            $table->date('date_of_birth')->nullable();
            $table->text('address')->nullable();
            $table->string('emergency_contact_name', 160)->nullable();
            $table->string('emergency_contact_phone', 32)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('trainers', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('email')->nullable()->unique();
            $table->string('phone', 32);
            $table->string('specialty', 150);
            $table->text('biography')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160)->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_hours');
            $table->decimal('default_price', 12, 2);
            $table->char('currency_code', 3)->default('MAD');
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('classrooms', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('code', 40)->unique();
            $table->unsignedSmallInteger('capacity');
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE courses ADD CONSTRAINT courses_duration_positive CHECK (duration_hours > 0)');
        DB::statement('ALTER TABLE courses ADD CONSTRAINT courses_price_nonnegative CHECK (default_price >= 0)');
        DB::statement('ALTER TABLE classrooms ADD CONSTRAINT classrooms_capacity_positive CHECK (capacity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('trainers');
        Schema::dropIfExists('students');
    }
};
