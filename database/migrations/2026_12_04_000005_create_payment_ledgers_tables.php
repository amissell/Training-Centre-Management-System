<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 80)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('receipt_number')->unique();
            $table->decimal('amount', 12, 2);
            $table->char('currency_code', 3)->default('MAD');
            $table->dateTime('paid_at');
            $table->string('reference_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign(['enrollment_id', 'currency_code'], 'payments_enrollment_currency_fk')
                ->references(['id', 'currency_code'])->on('enrollments')->restrictOnDelete();
            $table->index(['enrollment_id', 'paid_at']);
            $table->index(['payment_method_id', 'paid_at']);
        });

        Schema::create('payment_reversals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->dateTime('reversed_at');
            $table->string('reason', 500);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['payment_id', 'reversed_at']);
        });

        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_amount_positive CHECK (amount > 0)');
        DB::statement('ALTER TABLE payment_reversals ADD CONSTRAINT payment_reversals_amount_positive CHECK (amount > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_reversals');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('payment_methods');
    }
};
