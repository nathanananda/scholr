{{--
    Input teks dengan label yang selalu terlihat, hint, dan error inline (design.md §9).
    type: text | email | password | number | date | tel | ... (password otomatis punya tombol lihat)
    Contoh: <x-field name="email" label="Email" type="email" :value="old('email')" required />
--}}
@props(['name', 'label', 'type' => 'text', 'hint' => null])

@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], ['-', '', '-'], $name));
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($errorKey);
    $describedBy = trim(($hint ? "{$id}-hint " : '') . ($error ? "{$id}-error" : ''));
    $isPassword = $type === 'password';
@endphp

<div @if ($isPassword) x-data="{ show: false }" @endif>
    <label for="{{ $id }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>

    <div class="relative mt-1.5">
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @if ($isPassword) x-bind:type="show ? 'text' : 'password'" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->except('id')->class([
                'block min-h-11 w-full rounded-control border bg-surface px-3.5 text-base text-ink',
                'placeholder:text-muted transition-colors duration-150 disabled:bg-subtle disabled:text-muted',
                'pr-12' => $isPassword,
                'border-danger' => $error,
                'border-line-strong hover:border-ink' => !$error,
            ]) }}>

        @if ($isPassword)
            <button type="button" x-on:click="show = !show"
                x-bind:aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
                x-bind:aria-pressed="show.toString()" aria-label="Tampilkan password" aria-pressed="false"
                class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-control text-muted transition-colors duration-150 hover:text-ink">
                <span class="material-symbols-rounded text-[22px]" aria-hidden="true"
                    x-text="show ? 'visibility_off' : 'visibility'">visibility</span>
            </button>
        @endif
    </div>

    <x-input-message :id="$id" :hint="$hint" :error="$error" />
</div>
