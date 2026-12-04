{{-- Page de connexion — même design que l'espace utilisateur (tokens, fond à grille interactive,
     bandeau). Présentation uniquement : le formulaire (route, CSRF, champs, erreurs) est inchangé.
     Styles : resources/views/utilisateur/pages/login.css · JS : pages/login.js. --}}
<!DOCTYPE html>
<html lang="fr" data-tint="brand">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b1f4d">
    <script>document.documentElement.classList.add('js')</script>
    <title>Connexion · Reporting / Dashboard</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700;800&family=Manrope:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/views/utilisateur/utilisateur.css', 'resources/views/utilisateur/utilisateur.js'])
    {{-- Pas de transition de page ici : un envoi de formulaire (POST) ne peut pas en faire. --}}
    <style>@view-transition { navigation: none; }</style>
</head>
<body class="u-body" data-page="login">
    <x-ui::animation.backdrop />
    <x-ui::microinteraction.cursor />

    <main class="u-login">
        {{-- Bandeau : présentation de l'espace (aucune donnée affichée avant connexion) --}}
        <x-u::layout.band societe="login" class="u-login__band">
            <a class="u-login__brand u-rise" href="{{ url('/') }}">
                <span class="u-login__logo" aria-hidden="true"><i class="fa-solid fa-chart-column"></i></span>
                <span>
                    <b>Reporting</b>
                    <small>KPI · Dashboard</small>
                </span>
            </a>

            <div class="u-login__pitch">
                <span class="u-login__kicker u-rise" style="--d: 80ms"><x-ui::microinteraction.live-dot /> Espace exports</span>
                <x-ui::text.page-title text="Vos exports, en un coup d'œil." />
                <p class="u-band__sentence u-rise" style="--d: 260ms">
                    Totaux nets, écarts brut / net, évolution mois par mois et contrôle qualité de
                    <b>Kyntus</b> et <b>Tisseo</b>, au même endroit.
                </p>

                <ul class="u-login__societes u-rise" style="--d: 340ms" aria-label="Sociétés">
                    <li class="is-kyntus"><i class="fa-solid fa-building" aria-hidden="true"></i> Kyntus</li>
                    <li class="is-tesseo"><i class="fa-solid fa-city" aria-hidden="true"></i> Tisseo</li>
                </ul>
            </div>

            {{-- Aperçu décoratif (pas de chiffres réels) --}}
            <div class="u-login__preview u-rise" style="--d: 420ms" aria-hidden="true">
                <div class="u-login__preview-head">
                    <span>Évolution mensuelle</span>
                    <span class="u-login__preview-tags"><i class="is-racc">RACC</i><i class="is-sav">SAV</i><i class="is-presta">PRESTA</i></span>
                </div>
                <svg class="u-login__preview-svg" viewBox="0 0 400 110" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="u-login-area" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#fff" stop-opacity="0.3" />
                            <stop offset="1" stop-color="#fff" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    <path class="u-login__preview-area" d="M0,78 C30,70 50,52 80,56 C110,60 130,74 160,62 C190,50 210,28 240,34 C270,40 290,58 320,46 C350,34 370,20 400,16 L400,110 L0,110 Z" fill="url(#u-login-area)" />
                    <path class="u-login__preview-line u-login__preview-line--2" pathLength="100" d="M0,92 C40,88 60,80 100,82 C140,84 160,90 200,78 C240,66 260,70 300,64 C340,58 370,60 400,52" />
                    <path class="u-login__preview-line" pathLength="100" d="M0,78 C30,70 50,52 80,56 C110,60 130,74 160,62 C190,50 210,28 240,34 C270,40 290,58 320,46 C350,34 370,20 400,16" />
                </svg>
                <div class="u-login__preview-months"><span>J</span><span>F</span><span>M</span><span>A</span><span>M</span><span>J</span><span>J</span><span>A</span><span>S</span><span>O</span><span>N</span><span>D</span></div>
            </div>
        </x-u::layout.band>

        {{-- Carte de connexion --}}
        <section class="u-login__card u-rise" style="--d: 160ms" aria-labelledby="u-login-title">
            <span class="u-login__card-glow" aria-hidden="true"></span>
            <span class="u-login__badge"><i class="fa-solid fa-lock" aria-hidden="true"></i> Connexion sécurisée</span>
            <h2 class="u-login__title" id="u-login-title">Bonjour, <span>bienvenue</span></h2>
            <p class="u-login__lead">Connectez-vous pour accéder aux exports.</p>

            @if($errors->any())
                <div class="u-login__alert is-error" role="alert">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @if(session('status'))
                <div class="u-login__alert is-ok" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="u-login__form" data-u-login>
                @csrf

                <label class="u-login__label" for="email">Adresse email</label>
                <div class="u-login__field {{ $errors->has('email') ? 'is-error' : '' }}">
                    <i class="fa-regular fa-envelope u-login__ico" aria-hidden="true"></i>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="exemple@entreprise.com" autocomplete="username" required autofocus>
                </div>

                <label class="u-login__label" for="password">Mot de passe</label>
                <div class="u-login__field {{ $errors->has('password') ? 'is-error' : '' }}">
                    <i class="fa-solid fa-key u-login__ico" aria-hidden="true"></i>
                    <input id="password" type="password" name="password" placeholder="Entrez votre mot de passe" autocomplete="current-password" required>
                    <button type="button" class="u-login__eye" id="toggle-pass" aria-label="Afficher le mot de passe" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                </div>
                <p class="u-login__caps" data-u-caps hidden><i class="fa-solid fa-circle-up" aria-hidden="true"></i> Verr. Maj est activé</p>

                <div class="u-login__row">
                    <label class="u-login__check"><input type="checkbox" name="remember" value="1"> <span>Se souvenir de moi</span></label>
                </div>

                <button type="submit" class="u-login__submit" data-u-ripple>
                    <span>Se connecter</span> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            <p class="u-login__foot"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Accès réservé aux comptes autorisés.</p>
        </section>
    </main>

    <footer class="u-footer u-login__footer">© {{ date('Y') }} · Reporting / Dashboard</footer>
</body>
</html>
