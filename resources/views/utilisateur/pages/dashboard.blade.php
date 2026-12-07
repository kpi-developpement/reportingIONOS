{{-- Dashboard d'une société (lecture seule).
     Structure : bandeau coloré → 01 vue d'ensemble (montants + points clés) → 02 par type
                 → 03 évolution (courbe + carte de chaleur) → 04 MT validé VF → 05 contrôle qualité.
     Données : App\Services\Utilisateur\DashboardService::build(). --}}
@extends('utilisateur.layouts.app', ['active' => $societe, 'tint' => $societe])

@section('title', 'Exports '.$societeLabel)
@section('page', 'dashboard')

@section('content')
    @php
        $grandNet = array_sum(array_column($totals, 'net'));
        $year = $defaultYear;
    @endphp

    <x-u::layout.band :societe="$societe">
        <nav class="u-band__crumbs u-rise" aria-label="Fil d'Ariane">
            <a href="{{ route('exports.choix') }}"><i class="fa-solid fa-house" aria-hidden="true"></i> Accueil</a>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            <b>{{ $societeLabel }}</b>
        </nav>
        <div class="u-band__title u-rise" style="--d: 120ms">
            <span class="u-band__emblem" aria-hidden="true"><i class="fa-solid {{ $societeIcon }}"></i></span>
            <x-ui::text.page-title :text="'Exports '.$societeLabel" />
        </div>
        <p class="u-band__sentence u-rise" style="--d: 260ms" data-u-headline>
            Sur l'année {{ $year }}, {{ $societeLabel }} totalise <b class="u-num">{{ number_format($grandNet, 2, ',', ' ') }} €</b> nets.
        </p>
        <div class="u-band__chips u-rise" style="--d: 340ms">
            <span class="u-band__chip">
                <x-ui::microinteraction.live-dot />
                @if ($lastUpdated)
                    Mis à jour le <b>{{ $lastUpdated->format('d/m/Y') }}</b> à <b>{{ $lastUpdated->format('H:i') }}</b>
                @else
                    Aucun export importé
                @endif
            </span>
            <span class="u-band__chip"><i class="fa-solid fa-file-import" aria-hidden="true"></i> <b>{{ $importCount }}</b> import(s)</span>
            <span class="u-band__chip"><i class="fa-solid fa-layer-group" aria-hidden="true"></i> {{ implode(' · ', $types) }}</span>
        </div>

        <x-slot:aside>
            <div class="u-band__panel u-rise" style="--d: 220ms">
                <div class="u-band__panel-head">
                    <span class="u-band__aside-label">Période affichée</span>
                    <x-u::input.period-picker :options="$periodOptions" />
                </div>
                <x-u::chart.year-pulse :year="$year" />
            </div>
        </x-slot:aside>
    </x-u::layout.band>

    @if (session('success'))<x-u::feedback.alert type="success" :message="session('success')" />@endif
    @if (session('error'))<x-u::feedback.alert type="error" :message="session('error')" />@endif
    @if ($errors->any())<x-u::feedback.alert type="error" :message="$errors->first()" />@endif

    {{-- 01 · Vue d'ensemble --}}
    <section class="u-bento u-overlap" id="vue-ensemble" aria-label="Vue d'ensemble">
        <x-u::card.summary-band :totals="$totals" :months="$monthTotals" :year="$year" />
        <x-u::card.insight-card :delay="120" />
    </section>

    {{-- 02 · Par type --}}
    <x-ui::text.section-title index="2" icon="fa-layer-group" title="Détail par type d'export" hint="« Voir le brut » retourne la carte" class="u-reveal" />
    <section class="u-grid-3" aria-label="Totaux par type d'export">
        @foreach ($totals as $total)
            <x-u::card.total-card :total="$total" :share="$grandNet > 0 ? $total['net'] / $grandNet * 100 : 0" :delay="$loop->index * 90" />
        @endforeach
    </section>

    {{-- 03 · Évolution --}}
    <x-ui::text.section-title index="3" icon="fa-chart-area" title="Évolution mensuelle" hint="Survolez la courbe ou la carte de chaleur" class="u-reveal" />
    <x-u::chart.evolution-chart :types="$types" :years="$chartYears" :default-year="$defaultYear" :delay="80" />
    <x-u::chart.heatmap :types="$types" :year="$defaultYear" :delay="120" />

    {{-- 04 · MT validé VF (suivi mensuel) --}}
    <x-ui::text.section-title index="4" icon="fa-circle-check" title="MT validé VF" hint="Suivi mensuel · survolez un mois" class="u-reveal" />
    <x-u::card.validation-panel :validation="$validation" :delay="80" />

    {{-- 05 · Contrôle qualité --}}
    <x-ui::text.section-title index="5" icon="fa-shield-halved" title="Contrôle qualité & Delta" hint="Dernier import de chaque type" class="u-reveal" />
    <section class="u-grid-3" aria-label="Contrôle qualité">
        @foreach ($quality as $q)
            <x-u::card.quality-card :quality="$q" :delay="$loop->index * 100" />
        @endforeach
    </section>
@endsection

@push('page-data')
    <script type="application/json" id="u-page-data">@json($clientData)</script>
@endpush
