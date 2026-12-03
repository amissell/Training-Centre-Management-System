<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainer_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->string('kind', 16);
            $table->decimal('amount', 12, 2);
            $table->char('currency_code', 3)->default('MAD');
            $table->uuid('receipt_number')->unique();
            $table->uuid('idempotency_key')->unique();
            $table->dateTime('paid_at');
            $table->string('reference_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['id', 'trainer_id', 'currency_code'], 'trainer_payment_identity_unique');
            $table->index(['trainer_id', 'paid_at']);
        });

        Schema::create('trainer_payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('trainer_payment_id');
            $table->unsignedBigInteger('trainer_compensation_id');
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->char('currency_code', 3);
            $table->string('operation', 8);
            $table->decimal('amount', 12, 2);
            $table->uuid('idempotency_key')->unique();
            $table->unsignedBigInteger('reverses_allocation_id')->nullable()->unique();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign(['trainer_payment_id', 'trainer_id', 'currency_code'], 'allocation_payment_trainer_currency_fk')
                ->references(['id', 'trainer_id', 'currency_code'])->on('trainer_payments')->restrictOnDelete();
            $table->foreign(['trainer_compensation_id', 'trainer_id', 'currency_code'], 'allocation_comp_trainer_currency_fk')
                ->references(['id', 'trainer_id', 'currency_code'])->on('trainer_compensations')->restrictOnDelete();
            $table->foreign('reverses_allocation_id')->references('id')->on('trainer_payment_allocations')->restrictOnDelete();
            $table->index(['trainer_compensation_id', 'operation'], 'allocation_comp_operation_idx');
            $table->index(['trainer_payment_id', 'operation'], 'allocation_payment_operation_idx');
        });

        DB::statement("ALTER TABLE trainer_payments ADD CONSTRAINT trainer_payment_kind_valid CHECK (kind IN ('compensation', 'advance'))");
        DB::statement('ALTER TABLE trainer_payments ADD CONSTRAINT trainer_payment_amount_positive CHECK (amount > 0)');
        DB::statement("ALTER TABLE trainer_payment_allocations ADD CONSTRAINT trainer_allocation_operation_valid CHECK ((operation = 'apply' AND reverses_allocation_id IS NULL) OR (operation = 'release' AND reverses_allocation_id IS NOT NULL))");
        DB::statement('ALTER TABLE trainer_payment_allocations ADD CONSTRAINT trainer_allocation_amount_positive CHECK (amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('trainer_payment_allocations');
        Schema::dropIfExists('trainer_payments');
    }
};
