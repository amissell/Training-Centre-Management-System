<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DashboardFilterRequest;
use App\Services\DashboardMetricsService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardFilterRequest $request, DashboardMetricsService $metrics): View
    {
        $validated = $request->validated();
        $today = CarbonImmutable::now(config('app.timezone'));
        $from = isset($validated['from'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['from'], config('app.timezone'))
            : $today->subMonths(11)->startOfMonth();
        $to = isset($validated['to'])
            ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['to'], config('app.timezone'))
            : $today->endOfMonth();

        return view('admin.dashboard', [
            'dashboard' => $metrics->build($from, $to),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]);
    }
}
