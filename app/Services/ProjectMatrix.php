<?php

namespace App\Services;

use App\Models\Program;
use App\Models\ProgramPic;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectMatrix
{
    public function validate(Request $request, ?int $donorId, bool $required = false): array
    {
        foreach (['fundings', 'locations', 'pics'] as $group) {
            $rows = $request->input($group);
            if (is_array($rows) && count($rows) <= 30) {
                $request->merge([$group => array_values(array_filter($rows, fn ($row) => ! is_array($row)
                    || collect($row)->contains(fn ($value) => $value !== null && $value !== '')))]);
            }
        }

        $withoutDonor = Rule::prohibitedIf($donorId === null);
        $presence = $required ? 'required' : 'nullable';
        $groupPresence = $required ? 'required' : 'sometimes';

        $data = $request->validate([
            'primary_starts_on' => [$withoutDonor, $presence, 'required_with:primary_ends_on', 'date_format:Y-m-d'],
            'primary_ends_on' => [$withoutDonor, $presence, 'required_with:primary_starts_on', 'date_format:Y-m-d', 'after_or_equal:primary_starts_on'],
            'fundings' => [$withoutDonor, 'array', 'max:30'],
            'fundings.*' => ['required', 'array:donor_id,starts_on,ends_on'],
            'fundings.*.donor_id' => ['required', 'integer', 'distinct', Rule::exists('donors', 'id'), Rule::notIn([$donorId])],
            'fundings.*.starts_on' => [$presence, 'required_with:fundings.*.ends_on', 'date_format:Y-m-d'],
            'fundings.*.ends_on' => [$presence, 'required_with:fundings.*.starts_on', 'date_format:Y-m-d', 'after_or_equal:fundings.*.starts_on'],
            'locations' => [$groupPresence, 'array', 'max:30'],
            'locations.*' => ['required', 'array:regency,district,village,details'],
            'locations.*.regency' => [$presence, 'string', 'max:120'],
            'locations.*.district' => ['nullable', 'string', 'max:120'],
            'locations.*.village' => ['nullable', 'string', 'max:120'],
            'locations.*.details' => ['nullable', 'string', 'max:500'],
            'pics' => [$groupPresence, 'array', 'max:30'],
            'pics.*' => ['required', 'array:role,user_id,note'],
            'pics.*.role' => ['required', Rule::in(array_keys(ProgramPic::ROLES))],
            'pics.*.user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'pics.*.note' => ['nullable', 'string', 'max:500'],
        ], [
            'fundings.*.donor_id.not_in' => 'Donor utama sudah tercantum pada bagian pendanaan.',
            'locations.required' => 'Isi minimal satu lokasi proyek.',
            'pics.required' => 'Pilih PIC untuk peran PO, FINC, dan MEL.',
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

        if ($required && ($missingRoles = array_diff_key(ProgramPic::ROLES, array_flip(array_column($data['pics'], 'role'))))) {
            throw ValidationException::withMessages(['pics' => 'Pilih PIC untuk peran '.implode(', ', $missingRoles).'.']);
        }

        return $data;
    }

    public function replace(Program $program, array $data): void
    {
        $pics = $data['pics'] ?? [];
        $this->validatePics($program, $pics);

        $fundings = $data['fundings'] ?? [];
        if (isset($data['primary_starts_on'], $data['primary_ends_on'])) {
            $fundings[] = [
                'donor_id' => $program->donor_id,
                'starts_on' => $data['primary_starts_on'],
                'ends_on' => $data['primary_ends_on'],
            ];
        }

        $program->fundings()->delete();
        $program->fundings()->createMany($fundings);
        $program->locations()->delete();
        $program->locations()->createMany($data['locations'] ?? []);
        $program->pics()->whereIn('role', array_keys(ProgramPic::ROLES))->delete();
        $program->pics()->createMany($pics);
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
            }
            $selected[$role][$id] = true;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
