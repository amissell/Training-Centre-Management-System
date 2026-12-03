<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentReversal;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainingGroup;
use App\Models\TrainingSession;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    public function __construct(private readonly TrainerPaymentService $trainerPayments) {}

    public function build(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $start = $from->startOfDay();
        $end = $to->endOfDay();
        $days = collect(CarbonPeriod::create($start->startOfDay(), '1 day', $to->startOfDay()))
            ->map(fn ($day): string => $day->format('Y-m-d'));

        $revenueByDay = array_fill_keys($days->all(), '0');
        $paymentsByDay = Payment::query()->where('currency_code', 'MAD')
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('DATE(paid_at) AS day, SUM(amount) AS amount')
            ->groupByRaw('DATE(paid_at)')->get();
        foreach ($paymentsByDay as $row) {
            $revenueByDay[$row->day] = Money::aggregateCents((string) $row->amount);
        }

        $reversalsByDay = PaymentReversal::query()->whereBetween('reversed_at', [$start, $end])
            ->whereHas('payment', fn ($query) => $query->where('currency_code', 'MAD'))
            ->selectRaw('DATE(reversed_at) AS day, SUM(amount) AS amount')
            ->groupByRaw('DATE(reversed_at)')->get();
        foreach ($reversalsByDay as $row) {
            $revenueByDay[$row->day] = Money::subtractCents(
                $revenueByDay[$row->day] ?? '0',
                Money::aggregateCents((string) $row->amount),
            );
        }

        $enrollmentRows = Enrollment::query()->whereBetween('enrolled_at', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('enrolled_at AS day, status, COUNT(*) AS total')
            ->groupBy('enrolled_at', 'status')->get();
        $enrollmentsByDay = array_fill_keys($days->all(), '0');
        $enrollmentStatuses = [];
        foreach ($enrollmentRows as $row) {
            $enrollmentsByDay[$row->day] = Money::addCents($enrollmentsByDay[$row->day], (int) $row->total);
            $enrollmentStatuses[$row->status] = ($enrollmentStatuses[$row->status] ?? 0) + (int) $row->total;
        }

        $trainerSummary = $this->trainerPayments->aggregateSummary('MAD');

        return [
            'counts' => [
                'students' => Student::query()->count(),
                'active_students' => Student::query()->where('status', 'active')->count(),
                'trainers' => Trainer::query()->count(),
                'courses' => Course::query()->count(),
                'training_groups' => TrainingGroup::query()->count(),
                'active_enrollments' => Enrollment::query()->where('status', 'active')->count(),
            ],
            'revenue' => Money::decimalFromCents(array_reduce(
                $revenueByDay,
                fn (string $total, string $value): string => Money::addCents($total, $value),
                '0',
            )),
            'outstanding_balances' => Money::decimalFromCents($this->outstandingBalanceCents()),
            'trainer_payable' => $trainerSummary['remaining_balance'],
            'trainer_advance_credit' => $trainerSummary['advance_credit'],
            'currency_code' => 'MAD',
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'revenue_chart' => $this->chartSeries($revenueByDay, true),
            'enrollment_chart' => $this->chartSeries($enrollmentsByDay),
            'enrollment_statuses' => $enrollmentStatuses,
            'recent_enrollments' => Enrollment::query()->with(['student', 'trainingGroup.course'])
                ->latest('enrolled_at')->latest('id')->limit(8)->get(),
            'recent_payments' => Payment::query()->with([
                'paymentMethod', 'enrollment.student', 'enrollment.trainingGroup.course',
            ])->where('currency_code', 'MAD')->latest('paid_at')->latest('id')->limit(8)->get(),
            'upcoming_sessions' => TrainingSession::query()->with(['trainingGroup.course', 'trainer', 'classroom'])
                ->where('status', 'scheduled')->where('starts_at', '>=', now())
                ->where('starts_at', '<=', now()->addDays(7))->orderBy('starts_at')->limit(8)->get(),
        ];
    }

    private function outstandingBalanceCents(): string
    {
        $payments = DB::table('payments')->select('enrollment_id')
            ->selectRaw('SUM(amount) AS amount')->where('currency_code', 'MAD')->groupBy('enrollment_id');
        $reversals = DB::table('payment_reversals as r')->join('payments as p', 'p.id', '=', 'r.payment_id')
            ->where('p.currency_code', 'MAD')->select('p.enrollment_id')
            ->selectRaw('SUM(r.amount) AS amount')->groupBy('p.enrollment_id');

        $row = DB::table('enrollments as e')
            ->leftJoinSub($payments, 'payment_totals', fn ($join) => $join->on('payment_totals.enrollment_id', '=', 'e.id'))
            ->leftJoinSub($reversals, 'reversal_totals', fn ($join) => $join->on('reversal_totals.enrollment_id', '=', 'e.id'))
            ->whereIn('e.status', ['pending', 'active'])->where('e.currency_code', 'MAD')
            ->selectRaw('SUM(GREATEST(e.agreed_price + COALESCE(reversal_totals.amount, 0.00) - COALESCE(payment_totals.amount, 0.00), 0.00)) AS balance')
            ->first();

        return Money::aggregateCents((string) ($row->balance ?? '0.00'));
    }

    /** @param array<string, string> $values */
    private function chartSeries(array $values, bool $money = false): Collection
    {
        $max = '0';
        foreach ($values as $value) {
            $absolute = Money::compareCents($value, '0') < 0 ? Money::subtractCents('0', $value) : $value;
            if (Money::compareCents($absolute, $max) > 0) {
                $max = $absolute;
            }
        }
        $max = Money::compareCents($max, '1') < 0 ? '1' : $max;

        return collect($values)->map(function (string $value, string $day) use ($max, $money): array {
            return [
                'day' => $day,
                'label' => CarbonImmutable::parse($day)->format('M j'),
                'value' => $money ? Money::decimalFromCents($value) : $value,
                'height' => max(1, Money::percentageOf($value, $max)),
                'negative' => Money::compareCents($value, '0') < 0,
            ];
        })->values();
    }
}
