<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head', ['plainTitle' => $heading])
</head>

<body class="auth">
    <main class="auth__main">
        @include('partials.logo')
        <div class="auth__box stack">
            <h1>{{ $heading }}</h1>
            <p>{{ $text }}</p>
            <a class="btn" href="{{ route('home') }}">See all discussions</a>
        </div>
    </main>
</body>

</html>
