{{-- Carte d'une société sur l'accueil : aperçu chiffré (total net de l'année, mini-courbe,
     part de chaque type) si autorisée, bloc verrouillé sinon. Données : AccueilService. --}}
@props(['societe'])
@php
    $tag = $societe['allowed'] ? 'a' : 'div';
    $href = $societe['allowed'] ? route('exports.index', ['societe' => $societe['key']]) : null;
    $sum = $societe['summary'] ?? null;
    $pct = fn ($v) => number_format($v, 1, ',', ' ');
@endphp
<{{ $tag }}
    @if ($societe['allowed']) data-u-fill data-u-magnetic="0.04" @endif
    @if ($href) href="{{ $href }}" @else aria-disabled="true" title="Accès non autorisé" @endif
    {{ $attributes->merge(['class' => 'u-card u-societe-card u-societe-card--'.$societe['key'].($societe['allowed'] ? '' : ' is-locked')]) }}>
    <span class="u-societe-card__watermark" aria-hidden="true">{{ $societe['label'] }}</span>
    <div class="u-societe-card__top">
        <span class="u-societe-card__icon" aria-hidden="true"><i class="fa-solid {{ $societe['icon'] }}"></i></span>
        <div class="u-societe-card__title">
            <h3 class="u-societe-card__name">{{ $societe['label'] }}</h3>
            @if ($societe['allowed'])
                <x-ui::text.badge variant="success" icon="fa-circle-check">Accès autorisé</x-ui::text.badge>
            @else
                <x-ui::text.badge variant="muted" icon="fa-lock">Verrouillé</x-ui::text.badge>
            @endif
        </div>
    </div>

    @if ($sum)
        <div class="u-societe-card__data">
            <div class="u-societe-card__figure">
                <span class="u-societe-card__figure-label">Total net {{ $sum['year'] }}</span>
                <b class="u-num">{{ number_format($sum['net'], 2, ',', ' ') }} <small>€</small></b>
                <span class="u-societe-card__figure-note">
                    {{ $sum['activeMonths'] }} mois actifs @if ($sum['best']) · meilleur mois <b>{{ $sum['best'] }}</b>@endif
                </span>
            </div>
            <x-u::chart.mini-area :values="$sum['months']" class="u-societe-card__spark" />
        </div>

        <div class="u-societe-card__split" role="img" aria-label="Répartition par type">
            @foreach ($sum['shares'] as $type => $share)
                <span data-type="{{ $type }}" style="--w: {{ round($share, 2) }}%; --i: {{ $loop->index }}"></span>
            @endforeach
        </div>
        <ul class="u-societe-card__legend">
            @foreach ($sum['shares'] as $type => $share)
                <li data-type="{{ $type }}"><span aria-hidden="true"></span>{{ $type }} <b class="u-num">{{ $pct($share) }} %</b></li>
            @endforeach
        </ul>
    @else
        <p class="u-societe-card__desc">
            @if ($societe['allowed'])
                Aucun export importé pour l'instant : les totaux, courbes et contrôles qualité apparaîtront ici.
            @else
                Vous n'avez pas accès aux exports de cette société. Demandez l'accès à un administrateur.
            @endif
        </p>
    @endif

    <div class="u-societe-card__foot">
        <span class="u-societe-card__last">
            <i class="fa-solid fa-file-import" aria-hidden="true"></i> {{ $societe['imports'] }} import(s) ·
            dernier le <b>{{ $societe['lastImport'] }}</b>
        </span>
        <span class="u-societe-card__cta">
            @if ($societe['allowed'])
                Ouvrir le dashboard <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            @else
                Accès refusé <i class="fa-solid fa-lock" aria-hidden="true"></i>
            @endif
        </span>
    </div>
</{{ $tag }}>
