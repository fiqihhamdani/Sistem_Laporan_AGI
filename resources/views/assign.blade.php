<x-layout title="Atur tim" section="Program">
    <a class="back-link" href="{{ route('program', $program) }}">← Program {{ $program->code }}</a>
    <div class="page-heading"><div><h1>Atur tim program</h1><p class="muted">{{ $program->name }}</p></div></div>
    <form class="panel form-panel form-stack" method="post" action="{{ route('program.assign', $program) }}">
        @csrf
        <fieldset>
            <legend>Pengguna dengan akses ke program ini</legend>
            @forelse($team as $person)
                <label class="checkbox"><input type="checkbox" name="users[]" value="{{ $person->id }}" @checked(in_array($person->id, old('users', $program->users->modelKeys())))> {{ $person->name }} · {{ $person->role->label() }}{{ $person->active ? '' : ' (nonaktif)' }}</label>
            @empty
                <p class="muted">Belum ada akun Kepala Program Kerja atau Staf Lapangan.</p>
            @endforelse
        </fieldset>
        <button class="button primary">Simpan penugasan</button>
    </form>
</x-layout>
