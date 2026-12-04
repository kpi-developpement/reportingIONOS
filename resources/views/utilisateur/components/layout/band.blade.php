{{-- Bandeau d'en-tête coloré (une ambiance par société). Le contenu de la page qui suit
     peut venir le chevaucher (classe .u-overlap). Slots : défaut (texte) + aside (panneau à droite).
     Décor : grille + anneaux fixes, 2 halos, un reflet, et un projecteur qui suit la souris
     (révèle une grille plus vive — band.js, transform uniquement). --}}
@props(['societe' => 'kyntus'])
<header {{ $attributes->merge(['class' => 'u-band u-band--'.$societe]) }} data-u-band>
    <div class="u-band__bg" aria-hidden="true">
        <span class="u-band__grid"></span>
        <span class="u-band__rings"></span>
        <span class="u-band__blob u-band__blob--1"></span>
        <span class="u-band__blob u-band__blob--2"></span>
        <span class="u-band__spot" data-u-band-spot><span class="u-band__spot-grid" data-u-band-spot-grid></span></span>
        <span class="u-band__shine"></span>
    </div>
    <div class="u-band__main">{{ $slot }}</div>
    @isset($aside)
        <div class="u-band__aside">{{ $aside }}</div>
    @endisset
</header>
