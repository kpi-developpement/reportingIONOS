{{-- Anneau de répartition (SVG). Segments en % via pathLength=100 ; le centre affiche le segment survolé.
     Props : items = [['type' => 'RACC', 'value' => float]]. Mis à jour par donut.js. --}}
@props(['items'])
@php
    $sum = array_sum(array_column($items, 'value'));
    $offset = 0;
    $gap = count(array_filter($items, fn ($i) => $i['value'] > 0)) > 1 ? 1.2 : 0;
@endphp
<div {{ $attributes->merge(['class' => 'u-donut']) }} data-u-donut>
    <svg class="u-donut__svg" viewBox="0 0 120 120" role="img" aria-label="Répartition par type">
        <circle class="u-donut__track" cx="60" cy="60" r="48" pathLength="100" />
        @foreach ($items as $item)
            @php $pct = $sum > 0 ? $item['value'] / $sum * 100 : 0; @endphp
            <circle class="u-donut__seg{{ $pct <= 0 ? ' is-zero' : '' }}" data-type="{{ $item['type'] }}" data-u-donut-seg="{{ $item['type'] }}"
                    cx="60" cy="60" r="48" pathLength="100"
                    style="--len: {{ max(0, round($pct - $gap, 3)) }}; --off: {{ round(-$offset, 3) }}" />
            @php $offset += $pct; @endphp
        @endforeach
    </svg>
    <div class="u-donut__center" aria-hidden="true">
        <span class="u-donut__center-label" data-u-donut-label>Répartition</span>
        <b class="u-donut__center-value" data-u-donut-value>{{ count($items) }} types</b>
    </div>
</div>
