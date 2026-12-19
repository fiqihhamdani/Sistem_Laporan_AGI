<x-layout title="Kegiatan">
    <div class="page-heading"><div><h1>Kegiatan</h1><p class="muted">Jadwal, kelengkapan dokumen, dan status persetujuan.</p></div></div>
    <div class="list-toolbar">
        <form class="search-form" method="get">
            <label class="sr-only" for="q">Cari kegiatan</label><input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cari nama kegiatan">
            <button class="button secondary"><x-icon name="search" :size="17" /> Cari</button>
        </form>
        <span class="result-count">{{ $activities->total() }} kegiatan{{ $search !== '' ? ' ditemukan' : '' }}</span>
    </div>
    <div class="panel"><x-activity-list :activities="$activities" show-program /></div>
    <x-pager :items="$activities" />
</x-layout>
