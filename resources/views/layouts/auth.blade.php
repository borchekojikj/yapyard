<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="auth">
    <main class="auth__main">
        @include('partials.logo')

        <div class="auth__box stack">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>
</body>

</html>
