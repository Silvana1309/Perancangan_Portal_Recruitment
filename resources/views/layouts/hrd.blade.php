<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard HRD — Space & Shapes')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/space-and-shapes-logo.png') }}">
    <meta name="description" content="Dashboard rekrutmen Space & Shapes.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="hrd-body">
    <aside class="hrd-sidebar">
        <a href="{{ route('hrd.dashboard') }}" class="hrd-brand">
            <img src="{{ asset('images/space-and-shapes-logo.png') }}" alt="Space &amp; Shapes">
            <small>TALENT ACQUISITION</small>
        </a>
        <span class="sidebar-label">WORKSPACE</span>
        <nav class="sidebar-nav" aria-label="Navigasi HRD">
            <a href="{{ route('hrd.dashboard') }}" @class(['active' => request()->routeIs('hrd.dashboard')])><span>◫</span> Dashboard</a>
            <a href="{{ route('hrd.vacancies.index') }}" @class(['active' => request()->routeIs('hrd.vacancies.*')])><span>▤</span> Lowongan kerja</a>
            <a href="{{ route('hrd.applications.index') }}" @class(['active' => request()->routeIs('hrd.applications.*')])><span>◉</span> Kandidat &amp; CV</a>
            <a href="{{ route('hrd.selection.index') }}" @class(['active' => request()->routeIs('hrd.selection.*')])><span>☰</span> Kriteria seleksi</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="hrd-user"><span class="user-avatar">{{ strtoupper(mb_substr(auth()->user()->nama, 0, 1)) }}</span><div><strong>{{ auth()->user()->nama }}</strong><small>Administrator HRD</small></div></div>
            <form action="{{ route('logout') }}" method="POST">@csrf<button class="sidebar-logout" type="submit">↪ <span>Keluar</span></button></form>
        </div>
    </aside>
    <main class="hrd-main">
        <header class="hrd-topbar">
            <div class="breadcrumb"><span>Space &amp; Shapes</span><span>/</span><strong>@yield('page-title', 'Dashboard')</strong></div>
            <a href="{{ config('app.url') }}" target="_blank" rel="noopener">Lihat portal pelamar <span aria-hidden="true">↗</span></a>
        </header>
        <div class="hrd-content">
            @if (session('success')) <div class="alert-success" role="status">{{ session('success') }}</div> @endif
            @if ($errors->any()) <div class="alert-error" role="alert">{{ $errors->first() }}</div> @endif
            @yield('content')
        </div>
    </main>
</body>
</html>
