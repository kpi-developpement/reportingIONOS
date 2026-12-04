{{-- 12 barres (total net de chaque mois) + ligne de moyenne. Cliquer un mois l'affiche partout
     (événement u:period-select) ; recliquer revient à l'année. Props : values (12 floats), year. --}}
@props(['values' => [], 'year' => null, 'title' => 'Total net par mois'])
@php
    $values = array_pad(array_map('floatval', $values), 12, 0.0);
    $max = max(1.0, ...$values);
    $active = array_filter($values, fn ($v) => $v > 0);
    // Moyenne seulement s'il y a au moins 2 mois (avec 1 seul mois elle vaut ce mois : inutile).
    $avg = count($active) > 1 ? array_sum($active) / count($active) : 0;
    $compact = function (float $n): string {
        $fmt = fn ($v) => rtrim(rtrim(number_format($v, 1, ',', ' '), '0'), ',');
        return $n >= 1e6 ? $fmt($n / 1e6).' M€' : ($n >= 1e3 ? $fmt($n / 1e3).' k€' : number_format($n, 0, ',', ' ').' €');
    };
@endphp
<div {{ $attributes->merge(['class' => 'u-mbars']) }} data-u-mbars data-year="{{ $year }}">
    <div class="u-mbars__head">
        <span class="u-mbars__title">{{ $title }} · {{ $year }}</span>
        <span class="u-mbars__meta">
            @if ($avg > 0)
                <span class="u-mbars__avgchip"><i class="u-mbars__dash" aria-hidden="true"></i>Moyenne <b class="u-num">{{ $compact($avg) }}</b></span>
            @endif
            <span class="u-mbars__hint"><i class="fa-regular fa-hand-pointer" aria-hidden="true"></i> Cliquez un mois</span>
        </span>
    </div>
    <div class="u-mbars__plot" role="group" aria-label="{{ $title }} {{ $year }}">
        @if ($avg > 0)
            <span class="u-mbars__avg" style="--y: {{ round($avg / $max, 4) }}" aria-hidden="true"></span>
        @endif
        @foreach ($values as $i => $v)
            @php $m = sprintf('M%02d', $i + 1); @endphp
            <button type="button" class="u-mbars__bar{{ $v > 0 ? '' : ' is-empty' }}{{ $v == $max && $v > 0 ? ' is-peak' : '' }}"
                    data-key="M-{{ $year }}-{{ $i + 1 }}" aria-pressed="false"
                    aria-label="{{ $m }} : {{ number_format($v, 2, ',', ' ') }} €"
                    style="--h: {{ round($v / $max, 4) }}; --i: {{ $i }}">
                <span class="u-mbars__col"><span class="u-mbars__fill"></span></span>
                <span class="u-mbars__tip u-num">{{ $compact($v) }}</span>
                <span class="u-mbars__label">{{ $m }}</span>
            </button>
        @endforeach
    </div>
</div>
