{{-- Menu utilisateur : avatar + nom, ouvre un panneau (profil, accès, déconnexion). --}}
@props(['access'])
@php $initial = mb_strtoupper(mb_substr($access->displayName, 0, 1)); @endphp
<div {{ $attributes->merge(['class' => 'u-user']) }} data-u-user>
    <button type="button" class="u-user__toggle" data-u-user-toggle aria-expanded="false" aria-controls="u-user-panel" aria-haspopup="true">
        <span class="u-user__avatar" aria-hidden="true"><span>{{ $initial }}</span></span>
        <span class="u-user__who">
            <span class="u-user__name">{{ $access->displayName }}</span>
            <span class="u-user__role">{{ $access->roleLabel }}</span>
        </span>
        <i class="fa-solid fa-chevron-down u-user__chevron" aria-hidden="true"></i>
    </button>

    <div class="u-user__panel" id="u-user-panel" data-u-user-panel hidden>
        <div class="u-user__head">
            <span class="u-user__avatar u-user__avatar--lg" aria-hidden="true"><span>{{ $initial }}</span></span>
            <div>
                <div class="u-user__panel-name">{{ $access->displayName }}</div>
                <x-ui::text.badge variant="neutral" icon="fa-shield-halved">{{ $access->roleLabel }}</x-ui::text.badge>
            </div>
        </div>

        <div class="u-user__section">Vos accès</div>
        <ul class="u-user__access">
            @foreach (\App\Services\Utilisateur\Societes::ALL as $key => $meta)
                <li class="{{ $access->can($key) ? 'is-on' : 'is-off' }}">
                    <i class="fa-solid {{ $meta['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $meta['label'] }}</span>
                    <i class="fa-solid {{ $access->can($key) ? 'fa-circle-check' : 'fa-lock' }} u-user__state" aria-hidden="true"></i>
                </li>
            @endforeach
        </ul>

        <form action="{{ route('logout') }}" method="POST" class="u-user__logout-form">
            @csrf
            <button type="submit" class="u-user__logout" data-u-ripple>
                <i class="fa-solid fa-power-off" aria-hidden="true"></i> Se déconnecter
            </button>
        </form>
    </div>
</div>
