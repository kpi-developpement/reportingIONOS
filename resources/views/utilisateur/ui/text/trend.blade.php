{{-- Pastille de tendance (▲ +12,4 % vs M02). Remplie par trend.js selon la période. --}}
<span {{ $attributes->merge(['class' => 'u-trend']) }} data-u-trend hidden>
    <i class="fa-solid fa-arrow-trend-up u-trend__icon" aria-hidden="true"></i>
    <b class="u-trend__value" data-u-trend-value></b>
    <span class="u-trend__ref" data-u-trend-ref></span>
</span>
