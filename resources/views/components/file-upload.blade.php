{{--
    Upload satu file: klik atau seret file ke area (design.md §9).
    formats: array ekstensi, mis. ['pdf', 'jpg']. maxKb: ukuran maksimal dalam KB.
    Contoh: <x-file-upload name="documents[3]" label="Kartu Tanda Mahasiswa" :formats="['pdf', 'jpg']" :max-kb="2048" required />
--}}
@props(['name', 'label', 'formats' => ['pdf'], 'maxKb' => 2048, 'hint' => null])

@php
    $id = $attributes->get('id', str_replace(['[', ']', '.'], ['-', '', '-'], $name));
    $error = $errors->first(str_replace(['[', ']'], ['.', ''], $name));
    $formatText = strtoupper(implode(', ', $formats));
    $sizeText = $maxKb >= 1024 ? rtrim(rtrim(number_format($maxKb / 1024, 1, ',', ''), '0'), ',') . ' MB' : $maxKb . ' KB';
    $describedBy = trim("{$id}-rules " . ($hint ? "{$id}-hint " : '') . ($error ? "{$id}-error" : ''));
@endphp

<div x-data="{
        file: null,
        dragging: false,
        pick(files) {
            if (!files.length) return;
            this.$refs.input.files = files;
            this.file = files[0];
        },
        size(bytes) {
            return bytes >= 1048576 ? (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.ceil(bytes / 1024) + ' KB';
        },
    }">
    <p class="text-sm font-semibold text-ink" id="{{ $id }}-label">{{ $label }}</p>

    <label for="{{ $id }}"
        x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
        x-on:drop.prevent="dragging = false; pick($event.dataTransfer.files)"
        x-bind:class="dragging ? 'border-primary bg-primary-soft' : ''"
        @class([
            'mt-1.5 flex min-h-24 items-center gap-4 rounded-control border-2 border-dashed bg-surface p-4',
            'transition-colors duration-150 hover:border-ink has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary',
            'border-danger' => $error,
            'border-line-strong' => !$error,
        ])>
        <input x-ref="input" id="{{ $id }}" name="{{ $name }}" type="file" class="sr-only"
            accept="{{ collect($formats)->map(fn ($f) => '.' . strtolower($f))->implode(',') }}"
            aria-labelledby="{{ $id }}-label" aria-describedby="{{ $describedBy }}"
            @if ($error) aria-invalid="true" @endif
            x-on:change="file = $event.target.files[0] ?? null"
            {{ $attributes->except('id') }}>

        <span class="flex size-11 shrink-0 items-center justify-center rounded-control bg-primary-soft text-primary">
            <x-icon name="upload_file" size="24" />
        </span>

        <span class="min-w-0 flex-1">
            <template x-if="!file">
                <span class="block">
                    <span class="block text-sm font-semibold text-primary">Pilih file</span>
                    <span class="block text-sm text-muted">atau seret file ke sini</span>
                </span>
            </template>
            <template x-if="file">
                <span class="block">
                    <span class="block truncate text-sm font-semibold text-ink" x-text="file.name"></span>
                    <span class="block text-sm text-muted"><span x-text="size(file.size)"></span> · klik untuk ganti</span>
                </span>
            </template>
        </span>
    </label>

    <p id="{{ $id }}-rules" class="mt-1.5 text-xs text-muted">Format {{ $formatText }}, maksimal {{ $sizeText }}.</p>
    <x-input-message :id="$id" :hint="$hint" :error="$error" />
</div>
