<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Dashboard') | Novera</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/novera.css') }}">
</head>

<body>
    <div class="app-shell">

        <aside class="sidebar">
            <a href="{{ route('dashboard') }}" class="brand">
                novera<span>.</span>
            </a>

            <nav class="navigation" aria-label="Hoofdnavigatie">

                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    Overzicht
                </a>

                <a href="{{ route('submissions.create') }}"
                    class="{{ request()->routeIs('submissions.create') ? 'active' : '' }}">
                    Nieuwe bestelling
                </a>

                <a href="{{ route('orders.index') }}" class="{{ request()->routeIs('orders.*') ? 'active' : '' }}">
                    Bestellingen
                </a>

                <a href="{{ route('submissions.index') }}"
                    class="{{ request()->routeIs('submissions.index', 'submissions.show') ? 'active' : '' }}">
                    Historiek
                </a>

                <a href="{{ route('reviews.index') }}" class="{{ request()->routeIs('reviews.*') ? 'active' : '' }}">
                    Menselijke controle
                </a>

                <a href="{{ route('benchmark') }}" class="{{ request()->routeIs('benchmark') ? 'active' : '' }}">
                    Benchmark
                </a>

            </nav>

            <div class="sidebar-footer">
                <span class="online-dot"></span>
                Novera Workspace
            </div>
        </aside>

        <main class="main-content">

            <header class="topbar">
                <div class="breadcrumb">
                    Werkruimte / @yield('title', 'Overzicht')
                </div>

                <div class="current-date">
                    {{ now()->format('d/m/Y') }}
                </div>
            </header>

            @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-error">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @yield('content')

        </main>

    </div>

    @stack('scripts')
</body>

</html>