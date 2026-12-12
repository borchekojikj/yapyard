@props(['user'])
{{-- One line and no line break at the end, so a comma can follow the name. --}}
@if ($user->erased_at)<span {{ $attributes }}>{{ $user->name }}</span>@else<a {{ $attributes->class('member') }} href="{{ route('members.show', ['id' => $user->id]) }}">{{ $user->name }}</a>@endif