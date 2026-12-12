<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
    @stack('head')
</head>

<body>
    <a class="skip-link" href="#content">Skip to content</a>

    <header class="nav">
        <div class="wrap nav__row">
            @include('partials.logo')

            <form class="search" action="{{ route('home') }}" role="search">
                <label class="sr-only" for="search">Search discussions</label>
                <input id="search" name="q" type="search" placeholder="Search" maxlength="100" value="{{ $search ?? '' }}">
                <button type="submit" aria-label="Search"><x-icon name="search" /></button>
            </form>

            <nav class="nav__links" aria-label="Account">
                @guest
                    <a class="link" href="{{ route('login') }}">Log in</a>
                    <a class="link" href="{{ route('register') }}">Create account</a>
                @else
                    @if (Auth::user()->isAdmin())
                        <a class="link" href="{{ route('admin.waiting') }}">Admin
                            @if ($waitingCount + $reportCount)
                                <span class="count">{{ $waitingCount + $reportCount }}</span><span class="sr-only"> open tasks</span>
                            @endif
                        </a>
                    @endif
                    <a class="icon-link" href="{{ route('notifications') }}" aria-label="Notifications{{ $unreadCount ? ", $unreadCount new" : '' }}">
                        <x-icon name="bell" />
                        @if ($unreadCount)
                            <span class="count" aria-hidden="true">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                        @endif
                    </a>
                    <details class="menu">
                        <summary><x-avatar :user="Auth::user()" :size="40" /><span class="menu__name">{{ Auth::user()->name }}</span></summary>
                        <div class="menu__list">
                            <a href="{{ route('members.show', ['id' => Auth::id()]) }}">Your profile</a>
                            <a href="{{ route('saved') }}">Saved discussions</a>
                            <a href="{{ route('profile.edit') }}">Settings</a>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit">Log out</button>
                            </form>
                        </div>
                    </details>
                @endguest
            </nav>
        </div>
    </header>

    <main id="content">
        @yield('content')
    </main>

    <footer class="footer">
        <div class="wrap footer__row">
            <span>{{ config('app.name') }} {{ date('Y') }}</span>
            <a class="link" href="{{ route('rules') }}">House rules</a>
        </div>
    </footer>

    <div class="toasts" data-toasts>@include('partials.flash')</div>
</body>

</html>
