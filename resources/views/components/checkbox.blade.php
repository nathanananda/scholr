{{--
    Checkbox dengan label yang bisa diklik, hint opsional, dan error inline (design.md §9).
    Target sentuh setinggi 44px. Nama array seperti `checklist[ktp_pj]` dicocokkan dengan error `checklist.ktp_pj`.
    Contoh:
    <x-checkbox name="checklist[ktp_pj]" :checked="old('checklist.ktp_pj')">KTP penanggung jawab terbaca</x-checkbox>
--}}
@props(['name', 'value' => '1', 'checked' => false, 'hint' => null])

@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], ['-', '', '-'], $name));
    $error = $errors->first(str_replace(['[', ']'], ['.', ''], $name));
    $describedBy = trim(($hint ? "{$id}-hint " : '') . ($error ? "{$id}-error" : ''));
@endphp

<div>
    <label for="{{ $id }}" class="flex min-h-11 items-start gap-3 py-2.5">
        <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($checked)
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->except('id')->class([
                'mt-0.5 size-5 shrink-0 rounded border-line-strong accent-primary',
                'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
            ]) }}>
        <span class="text-sm text-ink">{{ $slot }}</span>
    </label>
    <x-input-message :id="$id" :hint="$hint" :error="$error" />
</div>
