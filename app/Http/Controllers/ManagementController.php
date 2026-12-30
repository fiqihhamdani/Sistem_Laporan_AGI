<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Donor;
use App\Models\Program;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ActivityRequirements;
use App\Services\ProgramDeletion;
use App\Services\ProjectMatrix;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ManagementController extends Controller
{
    public function programForm(Request $request, ?Program $program = null)
    {
        Gate::authorize($program ? 'manage' : 'create', Program::class);

        $donors = Donor::orderBy('name')->orderBy('id')->get();
        if (! $program && $donors->isEmpty()) {
            return to_route('donor.new');
        }
        $selectedDonor = $program?->donor_id ?? $donors->find($request->integer('donor'))?->id;

        $accounts = $program ? collect() : User::where('active', true)->orderBy('name')->orderBy('id')->get();
        $heads = $accounts->whereIn('role', Role::COORDINATOR_ROLES);

        return view('edit-program', ['program' => $program ?? new Program, ...compact('donors', 'selectedDonor', 'accounts', 'heads')]);
    }

    public function saveProgram(Request $request, ProjectMatrix $matrix, ?Program $program = null)
    {
        Gate::authorize($program ? 'manage' : 'create', Program::class);
        $program = DB::transaction(function () use ($program, $request, $matrix) {
            $current = $program ? Program::lockForUpdate()->findOrFail($program->id) : new Program;
            $donorRequired = ! $current->exists || $current->donor_id !== null;
            $datesRequired = ! $current->exists || ($current->starts_on !== null && $request->hasAny(['starts_on', 'ends_on']));
            $datePresence = $datesRequired ? 'required' : 'nullable';
            $fields = $request->validate([
                'donor_id' => [$donorRequired ? 'required' : 'nullable', 'integer', Rule::exists(Donor::class, 'id')],
                'name' => ['required', 'string', 'max:180'],
                'description' => ['nullable', 'string', 'max:5000'],
                'starts_on' => [$datePresence, 'required_with:ends_on', 'date_format:Y-m-d'],
                'ends_on' => [$datePresence, 'required_with:starts_on', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            ], [
                'starts_on.required_with' => 'Isi tanggal mulai proyek jika tanggal selesai diisi.',
                'ends_on.required_with' => 'Isi tanggal selesai proyek jika tanggal mulai diisi.',
                'ends_on.after_or_equal' => 'Tanggal selesai proyek tidak boleh lebih awal dari tanggal mulai proyek.',
            ]);
            if (! $program) {
                $matrixFields = $matrix->validate($request, (int) $fields['donor_id'], required: true);
                $coordinator = $this->validateCoordinator($request, required: true);
            }

            $current->fill($fields);
            if ($current->exists && $current->isDirty('donor_id')) {
                $current->matrix_revision++;
            }
            $current->save();

            if (! $program) {
                $matrix->replace($current, $matrixFields);
                $this->syncCoordinator($current, $coordinator);
            }

            return $current;
        }, 3);

        return to_route('program', $program)->with('notice', 'Proyek disimpan.');
    }

    public function confirmProgramDeletion(Program $program)
    {
        Gate::authorize('manage', Program::class);
        Gate::authorize('view', $program);

        return view('confirm-deletion', [
            'title' => 'Hapus proyek',
            'name' => $program->name,
            'context' => null,
            'consequence' => 'Proyek ini beserta '.$program->activities()->count().' kegiatan, dokumen, lampiran, riwayat persetujuan, dan penugasan tim di dalamnya akan dihapus permanen. Akun anggota tim tetap tersedia.',
            'returnUrl' => route('program', $program),
            'action' => route('program.destroy', $program),
        ]);
    }

    public function deleteProgram(Request $request, Program $program, ProgramDeletion $deletion)
    {
        Gate::authorize('manage', Program::class);
        Gate::authorize('view', $program);
        $request->validate(['confirm_deletion' => ['accepted']], ['confirm_deletion.accepted' => 'Centang konfirmasi untuk melanjutkan.']);

        $cleaned = $deletion->deleteProgram($program);

        return to_route('programs')->with('notice', 'Proyek dihapus.')
            ->with('warning', $cleaned ? null : 'Pembersihan sebagian berkas privat belum selesai.');
    }

    public function assignForm(Program $program)
    {
        Gate::authorize('assign', Program::class);
        $heads = User::eligibleCoordinators()->orderBy('name')->orderBy('id')->get();
        $assigned = $program->heads()->orderBy('users.name')->orderBy('users.id')->get();

        return view('assign', compact('program', 'heads', 'assigned'));
    }

    public function assign(Request $request, Program $program)
    {
        Gate::authorize('assign', Program::class);
        $fields = $this->validateCoordinator($request);
        DB::transaction(function () use ($program, $fields) {
            $locked = Program::lockForUpdate()->findOrFail($program->id);
            $this->syncCoordinator($locked, $fields);
        }, 3);

        return to_route('program', $program)->with('notice', 'Penunjukan Koord disimpan.');
    }

    private function validateCoordinator(Request $request, bool $required = false): array
    {
        if ($request->input('users') === [null]) {
            $request->merge(['users' => []]);
        }

        return $request->validate([
            'users' => [$required ? 'required' : 'sometimes', 'array', 'list', 'max:1'],
            'users.*' => ['integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'users.required' => 'Pilih Koord untuk proyek ini.',
            'users.max' => 'Pilih satu Koord untuk proyek ini.',
        ]);
    }

    private function syncCoordinator(Program $program, array $fields): void
    {
        $ids = $fields['users'] ?? [];
        $eligible = User::eligibleCoordinators()->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck('id');
        if ($eligible->count() !== count($ids)) {
            throw ValidationException::withMessages(['users' => 'Pilih akun Kepala Program Kerja atau Manager Program yang aktif.']);
        }
        $removed = $program->users()->whereIn('users.role', Role::COORDINATOR_ROLES)->pluck('users.id')->diff($eligible);
        $program->users()->detach($removed->all());
        foreach ($eligible as $id) {
            $pivot = array_key_exists('note', $fields) ? ['coordination_note' => $fields['note']] : [];
            $program->users()->syncWithoutDetaching([$id => $pivot]);
        }
    }

    public function activityForm(Program $program, ?Activity $activity = null)
    {
        Gate::authorize($activity ? 'manage' : 'create', Program::class);
        abort_if($activity && $activity->program_id !== $program->id, 404);

        return view('edit-activity', ['program' => $program, 'activity' => $activity ?? new Activity]);
    }

    public function saveActivity(Request $request, ActivityRequirements $requirements, Program $program, ?Activity $activity = null)
    {
        Gate::authorize($activity ? 'manage' : 'create', Program::class);
        abort_if($activity && $activity->program_id !== $program->id, 404);
        $activity = DB::transaction(function () use ($request, $program, $activity, $requirements) {
            $locked = Program::lockForUpdate()->findOrFail($program->id);
            $fields = $request->validate([
                'code' => ['required', 'string', 'max:32', Rule::unique('activities')->where('program_id', $locked->id)->ignore($activity?->id)],
                'name' => ['required', 'string', 'max:180'],
                'location' => ['nullable', 'string', 'max:180'],
                'village' => ['nullable', 'string', 'max:180'],
                'regency' => ['nullable', 'string', 'max:180'],
                'deadline' => ['nullable', 'date_format:Y-m-d'],
            ]);
            if ($activity) {
                $current = $locked->activities()->lockForUpdate()->findOrFail($activity->id);
                $current->update($fields);

                return $current;
            }
            $activity = $locked->activities()->create($fields);
            $requirements->initialize($activity);

            return $activity;
        });

        return to_route('activity', $activity)->with('notice', 'Kegiatan disimpan.');
    }

    public function confirmActivityDeletion(Activity $activity)
    {
        Gate::authorize('manage', Program::class);
        Gate::authorize('view', $activity);

        return view('confirm-deletion', [
            'title' => 'Hapus kegiatan',
            'name' => $activity->name,
            'context' => $activity->code.' · '.$activity->program->name,
            'consequence' => 'Kegiatan ini beserta dokumen, lampiran, dan riwayat persetujuannya akan dihapus permanen. Proyek dan kegiatan lainnya tetap tersedia.',
            'returnUrl' => route('activity', $activity),
            'action' => route('activity.destroy', $activity),
        ]);
    }

    public function deleteActivity(Request $request, Activity $activity, ProgramDeletion $deletion)
    {
        Gate::authorize('manage', Program::class);
        Gate::authorize('view', $activity);
        $request->validate(['confirm_deletion' => ['accepted']], ['confirm_deletion.accepted' => 'Centang konfirmasi untuk melanjutkan.']);

        $cleaned = $deletion->deleteActivity($activity);

        return to_route('program', $activity->program)
            ->with('notice', 'Kegiatan dihapus.')
            ->with('warning', $cleaned ? null : 'Pembersihan sebagian berkas privat belum selesai.');
    }

    public function users(Request $request)
    {
        $this->requireMel($request);
        $search = trim($request->string('q')->limit(100)->toString());
        $roleInput = $request->query('peran');
        $role = is_string($roleInput) ? Role::tryFrom($roleInput) : null;
        $programs = Program::orderBy('name')->orderBy('id')->get(['id', 'name']);
        $assignment = $programs->find($request->integer('program'));
        $users = User::with(['programs:id,name', 'activityAssignments:id,program_id', 'activityAssignments.program:id,name'])
            ->when($search !== '', fn ($query) => $query->where(fn ($name) => $name
                ->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%")))
            ->when($role, fn ($query) => $query->where('role', $role->value))
            ->when($assignment, fn ($query) => $query->where(fn ($scope) => $scope
                ->where(fn ($head) => $head->whereIn('role', Role::COORDINATOR_ROLES)
                    ->whereHas('programs', fn ($program) => $program->whereKey($assignment->id)))
                ->orWhere(fn ($field) => $field->where('role', Role::Field->value)
                    ->whereHas('activityAssignments', fn ($activity) => $activity->whereBelongsTo($assignment)))))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('users', compact('users', 'search', 'role', 'programs', 'assignment'));
    }

    public function userForm(Request $request, ?User $account = null)
    {
        $this->requireMel($request);

        return view('edit-user', ['account' => $account ?? new User]);
    }

    public function saveUser(Request $request, ?User $account = null)
    {
        $this->requireMel($request);
        $fields = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users')->ignore($account?->id)],
            'role' => ['required', Rule::enum(Role::class)],
            'active' => ['required', 'boolean'],
            'password' => [$account ? 'nullable' : 'required', 'confirmed', Password::min(12)],
        ]);
        if ($account?->id === $request->user()->id) {
            $fields['role'] = Role::Mel->value;
            $fields['active'] = true;
        }
        if (empty($fields['password'])) {
            unset($fields['password']);
        }
        $account ??= new User;
        DB::transaction(function () use ($account, $fields) {
            $account = $account->exists ? User::lockForUpdate()->findOrFail($account->id) : $account;
            $previousRole = $account->exists ? $account->role : null;
            $account->fill($fields)->save();
            if ($previousRole && $previousRole !== $account->role) {
                $account->programs()->detach();
            }
            if ($previousRole === Role::Field && $account->role !== Role::Field) {
                DB::table('activity_user')->where('user_id', $account->id)->delete();
            }
            if (isset($fields['password']) || ! $account->active) {
                DB::table('sessions')->where('user_id', $account->id)->delete();
            }
        }, 3);

        return to_route('users')->with('notice', 'Akun disimpan.');
    }

    public function settings(Request $request)
    {
        $this->requireMel($request);

        return view('settings', ['uploadLimit' => SystemSetting::uploadLimit()]);
    }

    public function saveSettings(Request $request)
    {
        $this->requireMel($request);
        $fields = $request->validate(['upload_limit_mb' => ['required', 'integer', 'between:1,25']]);
        SystemSetting::updateOrCreate(['id' => 1], $fields);

        return back()->with('notice', 'Pengaturan disimpan.');
    }

    private function requireMel(Request $request): void
    {
        abort_unless($request->user()->role === Role::Mel, 403);
    }
}
