@extends('layouts.admin')

@section('title', 'Admin dashboard')
@section('heading', 'Dashboard')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm text-slate-600">Overview of centre activity and finances.</p>
            <p class="mt-1 text-xs text-slate-500">Financial totals are limited to MAD. Revenue is cash-period revenue: payments by payment date less reversals by reversal date.</p>
        </div>
        <form class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-3" method="GET" action="{{ route('admin.dashboard') }}">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600" for="from">From</label>
                <input class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-600 focus:ring-indigo-600" id="from" name="from" type="date" value="{{ $from }}" required>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-600" for="to">To</label>
                <input class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-600 focus:ring-indigo-600" id="to" name="to" type="date" value="{{ $to }}" required>
            </div>
            <button class="rounded-lg bg-indigo-700 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-800" type="submit">Apply</button>
            @error('to') <p class="basis-full text-sm text-red-700">{{ $message }}</p> @enderror
            @error('from') <p class="basis-full text-sm text-red-700">{{ $message }}</p> @enderror
        </form>
    </div>

    <section aria-label="Centre totals" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-admin.kpi-card label="Total students" :value="number_format($dashboard['counts']['students'])" />
        <x-admin.kpi-card label="Active students" :value="number_format($dashboard['counts']['active_students'])" />
        <x-admin.kpi-card label="Total trainers" :value="number_format($dashboard['counts']['trainers'])" />
        <x-admin.kpi-card label="Total courses" :value="number_format($dashboard['counts']['courses'])" />
        <x-admin.kpi-card label="Training groups" :value="number_format($dashboard['counts']['training_groups'])" />
        <x-admin.kpi-card label="Active enrollments" :value="number_format($dashboard['counts']['active_enrollments'])" />
        <x-admin.kpi-card label="Net revenue · selected period" :value="\App\Support\MadFormatter::format($dashboard['revenue'])" :caption="$from.' to '.$to" />
        <x-admin.kpi-card label="Outstanding student balances" :value="\App\Support\MadFormatter::format($dashboard['outstanding_balances'])" caption="Pending and active enrollments" />
        <x-admin.kpi-card label="Trainer compensation payable" :value="\App\Support\MadFormatter::format($dashboard['trainer_payable'])" :caption="'Unallocated advances: '.\App\Support\MadFormatter::format($dashboard['trainer_advance_credit'])" />
    </section>

    <section class="mt-6 grid gap-6 xl:grid-cols-2" aria-label="Reporting charts">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div><h2 class="font-semibold">Revenue over time</h2><p class="mt-1 text-xs text-slate-500">Net MAD cash activity per day</p></div>
                <span class="text-sm font-semibold">{{ \App\Support\MadFormatter::format($dashboard['revenue']) }}</span>
            </div>
            <div class="mt-5 overflow-x-auto pb-2">
                <div class="flex h-44 min-w-max items-end gap-1 border-b border-slate-200 px-1" aria-hidden="true">
                    @foreach ($dashboard['revenue_chart'] as $point)
                        <div class="flex h-full w-6 flex-col items-center justify-end" title="{{ $point['day'] }}: {{ \App\Support\MadFormatter::format($point['value']) }}">
                            <div class="w-3 rounded-t {{ $point['negative'] ? 'bg-rose-500' : 'bg-indigo-600' }}" style="height: {{ $point['height'] }}%"></div>
                            <span class="mt-1 text-[9px] text-slate-500">{{ $loop->first || $loop->last || $loop->iteration % 5 === 0 ? $point['label'] : '' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <table class="sr-only">
                <caption>Daily net revenue in MAD for {{ $from }} through {{ $to }}</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Net revenue</th></tr></thead>
                <tbody>
                    @foreach ($dashboard['revenue_chart'] as $point)
                        <tr><th scope="row">{{ $point['day'] }}</th><td>{{ \App\Support\MadFormatter::format($point['value']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div><h2 class="font-semibold">Enrollment statistics</h2><p class="mt-1 text-xs text-slate-500">Enrollments created per day</p></div>
                <div class="flex flex-wrap gap-2 text-xs text-slate-600">
                    @foreach ($dashboard['enrollment_statuses'] as $status => $count)
                        <span class="rounded-full bg-slate-100 px-2 py-1">{{ ucfirst($status) }}: {{ number_format($count) }}</span>
                    @endforeach
                </div>
            </div>
            <div class="mt-5 overflow-x-auto pb-2">
                <div class="flex h-44 min-w-max items-end gap-1 border-b border-slate-200 px-1" aria-hidden="true">
                    @foreach ($dashboard['enrollment_chart'] as $point)
                        <div class="flex h-full w-6 flex-col items-center justify-end" title="{{ $point['day'] }}: {{ $point['value'] }} enrollments">
                            <div class="w-3 rounded-t bg-emerald-600" style="height: {{ $point['height'] }}%"></div>
                            <span class="mt-1 text-[9px] text-slate-500">{{ $loop->first || $loop->last || $loop->iteration % 5 === 0 ? $point['label'] : '' }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <table class="sr-only">
                <caption>Daily enrollment counts for {{ $from }} through {{ $to }}</caption>
                <thead><tr><th scope="col">Date</th><th scope="col">Enrollments</th></tr></thead>
                <tbody>
                    @foreach ($dashboard['enrollment_chart'] as $point)
                        <tr><th scope="row">{{ $point['day'] }}</th><td>{{ $point['value'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </article>
    </section>

    <section class="mt-6 grid gap-6 xl:grid-cols-2">
        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4"><h2 class="font-semibold">Recent enrollments</h2></div>
            @if ($dashboard['recent_enrollments']->isEmpty())
                <p class="p-5 text-sm text-slate-500">No enrollments have been recorded.</p>
            @else
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Student</th><th class="px-5 py-3">Group</th><th class="px-5 py-3">Enrolled</th><th class="px-5 py-3">Status</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dashboard['recent_enrollments'] as $enrollment)
                            <tr><td class="px-5 py-3 font-medium">{{ $enrollment->student->first_name }} {{ $enrollment->student->last_name }}</td><td class="px-5 py-3">{{ $enrollment->trainingGroup->code }}</td><td class="px-5 py-3 whitespace-nowrap">{{ $enrollment->enrolled_at->format('M j, Y') }}</td><td class="px-5 py-3 capitalize">{{ $enrollment->status }}</td></tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
        </article>

        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4"><h2 class="font-semibold">Recent MAD payments</h2></div>
            @if ($dashboard['recent_payments']->isEmpty())
                <p class="p-5 text-sm text-slate-500">No MAD payments have been recorded.</p>
            @else
                <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Student</th><th class="px-5 py-3">Amount</th><th class="px-5 py-3">Method</th><th class="px-5 py-3">Paid</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dashboard['recent_payments'] as $payment)
                            <tr><td class="px-5 py-3 font-medium">{{ $payment->enrollment->student->first_name }} {{ $payment->enrollment->student->last_name }}</td><td class="px-5 py-3 whitespace-nowrap">{{ \App\Support\MadFormatter::format($payment->amount, $payment->currency_code) }}</td><td class="px-5 py-3">{{ $payment->paymentMethod->name }}</td><td class="px-5 py-3 whitespace-nowrap">{{ $payment->paid_at->format('M j, Y') }}</td></tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
        </article>
    </section>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="font-semibold">Upcoming training sessions</h2><p class="mt-1 text-xs text-slate-500">Scheduled in the next seven days</p></div>
        @if ($dashboard['upcoming_sessions']->isEmpty())
            <p class="p-5 text-sm text-slate-500">No upcoming sessions are scheduled.</p>
        @else
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Date and time</th><th class="px-5 py-3">Course / group</th><th class="px-5 py-3">Trainer</th><th class="px-5 py-3">Classroom</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($dashboard['upcoming_sessions'] as $session)
                        <tr><td class="px-5 py-3 whitespace-nowrap">{{ $session->starts_at->format('M j, Y · H:i') }}</td><td class="px-5 py-3">{{ $session->trainingGroup->course->name }} <span class="text-slate-500">({{ $session->trainingGroup->code }})</span></td><td class="px-5 py-3">{{ $session->trainer->first_name }} {{ $session->trainer->last_name }}</td><td class="px-5 py-3">{{ $session->classroom->name }}</td></tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
@endsection
