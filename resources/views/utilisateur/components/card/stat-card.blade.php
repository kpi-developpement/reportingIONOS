{{-- Petite carte statistique. Au survol : se remplit en bleu nuit depuis le curseur. --}}
@props(['icon', 'value', 'label', 'compact' => false])
<div {{ $attributes->merge(['class' => 'u-card u-stat-card']) }} data-u-fill tabindex="0">
    <span class="u-stat-card__icon" aria-hidden="true"><i class="fa-solid {{ $icon }}"></i></span>
    <div class="u-stat-card__body">
        <b class="u-stat-card__value u-num {{ $compact ? 'is-compact' : '' }}">{{ $value }}</b>
        <span class="u-stat-card__label">{{ $label }}</span>
    </div>
    <i class="fa-solid fa-arrow-trend-up u-stat-card__deco" aria-hidden="true"></i>
</div>
