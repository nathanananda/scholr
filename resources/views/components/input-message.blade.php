{{--
    Hint dan pesan error di bawah field. Dipakai oleh x-field, x-select, x-textarea, x-file-upload, x-radio-card.
    id dipakai untuk aria-describedby: hint = "{id}-hint", error = "{id}-error".
--}}
@props(['id', 'hint' => null, 'error' => null])

@if ($hint)
    <p id="{{ $id }}-hint" class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
@endif

@if ($error)
    <p id="{{ $id }}-error" class="mt-1.5 flex items-start gap-1.5 text-sm font-medium text-danger">
        <x-icon name="error" size="18" />
        <span>{{ $error }}</span>
    </p>
@endif
