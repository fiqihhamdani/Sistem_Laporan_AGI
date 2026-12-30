<x-layout title="Tentukan Koord" section="Proyek">
    <x-cinematic.page-heading title="Tentukan Koord" :description="$program->name" :back="route('program', $program)" back-label="Kembali ke proyek" />
    <form class="panel form-panel form-stack" method="post" action="{{ route('program.assign', $program) }}">
        @csrf
        <x-project-matrix.coordinator-fields :$heads :$assigned />
        <button class="button primary">Simpan penugasan</button>
    </form>
</x-layout>
