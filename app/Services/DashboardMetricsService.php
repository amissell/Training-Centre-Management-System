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
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    public function __construct(private readonly TrainerPaymentService $trainerPayments) {}

    public function build(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $start = $from->startOfDay();
        $end = $to->endOfDay();
        $months = $this->monthBuckets($from, $to);

        $revenueByMonth = array_fill_keys(array_keys($months), '0');
        $paymentsByMonth = Payment::query()->where('currency_code', 'MAD')
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') AS month, SUM(amount) AS amount")
            ->groupByRaw("DATE_FORMAT(paid_at, '%Y-%m')")->get();
        foreach ($paymentsByMonth as $row) {
            $revenueByMonth[$row->month] = Money::aggregateCents((string) $row->amount);
        }

        $reversalsByMonth = PaymentReversal::query()->whereBetween('reversed_at', [$start, $end])
            ->whereHas('payment', fn ($query) => $query->where('currency_code', 'MAD'))
            ->selectRaw("DATE_FORMAT(reversed_at, '%Y-%m') AS month, SUM(amount) AS amount")
            ->groupByRaw("DATE_FORMAT(reversed_at, '%Y-%m')")->get();
        foreach ($reversalsByMonth as $row) {
            $revenueByMonth[$row->month] = Money::subtractCents(
                $revenueByMonth[$row->month] ?? '0',
                Money::aggregateCents((string) $row->amount),
            );
        }

        $enrollmentCounts = Enrollment::query()->whereBetween('enrolled_at', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("DATE_FORMAT(enrolled_at, '%Y-%m') AS month, COUNT(*) AS total")
            ->groupByRaw("DATE_FORMAT(enrolled_at, '%Y-%m')")->pluck('total', 'month');

        $monthlyRevenue = [];
        $monthlyEnrollments = [];
        foreach ($months as $key => $month) {
            $monthlyRevenue[] = [
                'month' => $key,
                'label' => $month['label'],
                'value' => Money::decimalFromCents($revenueByMonth[$key]),
            ];
            $monthlyEnrollments[] = [
                'month' => $key,
                'label' => $month['label'],
                'value' => (int) ($enrollmentCounts->get($key) ?? 0),
            ];
        }

        $attendanceStatistics = array_fill_keys(['present', 'late', 'absent'], 0);
        $attendanceRows = DB::table('attendance_records')
            ->join('training_sessions', 'training_sessions.id', '=', 'attendance_records.training_session_id')
            ->whereBetween('training_sessions.starts_at', [$start, $end])
            ->select('attendance_records.status')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('attendance_records.status')->get();
        foreach ($attendanceRows as $row) {
            $attendanceStatistics[$row->status] = (int) $row->total;
        }

        $paymentStatusDistribution = $this->paymentStatusDistribution();
        $trainerSummary = $this->trainerPayments->aggregateSummary('MAD');

        return [
            'counts' => [
                'students' => Student::query()->count(),
                'active_students' => Student::query()->where('status', 'active')->count(),
                'trainers' => Trainer::query()->count(),
                'courses' => Course::query()->count(),
                'active_training_groups' => TrainingGroup::query()->where('status', 'active')->count(),
                'total_enrollments' => Enrollment::query()->count(),
                'active_enrollments' => Enrollment::query()->where('status', 'active')->count(),
            ],
            'revenue' => Money::decimalFromCents(array_reduce(
                $revenueByMonth,
                fn (string $total, string $value): string => Money::addCents($total, $value),
                '0',
            )),
            'outstanding_balances' => Money::decimalFromCents($this->outstandingBalanceCents()),
            'trainer_payable' => $trainerSummary['remaining_balance'],
            'trainer_advance_credit' => $trainerSummary['advance_credit'],
            'currency_code' => 'MAD',
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'monthly_revenue' => $monthlyRevenue,
            'monthly_enrollments' => $monthlyEnrollments,
            'attendance_statistics' => $attendanceStatistics,
            'payment_status_distribution' => $paymentStatusDistribution,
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

    /** @return array<string, array{label: string}> */
    private function monthBuckets(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $months = [];
        $month = $from->startOfMonth();
        $lastMonth = $to->startOfMonth();

        while ($month->lessThanOrEqualTo($lastMonth)) {
            $months[$month->format('Y-m')] = ['label' => $month->locale(app()->getLocale())->translatedFormat('M Y')];
            $month = $month->addMonth();
        }

        return $months;
    }

    /** @return array{paid: int, partial: int, unpaid: int} */
    private function paymentStatusDistribution(): array
    {
        $row = DB::query()->fromSub($this->financialBalanceRows(), 'balances')
            ->selectRaw('SUM(CASE WHEN outstanding <= 0 THEN 1 ELSE 0 END) AS paid')
            ->selectRaw('SUM(CASE WHEN outstanding > 0 AND net_paid > 0 THEN 1 ELSE 0 END) AS partial')
            ->selectRaw('SUM(CASE WHEN outstanding > 0 AND net_paid <= 0 THEN 1 ELSE 0 END) AS unpaid')
            ->first();

        return [
            'paid' => (int) ($row->paid ?? 0),
            'partial' => (int) ($row->partial ?? 0),
            'unpaid' => (int) ($row->unpaid ?? 0),
        ];
    }

    private function outstandingBalanceCents(): string
    {
        $row = DB::query()->fromSub($this->financialBalanceRows(), 'balances')
            ->selectRaw('SUM(GREATEST(outstanding, 0.00)) AS balance')->first();

        return Money::aggregateCents((string) ($row->balance ?? '0.00'));
    }

    private function financialBalanceRows(): Builder
    {
        $payments = DB::table('payments')->select('enrollment_id')
            ->selectRaw('SUM(amount) AS amount')->where('currency_code', 'MAD')->groupBy('enrollment_id');
        $reversals = DB::table('payment_reversals as r')->join('payments as p', 'p.id', '=', 'r.payment_id')
            ->where('p.currency_code', 'MAD')->select('p.enrollment_id')
            ->selectRaw('SUM(r.amount) AS amount')->groupBy('p.enrollment_id');

        return DB::table('enrollments as e')
            ->leftJoinSub($payments, 'payment_totals', fn ($join) => $join->on('payment_totals.enrollment_id', '=', 'e.id'))
            ->leftJoinSub($reversals, 'reversal_totals', fn ($join) => $join->on('reversal_totals.enrollment_id', '=', 'e.id'))
            ->whereIn('e.status', ['pending', 'active'])->where('e.currency_code', 'MAD')
            ->select('e.id')
            ->selectRaw('e.agreed_price + COALESCE(reversal_totals.amount, 0.00) - COALESCE(payment_totals.amount, 0.00) AS outstanding')
            ->selectRaw('COALESCE(payment_totals.amount, 0.00) - COALESCE(reversal_totals.amount, 0.00) AS net_paid');
    }
}
