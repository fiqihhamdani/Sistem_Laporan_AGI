<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Program;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ActivityPlanningController extends Controller
{
    public function scheduleForm(Activity $activity)
    {
        $this->authorizePlanning('plan', $activity);
        $proposals = $activity->activeFieldTeam()->wherePivotNotNull('proposed_on')
            ->orderBy('users.name')->orderBy('users.id')->get();

        return view('activity-schedule', ['activity' => $activity, 'proposing' => false, 'proposals' => $proposals]);
    }

    public function saveSchedule(Request $request, Activity $activity)
    {
        $this->change($activity, 'plan', function (Activity $locked) use ($request) {
            $locked->update($this->validateDates($request));
        });

        return to_route('activity', $activity)->with('notice', 'Jadwal resmi disimpan.');
    }

    public function proposalForm(Request $request, Activity $activity)
    {
        $this->authorizePlanning('proposeSchedule', $activity);
        $proposal = $activity->activeFieldTeam()->whereKey($request->user()->id)->first()?->pivot;

        return view('activity-schedule', ['activity' => $activity, 'proposing' => true, 'proposal' => $proposal]);
    }

    public function saveProposal(Request $request, Activity $activity)
    {
        $this->change($activity, 'proposeSchedule', function (Activity $locked) use ($request) {
            $dates = $this->validateDates($request);
            $locked->fieldTeam()->updateExistingPivot($request->user()->id, [
                'proposed_on' => $dates['scheduled_on'],
                'proposed_until' => $dates['scheduled_until'],
            ]);
        });

        return to_route('activity', $activity)->with('notice', 'Usulan jadwal disimpan untuk ditinjau Kepala Program Kerja.');
    }

    public function teamForm(Activity $activity)
    {
        $this->authorizePlanning('plan', $activity);
        $staff = User::activeWithRole(Role::Field)->orderBy('name')->orderBy('id')->get();
        $assigned = $activity->activeFieldTeam()->pluck('users.id')->all();
        $hasLegacyAccess = $activity->fieldTeam()->wherePivot('legacy_access', true)->exists();

        return view('activity-team', compact('activity', 'staff', 'assigned', 'hasLegacyAccess'));
    }

    public function saveTeam(Request $request, Activity $activity)
    {
        $this->change($activity, 'plan', function (Activity $locked) use ($request) {
            $fields = $request->validate([
                'staff' => ['sometimes', 'array', 'list'],
                'staff.*' => ['integer', 'min:1', 'distinct'],
            ]);
            $ids = $fields['staff'] ?? [];
            $eligible = User::activeWithRole(Role::Field)->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck('id');
            if ($eligible->count() !== count($ids)) {
                throw ValidationException::withMessages(['staff' => 'Pilih akun Staf Lapangan yang aktif.']);
            }
            $locked->fieldTeam()->syncWithPivotValues($eligible->all(), ['legacy_access' => false]);
        });

        return to_route('activity', $activity)->with('notice', 'Tim lapangan disimpan.');
    }

    private function validateDates(Request $request): array
    {
        return $request->validate([
            'scheduled_on' => ['required', 'date_format:Y-m-d'],
            'scheduled_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:scheduled_on'],
        ]);
    }

    private function authorizePlanning(string $ability, Activity $activity): void
    {
        Gate::authorize('view', $activity);
        Gate::authorize($ability, $activity);
    }

    private function change(Activity $activity, string $ability, Closure $action): void
    {
        DB::transaction(function () use ($activity, $ability, $action) {
            $program = Program::lockForUpdate()->findOrFail($activity->program_id);
            $locked = $program->activities()->lockForUpdate()->findOrFail($activity->id);
            $locked->setRelation('program', $program);
            $this->authorizePlanning($ability, $locked);
            $action($locked);
        }, 3);
    }
}
