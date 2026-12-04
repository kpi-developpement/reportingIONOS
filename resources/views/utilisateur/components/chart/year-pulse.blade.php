{{-- « Pouls de l'année » (dans le bandeau) : courbe lumineuse des 12 mois, repère sur la période
     affichée, survol = valeur du mois, clic = afficher ce mois partout (u:period-select).
     Tracé par year-pulse.js à partir des données de la page. Props : year. --}}
@props(['year' => null])
@php $initials = ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D']; @endphp
<div {{ $attributes->merge(['class' => 'u-pulse']) }} data-u-pulse data-year="{{ $year }}">
    <div class="u-pulse__stage" data-u-pulse-stage>
        <svg class="u-pulse__svg" viewBox="0 0 300 92" preserveAspectRatio="none" aria-hidden="true">
            <defs>
                <linearGradient id="u-pulse-fill" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#fff" stop-opacity="0.34" />
                    <stop offset="1" stop-color="#fff" stop-opacity="0" />
                </linearGradient>
            </defs>
            <g class="u-pulse__rules">
                <line x1="0" x2="300" y1="23" y2="23" /><line x1="0" x2="300" y1="46" y2="46" /><line x1="0" x2="300" y1="69" y2="69" />
            </g>
            <path class="u-pulse__area" data-u-pulse-area fill="url(#u-pulse-fill)" d="" />
            <path class="u-pulse__glow" data-u-pulse-glow d="" />
            <path class="u-pulse__line" data-u-pulse-line d="" />
        </svg>
        <span class="u-pulse__cursor" data-u-pulse-cursor aria-hidden="true"><i></i></span>
        <span class="u-pulse__peak" data-u-pulse-peak aria-hidden="true"><i class="fa-solid fa-star"></i></span>
        <div class="u-pulse__hits" role="group" aria-label="Mois de {{ $year }}">
            @foreach ($initials as $i => $letter)
                <button type="button" class="u-pulse__hit" data-i="{{ $i }}" aria-label="{{ sprintf('M%02d', $i + 1) }}"></button>
            @endforeach
        </div>
    </div>
    <div class="u-pulse__months" aria-hidden="true">
        @foreach ($initials as $i => $letter)<span data-i="{{ $i }}">{{ $letter }}</span>@endforeach
    </div>
    <div class="u-pulse__foot">
        <span class="u-pulse__readout"><small data-u-pulse-k>Pic</small> <b class="u-num" data-u-pulse-v>—</b></span>
        <span class="u-pulse__trend" data-u-pulse-trend></span>
    </div>
</div>
