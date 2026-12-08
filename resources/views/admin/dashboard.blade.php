@extends('layouts.admin')

@section('title', 'Admin dashboard')
@section('heading', 'Dashboard')
@section('page-description', 'A live overview of your training centre, learner activity and financial health.')

@section('content')
    @php($greeting = now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening'))

    <div class="mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-700">Centre overview</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-slate-950">Good {{ $greeting }}</h2>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">Financial totals use MAD and reflect cash received less reversals during the selected period.</p>
        </div>
        <form class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm shadow-slate-200/40" method="GET" action="{{ route('admin.dashboard') }}" aria-label="Filter dashboard reporting period">
            <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <x-admin.input name="from" label="From" type="date" :value="$from" required />
                <x-admin.input name="to" label="To" type="date" :value="$to" required />
                <x-admin.button type="submit" class="w-full sm:w-auto">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M7 12h10m-7 5h4"/></svg>
                    Apply filters
                </x-admin.button>
            </div>
        </form>
    </div>

    <section aria-label="Centre key performance indicators" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.kpi-card label="Total students" :value="number_format($dashboard['counts']['students'])" caption="All student records" tone="indigo" />
        <x-admin.kpi-card label="Active students" :value="number_format($dashboard['counts']['active_students'])" caption="Currently active" tone="emerald" />
        <x-admin.kpi-card label="Total trainers" :value="number_format($dashboard['counts']['trainers'])" caption="Trainer records" tone="sky" />
        <x-admin.kpi-card label="Total courses" :value="number_format($dashboard['counts']['courses'])" caption="Available courses" tone="indigo" />
        <x-admin.kpi-card label="Active training groups" :value="number_format($dashboard['counts']['active_training_groups'])" caption="Currently running" tone="emerald" />
        <x-admin.kpi-card label="Total enrollments" :value="number_format($dashboard['counts']['total_enrollments'])" caption="All recorded enrollments" tone="sky" />
        <x-admin.kpi-card label="Active enrollments" :value="number_format($dashboard['counts']['active_enrollments'])" caption="Pending excluded" tone="amber" />
        <x-admin.kpi-card label="Net revenue" :value="\App\Support\MadFormatter::format($dashboard['revenue'])" :caption="$from.' to '.$to" tone="emerald" />
        <x-admin.kpi-card label="Outstanding balances" :value="\App\Support\MadFormatter::format($dashboard['outstanding_balances'])" caption="Pending and active enrollments" tone="amber" />
        <x-admin.kpi-card label="Trainer compensation payable" :value="\App\Support\MadFormatter::format($dashboard['trainer_payable'])" :caption="'Unallocated advances: '.\App\Support\MadFormatter::format($dashboard['trainer_advance_credit'])" tone="rose" />
    </section>

    <section class="mt-7" aria-labelledby="analytics-heading">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 id="analytics-heading" class="text-base font-semibold text-slate-900">Performance analytics</h2>
                <p class="mt-1 text-xs text-slate-500">Monthly trends, attendance and current payment standing.</p>
            </div>
            <p class="text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($from)->format('M j, Y') }} – {{ \Illuminate\Support\Carbon::parse($to)->format('M j, Y') }}</p>
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <x-admin.card title="Monthly revenue" description="MAD received less payment reversals" bodyClass="p-4 sm:p-6">
                @if (collect($dashboard['monthly_revenue'])->contains(fn (array $point): bool => $point['value'] !== '0.00'))
                    <div class="relative h-64" aria-busy="true">
                        <canvas data-admin-chart="line" data-chart-currency="MAD" data-labels="{{ json_encode(array_column($dashboard['monthly_revenue'], 'label')) }}" data-values="{{ json_encode(array_column($dashboard['monthly_revenue'], 'value')) }}" aria-label="Monthly revenue in Moroccan dirhams" aria-describedby="monthly-revenue-data" role="img"></canvas>
                    </div>
                    <table id="monthly-revenue-data" class="sr-only"><caption>Monthly revenue in MAD</caption><thead><tr><th scope="col">Month</th><th scope="col">Net revenue</th></tr></thead><tbody>@foreach ($dashboard['monthly_revenue'] as $point)<tr><th scope="row">{{ $point['label'] }}</th><td>{{ \App\Support\MadFormatter::format($point['value']) }}</td></tr>@endforeach</tbody></table>
                @else
                    <div class="flex h-64 flex-col items-center justify-center rounded-xl bg-slate-50 px-6 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200" aria-hidden="true">—</span>
                        <p class="mt-3 text-sm font-semibold text-slate-700">No revenue in this period</p>
                        <p class="mt-1 text-xs text-slate-500">Payments will appear here as they are recorded.</p>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Student enrollment trend" description="New enrollments by month" bodyClass="p-4 sm:p-6">
                @if (collect($dashboard['monthly_enrollments'])->sum('value') > 0)
                    <div class="relative h-64" aria-busy="true">
                        <canvas data-admin-chart="bar" data-labels="{{ json_encode(array_column($dashboard['monthly_enrollments'], 'label')) }}" data-values="{{ json_encode(array_column($dashboard['monthly_enrollments'], 'value')) }}" aria-label="Monthly student enrollment counts" aria-describedby="monthly-enrollment-data" role="img"></canvas>
                    </div>
                    <table id="monthly-enrollment-data" class="sr-only"><caption>Monthly student enrollment counts</caption><thead><tr><th scope="col">Month</th><th scope="col">Enrollments</th></tr></thead><tbody>@foreach ($dashboard['monthly_enrollments'] as $point)<tr><th scope="row">{{ $point['label'] }}</th><td>{{ number_format($point['value']) }}</td></tr>@endforeach</tbody></table>
                @else
                    <div class="flex h-64 flex-col items-center justify-center rounded-xl bg-slate-50 px-6 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200" aria-hidden="true">—</span>
                        <p class="mt-3 text-sm font-semibold text-slate-700">No new enrollments</p>
                        <p class="mt-1 text-xs text-slate-500">New registrations will appear in this trend.</p>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Attendance statistics" description="Session attendance during the selected period" bodyClass="p-4 sm:p-6">
                @if (array_sum($dashboard['attendance_statistics']) > 0)
                    <div class="relative h-64" aria-busy="true">
                        <canvas data-admin-chart="doughnut" data-chart-palette="attendance" data-labels="{{ json_encode(['Present', 'Late', 'Absent']) }}" data-values="{{ json_encode(array_values($dashboard['attendance_statistics'])) }}" aria-label="Attendance record distribution" aria-describedby="attendance-data" role="img"></canvas>
                    </div>
                    <table id="attendance-data" class="sr-only"><caption>Attendance records during the selected period</caption><thead><tr><th scope="col">Status</th><th scope="col">Records</th></tr></thead><tbody>@foreach ($dashboard['attendance_statistics'] as $status => $count)<tr><th scope="row">{{ ucfirst($status) }}</th><td>{{ number_format($count) }}</td></tr>@endforeach</tbody></table>
                @else
                    <div class="flex h-64 flex-col items-center justify-center rounded-xl bg-slate-50 px-6 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200" aria-hidden="true">—</span>
                        <p class="mt-3 text-sm font-semibold text-slate-700">No attendance recorded</p>
                        <p class="mt-1 text-xs text-slate-500">Attendance data will appear after sessions are marked.</p>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Payment status" description="Balances for pending and active enrollments" bodyClass="p-4 sm:p-6">
                @if (array_sum($dashboard['payment_status_distribution']) > 0)
                    <div class="relative h-64" aria-busy="true">
                        <canvas data-admin-chart="doughnut" data-chart-palette="payments" data-labels="{{ json_encode(['Paid', 'Partially paid', 'Unpaid']) }}" data-values="{{ json_encode(array_values($dashboard['payment_status_distribution'])) }}" aria-label="Enrollment payment status distribution" aria-describedby="payment-status-data" role="img"></canvas>
                    </div>
                    <table id="payment-status-data" class="sr-only"><caption>Payment standing for pending and active enrollments</caption><thead><tr><th scope="col">Status</th><th scope="col">Enrollments</th></tr></thead><tbody>@foreach ($dashboard['payment_status_distribution'] as $status => $count)<tr><th scope="row">{{ ucfirst($status) }}</th><td>{{ number_format($count) }}</td></tr>@endforeach</tbody></table>
                @else
                    <div class="flex h-64 flex-col items-center justify-center rounded-xl bg-slate-50 px-6 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200" aria-hidden="true">—</span>
                        <p class="mt-3 text-sm font-semibold text-slate-700">No payment balances yet</p>
                        <p class="mt-1 text-xs text-slate-500">Enrollments will be grouped here by payment progress.</p>
                    </div>
                @endif
            </x-admin.card>
        </div>
    </section>

    <section class="mt-7 grid gap-4 xl:grid-cols-2" aria-label="Recent activity">
        <x-admin.card title="Recent enrollments" description="The latest learner registrations" bodyClass="p-0">
            @if ($dashboard['recent_enrollments']->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-500">No enrollments have been recorded.</p>
            @else
                <x-admin.table caption="Recent enrollments with student, group, date and status">
                    <thead class="bg-slate-50/80 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500"><tr><th scope="col" class="px-5 py-3.5">Student</th><th scope="col" class="px-5 py-3.5">Group</th><th scope="col" class="px-5 py-3.5">Enrolled</th><th scope="col" class="px-5 py-3.5">Status</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dashboard['recent_enrollments'] as $enrollment)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-slate-800">{{ $enrollment->student->first_name }} {{ $enrollment->student->last_name }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ $enrollment->trainingGroup->code }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-500">{{ $enrollment->enrolled_at->format('M j, Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5"><x-admin.status-badge :status="$enrollment->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-admin.table>
            @endif
        </x-admin.card>

        <x-admin.card title="Recent payments" description="Latest student payments recorded in MAD" bodyClass="p-0">
            @if ($dashboard['recent_payments']->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-500">No MAD payments have been recorded.</p>
            @else
                <x-admin.table caption="Recent payments with student, amount, method and date">
                    <thead class="bg-slate-50/80 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500"><tr><th scope="col" class="px-5 py-3.5">Student</th><th scope="col" class="px-5 py-3.5">Amount</th><th scope="col" class="px-5 py-3.5">Method</th><th scope="col" class="px-5 py-3.5">Paid</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dashboard['recent_payments'] as $payment)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-slate-800">{{ $payment->enrollment->student->first_name }} {{ $payment->enrollment->student->last_name }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-slate-800">{{ \App\Support\MadFormatter::format($payment->amount, $payment->currency_code) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ $payment->paymentMethod->name }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-500">{{ $payment->paid_at->format('M j, Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-admin.table>
            @endif
        </x-admin.card>
    </section>

    <section class="mt-4" aria-label="Upcoming training sessions">
        <x-admin.card title="Upcoming training sessions" description="Scheduled in the next seven days" bodyClass="p-0">
            @if ($dashboard['upcoming_sessions']->isEmpty())
                <div class="px-5 py-8 text-center">
                    <p class="text-sm font-medium text-slate-700">Nothing on the schedule yet</p>
                    <p class="mt-1 text-xs text-slate-500">Upcoming sessions will appear here once they are scheduled.</p>
                </div>
            @else
                <x-admin.table caption="Upcoming sessions with date, course, trainer and classroom">
                    <thead class="bg-slate-50/80 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500"><tr><th scope="col" class="px-5 py-3.5">Date and time</th><th scope="col" class="px-5 py-3.5">Course and group</th><th scope="col" class="px-5 py-3.5">Trainer</th><th scope="col" class="px-5 py-3.5">Classroom</th><th scope="col" class="px-5 py-3.5">Status</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dashboard['upcoming_sessions'] as $session)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-slate-800">{{ $session->starts_at->format('M j, Y · H:i') }}</td>
                                <td class="px-5 py-3.5 text-slate-700">{{ $session->trainingGroup->course->name }} <span class="text-slate-400">({{ $session->trainingGroup->code }})</span></td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ $session->trainer->first_name }} {{ $session->trainer->last_name }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ $session->classroom->name }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5"><x-admin.status-badge :status="$session->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-admin.table>
            @endif
        </x-admin.card>
    </section>
@endsection
