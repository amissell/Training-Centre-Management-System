@extends('layouts.admin')

@section('title', 'Reçu de paiement')
@section('heading', 'Reçu de paiement')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.payments.index') }}">
            <x-admin.button variant="secondary">Retour aux paiements</x-admin.button>
        </a>
        <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
            Imprimer le reçu
        </button>
    </div>

    <x-admin.card>
        <div class="border-b border-slate-100 bg-slate-50/70 p-6 sm:p-8">
            <p class="text-xs font-bold uppercase tracking-widest text-indigo-700">Training Centre · Reçu officiel</p>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $item->receipt_number }}</h2>
            <p class="mt-1 text-sm text-slate-500">Paiement enregistré avec succès.</p>
        </div>
        <dl class="grid gap-x-8 gap-y-6 p-6 sm:grid-cols-2 sm:p-8">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Étudiant</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ $item->enrollment->student->first_name }} {{ $item->enrollment->student->last_name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Formation / group</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ $item->enrollment->trainingGroup->course->name }} · {{ $item->enrollment->trainingGroup->code }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Montant payé</dt>
                <dd class="mt-1 text-lg font-bold text-slate-900">{{ $item->currency_code }} {{ number_format((float) $item->amount, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Date et mode de paiement</dt>
                <dd class="mt-1 font-semibold text-slate-900">{{ $item->paid_at->locale(app()->getLocale())->translatedFormat('j M Y à H:i') }} · {{ match ($item->paymentMethod->code) { 'cash' => 'Espèces', 'bank_transfer' => 'Virement bancaire', 'other' => 'Autre', default => $item->paymentMethod->name } }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Référence</dt>
                <dd class="mt-1 text-slate-700">{{ $item->reference_number ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Enregistré par</dt>
                <dd class="mt-1 text-slate-700">{{ $item->recorder?->name ?: '—' }}</dd>
            </div>
        </dl>

        @if ($item->reversals->isNotEmpty())
            <div class="border-t border-slate-100 p-6 sm:px-8">
                <h3 class="font-semibold text-slate-900">Remboursements</h3>
                <ul class="mt-3 space-y-2">
                    @foreach ($item->reversals as $reversal)
                        <li class="text-sm text-slate-600">
                            {{ $reversal->currency_code ?? $item->currency_code }} {{ number_format((float) $reversal->amount, 2) }}
                            · {{ $reversal->reason }} · {{ $reversal->reversed_at->locale(app()->getLocale())->translatedFormat('j M Y') }}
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
                    <h3 class="font-semibold text-slate-900">Enregistrer un remboursement</h3>
                    <p class="mt-1 text-sm text-slate-500">À utiliser uniquement pour rembourser une partie ou la totalité de ce paiement.</p>
                </div>
                <x-admin.input name="amount" label="Montant ({{ $item->currency_code }})" type="number" min="0.01" step="0.01" required />
                <div class="sm:col-span-2">
                    <x-admin.input name="reason" label="Motif" required />
                </div>
                <div class="sm:col-span-3 flex justify-end">
                    <x-admin.button variant="secondary" type="submit">Enregistrer le remboursement</x-admin.button>
                </div>
            </form>
        </x-admin.card>
    @endif
@endsection
