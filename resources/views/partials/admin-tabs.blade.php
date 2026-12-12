<nav class="tabs" aria-label="Admin">
    <a href="{{ route('admin.waiting') }}" @if (request()->routeIs('admin.waiting')) aria-current="page" @endif>Approvals ({{ $waitingCount }})</a>
    <a href="{{ route('admin.reports') }}" @if (request()->routeIs('admin.reports')) aria-current="page" @endif>Reports ({{ $reportCount }})</a>
    <a href="{{ route('admin.users') }}" @if (request()->routeIs('admin.users')) aria-current="page" @endif>Members</a>
    <a href="{{ route('admin.categories') }}" @if (request()->routeIs('admin.categories')) aria-current="page" @endif>Categories</a>
</nav>
