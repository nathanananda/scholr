{{--
    Textarea dengan label, hint, error.
    Contoh: <x-textarea name="note" label="Catatan untuk pelamar" rows="4">{{ old('note') }}</x-textarea>
--}}
@props(['name', 'label', 'hint' => null])

@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], ['-', '', '-'], $name));
    $error = $errors->first(str_replace(['[', ']'], ['.', ''], $name));
    $describedBy = trim(($hint ? "{$id}-hint " : '') . ($error ? "{$id}-error" : ''));
@endphp

<div>
    <label for="{{ $id }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>

    <textarea id="{{ $id }}" name="{{ $name }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->except('id')->merge(['rows' => 4])->class([
            'mt-1.5 block w-full rounded-control border bg-surface px-3.5 py-2.5 text-base leading-relaxed text-ink',
            'placeholder:text-muted transition-colors duration-150 disabled:bg-subtle disabled:text-muted',
            'border-danger' => $error,
            'border-line-strong hover:border-ink' => !$error,
        ]) }}>{{ $slot }}</textarea>

    <x-input-message :id="$id" :hint="$hint" :error="$error" />
</div>
