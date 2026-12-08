<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use App\Models\Setting;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, ReportService $reports)
    {
        $validated = $request->validated();
        $report = $validated['report'] ?? 'registrations';
        $now = CarbonImmutable::now(config('app.timezone'));
        $period = $this->defaultPeriod();
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $validated['from'] ?? $now->subMonths($period - 1)->startOfMonth()->toDateString(), config('app.timezone'));
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $validated['to'] ?? $now->endOfMonth()->toDateString(), config('app.timezone'));
        $definition = $reports->page($report, $from, $to);

        return view('admin.reports.index', [
            ...$definition,
            'report' => $report,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'dateColumns' => ['registrations', 'enrollments', 'revenue', 'attendance', 'trainers'],
        ]);
    }

    public function export(ReportFilterRequest $request, ReportService $reports): StreamedResponse
    {
        $validated = $request->validated();
        $report = $validated['report'] ?? 'registrations';
        $now = CarbonImmutable::now(config('app.timezone'));
        $period = $this->defaultPeriod();
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $validated['from'] ?? $now->subMonths($period - 1)->startOfMonth()->toDateString(), config('app.timezone'));
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $validated['to'] ?? $now->endOfMonth()->toDateString(), config('app.timezone'));
        $definition = $reports->page($report, $from, $to);

        return response()->streamDownload(function () use ($reports, $report, $from, $to, $definition): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, $definition['columns'], ',', '"', '');
            $reports->eachRow($report, $from, $to, static function (array $values) use ($output): void {
                fputcsv($output, array_map(self::safeCsvCell(...), $values), ',', '"', '');
            });
            fclose($output);
        }, 'tcms-'.$report.'-'.$from->toDateString().'-'.$to->toDateString().'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private static function safeCsvCell(mixed $value): string
    {
        $cell = (string) ($value ?? '');
        if (preg_match('/^[\pZ\s]*[=+\-@]/u', $cell) === 1) {
            return "'".$cell;
        }

        return $cell;
    }

    private function defaultPeriod(): int
    {
        $period = (int) (Setting::query()->where('key', 'application_preferences')->first()?->value['report_default_months'] ?? 12);

        return in_array($period, [3, 6, 12], true) ? $period : 12;
    }
}
