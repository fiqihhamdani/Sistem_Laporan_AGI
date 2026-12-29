<?php

namespace App\Http\Controllers;

use App\Models\Donor;
use App\Models\Program;
use App\Models\ProgramPic;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectMatrixController extends Controller
{
    public function edit(Program $program)
    {
        Gate::authorize('assign', Program::class);
        Gate::authorize('view', $program);

        $program->load('donor', 'fundings', 'locations', 'pics');
        $donors = Donor::query()->whereKeyNot($program->donor_id ?? 0)->orderBy('name')->get();
        $accounts = User::query()
            ->where(fn ($query) => $query->where('active', true)->orWhereIn('id', $program->pics->pluck('user_id')))
            ->orderBy('name')->orderBy('id')->get();

        return view('project-matrix', compact('program', 'donors', 'accounts'));
    }

    public function update(Request $request, Program $program)
    {
        Gate::authorize('assign', Program::class);
        Gate::authorize('view', $program);

        foreach (['fundings', 'locations', 'pics'] as $group) {
            $rows = $request->input($group);
            if (is_array($rows) && count($rows) <= 30) {
                $request->merge([$group => array_values(array_filter($rows, fn ($row) => ! is_array($row)
                    || collect($row)->contains(fn ($value) => $value !== null && $value !== '')))]);
            }
        }

        $withoutDonor = Rule::prohibitedIf($program->donor_id === null);
        $data = $request->validate([
            'matrix_revision' => ['required', 'integer', 'min:0'],
            'primary_starts_on' => [$withoutDonor, 'nullable', 'required_with:primary_ends_on', 'date_format:Y-m-d'],
            'primary_ends_on' => [$withoutDonor, 'nullable', 'required_with:primary_starts_on', 'date_format:Y-m-d', 'after_or_equal:primary_starts_on'],
            'fundings' => [$withoutDonor, 'array', 'max:30'],
            'fundings.*' => ['required', 'array:donor_id,starts_on,ends_on'],
            'fundings.*.donor_id' => ['required', 'integer', 'distinct', Rule::exists('donors', 'id'), Rule::notIn([$program->donor_id])],
            'fundings.*.starts_on' => ['nullable', 'required_with:fundings.*.ends_on', 'date_format:Y-m-d'],
            'fundings.*.ends_on' => ['nullable', 'required_with:fundings.*.starts_on', 'date_format:Y-m-d', 'after_or_equal:fundings.*.starts_on'],
            'locations' => ['array', 'max:30'],
            'locations.*' => ['required', 'array:regency,district,village,details'],
            'locations.*.regency' => ['nullable', 'string', 'max:120'],
            'locations.*.district' => ['nullable', 'string', 'max:120'],
            'locations.*.village' => ['nullable', 'string', 'max:120'],
            'locations.*.details' => ['nullable', 'string', 'max:500'],
            'pics' => ['array', 'max:30'],
            'pics.*' => ['required', 'array:role,user_id,note'],
            'pics.*.role' => ['required', Rule::in(array_keys(ProgramPic::ROLES))],
            'pics.*.user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'pics.*.note' => ['nullable', 'string', 'max:500'],
        ], [
            'fundings.*.donor_id.not_in' => 'Donor utama sudah tercantum pada bagian pendanaan.',
        ], [
            'primary_starts_on' => 'tanggal mulai pendanaan donor utama',
            'primary_ends_on' => 'tanggal selesai pendanaan donor utama',
            'fundings.*.donor_id' => 'donor',
            'fundings.*.starts_on' => 'tanggal mulai pendanaan',
            'fundings.*.ends_on' => 'tanggal selesai pendanaan',
            'locations.*.regency' => 'kabupaten/kota',
            'locations.*.district' => 'kecamatan',
            'locations.*.village' => 'desa/kelurahan',
            'locations.*.details' => 'detail lokasi',
            'pics.*.role' => 'peran PIC',
            'pics.*.user_id' => 'akun PIC',
            'pics.*.note' => 'catatan tugas',
        ]);

        DB::transaction(function () use ($program, $data) {
            $current = Program::query()->lockForUpdate()->findOrFail($program->id);
            if ($current->matrix_revision !== (int) $data['matrix_revision'] || $current->donor_id !== $program->donor_id) {
                throw ValidationException::withMessages([
                    'matrix_revision' => 'Matriks proyek telah diperbarui. Muat ulang formulir sebelum menyimpan.',
                ]);
            }

            $pics = $data['pics'] ?? [];
            $this->validatePics($current, $pics);

            $fundings = $data['fundings'] ?? [];
            if (isset($data['primary_starts_on'], $data['primary_ends_on'])) {
                $fundings[] = [
                    'donor_id' => $current->donor_id,
                    'starts_on' => $data['primary_starts_on'],
                    'ends_on' => $data['primary_ends_on'],
                ];
            }

            $current->fundings()->delete();
            $current->fundings()->createMany($fundings);
            $current->locations()->delete();
            $current->locations()->createMany($data['locations'] ?? []);
            $current->pics()->delete();
            $current->pics()->createMany($pics);
            $current->matrix_revision++;
            $current->save();
        }, 3);

        return redirect()->route('program', $program)->with('notice', 'Matriks proyek disimpan.');
    }

    private function validatePics(Program $program, array $pics): void
    {
        $existing = $program->pics()->get()->groupBy('role');
        $accounts = User::query()->whereKey(array_column($pics, 'user_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $selected = [];
        $errors = [];

        foreach ($pics as $index => $pic) {
            $role = $pic['role'];
            $id = (int) $pic['user_id'];
            if (! $accounts->has($id) || (! $accounts[$id]->active && ! $existing->get($role, collect())->contains('user_id', $id))) {
                $errors["pics.$index.user_id"] = 'Pilih akun aktif untuk penunjukan PIC baru.';
            } elseif (isset($selected[$role][$id])) {
                $errors["pics.$index.user_id"] = 'Akun ini sudah dipilih untuk peran PIC yang sama.';
            } elseif ($role === 'koord' && ! empty($selected['koord'])) {
                $errors["pics.$index.role"] = 'Satu proyek hanya dapat memiliki satu Koord.';
            }
            $selected[$role][$id] = true;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
