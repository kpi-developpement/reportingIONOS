{{-- Layout commun des pages utilisateur.
     Sections : title, page, content. Variables : $access (requis), $active (onglet de la barre). --}}
<!DOCTYPE html>
@php $tint = $tint ?? 'brand'; @endphp
<html lang="fr" data-tint="{{ $tint }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="{{ $tint === 'tesseo' ? '#022c22' : '#0b1f4d' }}">
    <script>document.documentElement.classList.add('js')</script>
    <title>@yield('title', 'Accueil') · Reporting</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700;800&family=Manrope:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/views/utilisateur/utilisateur.css', 'resources/views/utilisateur/utilisateur.js'])
</head>
<body class="u-body" data-page="@yield('page')">
    <x-ui::animation.scroll-progress />
    <x-ui::animation.backdrop />
    <x-ui::microinteraction.cursor />

    <div class="u-shell">
        <div class="u-topbar-wrap">
            <x-u::navigation.topbar :access="$access" :active="$active ?? null" />
        </div>

        <main class="u-container" id="contenu">
            @yield('content')
        </main>

        <footer class="u-footer">© {{ date('Y') }} · Reporting / Dashboard</footer>
    </div>

    @stack('page-data')
</body>
</html>
