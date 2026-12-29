<?php

namespace App\Http\Controllers;

use App\Models\Donor;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DonorController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $donors = Donor::visibleTo($user)
            ->withCount([
                'programs' => fn ($programs) => $programs->visibleTo($user),
                'additionalPrograms' => fn ($programs) => $programs->visibleTo($user),
            ])
            ->orderBy('name')->orderBy('id')->paginate(15);

        return view('donors', compact('donors'));
    }

    public function create(?Program $program = null)
    {
        Gate::authorize('create', Program::class);

        if ($program) {
            Gate::authorize('assign', Program::class);
            Gate::authorize('view', $program);
        }

        return view('new-donor', compact('program'));
    }

    public function store(Request $request, ?Program $program = null)
    {
        Gate::authorize('create', Program::class);
        if ($program) {
            Gate::authorize('assign', Program::class);
            Gate::authorize('view', $program);
        }

        $fields = $request->validate(
            ['name' => ['required', 'string', 'max:180', Rule::unique(Donor::class)]],
            attributes: ['name' => 'nama donor'],
        );
        $donor = Donor::firstOrCreate($fields);

        if ($program) {
            return to_route('program.matrix', $program)->with('notice', 'Donor disimpan. Pilih donor tersebut di bagian Donor tambahan.');
        }

        return to_route('program.new', ['donor' => $donor->id])->with('notice', 'Donor disimpan. Lengkapi data proyek.');
    }
}
