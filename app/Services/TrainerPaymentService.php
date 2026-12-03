<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\Trainer;
use App\Models\TrainerCompensation;
use App\Models\TrainerCompensationAdjustment;
use App\Models\TrainerPayment;
use App\Models\TrainerPaymentAllocation;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TrainerPaymentService
{
    /** @param array<int, array{compensation_id:int, amount:string}> $allocations */
    public function recordCompensationPayment(array $attributes, array $allocations): TrainerPayment
    {
        return DB::transaction(function () use ($attributes, $allocations): TrainerPayment {
            $trainerId = (int) $attributes['trainer_id'];
            $trainer = Trainer::query()->lockForUpdate()->findOrFail($trainerId);
            $key = $attributes['idempotency_key'] ?? (string) Str::uuid();
            $existing = TrainerPayment::query()->where('idempotency_key', $key)->first();
            if ($existing) {
                $this->assertIdempotentMatch($existing, $attributes, 'compensation');

                return $existing;
            }

            $amountCents = Money::cents((string) $attributes['amount']);
            $allocationTotal = array_sum(array_map(fn (array $item): int => Money::cents($item['amount']), $allocations));
            if ($amountCents < 1 || $allocationTotal !== $amountCents || $allocations === []) {
                throw new BusinessRuleViolation('A compensation payment must be fully allocated to approved compensation.');
            }

            $payment = $this->createPayment($trainer->id, $attributes, 'compensation', $key, $amountCents);
            $compensationIds = collect($allocations)->pluck('compensation_id')->map(fn ($id) => (int) $id)->unique()->sort()->values();
            $compensations = TrainerCompensation::query()->whereIn('id', $compensationIds)
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($allocations as $allocation) {
                $compensation = $compensations->get((int) $allocation['compensation_id']);
                if (! $compensation || $compensation->trainer_id !== $trainer->id
                    || $compensation->currency_code !== $payment->currency_code || $compensation->status !== 'approved') {
                    throw new BusinessRuleViolation('Payment allocation must target approved compensation for the same trainer and currency.');
                }

                $this->assertCanAllocate($compensation, Money::cents($allocation['amount']));
                $this->createAllocation($payment, $compensation, 'apply', $allocation['amount'], (string) Str::uuid());
            }

            return $payment->load('allocations');
        }, 5);
    }

    public function recordAdvancePayment(array $attributes): TrainerPayment
    {
        return DB::transaction(function () use ($attributes): TrainerPayment {
            $trainer = Trainer::query()->lockForUpdate()->findOrFail((int) $attributes['trainer_id']);
            $key = $attributes['idempotency_key'] ?? (string) Str::uuid();
            $existing = TrainerPayment::query()->where('idempotency_key', $key)->first();
            if ($existing) {
                $this->assertIdempotentMatch($existing, $attributes, 'advance');

                return $existing;
            }

            $amountCents = Money::cents((string) $attributes['amount']);
            if ($amountCents < 1) {
                throw new BusinessRuleViolation('Advance amount must be positive.');
            }

            return $this->createPayment($trainer->id, $attributes, 'advance', $key, $amountCents);
        }, 5);
    }

    public function applyAdvance(int $paymentId, int $compensationId, string $amount, string $idempotencyKey): TrainerPaymentAllocation
    {
        return DB::transaction(function () use ($paymentId, $compensationId, $amount, $idempotencyKey): TrainerPaymentAllocation {
            $paymentSnapshot = TrainerPayment::query()->findOrFail($paymentId);
            Trainer::query()->lockForUpdate()->findOrFail($paymentSnapshot->trainer_id);
            $payment = TrainerPayment::query()->lockForUpdate()->findOrFail($paymentId);
            $existing = TrainerPaymentAllocation::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
            $compensation = TrainerCompensation::query()->lockForUpdate()->findOrFail($compensationId);
            $cents = Money::cents($amount);

            if ($payment->kind !== 'advance' || $payment->trainer_id !== $compensation->trainer_id
                || $payment->currency_code !== $compensation->currency_code || $cents < 1) {
                throw new BusinessRuleViolation('Advance allocation must match an advance, trainer, currency and positive amount.');
            }

            $this->assertCanAllocate($compensation, $cents);
            $unallocated = Money::cents($payment->amount) - $this->netPaymentAllocationCents($payment->id);
            if ($cents > $unallocated) {
                throw new BusinessRuleViolation('Allocation exceeds the available advance balance.');
            }

            return $this->createAllocation($payment, $compensation, 'apply', $amount, $idempotencyKey);
        }, 5);
    }

    public function releaseAllocation(int $allocationId, string $idempotencyKey): TrainerPaymentAllocation
    {
        return DB::transaction(function () use ($allocationId, $idempotencyKey): TrainerPaymentAllocation {
            $snapshot = TrainerPaymentAllocation::query()->findOrFail($allocationId);
            Trainer::query()->lockForUpdate()->findOrFail($snapshot->trainer_id);
            TrainerPayment::query()->lockForUpdate()->findOrFail($snapshot->trainer_payment_id);
            $original = TrainerPaymentAllocation::query()->lockForUpdate()->findOrFail($allocationId);
            $existing = TrainerPaymentAllocation::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
            $compensation = TrainerCompensation::query()->lockForUpdate()->findOrFail($original->trainer_compensation_id);

            if ($original->operation !== 'apply' || TrainerPaymentAllocation::query()->where('reverses_allocation_id', $original->id)->exists()) {
                throw new BusinessRuleViolation('Only an unreleased applied allocation can be released.');
            }

            return $this->createAllocation(
                $original->payment, $compensation, 'release', $original->amount, $idempotencyKey, $original->id,
            );
        }, 5);
    }

    public function summary(int $trainerId, string $currency = 'MAD'): array
    {
        $compensations = TrainerCompensation::query()->where('trainer_id', $trainerId)
            ->where('currency_code', $currency)->where('status', 'approved')->get(['id', 'earned_amount']);
        $earned = 0;
        foreach ($compensations as $compensation) {
            $earned += Money::cents($compensation->earned_amount);
            $earned += TrainerCompensationAdjustment::query()->where('trainer_compensation_id', $compensation->id)
                ->get(['amount'])->sum(fn ($row): int => Money::signedCents($row->amount));
        }

        $paid = TrainerPayment::query()->where('trainer_id', $trainerId)->where('currency_code', $currency)
            ->get(['amount'])->sum(fn ($row): int => Money::cents($row->amount));

        return [
            'currency_code' => $currency,
            'total_earned' => Money::decimal($earned),
            'total_paid' => Money::decimal($paid),
            'remaining_balance' => Money::decimal(max(0, $earned - $paid)),
            'advance_credit' => Money::decimal(max(0, $paid - $earned)),
        ];
    }

    private function createPayment(int $trainerId, array $attributes, string $kind, string $key, int $amountCents): TrainerPayment
    {
        return TrainerPayment::query()->create([
            'trainer_id' => $trainerId,
            'payment_method_id' => (int) $attributes['payment_method_id'],
            'kind' => $kind,
            'amount' => Money::decimal($amountCents),
            'currency_code' => $attributes['currency_code'] ?? 'MAD',
            'receipt_number' => $attributes['receipt_number'] ?? (string) Str::uuid(),
            'idempotency_key' => $key,
            'paid_at' => $attributes['paid_at'] ?? now(),
            'reference_number' => $attributes['reference_number'] ?? null,
            'notes' => $attributes['notes'] ?? null,
            'recorded_by' => $attributes['recorded_by'] ?? null,
        ]);
    }

    private function createAllocation(TrainerPayment $payment, TrainerCompensation $compensation, string $operation, string $amount, string $key, ?int $reverses = null): TrainerPaymentAllocation
    {
        return TrainerPaymentAllocation::query()->create([
            'trainer_payment_id' => $payment->id,
            'trainer_compensation_id' => $compensation->id,
            'trainer_id' => $payment->trainer_id,
            'currency_code' => $payment->currency_code,
            'operation' => $operation,
            'amount' => Money::decimal(Money::cents($amount)),
            'idempotency_key' => $key,
            'reverses_allocation_id' => $reverses,
        ]);
    }

    private function assertCanAllocate(TrainerCompensation $compensation, int $amount): void
    {
        if ($compensation->status !== 'approved') {
            throw new BusinessRuleViolation('Payment allocations require approved compensation.');
        }

        $adjustments = TrainerCompensationAdjustment::query()->where('trainer_compensation_id', $compensation->id)
            ->lockForUpdate()->get(['amount'])->sum(fn ($row): int => Money::signedCents($row->amount));
        if ($this->netCompensationAllocationCents($compensation->id) + $amount > Money::cents($compensation->earned_amount) + $adjustments) {
            throw new BusinessRuleViolation('Allocation exceeds the trainer remaining approved compensation balance.');
        }
    }

    private function netCompensationAllocationCents(int $compensationId): int
    {
        return TrainerPaymentAllocation::query()->where('trainer_compensation_id', $compensationId)->get(['operation', 'amount'])
            ->sum(fn ($row): int => ($row->operation === 'apply' ? 1 : -1) * Money::cents($row->amount));
    }

    private function netPaymentAllocationCents(int $paymentId): int
    {
        return TrainerPaymentAllocation::query()->where('trainer_payment_id', $paymentId)->get(['operation', 'amount'])
            ->sum(fn ($row): int => ($row->operation === 'apply' ? 1 : -1) * Money::cents($row->amount));
    }

    private function assertIdempotentMatch(TrainerPayment $payment, array $attributes, string $kind): void
    {
        if ($payment->kind !== $kind || $payment->trainer_id !== (int) $attributes['trainer_id']
            || Money::cents($payment->amount) !== Money::cents((string) $attributes['amount'])) {
            throw new BusinessRuleViolation('Idempotency key was already used for a different trainer payment.');
        }
    }
}
