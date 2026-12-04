{{-- Barre de navigation utilisateur : logo · onglets (pastille glissante) · horloge · menu utilisateur.
     Sur mobile, les onglets deviennent un dock fixé en bas de l'écran.
     Props : access (UserAccess), active (home | kyntus | tesseo). --}}
@props(['access', 'active' => null])
@php
    $links = [['key' => 'home', 'label' => 'Accueil', 'icon' => 'fa-house', 'href' => route('exports.choix')]];
    foreach (\App\Services\Utilisateur\Societes::ALL as $key => $meta) {
        if ($access->can($key)) {
            $links[] = ['key' => $key, 'label' => $meta['label'], 'icon' => $meta['icon'], 'href' => route('exports.index', ['societe' => $key])];
        }
    }
@endphp
<header class="u-topbar" data-u-topbar>
    <span class="u-topbar__beam" aria-hidden="true"></span>

    <x-u::navigation.brand />

    <nav class="u-topbar__nav" aria-label="Navigation principale" data-u-nav>
        <span class="u-topbar__indicator" data-u-nav-indicator aria-hidden="true"></span>
        @foreach ($links as $link)
            <a href="{{ $link['href'] }}"
               class="u-topbar__link u-topbar__link--{{ $link['key'] }} {{ $active === $link['key'] ? 'is-active' : '' }}"
               @if ($active === $link['key']) aria-current="page" @endif>
                <span class="u-topbar__icon" aria-hidden="true"><i class="fa-solid {{ $link['icon'] }}"></i></span>
                <span class="u-topbar__label">{{ $link['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="u-topbar__right">
        <x-u::navigation.clock />
        <x-u::navigation.user-menu :access="$access" />
    </div>
</header>
