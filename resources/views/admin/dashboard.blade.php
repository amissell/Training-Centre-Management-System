@extends('layouts.admin')

@section('title', 'Tableau de bord administrateur')
@section('heading', 'Tableau de bord')
@section('page-description', 'Vue d’ensemble du centre, de l’activité des apprenants et de la situation financière.')

@section('content')
    @php($greeting = now()->hour < 12 ? 'Bonjour' : (now()->hour < 17 ? 'Bon après-midi' : 'Bonsoir'))

    <div class="mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-700">Vue d’ensemble du centre</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-slate-950">{{ $greeting }}</h2>
            <p class="mt-1 max-w-2xl text-sm text-slate-500">Les totaux en MAD correspondent aux paiements reçus moins les remboursements sur la période sélectionnée.</p>
        </div>
        <form class="rounded-2xl border border-slate-200 bg-white p-3 shadow-sm shadow-slate-200/40" method="GET" action="{{ route('admin.dashboard') }}" aria-label="Filtrer la période du tableau de bord">
            <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <x-admin.input name="from" label="Du" type="date" :value="$from" required />
                <x-admin.input name="to" label="Au" type="date" :value="$to" required />
                <x-admin.button type="submit" class="w-full sm:w-auto">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M7 12h10m-7 5h4"/></svg>
                    Appliquer les filtres
                </x-admin.button>
            </div>
        </form>
    </div>

    <section aria-label="Indicateurs clés du centre" class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.kpi-card label="Nombre total d’étudiants" :value="number_format($dashboard['counts']['students'])" caption="Tous les dossiers étudiants" tone="indigo" />
        <x-admin.kpi-card label="Étudiants actifs" :value="number_format($dashboard['counts']['active_students'])" caption="Actuellement actifs" tone="emerald" />
        <x-admin.kpi-card label="Nombre total de formateurs" :value="number_format($dashboard['counts']['trainers'])" caption="Dossiers des formateurs" tone="sky" />
        <x-admin.kpi-card label="Nombre total de formations" :value="number_format($dashboard['counts']['courses'])" caption="Formations disponibles" tone="indigo" />
        <x-admin.kpi-card label="Groupes de formation actifs" :value="number_format($dashboard['counts']['active_training_groups'])" caption="En cours" tone="emerald" />
        <x-admin.kpi-card label="Nombre total d’inscriptions" :value="number_format($dashboard['counts']['total_enrollments'])" caption="Toutes les inscriptions enregistrées" tone="sky" />
        <x-admin.kpi-card label="Inscriptions actives" :value="number_format($dashboard['counts']['active_enrollments'])" caption="Hors inscriptions en attente" tone="amber" />
        <x-admin.kpi-card label="Revenu net" :value="\App\Support\MadFormatter::format($dashboard['revenue'])" :caption="$from.' au '.$to" tone="emerald" />
        <x-admin.kpi-card label="Soldes restants" :value="\App\Support\MadFormatter::format($dashboard['outstanding_balances'])" caption="Inscriptions en attente et actives" tone="amber" />
        <x-admin.kpi-card label="Rémunération due aux formateurs" :value="\App\Support\MadFormatter::format($dashboard['trainer_payable'])" :caption="'Avances non affectées : '.\App\Support\MadFormatter::format($dashboard['trainer_advance_credit'])" tone="rose" />
    </section>

    <section class="mt-7" aria-labelledby="analytics-heading">
        <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 id="analytics-heading" class="text-base font-semibold text-slate-900">Analyse des performances</h2>
                <p class="mt-1 text-xs text-slate-500">Tendances mensuelles, présences et état des paiements.</p>
            </div>
            <p class="text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($from)->locale(app()->getLocale())->translatedFormat('j M Y') }} – {{ \Illuminate\Support\Carbon::parse($to)->locale(app()->getLocale())->translatedFormat('j M Y') }}</p>
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <x-admin.card title="Revenu mensuel" description="Montant reçu en MAD moins les remboursements" bodyClass="p-4 sm:p-6">
                @if (collect($dashboard['monthly_revenue'])->contains(fn (array $point): bool => $point['value'] !== '0.00'))
                    <div class="relative h-64" aria-busy="true">
                        <canvas data-admin-chart="line" data-chart-currency="MAD" data-labels="{{ json_encode(array_column($dashboard['monthly_revenue'], 'label')) }}" data-values="{{ json_encode(array_column($dashboard['monthly_revenue'], 'value')) }}" aria-label="Revenu mensuel en dirhams marocains" aria-describedby="monthly-revenue-data" role="img"></canvas>
                    </div>
                    <table id="monthly-revenue-data" class="sr-only"><caption>Revenu mensuel en MAD</caption><thead><tr><th scope="col">Mois</th><th scope="col">Revenu net</th></tr></thead><tbody>@foreach ($dashboard['monthly_revenue'] as $point)<tr><th scope="row">{{ $point['label'] }}</th><td>{{ \App\Support\MadFormatter::format($point['value']) }}</td></tr>@endforeach</tbody></table>
                @else
                    <div class="flex h-64 flex-col items-center justify-center rounded-xl bg-slate-50 px-6 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200" aria-hidden="true">—</span>
                        <p class="mt-3 text-sm font-semibold text-slate-700">Aucun revenu sur cette période</p>
                        <p class="mt-1 text-xs text-slate-500">Les paiements apparaîtront ici après leur enregistrement.</p>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Évolution des inscriptions étudiantes" description="Nouvelles inscriptions par mois" bodyClass="p-4 sm:p-6">
                @if (collect($dashboard['monthly_enrollments'])->sum('value') > 0)
                    <div class="relative h-64" aria-busy="true">
                        <canvas data-admin-chart="bar" data-labels="{{ json_encode(array_column($dashboard['monthly_enrollments'], 'label')) }}" data-values="{{ json_encode(array_column($dashboard['monthly_enrollments'], 'value')) }}" aria-label="Nombre mensuel d’inscriptions étudiantes" aria-describedby="monthly-enrollment-data" role="img"></canvas>
                    </div>
                    <table id="monthly-enrollment-data" class="sr-only"><caption>Nombre mensuel d’inscriptions étudiantes</caption><thead><tr><th scope="col">Mois</th><th scope="col">Inscriptions</th></tr></thead><tbody>@foreach ($dashboard['monthly_enrollments'] as $point)<tr><th scope="row">{{ $point['label'] }}</th><td>{{ number_format($point['value']) }}</td></tr>@endforeach</tbody></table>
                @else
                    <div class="flex h-64 flex-col items-center justify-center rounded-xl bg-slate-50 px-6 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200" aria-hidden="true">—</span>
                        <p class="mt-3 text-sm font-semibold text-slate-700">Aucune nouvelle inscription</p>
                        <p class="mt-1 text-xs text-slate-500">Les nouvelles inscriptions apparaîtront dans cette évolution.</p>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="Statistiques de présence" description="Présence aux séances sur la période sélectionnée" bodyClass="p-4 sm:p-6">
                @if (array_sum($dashboard['attendance_statistics']) > 0)
                    <div class="relative h-64" aria-busy="true">
                        <canvas data-admin-chart="doughnut" data-chart-palette="attendance" data-labels="{{ json_encode(['Présent', 'En retard', 'Absent']) }}" data-values="{{ json_encode(array_values($dashboard['attendance_statistics'])) }}" aria-label="Répartition des présences" aria-describedby="attendance-data" role="img"></canvas>
                    </div>
                    <table id="attendance-data" class="sr-only"><caption>Relevés de présence sur la période sélectionnée</caption><thead><tr><th scope="col">Statut</th><th scope="col">Relevés</th></tr></thead><tbody>@foreach ($dashboard['attendance_statistics'] as $status => $count)<tr><th scope="row">{{ match ($status) { 'present' => 'Présent', 'late' => 'En retard', 'absent' => 'Absent', 'paid' => 'Payé', 'partial' => 'Partiel', 'unpaid' => 'Impayé', default => ucfirst($status) } }}</th><td>{{ number_format($count) }}</td></tr>@endforeach</tbody></table>
                @else
                    <div class="flex h-64 flex-col items-center justify-center rounded-xl bg-slate-50 px-6 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200" aria-hidden="true">—</span>
                        <p class="mt-3 text-sm font-semibold text-slate-700">Aucune présence enregistrée</p>
                        <p class="mt-1 text-xs text-slate-500">Les données apparaîtront après le relevé des présences.</p>
                    </div>
                @endif
            </x-admin.card>

            <x-admin.card title="État des paiements" description="Soldes des inscriptions en attente et actives" bodyClass="p-4 sm:p-6">
                @if (array_sum($dashboard['payment_status_distribution']) > 0)
                    <div class="relative h-64" aria-busy="true">
                        <canvas data-admin-chart="doughnut" data-chart-palette="payments" data-labels="{{ json_encode(['Payé', 'Partiellement payé', 'Impayé']) }}" data-values="{{ json_encode(array_values($dashboard['payment_status_distribution'])) }}" aria-label="Répartition de l’état des paiements des inscriptions" aria-describedby="payment-status-data" role="img"></canvas>
                    </div>
                    <table id="payment-status-data" class="sr-only"><caption>État des paiements des inscriptions en attente et actives</caption><thead><tr><th scope="col">Statut</th><th scope="col">Inscriptions</th></tr></thead><tbody>@foreach ($dashboard['payment_status_distribution'] as $status => $count)<tr><th scope="row">{{ match ($status) { 'present' => 'Présent', 'late' => 'En retard', 'absent' => 'Absent', 'paid' => 'Payé', 'partial' => 'Partiel', 'unpaid' => 'Impayé', default => ucfirst($status) } }}</th><td>{{ number_format($count) }}</td></tr>@endforeach</tbody></table>
                @else
                    <div class="flex h-64 flex-col items-center justify-center rounded-xl bg-slate-50 px-6 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-white text-slate-400 ring-1 ring-slate-200" aria-hidden="true">—</span>
                        <p class="mt-3 text-sm font-semibold text-slate-700">Aucun solde de paiement pour le moment</p>
                        <p class="mt-1 text-xs text-slate-500">Les inscriptions seront regroupées ici selon l’état des paiements.</p>
                    </div>
                @endif
            </x-admin.card>
        </div>
    </section>

    <section class="mt-7 grid gap-4 xl:grid-cols-2" aria-label="Activité récente">
        <x-admin.card title="Inscriptions récentes" description="Les dernières inscriptions d’étudiants" bodyClass="p-0">
            @if ($dashboard['recent_enrollments']->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-500">Aucune inscription n’a été enregistrée.</p>
            @else
                <x-admin.table caption="Inscriptions récentes avec étudiant, groupe, date et statut">
                    <thead class="bg-slate-50/80 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500"><tr><th scope="col" class="px-5 py-3.5">Étudiant</th><th scope="col" class="px-5 py-3.5">Groupe</th><th scope="col" class="px-5 py-3.5">Inscrit le</th><th scope="col" class="px-5 py-3.5">Statut</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dashboard['recent_enrollments'] as $enrollment)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-slate-800">{{ $enrollment->student->first_name }} {{ $enrollment->student->last_name }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ $enrollment->trainingGroup->code }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-500">{{ $enrollment->enrolled_at->locale(app()->getLocale())->translatedFormat('j M Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5"><x-admin.status-badge :status="$enrollment->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-admin.table>
            @endif
        </x-admin.card>

        <x-admin.card title="Paiements récents" description="Derniers paiements étudiants enregistrés en MAD" bodyClass="p-0">
            @if ($dashboard['recent_payments']->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-500">Aucun paiement en MAD n’a été enregistré.</p>
            @else
                <x-admin.table caption="Paiements récents avec étudiant, montant, mode et date">
                    <thead class="bg-slate-50/80 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500"><tr><th scope="col" class="px-5 py-3.5">Étudiant</th><th scope="col" class="px-5 py-3.5">Montant</th><th scope="col" class="px-5 py-3.5">Mode de paiement</th><th scope="col" class="px-5 py-3.5">Payé</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dashboard['recent_payments'] as $payment)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-slate-800">{{ $payment->enrollment->student->first_name }} {{ $payment->enrollment->student->last_name }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-slate-800">{{ \App\Support\MadFormatter::format($payment->amount, $payment->currency_code) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ match ($payment->paymentMethod->code) { 'cash' => 'Espèces', 'bank_transfer' => 'Virement bancaire', 'other' => 'Autre', default => $payment->paymentMethod->name } }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-slate-500">{{ $payment->paid_at->locale(app()->getLocale())->translatedFormat('j M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-admin.table>
            @endif
        </x-admin.card>
    </section>

    <section class="mt-4" aria-label="Prochaines séances de formation">
        <x-admin.card title="Prochaines séances de formation" description="Prévues dans les sept prochains jours" bodyClass="p-0">
            @if ($dashboard['upcoming_sessions']->isEmpty())
                <div class="px-5 py-8 text-center">
                    <p class="text-sm font-medium text-slate-700">Aucune séance prévue pour le moment</p>
                    <p class="mt-1 text-xs text-slate-500">Les prochaines séances apparaîtront ici une fois planifiées.</p>
                </div>
            @else
                <x-admin.table caption="Prochaines séances avec date, formation, formateur et salle">
                    <thead class="bg-slate-50/80 text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-500"><tr><th scope="col" class="px-5 py-3.5">Date et heure</th><th scope="col" class="px-5 py-3.5">Formation et groupe</th><th scope="col" class="px-5 py-3.5">Formateur</th><th scope="col" class="px-5 py-3.5">Salle</th><th scope="col" class="px-5 py-3.5">Statut</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($dashboard['upcoming_sessions'] as $session)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3.5 font-medium text-slate-800">{{ $session->starts_at->locale(app()->getLocale())->translatedFormat('j M Y · H:i') }}</td>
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
