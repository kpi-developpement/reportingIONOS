{{-- Titre de section : numéro (01, 02…) + icône + titre + aide à droite. --}}
@props(['icon' => null, 'title', 'hint' => null, 'index' => null])
<div {{ $attributes->merge(['class' => 'u-section-title']) }}>
    <h2 class="u-section-title__text">
        @if ($index)<span class="u-section-title__index">{{ str_pad($index, 2, '0', STR_PAD_LEFT) }}</span>@endif
        @if ($icon)<i class="fa-solid {{ $icon }}" aria-hidden="true"></i>@endif
        <span class="u-section-title__label">{{ $title }}</span>
    </h2>
    <span class="u-section-title__line" aria-hidden="true"></span>
    @if ($hint)<small class="u-section-title__hint">{{ $hint }}</small>@endif
</div>
