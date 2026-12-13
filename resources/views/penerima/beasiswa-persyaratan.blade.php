{{-- Menu "Dokumen": dokumen tiap lamaran, upload untuk draft, perbaikan dokumen yang ditolak, dan kirim draft. --}}
@extends('layouts.app')

@section('title', 'Dokumen lamaran')

@section('content')
    <x-page-header title="Dokumen lamaran" description="Upload dokumen draft dan perbaiki dokumen yang diminta penyalur di sini." />

    @if ($applications->isEmpty())
        <x-empty-state icon="folder_open" title="Belum ada dokumen">
            Dokumen muncul di sini setelah kamu melamar beasiswa.
            <x-slot:action><x-button :href="route('penerima.beasiswa')">Cari beasiswa</x-button></x-slot:action>
        </x-empty-state>
    @else
        <div class="flex flex-col gap-6">
            @foreach ($applications as $application)
                @php
                    $scholarship = $application->scholarship;
                    $uploadedDocs = $application->documents->keyBy('scholarship_document_id');
                    $isDraft = $application->status === 'draft';
                    $inSelection = in_array($application->status, \App\Models\Application::DISQUALIFIABLE_STATUSES, true);
                    $missingRequired = $scholarship->documents->where('is_required', true)
                        ->reject(fn ($d) => $uploadedDocs->has($d->id))->count();
                @endphp

                <x-card :title="$scholarship->name" :description="$scholarship->organizationName()">
                    <x-slot:actions><x-status-chip type="application" :status="$application->publicStatus()" /></x-slot:actions>

                    @if ($application->status === 'disqualified')
                        <x-alert tone="danger" title="Lamaran gugur administrasi" class="mb-4">{{ $application->disqualified_reason }}</x-alert>
                    @endif

                    <ul class="flex flex-col gap-3">
                        @foreach ($scholarship->documents->sortBy('order') as $doc)
                            @php
                                $uploaded = $uploadedDocs->get($doc->id);
                                $canUpload = $isDraft || ($inSelection && $uploaded?->canBeRevised());
                                $bag = $errors->getBag("reupload_{$doc->id}");
                            @endphp
                            <li @class([
                                'rounded-control border p-4',
                                'border-danger bg-danger-soft' => $uploaded?->status === 'rejected',
                                'border-line' => $uploaded?->status !== 'rejected',
                            ])>
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-ink">
                                            {{ $doc->name }}
                                            <span class="text-sm font-normal text-muted">{{ $doc->is_required ? '(wajib)' : '(opsional)' }}</span>
                                        </p>
                                        @if ($uploaded)
                                            <p class="mt-0.5 truncate text-sm text-muted">
                                                <x-text-link :href="route('penerima.lamaran.dokumen', [$application->id, $uploaded->id])" target="_blank" rel="noopener" data-no-skeleton>{{ $uploaded->original_filename }}</x-text-link>
                                                · {{ $uploaded->updated_at->diffForHumans() }}
                                            </p>
                                        @else
                                            <p class="mt-0.5 text-sm text-muted">Belum diupload</p>
                                        @endif
                                    </div>
                                    @if ($uploaded)
                                        <x-status-chip type="document" :status="$uploaded->status" />
                                    @endif
                                </div>

                                @if ($uploaded?->status === 'rejected' && $uploaded->rejection_note)
                                    <p class="mt-3 text-sm text-ink"><span class="font-semibold">Catatan penyalur:</span> {{ $uploaded->rejection_note }}</p>
                                @endif
                                @if ($uploaded?->status === 'rejected' && $uploaded->revision_deadline && ! $isDraft)
                                    <p @class(['mt-1 text-sm', 'font-semibold text-danger' => $uploaded->revision_deadline->isFuture(), 'text-muted' => $uploaded->revision_deadline->isPast()])>
                                        {{ $uploaded->revision_deadline->isFuture()
                                            ? 'Upload ulang paling lambat ' . $uploaded->revision_deadline->translatedFormat('d M Y, H:i') . ' (' . $uploaded->revision_deadline->diffForHumans() . ').'
                                            : 'Tenggat perbaikan sudah lewat.' }}
                                    </p>
                                @endif

                                @if ($canUpload)
                                    <form method="POST" enctype="multipart/form-data" class="mt-3 flex flex-col gap-3"
                                        action="{{ route('lamaran.reupload', [$application->id, $doc->id]) }}"
                                        x-data="{ loading: false }" x-on:submit="loading = true">
                                        @csrf
                                        @method('PATCH')
                                        <x-file-upload name="document" :id="'doc-' . $application->id . '-' . $doc->id"
                                            :label="$uploaded ? 'File pengganti' : 'Pilih file'" :formats="$doc->formats()"
                                            :max-kb="$doc->max_size_kb ?? 2048" required />
                                        @if ($bag->has('document'))
                                            <p class="text-sm text-danger" role="alert">{{ $bag->first('document') }}</p>
                                        @endif
                                        <div>
                                            <x-button x-bind:disabled="loading">{{ $uploaded ? 'Kirim ulang' : 'Upload' }} {{ $doc->name }}</x-button>
                                        </div>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if ($isDraft)
                        <div class="mt-5 flex flex-col gap-3 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm text-muted">
                                @if ($missingRequired)
                                    Masih ada {{ $missingRequired }} dokumen wajib yang belum diupload.
                                @else
                                    Semua dokumen wajib sudah ada. Kirim sebelum {{ $scholarship->end_date->translatedFormat('d F Y') }}.
                                @endif
                            </p>
                            <form method="POST" action="{{ route('lamaran.submit', $application->id) }}" x-data="{ loading: false }" x-on:submit="loading = true">
                                @csrf
                                <x-button x-bind:disabled="loading || {{ $missingRequired > 0 ? 'true' : 'false' }}">Kirim lamaran</x-button>
                            </form>
                        </div>
                    @else
                        <div class="mt-4">
                            <x-text-link :href="route('penerima.lamaran.show', $application->id)">Lihat detail lamaran</x-text-link>
                        </div>
                    @endif
                </x-card>
            @endforeach
        </div>
    @endif
@endsection
