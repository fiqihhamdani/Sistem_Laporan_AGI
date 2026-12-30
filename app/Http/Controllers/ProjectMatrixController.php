<?php

namespace App\Http\Controllers;

use App\Models\Donor;
use App\Models\Program;
use App\Models\User;
use App\Services\ProjectMatrix;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProjectMatrixController extends Controller
{
    public function edit(Program $program)
    {
        Gate::authorize('assign', Program::class);
        Gate::authorize('view', $program);

        $program->load('donor', 'fundings', 'locations', 'pics', 'heads');
        $donors = Donor::query()->whereKeyNot($program->donor_id ?? 0)->orderBy('name')->get();
        $accounts = User::query()
            ->where(fn ($query) => $query->where('active', true)->orWhereIn('id', $program->pics->pluck('user_id')))
            ->orderBy('name')->orderBy('id')->get();

        return view('project-matrix', compact('program', 'donors', 'accounts'));
    }

    public function update(Request $request, Program $program, ProjectMatrix $matrix)
    {
        Gate::authorize('assign', Program::class);
        Gate::authorize('view', $program);

        $fields = $request->validate(['matrix_revision' => ['required', 'integer', 'min:0']]);
        $data = $matrix->validate($request, $program->donor_id);

        DB::transaction(function () use ($program, $fields, $data, $matrix) {
            $current = Program::query()->lockForUpdate()->findOrFail($program->id);
            if ($current->matrix_revision !== (int) $fields['matrix_revision'] || $current->donor_id !== $program->donor_id) {
                throw ValidationException::withMessages([
                    'matrix_revision' => 'Matriks proyek telah diperbarui. Muat ulang formulir sebelum menyimpan.',
                ]);
            }

            $matrix->replace($current, $data);
            $current->matrix_revision++;
            $current->save();
        }, 3);

        return redirect()->route('program', $program)->with('notice', 'Matriks proyek disimpan.');
    }
}
