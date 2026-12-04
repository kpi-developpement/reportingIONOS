{{-- Horloge en direct (heure + date). Mise à jour par clock.js, rendu serveur au départ. --}}
<div {{ $attributes->merge(['class' => 'u-clock']) }} data-u-clock title="Heure locale">
    <x-ui::microinteraction.live-dot />
    <span class="u-clock__time u-num" data-u-clock-time>{{ now()->format('H:i') }}</span>
    <span class="u-clock__date" data-u-clock-date>{{ now()->locale('fr')->isoFormat('ddd D MMM') }}</span>
</div>
