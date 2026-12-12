<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#ffd23f">
<title>@if (isset($plainTitle)){{ $plainTitle }} - {{ config('app.name') }}@elseif (View::hasSection('title')){!! View::getSection('title') !!} - {{ config('app.name') }}@else{{ config('app.name') }}: the forum where every topic starts with a photo @endif</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="preconnect" href="https://cdn.fontshare.com" crossorigin>
{{-- One request per family: Fontshare only returns the first family of a combined request. --}}
<link rel="stylesheet" href="https://api.fontshare.com/v2/css?f[]=chubbo@700&display=swap">
<link rel="stylesheet" href="https://api.fontshare.com/v2/css?f[]=switzer@400,600&display=swap">
@vite(['resources/sass/app.scss', 'resources/js/app.js'])
