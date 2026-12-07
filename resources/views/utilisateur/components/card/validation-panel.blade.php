{{-- « MT validé VF » du suivi mensuel : onglets par type (RACC, SAV, B2B…), cumul de l'année,
     jauge « % de l'attachement » et 12 mois (piste = attachement, remplissage = MT validé VF).
     Rendu et interactions : validation-panel.js (données dans clientData.validation).
     Props : validation = App\Services\Utilisateur\ValidationBuilder::build(). --}}
@props(['validation', 'delay' => 0])
@php
    $v = $validation;
    $typeOptions = array_map(fn ($t) => ['value' => $t['key'], 'label' => $t['key'], 'icon' => $t['icon']], $v['types']);
    $months = ['J', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'];
@endphp
<section class="u-vf u-card u-reveal" data-u-validation style="--d: {{ $delay }}ms" aria-label="MT validé VF par type">
    <header class="u-vf__head">
        <x-u::input.segmented name="vf-type" tone="light" :options="$typeOptions" label="Type de suivi" />
        <div class="u-vf__head-right">
            <span class="u-vf__type-label" data-vf-type-label>{{ $v['types'][0]['label'] ?? '' }}</span>
            @if (count($v['years']) > 1)
                <x-u::input.segmented name="vf-year" tone="light" :selected="(string) $v['defaultYear']"
                    :options="array_map(fn ($y) => ['value' => (string) $y, 'label' => (string) $y], $v['years'])" label="Année" />
            @else
                <span class="u-vf__year-chip"><i class="fa-regular fa-calendar" aria-hidden="true"></i> <b data-vf-year>{{ $v['defaultYear'] }}</b></span>
            @endif
        </div>
    </header>

    <div class="u-vf__body" data-vf-body>
        {{-- Cumul de l'année --}}
        <div class="u-vf__kpi">
            <span class="u-vf__eyebrow">MT validé VF · cumul <b data-vf-year>{{ $v['defaultYear'] }}</b></span>
            <div class="u-vf__amount"><b class="u-num" data-vf-total>—</b><i>€</i></div>

            <div class="u-vf__rate">
                <span class="u-vf__gauge" data-vf-gauge style="--p: 0">
                    <svg viewBox="0 0 44 44" aria-hidden="true">
                        <circle class="u-vf__gauge-track" cx="22" cy="22" r="18" pathLength="100" />
                        <circle class="u-vf__gauge-value" cx="22" cy="22" r="18" pathLength="100" />
                    </svg>
                    <b class="u-num" data-vf-rate>—</b>
                </span>
                <span class="u-vf__rate-text">
                    <b>de l'attachement</b>
                    <small data-vf-rate-sub>validé sur l'année</small>
                </span>
            </div>

            <dl class="u-vf__facts">
                <div><dt>Attachement</dt><dd class="u-num" data-vf-att>—</dd></div>
                <div><dt data-vf-label-a>Montant facturé</dt><dd class="u-num" data-vf-a>—</dd></div>
                <div><dt data-vf-label-b>DELTA VF</dt><dd class="u-num" data-vf-b>—</dd></div>
                <div><dt>Mois clos</dt><dd class="u-num" data-vf-clos>—</dd></div>
            </dl>
        </div>

        {{-- 12 mois --}}
        <div class="u-vf__chart">
            <div class="u-vf__legend">
                <span><i class="u-vf__key u-vf__key--val" aria-hidden="true"></i> MT validé VF</span>
                <span><i class="u-vf__key u-vf__key--att" aria-hidden="true"></i> Attachement</span>
                <span><i class="u-vf__key u-vf__key--open" aria-hidden="true"></i> En cours</span>
            </div>
            <div class="u-vf__plot" data-vf-plot>
                @foreach ($months as $i => $letter)
                    <button type="button" class="u-vf__month" data-vf-month="{{ $i }}" style="--i: {{ $i }}; --att: 0; --val: 0"
                            aria-label="M{{ sprintf('%02d', $i + 1) }}">
                        <span class="u-vf__col">
                            <span class="u-vf__att" aria-hidden="true"></span>
                            <span class="u-vf__val" aria-hidden="true"></span>
                        </span>
                        <span class="u-vf__label">{{ $letter }}<span class="u-vf__dot" aria-hidden="true"></span></span>
                    </button>
                @endforeach
                <div class="u-vf__tip" data-vf-tip role="status" aria-live="polite" hidden></div>
            </div>
        </div>
    </div>

    <p class="u-vf__empty" data-vf-empty hidden>
        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
        <span>Aucun suivi saisi pour <b data-vf-empty-type></b> en <b data-vf-year>{{ $v['defaultYear'] }}</b>.</span>
    </p>

    <p class="u-vf__note" data-vf-note>
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        <span data-vf-formula>MT validé VF = Montant facturé + DELTA VF.</span>
        Source : suivi mensuel.
    </p>
</section>
