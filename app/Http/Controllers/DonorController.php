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
            ->withCount(['programs' => fn ($programs) => $programs->visibleTo($user)])
            ->orderBy('name')->orderBy('id')->paginate(15);

        return view('donors', compact('donors'));
    }

    public function create()
    {
        Gate::authorize('create', Program::class);

        return view('new-donor');
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Program::class);
        $fields = $request->validate(
            ['name' => ['required', 'string', 'max:180', Rule::unique(Donor::class)]],
            attributes: ['name' => 'nama donor'],
        );
        $donor = Donor::firstOrCreate($fields);

        return to_route('program.new', ['donor' => $donor->id])->with('notice', 'Donor disimpan. Lengkapi data proyek.');
    }
}
