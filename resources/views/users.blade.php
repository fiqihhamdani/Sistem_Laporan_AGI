<x-layout title="Pengguna">
    <div class="page-heading"><div><h1>Pengguna</h1><p class="muted">Akun, peran, dan akses program.</p></div><a class="button primary" href="{{ route('user.new') }}"><x-icon name="plus" :size="18" /> Tambah akun</a></div>
    <div class="list-toolbar">
        <form class="activity-filters" method="get">
            <label><span class="sr-only">Cari pengguna</span><input name="q" type="search" value="{{ $search }}" placeholder="Cari nama atau email"></label>
            <label><span class="sr-only">Peran pengguna</span><select name="peran">
                <option value="">Semua peran</option>
                @foreach(\App\Enums\Role::cases() as $option)
                    <option value="{{ $option->value }}" @selected($role === $option)>{{ $option->label() }}</option>
                @endforeach
            </select></label>
            <label><span class="sr-only">Penugasan program</span><select name="program">
                <option value="">Semua penugasan</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}" @selected($assignment?->is($program))>{{ $program->name }}</option>
                @endforeach
            </select></label>
            <button class="button secondary" type="submit"><x-icon name="search" :size="16" /> Terapkan</button>
        </form>
        <span class="result-count">{{ $users->total() }} akun</span>
    </div>
    <div class="panel table-wrap">
        <table>
            <thead><tr><th>Pengguna</th><th>Peran</th><th>Penugasan program</th><th>Status</th><th><span class="sr-only">Tindakan</span></th></tr></thead>
            <tbody>
                @forelse($users as $person)
                    @php
                        $assignmentNames = match ($person->role) {
                            \App\Enums\Role::Lead => $person->programs->pluck('name')->join(', '),
                            \App\Enums\Role::Field => $person->activityAssignments->pluck('program')->unique('id')->pluck('name')->join(', '),
                            default => 'Lintas program',
                        };
                    @endphp
                    <tr>
                        <td data-label="Pengguna"><strong>{{ $person->name }}</strong><small>{{ $person->email }}</small></td>
                        <td data-label="Peran">{{ $person->role->label() }}</td>
                        <td data-label="Program">{{ $assignmentNames ?: 'Belum ditugaskan' }}</td>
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
</x-layout>
