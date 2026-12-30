<x-layout title="Pengguna">
    <x-cinematic.page-heading title="Pengguna" description="Akun, peran, dan akses proyek.">
        <a class="button primary" href="{{ route('user.new') }}"><x-icon name="plus" :size="18" /> Tambah akun</a>
    </x-cinematic.page-heading>
    <div class="catalog-layout">
        <aside class="panel catalog-filters" aria-labelledby="user-search">
            <h2 id="user-search">Filter pengguna</h2>
            <form class="activity-filters" method="get">
                <label>Cari pengguna<input name="q" type="search" value="{{ $search }}" placeholder="Cari nama atau email"></label>
                <label>Peran pengguna<select name="peran">
                    <option value="">Semua peran</option>
                    @foreach(\App\Enums\Role::cases() as $option)
                        <option value="{{ $option->value }}" @selected($role === $option)>{{ $option->label() }}</option>
                    @endforeach
                </select></label>
                <label>Penugasan proyek<select name="program">
                    <option value="">Semua penugasan</option>
                    @foreach($programs as $program)
                        <option value="{{ $program->id }}" @selected($assignment?->is($program))>{{ $program->name }}</option>
                    @endforeach
                </select></label>
                <button class="button secondary" type="submit"><x-icon name="search" :size="16" /> Terapkan</button>
            </form>
        </aside>
        <section class="catalog-main" aria-labelledby="user-results">
            <header><h2 id="user-results">Daftar akun</h2><span class="result-count">{{ $users->total() }} akun</span></header>
            <div class="panel table-wrap">
            <table>
                <thead><tr><th scope="col">Pengguna</th><th scope="col">Peran</th><th scope="col">Penugasan proyek</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Tindakan</span></th></tr></thead>
                <tbody>
                    @forelse($users as $person)
                        @php
                            $assignmentNames = match ($person->role) {
                                \App\Enums\Role::Lead => $person->programs->pluck('name')->join(', '),
                                \App\Enums\Role::Program => $person->programs->pluck('name')->join(', ') ?: 'Lintas proyek',
                                \App\Enums\Role::Field => $person->activityAssignments->pluck('program')->unique('id')->pluck('name')->join(', '),
                                default => 'Lintas proyek',
                            };
                        @endphp
                        <tr>
                            <td data-label="Pengguna"><strong>{{ $person->name }}</strong><small>{{ $person->email }}</small></td>
                            <td data-label="Peran">{{ $person->role->label() }}</td>
                            <td data-label="Proyek">{{ $assignmentNames ?: 'Belum ditugaskan' }}</td>
                            <td data-label="Status"><x-status :state="$person->active ? 'approved' : 'missing'" :label="$person->active ? 'Aktif' : 'Nonaktif'" /></td>
                            <td class="row-link"><a class="text-link" href="{{ route('user.edit', $person) }}">Ubah</a></td>
                        </tr>
                    @empty
                        <tr><td class="empty" colspan="5">Tidak ada akun yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
            <x-pager :items="$users" />
        </section>
    </div>
</x-layout>
