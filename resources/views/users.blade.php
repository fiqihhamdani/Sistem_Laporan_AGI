<x-layout title="Pengguna">
    <div class="page-heading"><div><h1>Pengguna</h1><p class="muted">Akun, peran, dan akses program.</p></div><a class="button primary" href="{{ route('user.new') }}"><x-icon name="plus" :size="18" /> Tambah akun</a></div>
    <div class="panel table-wrap">
        <table>
            <thead><tr><th>Pengguna</th><th>Peran</th><th>Penugasan program</th><th>Status</th><th><span class="sr-only">Tindakan</span></th></tr></thead>
            <tbody>
                @foreach($users as $person)
                    <tr>
                        <td data-label="Pengguna"><strong>{{ $person->name }}</strong><small>{{ $person->email }}</small></td>
                        <td data-label="Peran">{{ $person->role->label() }}</td>
                        <td data-label="Program">{{ $person->role->isAssignedTeam() ? ($person->programs->pluck('code')->join(', ') ?: 'Belum ditugaskan') : 'Lintas program' }}</td>
                        <td data-label="Status"><x-status :state="$person->active ? 'approved' : 'missing'" :label="$person->active ? 'Aktif' : 'Nonaktif'" /></td>
                        <td class="row-link"><a class="text-link" href="{{ route('user.edit', $person) }}">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <x-pager :items="$users" />
</x-layout>
