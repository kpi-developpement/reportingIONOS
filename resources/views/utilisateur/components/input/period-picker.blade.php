{{-- Sélecteur de période (Année / M01…M12). Émet `u:period-change` { key, label } sur document. --}}
@props(['options'])
<div {{ $attributes->merge(['class' => 'u-period']) }} data-u-period>
    <button type="button" class="u-period__toggle u-press" data-u-period-toggle
            aria-expanded="false" aria-controls="u-period-menu" aria-haspopup="true">
        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
        <span data-u-period-current>{{ $options[0]['label'] ?? 'Période' }}</span>
        <i class="fa-solid fa-chevron-down u-period__chevron" aria-hidden="true"></i>
    </button>

    <div class="u-period__menu" id="u-period-menu" data-u-period-menu role="menu" hidden>
        <span class="u-period__title">Choisir une période</span>
        <div class="u-period__grid">
            @foreach ($options as $option)
                <button type="button" role="menuitemradio"
                        class="u-period__option {{ $loop->first ? 'is-active is-year' : '' }}"
                        aria-checked="{{ $loop->first ? 'true' : 'false' }}"
                        data-key="{{ $option['key'] }}">{{ $option['label'] }}</button>
            @endforeach
        </div>
    </div>
</div>
