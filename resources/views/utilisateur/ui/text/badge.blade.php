{{-- Badge arrondi. Variantes : neutral | success | muted | kyntus | tesseo | type (avec data-type). --}}
@props(['variant' => 'neutral', 'icon' => null, 'type' => null])
<span {{ $attributes->merge(['class' => "u-badge u-badge--{$variant}"]) }} @if ($type) data-type="{{ $type }}" @endif>
    @if ($variant === 'type')<span class="u-badge__dot" aria-hidden="true"></span>@endif
    @if ($icon)<i class="fa-solid {{ $icon }}" aria-hidden="true"></i>@endif
    {{ $slot }}
</span>
