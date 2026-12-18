
<!DOCTYPE html>
<html lang="fr" translate="no">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <title>@yield('title') | Togoactu</title>

        <meta name="description" content="@yield('meta_description', 'Togo, votre source d’information sur le Togo et l’actualité mondiale.')">
        <meta name="keywords" content="@yield('meta_keywords', 'Togo, actualité Togo, actualités, Togo')">
        <meta name="author" content="@yield('meta_author', 'Togo')">

        <link rel="canonical" href="@yield('canonical_url', url()->current())">

        <meta property="og:type" content="@yield('og_type', 'website')">
        <meta property="og:title" content="@yield('og_title', View::yieldContent('title', 'Togo'))">
        <meta property="og:description" content="@yield('og_description', View::yieldContent('meta_description', 'Togo, votre source d’information sur le Togo et l’actualité mondiale.'))">
        <meta property="og:url" content="@yield('og_url', url()->current())">
        <meta property="og:site_name" content="Togo">
        <meta property="og:locale" content="fr_FR">
        <meta property="og:image" content="@yield('og_image', asset('assets/images/logo-togoactu.png'))">
        <meta property="og:image:alt" content="@yield('og_image_alt', 'Togoactu - Actualité du Togo et du monde')">
        <meta property="og:image:type" content="@yield('og_image_type', 'image/png')">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="@yield('twitter_title', View::yieldContent('og_title', View::yieldContent('title', 'Togo')))">
        <meta name="twitter:description" content="@yield('twitter_description', View::yieldContent('og_description', View::yieldContent('meta_description', 'Togo, votre source d’information sur le Togo et l’actualité mondiale.')))">
        <meta name="twitter:image" content="@yield('twitter_image', View::yieldContent('og_image', asset('assets/images/logo-togoactu.png')))">
        <meta name="twitter:image:alt" content="@yield('twitter_image_alt', View::yieldContent('og_image_alt', 'Togoactu - Actualité du Togo et du monde'))">

        @yield('meta')

        <meta name="google" content="notranslate">

        <link rel="shortcut icon" href="/assets/images/logo-togoactu.png" type="image/x-icon">

        <link rel="preconnect" href="https://fonts.gstatic.com">
        <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;700&family=Rubik:wght@400;500;700&display=swap" rel="stylesheet">

        <link rel="stylesheet" type="text/css" href="/assets/vendor/font-awesome/css/all.min.css">
        <link rel="stylesheet" type="text/css" href="/assets/vendor/bootstrap-icons/bootstrap-icons.css">
        <link rel="stylesheet" type="text/css" href="/assets/vendor/tiny-slider/tiny-slider.css">
        <link id="style-switch" rel="stylesheet" type="text/css" href="/assets/css/style.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

        @stack('styles')

        @vite(['resources/js/app.js', 'resources/css/app.css'])
    </head>

    <body>
        <div id="app">
            @yield('content')
        </div>

        <div class="back-top">
            <i class="bi bi-arrow-up-short"></i>
        </div>

        <script src="https://code.jquery.com/jquery-3.7.1.js"
            integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4="
            crossorigin="anonymous"></script>

        <script defer src="/assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>

        @stack('scripts')

        <script defer src="/assets/vendor/sticky-js/sticky.min.js"></script>
        <script defer src="/assets/vendor/tiny-slider/tiny-slider.js"></script>
        <script defer src="/assets/js/functions.js"></script>
    </body>
</html>
