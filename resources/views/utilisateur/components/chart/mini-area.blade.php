{{-- Mini-courbe SVG rendue côté serveur (aucun JS) : 12 valeurs, s'arrête au dernier mois non nul.
     Couleur = currentColor ; tracé animé à l'apparition (classe .is-visible d'un parent). --}}
@props(['values' => []])
@php
    $values = array_pad(array_map('floatval', $values), 12, 0.0);
    $last = 11;
    while ($last > 1 && $values[$last] == 0) { $last--; }
    $max = max(1.0, ...$values);
    $W = 200; $H = 56; $P = 4;
    $pts = [];
    for ($i = 0; $i <= $last; $i++) {
        $pts[] = [round($P + ($W - 2 * $P) * $i / 11, 1), round($H - $P - ($H - 2 * $P) * $values[$i] / $max, 1)];
    }
    $line = collect($pts)->map(fn ($p, $i) => ($i ? 'L' : 'M').$p[0].','.$p[1])->implode(' ');
    $area = $line.' L'.end($pts)[0].','.$H.' L'.$pts[0][0].','.$H.' Z';
    $end = end($pts);
    $gid = 'u-mini-'.substr(md5($line), 0, 8);
@endphp
<svg {{ $attributes->merge(['class' => 'u-mini']) }} viewBox="0 0 {{ $W }} {{ $H }}" aria-hidden="true">
    <defs>
        <linearGradient id="{{ $gid }}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="currentColor" stop-opacity="0.28" />
            <stop offset="100%" stop-color="currentColor" stop-opacity="0" />
        </linearGradient>
    </defs>
    <path class="u-mini__area" d="{{ $area }}" fill="url(#{{ $gid }})" />
    <path class="u-mini__line" d="{{ $line }}" pathLength="100" />
    <circle class="u-mini__dot" cx="{{ $end[0] }}" cy="{{ $end[1] }}" r="3.5" />
</svg>
