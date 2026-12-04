{{-- Montant en euros. animate=true → compteur animé à l'apparition. --}}
@props(['value' => null, 'animate' => false, 'empty' => '—'])
@if ($value === null)
    <span {{ $attributes->merge(['class' => 'u-money u-money--empty']) }}>{{ $empty }}</span>
@else
    <span {{ $attributes->merge(['class' => 'u-money u-num']) }}><span
        @if ($animate) data-u-count="{{ round((float) $value, 2) }}" @endif
        data-u-money>{{ $animate ? '0,00' : number_format((float) $value, 2, ',', ' ') }}</span><span class="u-money__currency">€</span></span>
@endif
