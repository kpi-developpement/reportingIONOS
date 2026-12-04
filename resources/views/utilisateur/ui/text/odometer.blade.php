{{-- Montant façon « compteur » : chaque chiffre est un rouleau 0-9 qui tourne jusqu'à sa valeur.
     Rendu serveur complet (pas de saut de mise en page) ; odometer.js l'anime et le met à jour.
     Props : value (float), decimals (2), currency (€ | null). --}}
@props(['value' => 0, 'decimals' => 2, 'currency' => '€'])
@php
    $str = number_format((float) $value, $decimals, ',', ' ');
    $chars = preg_split('//u', $str, -1, PREG_SPLIT_NO_EMPTY);
    $digitCount = count(array_filter($chars, 'ctype_digit'));
    $i = 0;
@endphp
<span {{ $attributes->merge(['class' => 'u-odo is-idle']) }} data-u-odometer data-value="{{ round((float) $value, $decimals) }}" data-decimals="{{ $decimals }}" aria-label="{{ $str }}{{ $currency ? ' '.$currency : '' }}" role="text">
    <span class="u-odo__chars" aria-hidden="true">@foreach ($chars as $c)@if (ctype_digit($c))<span class="u-odo__digit" style="--d: {{ $c }}; --i: {{ $digitCount - (++$i) }}"><span class="u-odo__strip"><span>0</span><span>1</span><span>2</span><span>3</span><span>4</span><span>5</span><span>6</span><span>7</span><span>8</span><span>9</span></span></span>@else<span class="u-odo__sep {{ $c === ' ' ? 'is-space' : '' }}">{{ $c === ' ' ? ' ' : $c }}</span>@endif @endforeach</span>@if ($currency)<span class="u-odo__currency" aria-hidden="true">{{ $currency }}</span>@endif
</span>
