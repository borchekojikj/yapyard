@props(['name'])
<svg {{ $attributes->class('icon') }} aria-hidden="true" width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('heart') <path d="M10 17S2.5 12.5 2.5 7.3A3.8 3.8 0 0 1 10 5.8a3.8 3.8 0 0 1 7.5 1.5C17.5 12.5 10 17 10 17z" /> @break
        @case('bookmark') <path d="M5 3h10v14l-5-3.5L5 17z" /> @break
        @case('bell') <path d="M4.5 14V9a5.5 5.5 0 0 1 11 0v5l1.5 1H3zM8.3 17.5h3.4" /> @break
        @case('search') <path d="M14 14l3.5 3.5M15.5 9a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0z" /> @break
        @case('spot') <path d="M10 18s6-5.3 6-10A6 6 0 0 0 4 8c0 4.7 6 10 6 10zM12 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0z" /> @break
        @case('check') <path d="M4 10.5l4 4 8-9" /> @break
        @case('link') <path d="M8.5 11.5a3.5 3.5 0 0 0 5 0l2.5-2.5a3.5 3.5 0 0 0-5-5l-1 1M11.5 8.5a3.5 3.5 0 0 0-5 0L4 11a3.5 3.5 0 0 0 5 5l1-1" /> @break
    @endswitch
</svg>
