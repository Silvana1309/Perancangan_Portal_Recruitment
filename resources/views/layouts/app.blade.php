<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Space & Shapes — Karier dan Rekrutmen')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/space-and-shapes-logo.png') }}">
    <meta name="description" content="Temukan lowongan kerja dan kesempatan karier yang tepat untuk perjalanan profesionalmu.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="site-header">
        <nav class="nav container" aria-label="Navigasi utama">
            <a class="brand" href="{{ route('vacancies.index') }}"><img class="brand-logo" src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space &amp; Shapes"></a>
            <div class="nav-links">
                <a href="{{ route('vacancies.index') }}">Cari kerja</a>
                @auth
                    @if (auth()->user()->isHrd())
                        <a href="{{ route('hrd.dashboard') }}">Dashboard HRD</a>
                    @else
                        <a href="{{ route('applications.index') }}">Lamaran saya</a>
                        <a href="{{ route('profile.show') }}">Profil</a>
                    @endif
                @else
                    <a href="{{ route('register') }}">Buat akun</a>
                @endauth
            </div>
            @auth
                <form action="{{ route('logout') }}" method="POST" class="logout-form">@csrf<button class="nav-cta" type="submit">Keluar <span aria-hidden="true">↗</span></button></form>
            @else
                <a class="nav-cta" href="{{ route('login') }}">Masuk <span aria-hidden="true">↗</span></a>
            @endauth
        </nav>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="footer" id="tentang">
        <div class="container footer-inner">
            <a class="brand footer-brand" href="{{ route('vacancies.index') }}"><img class="brand-logo" src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space &amp; Shapes"></a>
            <p>Temukan ruang untuk bertumbuh dan berkarya. <a class="footer-link" href="{{ route('privacy') }}">Kebijakan privasi</a></p>
            <span>© {{ date('Y') }} Space &amp; Shapes. Semua hak dilindungi.</span>
        </div>
    </footer>
</body>
</html>
