<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Program;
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
        $staff = $activity->program->fieldStaff()->orderBy('users.name')->orderBy('users.id')->get();
        $assigned = $activity->fieldTeam()->allRelatedIds()->all();

        return view('activity-team', compact('activity', 'staff', 'assigned'));
    }

    public function saveTeam(Request $request, Activity $activity)
    {
        $this->change($activity, 'plan', function (Activity $locked) use ($request) {
            $fields = $request->validate([
                'staff' => ['sometimes', 'array', 'list'],
                'staff.*' => ['integer', 'min:1', 'distinct'],
            ]);
            $ids = $fields['staff'] ?? [];
            $eligible = $locked->program->fieldStaff()->whereIn('users.id', $ids)
                ->orderBy('users.id')->lockForUpdate()->pluck('users.id');
            if ($eligible->count() !== count($ids)) {
                throw ValidationException::withMessages(['staff' => 'Pilih Staf Lapangan aktif yang ditugaskan pada program ini.']);
            }
            $locked->fieldTeam()->sync($eligible->all());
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
        Gate::authorize('view', $activity->program);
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
