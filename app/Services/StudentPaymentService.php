<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentReversal;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudentPaymentService
{
    public function record(array $attributes): Payment
    {
        return DB::transaction(function () use ($attributes): Payment {
            $enrollment = Enrollment::query()->lockForUpdate()->findOrFail((int) $attributes['enrollment_id']);
            $amount = Money::cents((string) $attributes['amount']);
            if ($amount < 1) {
                throw new BusinessRuleViolation('Le montant du paiement doit être positif.');
            }

            $paid = Payment::query()->where('enrollment_id', $enrollment->id)->get(['amount'])
                ->sum(fn (Payment $payment): int => Money::cents($payment->amount));
            $reversed = PaymentReversal::query()->whereHas('payment', fn ($query) => $query->where('enrollment_id', $enrollment->id))
                ->get(['amount'])->sum(fn (PaymentReversal $reversal): int => Money::cents($reversal->amount));
            $outstanding = Money::cents($enrollment->agreed_price) - $paid + $reversed;

            if ($amount > $outstanding) {
                throw new BusinessRuleViolation('Le paiement ne peut pas dépasser le solde restant de l’inscription.');
            }

            return Payment::query()->create([
                'enrollment_id' => $enrollment->id,
                'payment_method_id' => (int) $attributes['payment_method_id'],
                'recorded_by' => $attributes['recorded_by'] ?? null,
                'receipt_number' => $attributes['receipt_number'] ?? (string) Str::uuid(),
                'amount' => Money::decimal($amount),
                'currency_code' => $enrollment->currency_code,
                'paid_at' => $attributes['paid_at'] ?? now(),
                'reference_number' => $attributes['reference_number'] ?? null,
                'notes' => $attributes['notes'] ?? null,
            ]);
        }, 5);
    }

    public function reverse(int $paymentId, string $amount, string $reason, ?int $recordedBy = null): PaymentReversal
    {
        return DB::transaction(function () use ($paymentId, $amount, $reason, $recordedBy): PaymentReversal {
            $initial = Payment::query()->findOrFail($paymentId);
            Enrollment::query()->lockForUpdate()->findOrFail($initial->enrollment_id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($paymentId);
            $amountCents = Money::cents($amount);

            if ($amountCents < 1) {
                throw new BusinessRuleViolation('Le montant du remboursement doit être positif.');
            }

            $reversed = PaymentReversal::query()->where('payment_id', $paymentId)->lockForUpdate()->get(['amount'])
                ->sum(fn (PaymentReversal $reversal): int => Money::cents($reversal->amount));
            if ($reversed + $amountCents > Money::cents($payment->amount)) {
                throw new BusinessRuleViolation('Le total des remboursements ne peut pas dépasser le paiement initial.');
            }

            return PaymentReversal::query()->create([
                'payment_id' => $payment->id,
                'recorded_by' => $recordedBy,
                'amount' => Money::decimal($amountCents),
                'reversed_at' => now(),
                'reason' => $reason,
            ]);
        }, 5);
    }
}
