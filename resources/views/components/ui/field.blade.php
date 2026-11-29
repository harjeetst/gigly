@props(['label', 'name', 'type' => 'text', 'hint' => null, 'value' => null])
@php
    $id = 'f_'.str_replace(['.', '[', ']'], '_', $name);
    $invalid = $errors->has($name);
@endphp
<div {{ $attributes->only('class') }}>
    <label class="label" for="{{ $id }}">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" class="input" rows="5" aria-invalid="{{ $invalid ? 'true' : 'false' }}" {{ $attributes->except('class') }}>{{ $value ?? old($name) }}</textarea>
    @elseif ($type === 'select')
        <select id="{{ $id }}" name="{{ $name }}" class="input" aria-invalid="{{ $invalid ? 'true' : 'false' }}" {{ $attributes->except('class') }}>{{ $slot }}</select>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" class="input" aria-invalid="{{ $invalid ? 'true' : 'false' }}"
            @if (! in_array($type, ['password', 'file'], true) && ! $attributes->has('wire:model')) value="{{ $value ?? old($name) }}" @endif
            {{ $attributes->except('class') }}>
    @endif
    @if ($hint)<p class="hint mt-1">{{ $hint }}</p>@endif
    @error($name)<p class="error" role="alert">{{ $message }}</p>@enderror
</div>
