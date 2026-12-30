@extends('layouts.admin')

@section('title', 'Payment receipt')
@section('heading', 'Payment receipt')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.payments.index') }}">
            <x-admin.button variant="secondary">Back to payments</x-admin.button>
        </a>
        <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
            Print receipt
        </button>
    </div>

    <x-admin.card>
        <div class="border-b border-slate-100 bg-slate-50/70 p-6 sm:p-8">
            <p class="text-xs font-bold uppercase tracking-widest text-indigo-700">Training Centre · Official receipt</p>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $item->receipt_number }}</h2>
            <p class="mt-1 text-sm text-slate-500">Payment recorded successfully.</p>
        </div>
        <dl class="grid gap-x-8 gap-y-6 p-6 sm:grid-cols-2 sm:p-8">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Student</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ $item->enrollment->student->first_name }} {{ $item->enrollment->student->last_name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Course / group</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ $item->enrollment->trainingGroup->course->name }} · {{ $item->enrollment->trainingGroup->code }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Amount paid</dt>
                <dd class="mt-1 text-lg font-bold text-slate-900">{{ $item->currency_code }} {{ number_format((float) $item->amount, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Date and method</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ $item->paid_at->format('M j, Y H:i') }} · {{ $item->paymentMethod->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Reference</dt>
                <dd class="mt-1 text-slate-700">{{ $item->reference_number ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Recorded by</dt>
                <dd class="mt-1 text-slate-700">{{ $item->recorder?->name ?: '—' }}</dd>
            </div>
        </dl>

        @if ($item->reversals->isNotEmpty())
            <div class="border-t border-slate-100 p-6 sm:px-8">
                <h3 class="font-semibold text-slate-900">Reversals</h3>
                <ul class="mt-3 space-y-2">
                    @foreach ($item->reversals as $reversal)
                        <li class="text-sm text-slate-600">
                            {{ $reversal->currency_code ?? $item->currency_code }} {{ number_format((float) $reversal->amount, 2) }}
                            · {{ $reversal->reason }} · {{ $reversal->reversed_at->format('M j, Y') }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-admin.card>

    @if ($item->reversals->sum('amount') < $item->amount)
        <x-admin.card class="mt-6">
            <form method="POST" action="{{ route('admin.payments.reverse', $item) }}" class="grid gap-4 p-5 sm:grid-cols-3">
                @csrf
                <div class="sm:col-span-3">
                    <h3 class="font-semibold text-slate-900">Record a refund or reversal</h3>
                    <p class="mt-1 text-sm text-slate-500">Use this only if you need to return some or all of this payment.</p>
                </div>
                <x-admin.input name="amount" label="Amount ({{ $item->currency_code }})" type="number" min="0.01" step="0.01" required />
                <div class="sm:col-span-2">
                    <x-admin.input name="reason" label="Reason" required />
                </div>
                <div class="sm:col-span-3 flex justify-end">
                    <x-admin.button variant="secondary" type="submit">Record reversal</x-admin.button>
                </div>
            </form>
        </x-admin.card>
    @endif
@endsection
