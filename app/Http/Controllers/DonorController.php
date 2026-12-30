<?php

namespace App\Http\Controllers;

use App\Models\Donor;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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

        return $this->form($program, new Donor);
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

        if ($request->input('next') === 'catalog') {
            return to_route('donors')->with('notice', 'Donor disimpan.');
        }

        return to_route('program.new', ['donor' => $donor->id])->with('notice', 'Donor disimpan. Lengkapi data proyek.');
    }

    public function edit(Donor $donor)
    {
        Gate::authorize('manage', Donor::class);

        return $this->form(null, $donor);
    }

    public function update(Request $request, Donor $donor)
    {
        Gate::authorize('manage', Donor::class);
        $fields = $request->validate(
            ['name' => ['required', 'string', 'max:180', Rule::unique(Donor::class)->ignore($donor)]],
            attributes: ['name' => 'nama donor'],
        );
        $donor->update($fields);

        return to_route('donors')->with('notice', 'Donor diperbarui.');
    }

    public function confirmDeletion(Donor $donor)
    {
        Gate::authorize('manage', Donor::class);
        if ($donor->isUsed()) {
            return to_route('donors')->with('warning', 'Donor masih terhubung dengan proyek.');
        }

        return view('confirm-deletion', [
            'title' => 'Hapus donor',
            'name' => $donor->name,
            'context' => null,
            'consequence' => 'Donor ini akan dihapus permanen dari daftar donor.',
            'returnUrl' => route('donors'),
            'backLabel' => 'Kembali ke donor',
            'action' => route('donor.destroy', $donor),
        ]);
    }

    public function destroy(Request $request, Donor $donor)
    {
        Gate::authorize('manage', Donor::class);
        $request->validate(['confirm_deletion' => ['accepted']], ['confirm_deletion.accepted' => 'Centang konfirmasi untuk melanjutkan.']);

        DB::transaction(function () use ($donor) {
            $donor = Donor::lockForUpdate()->findOrFail($donor->id);
            if ($donor->isUsed()) {
                throw ValidationException::withMessages(['donor' => 'Donor masih terhubung dengan proyek.']);
            }
            $donor->delete();
        }, 3);

        return to_route('donors')->with('notice', 'Donor dihapus.');
    }

    private function form(?Program $program, Donor $donor)
    {
        $recentDonors = Donor::whereKeyNot($donor->id ?? 0)->latest('id')->limit(4)->get();

        return view('new-donor', compact('program', 'donor', 'recentDonors'));
    }
}
