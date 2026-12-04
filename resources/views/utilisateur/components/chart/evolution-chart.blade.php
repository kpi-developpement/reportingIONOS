{{-- Courbe « Évolution mensuelle » (canvas) : 3 vues (courbes, barres empilées, cumul), annotations
     automatiques (pics, moyenne, totaux), bandeau de chiffres clés et info-bulle détaillée.
     Props : types, years, defaultYear. Données : clientData.chart (evolution-chart.js). --}}
@props(['types', 'years', 'defaultYear', 'delay' => 0])
@php
    $colors = ['RACC' => 'var(--u-racc)', 'SAV' => 'var(--u-sav)', 'PRESTA' => 'var(--u-presta)'];
    $stats = [
        ['key' => 'total', 'icon' => 'fa-sack-dollar', 'label' => 'Total de l\'année'],
        ['key' => 'avg', 'icon' => 'fa-equals', 'label' => 'Moyenne mensuelle'],
        ['key' => 'best', 'icon' => 'fa-crown', 'label' => 'Meilleur mois'],
        ['key' => 'last', 'icon' => 'fa-clock-rotate-left', 'label' => 'Dernier mois'],
    ];
@endphp
<section class="u-card u-card--dark u-evolution u-reveal" data-type="CHART" data-u-evolution data-u-border-glow style="--d: {{ $delay }}ms">
    <span class="u-border-glow" aria-hidden="true"></span>
    <span class="u-evolution__aura" aria-hidden="true"></span>

    <header class="u-evolution__head">
        <div class="u-evolution__heading">
            <span class="u-evolution__badge" aria-hidden="true"><i class="fa-solid fa-chart-area"></i></span>
            <div>
                <h2 class="u-evolution__title">Évolution mensuelle par catégorie</h2>
                <p class="u-evolution__sub" data-u-evolution-caption>Total net · {{ $defaultYear }}</p>
            </div>
        </div>
        <div class="u-evolution__controls">
            <x-u::input.segmented name="mode" label="Type de vue" :options="[
                ['value' => 'lines', 'label' => 'Courbes', 'icon' => 'fa-chart-line'],
                ['value' => 'bars', 'label' => 'Barres', 'icon' => 'fa-chart-column'],
                ['value' => 'cumul', 'label' => 'Cumul', 'icon' => 'fa-arrow-trend-up'],
            ]" />
            <x-u::input.segmented name="metric" label="Mesure" :options="[['value' => 'total', 'label' => 'Net'], ['value' => 'brut', 'label' => 'Brut']]" />
            <x-u::input.select label="Année" data-u-evolution-year :options="array_combine($years, $years)" :selected="$defaultYear" />
        </div>
    </header>

    <dl class="u-evolution__stats" aria-live="polite">
        @foreach ($stats as $stat)
            <div class="u-evolution__stat" data-u-stat="{{ $stat['key'] }}" style="--n: {{ $loop->index }}">
                <dt><i class="fa-solid {{ $stat['icon'] }}" aria-hidden="true"></i> <span data-u-stat-label>{{ $stat['label'] }}</span></dt>
                <dd>
                    <b class="u-num" data-u-stat-value>—</b>
                    <small data-u-stat-note></small>
                </dd>
            </div>
        @endforeach
    </dl>

    <div class="u-evolution__legend" role="group" aria-label="Afficher / masquer une série">
        <button type="button" class="u-evolution__chip u-evolution__chip--all u-press" data-u-legend-all aria-pressed="true">
            <i class="fa-solid fa-layer-group" aria-hidden="true"></i> Tous
        </button>
        @foreach ($types as $t)
            <button type="button" class="u-evolution__chip u-press" data-u-legend="{{ $t }}" aria-pressed="true" style="--c: {{ $colors[$t] ?? 'var(--u-blue)' }}">
                <span class="u-evolution__chip-line" aria-hidden="true"></span>
                <span>{{ $t }}</span>
                <span class="u-evolution__chip-sum" data-u-legend-sum="{{ $t }}">0 €</span>
            </button>
        @endforeach
    </div>

    <div class="u-evolution__stage" data-u-evolution-stage>
        <canvas class="u-evolution__canvas" data-u-evolution-canvas tabindex="0" role="img"
                aria-label="Courbe d'évolution mensuelle par type d'export. Flèches gauche et droite pour parcourir les mois."></canvas>
        <div class="u-evolution__tooltip" data-u-evolution-tooltip aria-hidden="true"></div>
    </div>

    <p class="u-evolution__foot">
        <i class="fa-regular fa-lightbulb" aria-hidden="true"></i>
        Cliquez une pastille pour masquer une série · cliquez dans la courbe puis <kbd>←</kbd> <kbd>→</kbd> pour parcourir les mois.
    </p>
</section>
