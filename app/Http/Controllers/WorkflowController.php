<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\Urgency;
use App\Models\Activity;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\DocumentVersionAttachment;
use App\Models\Program;
use App\Models\Stage;
use App\Models\SystemSetting;
use App\Services\Workflow;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class WorkflowController extends Controller
{
    public function __construct(private readonly Workflow $workflow) {}

    public function requirement(Request $request, Stage $stage)
    {
        Gate::authorize('manage', Program::class);
        $fields = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'kind' => ['required', Rule::in(['program', 'finance'])],
            'deadline' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $this->workflow->change($stage->activity, function (Activity $activity) use ($stage, $fields) {
            $stage = $activity->stages()->findOrFail($stage->id);
            Workflow::require(Workflow::isConfigurable($stage), 'Daftar dokumen terkunci setelah keputusan tahap pertama.');
            Workflow::require(! $stage->documents()->where('name', $fields['name'])->exists(), 'Nama dokumen sudah digunakan pada tahap ini.');
            $stage->documents()->create($fields);
            $stage->update(['no_documents' => false]);
        });

        return back()->with('notice', 'Dokumen wajib ditambahkan.');
    }

    public function removeRequirement(Document $document)
    {
        Gate::authorize('manage', Program::class);
        $this->workflow->change($document->stage->activity, function (Activity $activity) use ($document) {
            $stage = $activity->stages()->findOrFail($document->stage_id);
            $doc = $stage->documents()->findOrFail($document->id);
            Workflow::require(Workflow::isConfigurable($stage) && $doc->state === 'missing', 'Dokumen yang telah diajukan atau terkunci tidak dapat dihapus.');
            $doc->delete();
        });

        return back()->with('notice', 'Dokumen wajib dihapus.');
    }

    public function noDocuments(Stage $stage)
    {
        Gate::authorize('manage', Program::class);
        $this->workflow->change($stage->activity, function (Activity $activity) use ($stage) {
            $stage = $activity->stages()->findOrFail($stage->id);
            Workflow::require(Workflow::isConfigurable($stage) && $stage->documents()->doesntExist(), 'Tahap ini tidak dapat ditetapkan tanpa dokumen.');
            $stage->update(['no_documents' => true]);
        });

        return back()->with('notice', 'Tahap ditetapkan tanpa dokumen wajib.');
    }

    public function submit(Request $request, Document $document)
    {
        Gate::authorize('submit', $document);
        $limit = SystemSetting::uploadLimit() * 1024;
        $rules = match ($document->submission_type) {
            Document::PHOTOS => [
                'photos' => ['required', 'array', 'list', 'max:'.Document::MAX_PHOTOS],
                'photos.*' => ['required', 'file', 'mimetypes:image/jpeg', 'max:'.$limit],
            ],
            default => [
                'file' => ['required', 'file', 'mimes:pdf,docx,xlsx,jpg,jpeg,png', 'max:'.$limit],
            ],
        };
        if ($document->submission_type === Document::FOLLOW_UP) {
            $rules['urgency'] = ['required', Rule::enum(Urgency::class)];
            $rules['urgency_note'] = ['nullable', 'string', 'max:1000'];
        }

        $fields = $request->validate($rules);
        $files = $fields['photos'] ?? [$fields['file']];
        $storedPaths = [];
        try {
            $this->workflow->change($document->stage->activity, function (Activity $activity) use ($request, $document, $fields, $files, &$storedPaths) {
                $stage = $activity->stages()->findOrFail($document->stage_id);
                $stage->setRelation('activity', $activity);
                $doc = $stage->documents()->findOrFail($document->id);
                $doc->setRelation('stage', $stage);
                Workflow::require(Workflow::canSubmit($doc), 'Dokumen belum dapat diajukan pada tahap atau status ini.');

                $storedFiles = [];
                foreach ($files as $file) {
                    $stored = $this->storeFile($file);
                    $storedPaths[] = $stored['path'];
                    $storedFiles[] = $stored;
                }

                $firstFile = array_shift($storedFiles);
                $version = $doc->versions()->create($firstFile + [
                    'number' => 1 + (int) $doc->versions()->reorder()->max('number'),
                    'submitted_by' => $request->user()->id,
                    'submitter_name' => $request->user()->name,
                    'urgency' => $fields['urgency'] ?? null,
                    'urgency_note' => $fields['urgency_note'] ?? null,
                ]);
                $version->attachments()->createMany($storedFiles);
                $doc->update(['state' => 'pending', 'revision_note' => null]);
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }
            throw $exception;
        }

        return back()->with('notice', 'Dokumen diajukan ke '.$document->reviewer()->label().'.');
    }

    private function storeFile(UploadedFile $file): array
    {
        $path = $file->store('document-versions', 'local');
        abort_unless(is_string($path), 500, 'Berkas gagal disimpan.');

        return [
            'path' => $path,
            'filename' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255),
        ];
    }

    public function download(DocumentVersion $version)
    {
        Gate::authorize('view', $version->document);

        return $this->downloadFile($version->path, $version->filename);
    }

    public function downloadAttachment(DocumentVersionAttachment $attachment)
    {
        Gate::authorize('view', $attachment->version->document);

        return $this->downloadFile($attachment->path, $attachment->filename);
    }

    private function downloadFile(string $path, string $filename)
    {
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $filename, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    public function review(Request $request, Document $document)
    {
        Gate::authorize('view', $document);
        Gate::authorize('approve', $document);
        $fields = $request->validate([
            'version_id' => ['required', 'integer'],
            'decision' => ['required', Rule::in(['approve', 'return'])],
            'note' => ['nullable', 'required_if:decision,return', 'string', 'max:3000'],
        ]);
        if ($fields['decision'] === 'return') {
            Gate::authorize('review', $document);
        }

        $this->workflow->change($document->stage->activity, function (Activity $activity) use ($document, $request, $fields) {
            $stage = $activity->stages()->findOrFail($document->stage_id);
            $stage->setRelation('activity', $activity);
            $doc = $stage->documents()->findOrFail($document->id);
            $latest = $doc->versions()->first();
            Workflow::require($stage->isActive() && $stage->state !== 'approved'
                && $doc->state === 'pending' && $latest?->id === (int) $fields['version_id'],
                'Versi ini sudah berubah, telah diperiksa, atau tahapnya tidak terbuka.');
            $latest->review()->create(Workflow::actor($request->user()) + [
                'decision' => $fields['decision'],
                'note' => $fields['note'] ?? null,
            ]);
            $approved = $fields['decision'] === 'approve';
            $doc->update([
                'state' => $approved ? 'approved' : 'revision',
                'revision_note' => $approved ? null : $fields['note'],
            ]);
        });

        return back()->with('notice', $fields['decision'] === 'approve' ? 'Dokumen disetujui.' : 'Permintaan revisi dikirim.');
    }

    public function decide(Request $request, Stage $stage)
    {
        Gate::authorize('view', $stage->activity->program);
        $user = $request->user();
        abort_unless(in_array($user->role, [Role::Program, Role::Mel], true), 403);
        $fields = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'return'])],
            'previous_decision' => ['required', 'integer'],
            'note' => ['nullable', 'required_if:decision,return', 'string', 'max:3000'],
            'documents' => ['sometimes', 'array'],
            'documents.*' => ['integer', 'distinct'],
        ]);
        $this->workflow->change($stage->activity, function (Activity $activity) use ($stage, $fields, $user) {
            $stage = $activity->stages()->findOrFail($stage->id);
            $stage->setRelation('activity', $activity);
            Workflow::require(
                Workflow::canDecide($user, $stage) && (int) $stage->decisions()->reorder()->max('id') === (int) $fields['previous_decision'],
                'Tahap belum siap atau keputusan sudah berubah. Periksa kembali status tahap.',
            );
            $returning = $fields['decision'] === 'return';
            $names = [];
            if ($returning && $stage->documents->isNotEmpty()) {
                $selected = $fields['documents'] ?? [];
                $targets = $stage->documents->whereIn('id', $selected);
                Workflow::require($targets->isNotEmpty() && $targets->count() === count($selected), 'Pilih dokumen tahap ini yang perlu diperbaiki.');
                foreach ($targets as $doc) {
                    $doc->update(['state' => 'revision', 'revision_note' => $fields['note']]);
                    $names[] = $doc->name;
                }
            }
            $stage->decisions()->create(Workflow::actor($user) + [
                'decision' => $fields['decision'], 'note' => $fields['note'] ?? null, 'document_names' => $names,
            ]);
            $stage->update(['state' => $returning ? 'returned' : ($user->role === Role::Program ? 'mel' : 'approved')]);
        });

        return back()->with('notice', $fields['decision'] === 'approve' ? 'Persetujuan tahap dicatat.' : 'Tahap dikembalikan untuk perbaikan.');
    }

    public function address(Request $request, Stage $stage)
    {
        Gate::authorize('view', $stage->activity->program);
        abort_unless($request->user()->role->isAssignedTeam(), 403);
        $fields = $request->validate(['note' => ['required', 'string', 'max:3000']]);
        $this->workflow->change($stage->activity, function (Activity $activity) use ($stage, $request, $fields) {
            $stage = $activity->stages()->findOrFail($stage->id);
            Workflow::require($stage->state === 'returned' && $stage->no_documents && $stage->documents()->doesntExist(), 'Tahap ini tidak menunggu catatan perbaikan.');
            $stage->decisions()->create(Workflow::actor($request->user()) + ['decision' => 'address', 'note' => $fields['note']]);
            $stage->update(['state' => 'open']);
        });

        return back()->with('notice', 'Perbaikan tahap diajukan ke Manager Program.');
    }

    public function lifecycle(Request $request, Activity $activity, string $action)
    {
        Gate::authorize('view', $activity->program);
        abort_unless($request->user()->role->isAssignedTeam() || $request->user()->role === Role::Program, 403);
        $this->workflow->change($activity, function (Activity $activity) use ($action) {
            if ($action === 'start') {
                Workflow::require($activity->status() === 'ready', 'Persetujuan akhir tahap Sebelum Kegiatan harus selesai.');
                $activity->update(['started_at' => now()]);
            } else {
                Workflow::require($activity->status() === 'running', 'Kegiatan harus sedang berjalan.');
                $activity->update(['ended_at' => now()]);
            }
        });

        return back()->with('notice', $action === 'start' ? 'Kegiatan dimulai.' : 'Tahap Sesudah Kegiatan dibuka.');
    }
}
