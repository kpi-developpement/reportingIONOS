{{-- « Points clés » : phrases calculées automatiquement pour la période choisie
     (type en tête, plus forte évolution, taux net/brut, meilleur mois, rang du mois…)
     + frise des 12 mois importés (cliquable). Remplie par insight-card.js ; suit u:period-change. --}}
@props(['delay' => 0])
<aside {{ $attributes->merge(['class' => 'u-insights u-reveal']) }} data-u-insights data-u-border-glow style="--d: {{ $delay }}ms" aria-labelledby="u-insights-title">
    <span class="u-border-glow" aria-hidden="true"></span>
    <header class="u-insights__head">
        <span class="u-insights__icon" aria-hidden="true"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
        <span class="u-insights__heading">
            <b id="u-insights-title">Points clés</b>
            <small data-u-insights-period>—</small>
        </span>
    </header>
    <ol class="u-insights__list" data-u-insights-list aria-live="polite"></ol>

    <div class="u-insights__cover" data-u-insights-cover>
        <div class="u-insights__cover-head">
            <span><i class="fa-regular fa-calendar" aria-hidden="true"></i> Mois importés · <b data-u-cover-year>—</b></span>
            <b class="u-num" data-u-cover-count>0 / 12</b>
        </div>
        <div class="u-insights__months" role="group" aria-label="Mois importés">
            @for ($i = 1; $i <= 12; $i++)
                <button type="button" class="u-insights__month" data-m="{{ $i }}" disabled style="--i: {{ $i - 1 }}">
                    <span class="u-insights__month-fill" aria-hidden="true"></span>
                    <span class="u-insights__month-label">{{ sprintf('%02d', $i) }}</span>
                </button>
            @endfor
        </div>
    </div>
    <footer class="u-insights__foot">
        <i class="fa-solid fa-bolt" aria-hidden="true"></i> Calculé à partir des exports importés.
    </footer>
</aside>
