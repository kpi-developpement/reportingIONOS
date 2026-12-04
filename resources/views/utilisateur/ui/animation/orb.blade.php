{{-- Visuel décoratif : orbe 3D avec anneaux en orbite et pastilles flottantes. --}}
@props(['chips' => []])
<div {{ $attributes->merge(['class' => 'u-orb']) }} aria-hidden="true">
    <div class="u-orb__ring u-orb__ring--1"><span class="u-orb__sat"></span></div>
    <div class="u-orb__ring u-orb__ring--2"><span class="u-orb__sat"></span></div>
    <div class="u-orb__ring u-orb__ring--3"><span class="u-orb__sat"></span></div>
    <div class="u-orb__core">
        <svg viewBox="0 0 120 60" class="u-orb__chart">
            <path d="M4 50 C 20 44, 26 30, 40 34 S 62 18, 74 24 S 96 6, 116 10" />
        </svg>
    </div>
    @foreach ($chips as $i => $chip)
        <span class="u-orb__chip u-orb__chip--{{ $i + 1 }}"><b>{{ $chip['value'] }}</b>{{ $chip['label'] }}</span>
    @endforeach
</div>
