<?php

namespace App\Services;

use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /** @return array{title:string, columns:list<string>, rows:LengthAwarePaginator|Collection} */
    public function page(string $report, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $definition = $this->definition($report, $from, $to);
        $definition['rows'] = $definition['query'] instanceof Collection
            ? $definition['query']
            : $definition['query']->paginate(25)->withQueryString();

        if ($definition['rows'] instanceof LengthAwarePaginator) {
            $definition['rows']->setCollection($definition['rows']->getCollection()->map(
                fn (object $row): object => (object) array_diff_key((array) $row, ['id' => true]),
            ));
        }

        unset($definition['query']);

        return $definition;
    }

    /** @param callable(list<mixed>):void $writeRow */
    public function eachRow(string $report, CarbonImmutable $from, CarbonImmutable $to, callable $writeRow): void
    {
        $definition = $this->definition($report, $from, $to);
        $query = $definition['query'];

        if ($query instanceof Collection) {
            foreach ($query as $row) {
                $writeRow(array_values(array_diff_key((array) $row, ['id' => true])));
            }

            return;
        }

        [$column, $alias] = $this->chunkKey($report);
        $query->chunkById(500, function (Collection $rows) use ($writeRow): void {
            foreach ($rows as $row) {
                $writeRow(array_values(array_diff_key((array) $row, ['id' => true])));
            }
        }, $column, $alias);
    }

    /** @return array{title:string, columns:list<string>, query:Builder|Collection} */
    private function definition(string $report, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return match ($report) {
            'registrations' => [
                'title' => 'Inscriptions des étudiants',
                'columns' => ['Étudiant', 'E-mail', 'Téléphone', 'Statut', 'Date d’inscription'],
                'query' => DB::table('students')->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
                    ->selectRaw("id, CONCAT(first_name, ' ', last_name) AS student, email, phone, status, created_at AS registered_at")
                    ->orderBy('id'),
            ],
            'enrollments' => [
                'title' => 'Inscriptions aux formations',
                'columns' => ['Étudiant', 'E-mail', 'Formation', 'Groupe', 'Statut', 'Prix convenu', 'Devise', 'Date d’inscription'],
                'query' => DB::table('enrollments as e')
                    ->join('students as s', 's.id', '=', 'e.student_id')
                    ->join('training_groups as g', 'g.id', '=', 'e.training_group_id')
                    ->join('courses as c', 'c.id', '=', 'g.course_id')
                    ->whereBetween('e.enrolled_at', [$from->toDateString(), $to->toDateString()])
                    ->selectRaw("e.id, CONCAT(s.first_name, ' ', s.last_name) AS student, s.email, c.name AS course, g.code AS group_code, e.status, e.agreed_price, e.currency_code, e.enrolled_at")
                    ->orderBy('e.id'),
            ],
            'revenue' => [
                'title' => 'Revenu net mensuel',
                'columns' => ['Mois', 'Encaissements bruts (MAD)', 'Remboursements (MAD)', 'Revenu net (MAD)'],
                'query' => $this->monthlyRevenue($from, $to),
            ],
            'outstanding' => [
                'title' => 'Soldes restants',
                'columns' => ['Étudiant', 'Formation', 'Groupe', 'Prix convenu', 'Paiements', 'Remboursements', 'Solde restant', 'Devise'],
                'query' => $this->outstandingBalances(),
            ],
            'attendance' => [
                'title' => 'Rapport des présences',
                'columns' => ['Début de la séance', 'Étudiant', 'Formation', 'Groupe', 'Statut'],
                'query' => DB::table('attendance_records as a')
                    ->join('training_sessions as s', 's.id', '=', 'a.training_session_id')
                    ->join('enrollments as e', 'e.id', '=', 'a.enrollment_id')
                    ->join('students as st', 'st.id', '=', 'e.student_id')
                    ->join('training_groups as g', 'g.id', '=', 'a.training_group_id')
                    ->join('courses as c', 'c.id', '=', 'g.course_id')
                    ->whereBetween('s.starts_at', [$from->startOfDay(), $to->endOfDay()])
                    ->selectRaw("a.id, s.starts_at AS session_starts_at, CONCAT(st.first_name, ' ', st.last_name) AS student, c.name AS course, g.code AS group_code, a.status")
                    ->orderBy('a.id'),
            ],
            'trainers' => [
                'title' => 'Activité des formateurs',
                'columns' => ['Formateur', 'Spécialité', 'Séances', 'Séances terminées', 'Minutes de formation réelles'],
                'query' => DB::table('trainers as t')
                    ->leftJoin('training_sessions as s', function ($join) use ($from, $to): void {
                        $join->on('s.trainer_id', '=', 't.id')->whereBetween('s.starts_at', [$from->startOfDay(), $to->endOfDay()]);
                    })
                    ->selectRaw("t.id, CONCAT(t.first_name, ' ', t.last_name) AS trainer, t.specialty, COUNT(s.id) AS sessions, SUM(CASE WHEN s.status = 'completed' THEN 1 ELSE 0 END) AS completed_sessions, COALESCE(SUM(CASE WHEN s.status = 'completed' THEN s.actual_minutes ELSE 0 END), 0) AS actual_minutes")
                    ->groupBy('t.id', 't.first_name', 't.last_name', 't.specialty')->orderBy('t.id'),
            ],
            default => throw new \InvalidArgumentException('Unknown report.'),
        };
    }

    private function monthlyRevenue(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $gross = DB::table('payments')->where('currency_code', 'MAD')->whereBetween('paid_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') AS month, SUM(amount) AS amount")
            ->groupByRaw("DATE_FORMAT(paid_at, '%Y-%m')")->pluck('amount', 'month');
        $reversals = DB::table('payment_reversals as r')->join('payments as p', 'p.id', '=', 'r.payment_id')
            ->where('p.currency_code', 'MAD')->whereBetween('r.reversed_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw("DATE_FORMAT(r.reversed_at, '%Y-%m') AS month, SUM(r.amount) AS amount")
            ->groupByRaw("DATE_FORMAT(r.reversed_at, '%Y-%m')")->pluck('amount', 'month');

        $rows = collect();
        $month = $from->startOfMonth();
        $last = $to->startOfMonth();
        while ($month->lessThanOrEqualTo($last)) {
            $key = $month->format('Y-m');
            $grossCents = Money::aggregateCents((string) ($gross->get($key) ?? '0.00'));
            $reversalCents = Money::aggregateCents((string) ($reversals->get($key) ?? '0.00'));
            $rows->push((object) [
                'month' => $month->locale(app()->getLocale())->translatedFormat('M Y'),
                'gross' => Money::decimalFromCents($grossCents),
                'reversals' => Money::decimalFromCents($reversalCents),
                'net' => Money::decimalFromCents(Money::subtractCents($grossCents, $reversalCents)),
            ]);
            $month = $month->addMonth();
        }

        return $rows;
    }

    private function outstandingBalances(): Builder
    {
        $payments = DB::table('payments')->select('enrollment_id')->selectRaw('SUM(amount) AS amount')
            ->where('currency_code', 'MAD')->groupBy('enrollment_id');
        $reversals = DB::table('payment_reversals as r')->join('payments as p', 'p.id', '=', 'r.payment_id')
            ->where('p.currency_code', 'MAD')->select('p.enrollment_id')->selectRaw('SUM(r.amount) AS amount')->groupBy('p.enrollment_id');

        return DB::table('enrollments as e')->join('students as s', 's.id', '=', 'e.student_id')
            ->join('training_groups as g', 'g.id', '=', 'e.training_group_id')->join('courses as c', 'c.id', '=', 'g.course_id')
            ->leftJoinSub($payments, 'pt', fn ($join) => $join->on('pt.enrollment_id', '=', 'e.id'))
            ->leftJoinSub($reversals, 'rt', fn ($join) => $join->on('rt.enrollment_id', '=', 'e.id'))
            ->whereIn('e.status', ['pending', 'active'])->where('e.currency_code', 'MAD')
            ->selectRaw("e.id, CONCAT(s.first_name, ' ', s.last_name) AS student, c.name AS course, g.code AS group_code, e.agreed_price, COALESCE(pt.amount, 0.00) AS payments, COALESCE(rt.amount, 0.00) AS reversals, GREATEST(e.agreed_price + COALESCE(rt.amount, 0.00) - COALESCE(pt.amount, 0.00), 0.00) AS outstanding, e.currency_code")
            ->orderBy('e.id');
    }

    /** @return array{string,string} */
    private function chunkKey(string $report): array
    {
        return match ($report) {
            'registrations' => ['students.id', 'id'],
            'enrollments' => ['e.id', 'id'],
            'outstanding' => ['e.id', 'id'],
            'attendance' => ['a.id', 'id'],
            'trainers' => ['t.id', 'id'],
            default => throw new \InvalidArgumentException('This report does not use a chunk key.'),
        };
    }
}
