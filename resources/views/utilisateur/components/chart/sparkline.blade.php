{{-- Mini-courbe SVG des 12 mois d'un type (dessinée en JS depuis les données de la page). --}}
@props(['type'])
<div {{ $attributes->merge(['class' => 'u-sparkline']) }} data-u-sparkline="{{ $type }}" data-type="{{ $type }}">
    <svg class="u-sparkline__svg" viewBox="0 0 240 48" preserveAspectRatio="none" aria-hidden="true">
        <defs>
            <linearGradient id="u-spark-fill-{{ $type }}" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="currentColor" stop-opacity="0.35" />
                <stop offset="100%" stop-color="currentColor" stop-opacity="0" />
            </linearGradient>
        </defs>
        <path class="u-sparkline__area" fill="url(#u-spark-fill-{{ $type }})" d="" />
        <path class="u-sparkline__line" d="" />
        <circle class="u-sparkline__dot" r="3.2" cx="-10" cy="-10" />
    </svg>
    <div class="u-sparkline__axis" aria-hidden="true"><span>M01</span><span>M12</span></div>
</div>
