@extends('layouts.app')

@section('title', 'Akun')

@php
    $isFiltered = $role || $status || $search !== '';
@endphp

@section('content')
    <x-page-header title="Akun"
        description="Akun penyalur dan penerima. Suspend dipakai untuk pelanggaran, misalnya dokumen palsu atau memungut biaya pendaftaran." />

    @if ($suspendedCount)
        <x-alert tone="warning" class="mb-6">
            {{ $suspendedCount }} akun sedang di-suspend dan tampil paling atas. Tinjau lagi kalau masalahnya sudah beres.
        </x-alert>
    @endif

    <form method="GET" action="{{ route('admin.akun.index') }}"
        class="mb-6 grid gap-4 rounded-card border border-line bg-surface p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-[minmax(0,1fr)_180px_180px_auto] lg:items-end">
        <x-field name="q" label="Cari nama, email, atau lembaga" type="search" :value="$search" />
        <x-select name="role" label="Role" :selected="$role"
            :options="['' => 'Semua role', 'penyalur' => 'Penyalur', 'penerima' => 'Penerima']" />
        <x-select name="status" label="Status" :selected="$status"
            :options="['' => 'Semua status', 'active' => 'Aktif', 'suspended' => 'Di-suspend']" />
        <div class="flex flex-wrap gap-2">
            <x-button variant="secondary">Terapkan filter</x-button>
            @if ($isFiltered)
                <x-button variant="ghost" :href="route('admin.akun.index')">Hapus filter</x-button>
            @endif
        </div>
    </form>

    @if ($users->isEmpty())
        <x-card>
            @if ($isFiltered)
                <x-empty-state icon="person_search" title="Nggak ada akun yang cocok">
                    Coba kata kunci lain atau ganti filternya.
                    <x-slot:action>
                        <x-button variant="secondary" :href="route('admin.akun.index')">Hapus filter</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <x-empty-state icon="group" title="Belum ada akun">
                    Penyalur dan penerima yang mendaftar bakal muncul di sini.
                </x-empty-state>
            @endif
        </x-card>
    @else
        <x-table caption="Daftar akun" min-width="720px">
            <x-slot:head>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">Role</th>
                    <th scope="col">Status</th>
                    <th scope="col">Bergabung</th>
                    <th scope="col"><span class="sr-only">Aksi</span></th>
                </tr>
            </x-slot:head>

            @foreach ($users as $user)
                @php $org = $user->role === 'penyalur' ? $user->penyalurProfile?->organization_name : null; @endphp
                <tr>
                    <td class="max-w-80">
                        <div class="flex items-center gap-3">
                            <x-avatar :name="$org ?: $user->name" size="sm" />
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-ink">{{ $org ?: $user->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $org ? $user->name . ' · ' : '' }}{{ $user->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td>{{ $user->role === 'penyalur' ? 'Penyalur' : 'Penerima' }}</td>
                    <td>
                        @if ($user->isSuspended())
                            <x-chip tone="danger" icon="block">Di-suspend</x-chip>
                        @else
                            <x-chip tone="success">Aktif</x-chip>
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-muted">{{ $user->created_at?->locale('id')->translatedFormat('j M Y') }}</td>
                    <td class="text-right">
                        <x-button variant="ghost" :href="route('admin.akun.show', $user)">
                            Lihat akun<span class="sr-only"> {{ $org ?: $user->name }}</span>
                        </x-button>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($users->hasPages())
            <nav aria-label="Halaman daftar akun" class="mt-6 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted">
                    Halaman {{ $users->currentPage() }} dari {{ $users->lastPage() }}
                    · {{ number_format($users->total(), 0, ',', '.') }} akun
                </p>
                <div class="flex gap-2">
                    @unless ($users->onFirstPage())
                        <x-button variant="secondary" :href="$users->previousPageUrl()" rel="prev">Sebelumnya</x-button>
                    @endunless
                    @if ($users->hasMorePages())
                        <x-button variant="secondary" :href="$users->nextPageUrl()" rel="next">Berikutnya</x-button>
                    @endif
                </div>
            </nav>
        @endif
    @endif
@endsection
