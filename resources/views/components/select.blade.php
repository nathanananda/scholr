{{--
    Select dengan label, hint, error.
    options: array [value => label]. Atau isi <option> sendiri lewat slot.
    Contoh:
    <x-select name="jenjang" label="Jenjang" :options="['s1' => 'S1', 's2' => 'S2']" :selected="old('jenjang')" placeholder="Pilih jenjang" />
--}}
@props(['name', 'label', 'options' => [], 'selected' => null, 'placeholder' => null, 'hint' => null])

@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], ['-', '', '-'], $name));
    $error = $errors->first(str_replace(['[', ']'], ['.', ''], $name));
    $describedBy = trim(($hint ? "{$id}-hint " : '') . ($error ? "{$id}-error" : ''));
@endphp

<div>
    <label for="{{ $id }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>

    <div class="relative mt-1.5">
        <select id="{{ $id }}" name="{{ $name }}"
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->except('id')->class([
                'block min-h-11 w-full appearance-none rounded-control border bg-surface pl-3.5 pr-11 text-base text-ink',
                'transition-colors duration-150 disabled:bg-subtle disabled:text-muted',
                'border-danger' => $error,
                'border-line-strong hover:border-ink' => !$error,
            ]) }}>
            @if ($placeholder)
                <option value="" disabled @selected(blank($selected))>{{ $placeholder }}</option>
            @endif
            @foreach ($options as $value => $text)
                <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $text }}</option>
            @endforeach
            {{ $slot }}
        </select>
        <x-icon name="expand_more" size="22" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-muted" />
    </div>

    <x-input-message :id="$id" :hint="$hint" :error="$error" />
</div>
