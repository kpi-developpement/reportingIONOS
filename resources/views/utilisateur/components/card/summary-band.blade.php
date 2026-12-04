{{-- Bloc montants de la période : total cumulé (compteur à rouleaux), tendance, brut / écart,
     anneau de répartition + pastilles, et les 12 barres des mois (cliquables). Suit la période. --}}
@props(['totals', 'months' => [], 'year' => null])
@php
    $sum = array_sum(array_column($totals, 'net'));
    $sumBrut = array_sum(array_column($totals, 'brut'));
@endphp
<section {{ $attributes->merge(['class' => 'u-kpi u-reveal']) }} data-u-summary data-u-border-glow aria-label="Résumé de la période">
    <span class="u-border-glow" aria-hidden="true"></span>
    <span class="u-kpi__orb u-kpi__orb--1" aria-hidden="true"></span>
    <span class="u-kpi__orb u-kpi__orb--2" aria-hidden="true"></span>

    <header class="u-kpi__head">
        <span class="u-kpi__eyebrow">
            <span class="u-kpi__eyebrow-icon" aria-hidden="true"><i class="fa-solid fa-sack-dollar"></i></span>
            Total net cumulé · <span data-u-summary-period>{{ $totals[0]['periodLabel'] ?? '' }}</span>
        </span>
        <x-ui::text.trend data-u-summary-trend />
    </header>

    <div class="u-kpi__body">
        <div class="u-kpi__main">
            {{-- --n = nombre de caractères du montant : la taille du chiffre s'adapte à la largeur dispo --}}
            <div class="u-kpi__amount" style="--n: {{ mb_strlen(number_format($sum, 2, ',', ' ')) }}">
                <x-ui::text.odometer :value="$sum" data-u-summary-net />
            </div>
            <dl class="u-kpi__facts">
                <div><dt>Total brut</dt><dd><x-ui::text.money :value="$sumBrut" data-u-summary-brut /></dd></div>
                <div><dt>Écart brut − net</dt><dd><x-ui::text.money :value="$sumBrut - $sum" data-u-summary-gap /></dd></div>
                <div><dt>Taux net / brut</dt><dd class="u-num" data-u-summary-rate>{{ $sumBrut > 0 ? number_format($sum / $sumBrut * 100, 1, ',', ' ') : '0,0' }} %</dd></div>
            </dl>
        </div>

        <div class="u-kpi__split">
            <x-u::chart.donut :items="array_map(fn ($t) => ['type' => $t['type'], 'value' => $t['net']], $totals)" />
            <ul class="u-kpi__legend" aria-label="Part de chaque type">
                @foreach ($totals as $t)
                    @php $pct = $sum > 0 ? $t['net'] / $sum * 100 : 0; @endphp
                    <li class="u-kpi__chip" data-type="{{ $t['type'] }}" data-u-summary-row="{{ $t['type'] }}" tabindex="0" style="--w: {{ round($pct / 100, 4) }}">
                        <span class="u-kpi__chip-dot" aria-hidden="true"></span>
                        <b>{{ $t['type'] }}</b>
                        <span class="u-num" data-u-summary-pct="{{ $t['type'] }}">{{ number_format($pct, 1, ',', ' ') }} %</span>
                        <span class="u-kpi__chip-bar" aria-hidden="true"><i></i></span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <x-u::chart.month-bars :values="$months" :year="$year" />
</section>
