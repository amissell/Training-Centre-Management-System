<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardMetricsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardMetricsService $metrics): View|RedirectResponse
    {
        $validated = $request->validate([
            'from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ]);
        $today = CarbonImmutable::now(config('app.timezone'));
        $from = isset($validated['from'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['from'], config('app.timezone'))
            : $today->startOfMonth();
        $to = isset($validated['to'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['to'], config('app.timezone'))
            : $today->endOfMonth();

        if ($to->lessThan($from)) {
            return back()->withErrors(['to' => 'The end date must be on or after the start date.']);
        }

        if ($from->diffInDays($to) > 365) {
            return back()->withErrors(['to' => 'Choose a reporting period of one year or less.']);
        }

        return view('admin.dashboard', [
            'dashboard' => $metrics->build($from, $to),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);
    }
}
