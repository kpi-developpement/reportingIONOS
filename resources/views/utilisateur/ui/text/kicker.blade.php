{{-- Petite étiquette au-dessus d'un titre. --}}
@props(['icon' => null])
<span {{ $attributes->merge(['class' => 'u-kicker']) }}>
    @if ($icon)<i class="fa-solid {{ $icon }}" aria-hidden="true"></i>@endif
    {{ $slot }}
</span>
