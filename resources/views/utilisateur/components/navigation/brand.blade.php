{{-- Logo animé (égaliseur) + nom de l'application. --}}
<a {{ $attributes->merge(['class' => 'u-brand']) }} href="{{ route('exports.choix') }}" aria-label="Reporting — accueil" data-u-magnetic="0.2">
    <span class="u-brand__logo" aria-hidden="true">
        <span class="u-brand__halo"></span>
        <span class="u-brand__bars"><i></i><i></i><i></i><i></i></span>
    </span>
    <span class="u-brand__text">
        <span class="u-brand__name">Reporting</span>
        <span class="u-brand__sub">KPI · Dashboard</span>
    </span>
</a>
