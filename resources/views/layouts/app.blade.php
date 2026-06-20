<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Human Resource Analytics Dashboard berbasis database dan sync data HR online.">
    <title>@yield('title', 'Human Resource Analytics') | Kelompok 3</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
</head>
@php
    $isAdmin = session('hr_role') === 'admin';
    $theme = session('hr_theme', 'light');
    $themeColor = session('hr_theme_color', 'blue');
@endphp
<body data-theme="{{ $theme }}" data-accent="{{ $themeColor }}">
    <div class="app-shell">
        <aside class="sidebar">
            <div class="brand-block">
                <strong>HR Analytics</strong>
                <small>Kelompok 3</small>
            </div>
            <nav class="sidebar-nav" aria-label="Navigasi dashboard">
                <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a>
                <a href="{{ route('employees.index') }}" @class(['active' => request()->routeIs('employees.*')])>Data Karyawan</a>
                <a href="{{ route('risks.index') }}" @class(['active' => request()->routeIs('risks.*')])>Risiko Turnover</a>
                <a href="{{ route('factors.index') }}" @class(['active' => request()->routeIs('factors.*')])>Analisis Faktor</a>
                @if ($isAdmin)
                    <a href="{{ route('data-sources.index') }}" @class(['active' => request()->routeIs('data-sources.*')])>Sumber Data</a>
                @endif
                @if ($isAdmin)
                    <a href="{{ route('sync-logs.index') }}" @class(['active' => request()->routeIs('sync-logs.*')])>Riwayat Sync</a>
                @endif
                @if ($isAdmin)
                    <a href="{{ route('import.index') }}" @class(['active' => request()->routeIs('import.*')])>Import Manual</a>
                @endif
                <a href="{{ route('exports.index') }}" @class(['active' => request()->routeIs('exports.*')])>Export Laporan</a>
                <a href="{{ route('about') }}" @class(['active' => request()->routeIs('about')])>Tentang Project</a>
                <a href="{{ route('profile') }}" @class(['active' => request()->routeIs('profile')])>Profil Kelompok</a>
                @if ($isAdmin)
                    <a href="{{ route('settings') }}" @class(['active' => request()->routeIs('settings')])>Pengaturan</a>
                @endif
            </nav>
            <form method="post" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <span>{{ session('hr_display_name', session('hr_username', 'admin')) }}</span>
                <button type="submit" class="button-secondary">Logout</button>
            </form>
        </aside>

        <main class="main-content">
            @if (session('success'))
                <div class="alert success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert error">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert error">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
