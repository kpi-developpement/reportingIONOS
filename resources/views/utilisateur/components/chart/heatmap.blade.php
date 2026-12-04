{{-- Carte de chaleur : types × mois. Plus la case est foncée, plus le mois est fort pour ce type.
     Suit la courbe (année, mesure, séries visibles) et se synchronise au survol avec elle.
     Remplie par heatmap.js depuis clientData.chart. --}}
@props(['types', 'year', 'delay' => 0])
<section {{ $attributes->merge(['class' => 'u-heat u-reveal']) }} data-u-heatmap style="--d: {{ $delay }}ms" aria-labelledby="u-heat-title">
    <header class="u-heat__head">
        <span class="u-heat__icon" aria-hidden="true"><i class="fa-solid fa-table-cells"></i></span>
        <div class="u-heat__heading">
            <h3 id="u-heat-title">Carte de chaleur mensuelle</h3>
            <p data-u-heat-caption>Total net · {{ $year }} — plus la case est foncée, plus le mois est fort.</p>
        </div>
        <div class="u-heat__scale" aria-hidden="true">
            <span>Faible</span><span class="u-heat__ramp"></span><span>Fort</span>
        </div>
    </header>

    <div class="u-heat__scroll">
        <table class="u-heat__table">
            <thead>
                <tr>
                    <th scope="col" class="u-heat__corner">Type</th>
                    @for ($i = 0; $i < 12; $i++)
                        <th scope="col" data-u-heat-col="{{ $i }}">{{ sprintf('M%02d', $i + 1) }}</th>
                    @endfor
                    <th scope="col" class="u-heat__sumhead">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ([...$types, 'TOTAL'] as $r => $t)
                    <tr data-u-heat-row="{{ $t }}" @if ($t !== 'TOTAL') data-type="{{ $t }}" @else class="u-heat__totalrow" @endif>
                        <th scope="row"><span class="u-heat__dot" aria-hidden="true"></span>{{ $t === 'TOTAL' ? 'Total' : $t }}</th>
                        @for ($i = 0; $i < 12; $i++)
                            <td data-u-heat-cell="{{ $i }}" style="--i: {{ $i + $r * 3 }}"><span class="u-heat__cell"><b>—</b></span></td>
                        @endfor
                        <td class="u-heat__sum"><b data-u-heat-sum>—</b></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
