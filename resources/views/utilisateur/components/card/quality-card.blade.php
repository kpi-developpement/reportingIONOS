{{-- Carte « Contrôle qualité & Delta » d'un type (lecture seule pour l'utilisateur).
     Verre clair + tuile icône colorée + jauge CQ circulaire + bloc Delta coloré selon le signe. --}}
@props(['quality', 'delay' => 0])
@php
    $q = $quality;
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ',');
    $cq = $q['available'] ? max(0, min(100, (float) $q['cq'])) : 0;
@endphp
<article class="u-quality u-reveal" data-type="{{ $q['type'] }}" data-u-spotlight data-u-border-glow style="--d: {{ $delay }}ms">
    <span class="u-border-glow" aria-hidden="true"></span>
    <span class="u-quality__halo" aria-hidden="true"></span>

    <header class="u-quality__head">
        <span class="u-quality__icon" aria-hidden="true"><i class="fa-solid {{ $q['icon'] }}"></i></span>
        <span class="u-quality__name">
            <b>{{ $q['type'] }}</b>
            <small>{{ $q['label'] }}</small>
        </span>
        @if ($q['available'] && $q['showCq'])
            <span class="u-quality__gauge" title="Taux de contrôle qualité : {{ $pct($q['cq']) }} %" style="--p: {{ $cq }}">
                <svg viewBox="0 0 44 44" aria-hidden="true">
                    <circle class="u-quality__gauge-track" cx="22" cy="22" r="18" pathLength="100" />
                    <circle class="u-quality__gauge-value" cx="22" cy="22" r="18" pathLength="100" />
                </svg>
                <span class="u-quality__gauge-text"><b class="u-num">{{ $pct($q['cq']) }}</b><small>% CQ</small></span>
            </span>
        @endif
    </header>

    @if ($q['available'])
        <dl class="u-quality__rows">
            <div class="u-quality__row"><dt>Total</dt><dd><x-ui::text.money :value="$q['total']" /></dd></div>
            @if ($q['showMateriel'])
                <div class="u-quality__row"><dt>Matériel</dt><dd><x-ui::text.money :value="$q['materiel']" /></dd></div>
                <div class="u-quality__row"><dt>Total − Matériel</dt><dd><x-ui::text.money :value="$q['totalMinusMateriel']" /></dd></div>
            @endif
            @if ($q['showCq'])
                <div class="u-quality__row"><dt>MT après CQ</dt><dd><x-ui::text.money :value="$q['mtApresCq']" /></dd></div>
            @endif
            <div class="u-quality__row"><dt>MT facturé</dt><dd><x-ui::text.money :value="$q['mtFacture']" /></dd></div>
        </dl>

        @php
            $state = $q['delta'] === null ? 'empty' : ($q['delta'] < 0 ? 'negative' : 'positive');
            $icon = ['negative' => 'fa-arrow-trend-down', 'positive' => 'fa-arrow-trend-up', 'empty' => 'fa-minus'][$state];
            $hint = ['negative' => 'Facturé au-dessus du montant après CQ', 'positive' => 'Montant après CQ au-dessus du facturé', 'empty' => 'MT facturé non renseigné'][$state];
        @endphp
        <div class="u-quality__delta is-{{ $state }}">
            <span class="u-quality__delta-icon" aria-hidden="true"><i class="fa-solid {{ $icon }}"></i></span>
            <span class="u-quality__delta-text">
                <b>Delta</b>
                <small>{{ $hint }}</small>
            </span>
            <x-ui::text.money :value="$q['delta']" :animate="$q['delta'] !== null" class="u-quality__delta-value" />
        </div>
    @else
        <div class="u-quality__empty">
            <span class="u-quality__empty-icon" aria-hidden="true"><i class="fa-regular fa-folder-open"></i></span>
            <p>Aucun export <b>{{ $q['type'] }}</b> importé pour le calcul.</p>
        </div>
    @endif
</article>
