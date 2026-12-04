{{-- Fond animé de la page. Conçu pour 60 fps :
     - la grille de base, l'aurore et le grain sont peints UNE fois ;
     - la grille interactive (projecteur + case qui suit la souris + traînée) ne bouge qu'en
       transform / opacity : le GPU déplace des calques déjà peints, rien n'est repeint.
     La couleur suit la société (<html data-tint>) : bleu Kyntus, vert Tesseo. --}}
<div class="u-backdrop" data-u-backdrop aria-hidden="true">
    {{-- Grille de base AVANT les halos : peinte avec le fond, aucun calque en plus. --}}
    <div class="u-backdrop__grid"></div>
    <span class="u-backdrop__blob u-backdrop__blob--1" data-depth="40"></span>
    <span class="u-backdrop__blob u-backdrop__blob--2" data-depth="-50"></span>
    <span class="u-backdrop__blob u-backdrop__blob--3" data-depth="30"></span>
    <span class="u-backdrop__beam"></span>

    <div class="u-backdrop__spot" data-u-grid-spot><div class="u-backdrop__spot-grid" data-u-grid-spot-inner></div></div>
    <div class="u-backdrop__trail" data-u-grid-trail></div>
    <span class="u-backdrop__cell" data-u-grid-cell></span>
</div>
