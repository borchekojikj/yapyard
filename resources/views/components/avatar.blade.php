@props(['user', 'size' => 44])
@if ($user->avatarUrl())
    <img class="avatar" src="{{ $user->avatarUrl() }}" alt="" width="{{ $size }}" height="{{ $size }}" style="width: {{ $size }}px; height: {{ $size }}px">
@else
    <span class="avatar" aria-hidden="true" style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * .46) }}px">{{ $user->erased_at ? '' : mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
@endif
