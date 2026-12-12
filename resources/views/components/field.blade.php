@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'id' => null, 'bag' => 'default', 'quiet' => false, 'options' => []])

{{-- $id sets fields with the same name apart, $bag says which form's errors to show, $quiet hides them. --}}
@php
    $id ??= $name;
    $message = $quiet ? null : $errors->getBag($bag)->first($name);
    $described = trim(($hint ? "$id-hint " : '') . ($message ? "$id-error" : ''));
@endphp

<div class="field">
    <label for="{{ $id }}">{{ $label }}</label>

    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @if ($message) aria-invalid="true" @endif
            @if ($described) aria-describedby="{{ $described }}" @endif {{ $attributes->class('input') }}>{{ $value }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @if ($message) aria-invalid="true" @endif
            @if ($described) aria-describedby="{{ $described }}" @endif {{ $attributes->class('input') }}>
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected($key === $value)>{{ $text }}</option>
            @endforeach
        </select>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($value !== null) value="{{ $value }}" @endif
            @if ($message) aria-invalid="true" @endif
            @if ($described) aria-describedby="{{ $described }}" @endif {{ $attributes->class('input') }}>
    @endif

    @if ($hint)
        <span class="muted" id="{{ $id }}-hint">{{ $hint }}</span>
    @endif
    @if ($message)
        <span class="field__error" id="{{ $id }}-error">{{ $message }}</span>
    @endif
</div>
