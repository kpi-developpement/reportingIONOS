{{-- Accueil utilisateur : hero (texte + orbe animé), statistiques, choix de la société.
     Données : $access, $stats, $societes (App\Services\Utilisateur\AccueilService). --}}
@extends('utilisateur.layouts.app', ['active' => 'home'])

@section('title', 'Accueil')
@section('page', 'accueil')

@section('content')
    <header class="u-hero u-hero--split">
        <div class="u-hero__text">
            <x-ui::text.kicker icon="fa-hand-sparkles" class="u-rise" style="--d: 40ms">Bienvenue</x-ui::text.kicker>
            <x-ui::text.page-title :text="'Bonjour, '.$access->displayName" />
            <p class="u-hero__sub u-rise" style="--d: 320ms">Choisissez une société pour consulter ses exports, son contrôle qualité et son évolution mensuelle.</p>
            <div class="u-hero__actions u-rise" style="--d: 400ms">
                @foreach ($societes as $societe)
                    @if ($societe['allowed'])
                        <a href="{{ route('exports.index', ['societe' => $societe['key']]) }}" class="u-hero__cta u-hero__cta--{{ $societe['key'] }}" data-u-magnetic="0.25" data-u-ripple>
                            <i class="fa-solid {{ $societe['icon'] }}" aria-hidden="true"></i>
                            Ouvrir {{ $societe['label'] }}
                            <i class="fa-solid fa-arrow-right u-hero__cta-arrow" aria-hidden="true"></i>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
        <x-ui::animation.orb class="u-hero__visual u-rise" style="--d: 200ms" :chips="[
            ['value' => $stats[1]['value'], 'label' => 'Imports au total'],
            ['value' => $stats[2]['value'], 'label' => 'Ce mois-ci'],
            ['value' => $stats[0]['value'], 'label' => 'Société(s) accessible(s)'],
        ]" />
    </header>

    <section class="u-grid-4" aria-label="Statistiques">
        @foreach ($stats as $stat)
            <x-u::card.stat-card :icon="$stat['icon']" :value="$stat['value']" :label="$stat['label']" :compact="$stat['compact'] ?? false"
                                 class="u-rise" style="--d: {{ 460 + $loop->index * 70 }}ms" />
        @endforeach
    </section>

    <x-ui::text.section-title index="1" icon="fa-building" title="Vos sociétés" hint="Survolez · cliquez pour ouvrir" class="u-reveal" />

    <section class="u-grid-2">
        @foreach ($societes as $societe)
            <x-u::card.societe-card :societe="$societe" class="u-reveal" style="--d: {{ $loop->index * 110 }}ms" />
        @endforeach
    </section>
@endsection
