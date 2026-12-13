{{--
    Filter + daftar beasiswa (publik & penerima).
    Variabel: $scholarships (paginator), $action (URL form filter), $showRoute (nama route detail),
              $eligibility (koleksi id => bool, opsional), $userApplications (koleksi id, opsional)
--}}
<form method="GET" action="{{ $action }}" class="mb-6 grid gap-3 rounded-card border border-line bg-surface p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))_auto] lg:items-end">
    <x-field name="q" label="Cari" type="search" :value="request('q')" placeholder="Nama beasiswa atau lembaga" />
    <x-select name="jenjang" label="Jenjang" placeholder="Semua jenjang" :selected="request('jenjang')"
        :options="collect(\App\Models\Scholarships::EDUCATION_LABELS)->except('all')->all()" />
    <x-select name="kategori" label="Kategori" placeholder="Semua kategori" :selected="request('kategori')"
        :options="array_combine(\App\Models\Scholarships::CATEGORIES, \App\Models\Scholarships::CATEGORIES)" />
    <x-select name="sort" label="Urutkan" :selected="request('sort', 'terbaru')"
        :options="['terbaru' => 'Terbaru', 'deadline' => 'Deadline terdekat']" />
    <div class="flex flex-col gap-3 sm:col-span-2 lg:col-span-1">
        <x-checkbox name="open" value="1" :checked="request()->boolean('open')">Sedang dibuka</x-checkbox>
        <x-button>Terapkan</x-button>
    </div>
</form>

@if ($scholarships->isEmpty())
    <x-empty-state icon="search_off" title="Belum ada beasiswa yang cocok">
        Coba hapus beberapa filter atau cari dengan kata lain.
        <x-slot:action><x-button variant="secondary" :href="$action">Hapus filter</x-button></x-slot:action>
    </x-empty-state>
@else
    <p class="mb-4 text-sm text-muted">{{ $scholarships->total() }} beasiswa</p>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($scholarships as $scholarship)
            @include('beasiswa.partials.card', [
                'href' => route($showRoute, $scholarship->id),
                'eligible' => isset($eligibility) ? $eligibility[$scholarship->id] ?? null : null,
                'applied' => isset($userApplications) && $userApplications->contains($scholarship->id),
            ])
        @endforeach
    </div>
    <div class="mt-6">{{ $scholarships->links() }}</div>
@endif
