<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\Urgency;
use App\Models\Activity;
use App\Models\Document;
use App\Models\Donor;
use App\Models\Program;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $field;

    private User $lead;

    private User $manager;

    private User $mel;

    private User $finance;

    private User $director;

    private Program $program;

    private Donor $donor;

    private Activity $activity;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        foreach (['field' => Role::Field, 'lead' => Role::Lead, 'manager' => Role::Program,
            'mel' => Role::Mel, 'finance' => Role::Finance, 'director' => Role::Director] as $property => $role) {
            $this->$property = User::create([
                'email' => $property.'@akar.test', 'name' => ucfirst($property),
                'role' => $role, 'password' => 'TestPassword123!',
            ]);
        }
        $this->program = Program::create(['code' => '30.30', 'name' => 'Program Organisasi']);
        $this->donor = Donor::create(['name' => 'Donor contoh pengujian']);
        $this->program->users()->attach($this->lead->id);
        $this->activity = $this->activity($this->program, 'Pelatihan Manajemen Organisasi');
        $this->activity->fieldTeam()->attach($this->field->id);
    }

    public function test_login_and_active_user_middleware(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('login.submit'), [
            'email' => $this->field->email, 'password' => 'TestPassword123!',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->field);
        $this->get(route('dashboard'))->assertOk()->assertSee($this->activity->name);
        $this->field->update(['active' => false]);
        $this->actingAs($this->field)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_direct_submission_routes_to_typed_reviewers(): void
    {
        $stage = $this->activity->stage('before');
        $programDoc = $stage->documents()->create(['name' => 'Agenda', 'kind' => 'program']);
        $finDoc = $stage->documents()->create(['name' => 'RAB', 'kind' => 'finance']);
        $this->upload($this->field, $programDoc)->assertSessionHasNoErrors();
        $this->upload($this->lead, $finDoc)->assertSessionHasNoErrors();
        $this->assertSame($this->field->id, $programDoc->versions()->first()->submitted_by);
        $this->assertSame('pending', $programDoc->fresh()->state);
        $this->actingAs($this->finance)->get(route('dashboard'))->assertOk()->assertSee('RAB')->assertDontSee('Agenda');
        $this->actingAs($this->manager)->get(route('dashboard'))->assertOk()->assertSee('Agenda');
        $this->review($this->finance, $programDoc)->assertForbidden();
        $this->review($this->manager, $finDoc)->assertForbidden();
        $this->review($this->finance, $finDoc, 'return')->assertSessionHasErrors('note');
        $this->review($this->finance, $finDoc)->assertSessionHasNoErrors();
        $this->review($this->manager, $programDoc)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('document_reviews', 2);
        $this->assertDatabaseCount('stage_decisions', 0);
    }

    public function test_preview_streams_authorized_pdf_and_attachment_without_forcing_download(): void
    {
        $document = $this->activity->stage('before')->documents()->create(['name' => 'ToR pratinjau', 'kind' => 'program']);
        $this->upload($this->field, $document)->assertSessionHasNoErrors();
        $version = $document->latestVersion;
        Storage::disk('local')->put('document-versions/test-preview.jpg', file_get_contents(base_path('tests/Fixtures/foto-contoh.jpg')));
        $attachment = $version->attachments()->create(['path' => 'document-versions/test-preview.jpg', 'filename' => 'foto.jpg']);

        $preview = route('document.preview', $version);
        $photo = route('document.preview-attachment', $attachment);
        foreach ([$this->manager, $this->mel, $this->director, $this->finance] as $reviewer) {
            $this->actingAs($reviewer)->get(route('activity', $this->activity))->assertOk()
                ->assertSee($preview)->assertSee($photo)->assertSee(route('document.download', $version));
            $this->get($preview)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'inline');
            $this->get($photo)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        $outsider = User::create(['name' => 'Staf lain', 'email' => 'outside-preview@akar.test',
            'role' => Role::Field, 'password' => 'TestPassword123!']);
        $this->actingAs($outsider)->get($preview)->assertNotFound();
        $this->get($photo)->assertNotFound();
    }

    public function test_office_previews_are_readable_without_libreoffice(): void
    {
        config(['filesystems.office_preview_binary' => null]);
        $document = $this->activity->stage('before')->documents()->create(['name' => 'Dokumen Office', 'kind' => 'program']);
        $disk = Storage::disk('local');
        $disk->makeDirectory('document-versions');

        $files = [
            'docx' => [
                'word/document.xml' => <<<'XML'
                    <w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
                      <w:body>
                        <w:p><w:r><w:t>Undangan rapat desa</w:t></w:r></w:p>
                        <w:tbl><w:tr><w:tc><w:p><w:r><w:t>Lokasi &lt;Balai Desa&gt;</w:t></w:r></w:p></w:tc></w:tr></w:tbl>
                      </w:body>
                    </w:document>
                    XML,
            ],
            'xlsx' => [
                'xl/workbook.xml' => <<<'XML'
                    <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
                      <sheets><sheet name="Anggaran" sheetId="1" r:id="rId1"/></sheets>
                    </workbook>
                    XML,
                'xl/_rels/workbook.xml.rels' => <<<'XML'
                    <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
                      <Relationship Id="rId1" Target="/xl/worksheets/sheet1.xml" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"/>
                    </Relationships>
                    XML,
                'xl/sharedStrings.xml' => '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Transportasi</t></si></sst>',
                'xl/worksheets/sheet1.xml' => <<<'XML'
                    <worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
                      <sheetData><row r="1"><c r="A1" t="s"><v>0</v></c><c r="C1"><v>75000</v></c></row></sheetData>
                    </worksheet>
                    XML,
            ],
        ];
        $expected = [
            'docx' => ['Undangan rapat desa', 'Lokasi <Balai Desa>'],
            'xlsx' => ['Anggaran', 'Transportasi', '75000'],
        ];
        foreach ($files as $extension => $parts) {
            $temporary = 'document-versions/sample-'.$extension.'.zip';
            $archive = new \PharData($disk->path($temporary));
            foreach ($parts as $name => $xml) {
                $archive->addFromString($name, $xml);
            }
            unset($archive);
            $path = 'document-versions/sample.'.$extension;
            $disk->move($temporary, $path);
            $version = $document->versions()->create([
                'number' => $document->versions()->count() + 1, 'path' => $path, 'filename' => 'Contoh.'.$extension,
                'submitted_by' => $this->field->id, 'submitter_name' => $this->field->name,
            ]);

            $response = $this->actingAs($this->manager)->get(route('document.preview', $version))
                ->assertOk()->assertHeaderMissing('Content-Disposition')->assertSee($expected[$extension]);
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
    }

    public function test_migration_carries_valid_manager_decisions_without_rewriting_history(): void
    {
        $stages = [];
        foreach (['approved', 'director', 'open'] as $state) {
            $stage = $this->activity($this->program, 'Tahap lama '.$state)->stage('before');
            $stage->update(['state' => 'mel', 'requires_director' => $state === 'director']);
            $stage->documents()->create(['name' => 'ToR', 'kind' => 'program', 'state' => $state === 'open' ? 'revision' : 'approved']);
            $stage->decisions()->create(['actor_name' => $this->manager->name, 'actor_role' => Role::Program,
                'user_id' => $this->manager->id, 'decision' => 'approve']);
            $stages[$state] = $stage;
        }

        $migration = require database_path('migrations/2026_01_07_000000_consolidate_manager_stage_approval.php');
        $migration->up();
        $migration->up();
        foreach ($stages as $state => $stage) {
            $this->assertSame($state, $stage->fresh()->state);
            $this->assertSame(1, $stage->decisions()->count());
            $this->assertSame(Role::Program, $stage->decisions()->first()->actor_role);
        }
    }

    public function test_old_itinerary_details_remain_readable_when_editing_a_draft(): void
    {
        $activity = $this->createActivityWithDefaults();
        $itinerary = $activity->stage('before')->documents->firstWhere('submission_type', Document::ITINERARY);
        $legacy = $itinerary->drafts()->create([
            'user_id' => $this->field->id,
            'form_data' => ['roles' => 'Staf mencatat hasil', 'transport' => 'Motor dan rumah singgah',
                'agenda' => [['date' => '2027-01-08', 'time' => 'Pagi setelah apel', 'action' => 'Berangkat']]],
        ]);
        $this->actingAs($this->field)->get(route('activity', $activity))->assertOk()
            ->assertSee('Motor dan rumah singgah')->assertSee('Pagi setelah apel');
        $this->post(route('document.submit', $itinerary), [
            'intent' => 'draft',
            'form_data' => ['members' => [$this->field->id], 'vehicle' => 'Motor', 'accommodation' => 'Rumah singgah'],
        ])->assertSessionHasNoErrors();
        $saved = $legacy->fresh()->form_data;
        $this->assertSame('Motor', $saved['vehicle']);
        $this->assertSame('Rumah singgah', $saved['accommodation']);
        $this->assertSame('Motor dan rumah singgah', $saved['legacy']['Kendaraan dan penginapan (lama)']);
        $this->assertSame('2027-01-08 · Pagi setelah apel · Berangkat', $saved['legacy']['Jam agenda (lama)']);
    }

    public function test_mel_can_review_program_documents_and_either_manager_can_approve_each_stage(): void
    {
        $before = $this->activity->stage('before');
        $beforeDoc = $before->documents()->create(['name' => 'Dokumen persiapan', 'kind' => 'program']);
        $financeDoc = $before->documents()->create(['name' => 'Bukti anggaran', 'kind' => 'finance']);
        $after = $this->activity->stage('after');
        $afterDoc = $after->documents()->create(['name' => 'Dokumen hasil', 'kind' => 'program']);

        $this->upload($this->field, $beforeDoc)->assertSessionHasNoErrors();
        $this->upload($this->field, $financeDoc)->assertSessionHasNoErrors();
        $this->actingAs($this->mel)->get(route('dashboard', ['antrean' => 'before']))->assertOk()
            ->assertViewHas('queue', fn ($queue) => $queue->total() === 1)
            ->assertSee('Periksa Dokumen persiapan')->assertDontSee('Periksa Bukti anggaran')
            ->assertSee('data-review-sheet', false)
            ->assertSee(route('document.download', $beforeDoc->versions()->first()))
            ->assertSee(route('document.review', $beforeDoc));
        $this->review($this->mel, $financeDoc)->assertForbidden();
        $this->review($this->mel, $beforeDoc, 'return')->assertSessionHasErrors('note');
        $this->review($this->mel, $beforeDoc, 'return', 'Perbaiki dokumen.')->assertSessionHasNoErrors();
        $this->actingAs($this->field)->get(route('activity', $this->activity))->assertSee('Perbaiki dokumen.');
        $this->upload($this->field, $beforeDoc)->assertSessionHasNoErrors();
        $this->review($this->mel, $beforeDoc)->assertSessionHasNoErrors();
        $this->review($this->manager, $beforeDoc)->assertSessionHasErrors('workflow');
        $this->assertSame(Role::Mel, $beforeDoc->versions()->first()->review->actor_role);
        $this->review($this->finance, $financeDoc)->assertSessionHasNoErrors();

        $this->actingAs($this->mel)->get(route('dashboard', ['antrean' => 'decision']))->assertOk()
            ->assertViewHas('queue', fn ($queue) => $queue->total() === 1);
        $this->decide($this->mel, $before)->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->post(route('stage.decide', $before), [
            'decision' => 'approve', 'previous_decision' => 0,
        ])->assertSessionHasErrors('workflow');
        $this->assertSame(1, $before->decisions()->count());
        $this->actingAs($this->field)->post(route('activity.lifecycle', [$this->activity, 'start']))->assertSessionHasNoErrors();
        $this->post(route('activity.lifecycle', [$this->activity, 'end']))->assertSessionHasNoErrors();

        $this->upload($this->field, $afterDoc)->assertSessionHasNoErrors();
        $this->actingAs($this->mel)->get(route('dashboard', ['antrean' => 'after']))->assertOk()
            ->assertViewHas('queue', fn ($queue) => $queue->total() === 1)
            ->assertSee('Periksa Dokumen hasil')->assertSee('data-review-sheet', false);
        $this->review($this->mel, $afterDoc)->assertSessionHasNoErrors();
        $this->assertSame(Role::Mel, $afterDoc->versions()->first()->review->actor_role);
        $this->decide($this->manager, $after)->assertSessionHasNoErrors();
        $this->decide($this->mel, $after)->assertSessionHasErrors('workflow');
        $this->assertSame('done', $this->activity->fresh()->status());
        $this->assertDatabaseCount('document_reviews', 4);
    }

    public function test_full_lifecycle_requires_a_manager_decision_even_at_full_document_progress(): void
    {
        $before = $this->activity->stage('before');
        $doc = $before->documents()->create(['name' => 'Agenda', 'kind' => 'program']);
        $this->decide($this->manager, $before)->assertSessionHasErrors('workflow');
        $this->upload($this->field, $doc);
        $this->review($this->manager, $doc);
        $this->assertSame(100, $before->fresh()->progress());
        $this->assertSame('held', $this->activity->fresh()->status());
        $this->actingAs($this->director)->get(route('dashboard'))->assertOk()
            ->assertSee('1 dari 1 dokumen disetujui')->assertSee('Menunggu persetujuan Manager Program atau Tim MEL');
        $this->actingAs($this->field)->post(route('activity.lifecycle', [$this->activity, 'start']))->assertSessionHasErrors('workflow');
        $this->decide($this->manager, $before)->assertSessionHasNoErrors();
        $this->assertSame('ready', $this->activity->fresh()->status());
        $after = $this->activity->stage('after');
        $report = $after->documents()->create(['name' => 'Bukti Biaya', 'kind' => 'finance']);
        $this->actingAs($this->lead)->post(route('activity.lifecycle', [$this->activity, 'start']))->assertSessionHasNoErrors();
        $this->assertSame('running', $this->activity->fresh()->status());
        $this->upload($this->field, $report)->assertSessionHasErrors('workflow');
        $this->actingAs($this->lead)->post(route('activity.lifecycle', [$this->activity, 'end']))->assertSessionHasNoErrors();
        $this->assertSame('reporting', $this->activity->fresh()->status());
        $this->upload($this->field, $report)->assertSessionHasNoErrors();
        $this->review($this->finance, $report)->assertSessionHasNoErrors();
        $this->decide($this->mel, $after)->assertSessionHasNoErrors();
        $this->assertSame('done', $this->activity->fresh()->status());
        $this->assertDatabaseCount('stage_decisions', 2);
    }

    public function test_document_and_stage_revisions_preserve_history_restart_approval_and_isolate_activities(): void
    {
        $stage = $this->activity->stage('before');
        $doc = $stage->documents()->create(['name' => 'RAB', 'kind' => 'finance']);
        $other = $this->activity($this->program, 'Pertemuan Evaluasi');
        $otherStage = $other->stage('before');
        $this->actingAs($this->manager)->post(route('stage.no-documents', $otherStage))->assertSessionHasNoErrors();
        $this->upload($this->field, $doc)->assertSessionHasNoErrors();
        $first = $doc->versions()->first();
        $this->review($this->finance, $doc, 'return', 'Rinci transportasi.')->assertSessionHasNoErrors();
        $this->actingAs($this->field)->get(route('activity', $this->activity))->assertSee('Rinci transportasi.');
        $this->upload($this->field, $doc)->assertSessionHasNoErrors();
        $this->assertSame('pending', $doc->fresh()->state);
        $this->assertSame('Rinci transportasi.', $first->review->note);
        $this->actingAs($this->finance)->post(route('document.review', $doc), [
            'version_id' => $first->id, 'decision' => 'approve',
        ])->assertSessionHasErrors('workflow');
        $this->review($this->finance, $doc)->assertSessionHasNoErrors();
        $this->decide($this->mel, $stage, 'return', 'Lampirkan rincian biaya.', [$doc->id])->assertSessionHasNoErrors();
        $this->assertSame('revision', $doc->fresh()->state);
        $this->assertSame('returned', $stage->fresh()->state);
        $this->decide($this->manager, $otherStage)->assertSessionHasNoErrors();
        $this->assertSame('ready', $other->fresh()->status());
        $this->actingAs($this->lead)->get(route('activity', $this->activity))->assertSee('Lampirkan rincian biaya.');
        $this->upload($this->lead, $doc)->assertSessionHasNoErrors();
        $this->review($this->finance, $doc)->assertSessionHasNoErrors();
        $this->decide($this->mel, $stage)->assertSessionHasNoErrors();
        $this->assertSame('ready', $this->activity->fresh()->status());
        $this->assertSame(3, $doc->versions()->count());
    }

    public function test_empty_stage_must_be_explicit_and_returned_empty_stage_requires_resubmission(): void
    {
        $stage = $this->activity->stage('before');
        $this->decide($this->manager, $stage)->assertSessionHasErrors('workflow');
        $this->actingAs($this->manager)->post(route('stage.no-documents', $stage))->assertSessionHasNoErrors();
        $this->decide($this->manager, $stage, 'return', 'Perbarui jadwal tim.')->assertSessionHasNoErrors();
        $this->decide($this->manager, $stage)->assertSessionHasErrors('workflow');
        $this->actingAs($this->field)->post(route('stage.address', $stage), ['note' => 'Tim mengonfirmasi jadwal baru.'])
            ->assertSessionHasNoErrors();
        $this->decide($this->manager, $stage)->assertSessionHasNoErrors();
        $this->decide($this->mel, $stage)->assertSessionHasErrors('workflow');
    }

    public function test_assignment_limits_search_details_downloads_and_mutations(): void
    {
        $otherProgram = Program::create(['code' => '40.10', 'name' => 'Sumber Daya Alam']);
        $otherActivity = $this->activity($otherProgram, 'Kunjungan Hutan Desa');
        $doc = $otherActivity->stage('before')->documents()->create(['name' => 'Data Hutan', 'kind' => 'program']);
        $otherActivity->fieldTeam()->attach($this->field);
        $this->upload($this->field, $doc)->assertSessionHasNoErrors();
        $version = $doc->versions()->firstOrFail();
        $this->actingAs($this->field)->get(route('document.download', $version))->assertOk()->assertDownload('contoh.pdf');
        $otherActivity->fieldTeam()->detach($this->field);
        foreach ([$this->field, $this->lead] as $user) {
            $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('Sumber Daya Alam');
            $this->get(route('programs', ['q' => 'Sumber Daya Alam']))->assertOk()->assertSee('Tidak ada proyek yang ditemukan.');
            $this->get(route('activities', ['q' => 'Hutan']))->assertOk()->assertDontSee('Kunjungan Hutan Desa');
            $this->get(route('program', $otherProgram))->assertNotFound();
            $this->get(route('activity', $otherActivity))->assertNotFound();
            $this->get(route('document.download', $version))->assertNotFound();
            $this->post(route('document.submit', $doc))->assertNotFound();
        }
        $this->actingAs($this->director)->get(route('document.download', $version))->assertOk();
        $this->post(route('stage.no-documents', $otherActivity->stage('before')))->assertForbidden();
    }

    public function test_management_account_settings_and_team_permissions(): void
    {
        $this->actingAs($this->field)->post(route('program.create'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($this->manager)->post(route('program.create'), [
            'name' => 'Program Baru', 'donor_id' => $this->donor->id, 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31',
        ] + $this->requiredProjectMatrix())->assertSessionHasNoErrors();
        $program = Program::where('name', 'Program Baru')->firstOrFail();
        $this->assertNull($program->code);
        $this->post(route('activity.create', $program), ['code' => 'LAT-01', 'name' => 'Pelatihan Baru'])->assertSessionHasNoErrors();
        $new = $program->activities()->firstOrFail();
        $this->assertCount(2, $new->stages);
        $this->post(route('stage.requirement', $new->stage('before')), ['name' => 'RAB', 'kind' => 'finance'])
            ->assertSessionHasNoErrors();
        $this->post(route('settings.save'), ['upload_limit_mb' => 4])->assertForbidden();
        $this->actingAs($this->mel)->post(route('user.create'), [
            'name' => 'Staf Baru', 'email' => 'baru@akar.test', 'role' => 'field', 'active' => '1',
            'password' => 'TestPassword123!', 'password_confirmation' => 'TestPassword123!',
        ])->assertSessionHasNoErrors();
        $account = User::where('email', 'baru@akar.test')->firstOrFail();
        $this->post(route('program.assign', $program), ['users' => [$account->id]])->assertSessionHasErrors('users');
        $this->post(route('program.assign', $program), ['users' => [$this->lead->id]])->assertSessionHasNoErrors();
        $this->post(route('settings.save'), ['upload_limit_mb' => 4])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('system_settings', ['id' => 1, 'upload_limit_mb' => 4]);
        $this->actingAs($this->lead)->post(route('activity.team.save', $new), ['staff' => [$account->id]])
            ->assertSessionHasNoErrors();
        $this->actingAs($account)->get(route('activity', $new))->assertOk();
        $this->post(route('document.submit', $new->stage('before')->documents()->where('name', 'ToR')->firstOrFail()), [
            'file' => UploadedFile::fake()->create('tidak-diizinkan.exe', 1),
        ])->assertSessionHasErrors('file');
    }

    public function test_new_activity_receives_stage_defaults_and_pjum_is_reviewed_by_finance(): void
    {
        $this->actingAs($this->manager)->get(route('program.new'))->assertOk()->assertDontSee('Dokumen bawaan');
        $this->get(route('activity.new', $this->program))->assertOk()
            ->assertSeeInOrder(['Dokumen bawaan', 'ToR', 'Undangan', 'PJUM', 'Verifikasi Tim Keuangan']);
        $activity = $this->createActivityWithDefaults();

        $this->assertSame(['Itinerary', 'ToR', 'Undangan', 'PJUM'], $activity->stage('before')->documents->pluck('name')->all());
        $this->assertSame(['Laporan Hasil Kegiatan', 'Absensi', 'Dokumentasi', 'Catatan Lapangan atau Notulensi', 'Realisasi Biaya dan Bukti'],
            $activity->stage('after')->documents->pluck('name')->all());

        $before = $activity->stage('before');
        $pjum = $before->documents->firstWhere('name', 'PJUM');
        $pjumUpload = route('document.submit', $pjum);
        $this->actingAs($this->field)->get(route('activity', $activity))->assertOk()
            ->assertSee('Pengajuan PJUM terkunci')->assertDontSee($pjumUpload);
        $this->upload($this->field, $pjum)->assertSessionHasErrors([
            'workflow' => 'Dokumen yang masih perlu disetujui sebelum mengajukan PJUM adalah Itinerary, Undangan, ToR.',
        ]);
        $this->assertSame('missing', $pjum->fresh()->state);
        $this->assertCount(0, $pjum->versions);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $before->documents()->where('id', '!=', $pjum->id)->update(['state' => 'approved']);
        $before->documents()->where('name', 'Undangan')->update(['state' => 'revision']);
        $this->upload($this->lead, $pjum)->assertSessionHasErrors([
            'workflow' => 'Dokumen yang masih perlu disetujui sebelum mengajukan PJUM adalah Undangan.',
        ]);
        $before->documents()->where('name', 'Undangan')->update(['state' => 'approved']);
        $this->get(route('activity', $activity))->assertOk()
            ->assertDontSee('Pengajuan PJUM terkunci')->assertSee($pjumUpload);
        $this->upload($this->field, $pjum)->assertSessionHasNoErrors();
        $this->review($this->manager, $pjum)->assertForbidden();
        $this->review($this->finance, $pjum)->assertSessionHasNoErrors();

        $this->actingAs($this->manager)->post(route('activity.save', [$this->program, $activity]), ['code' => $activity->code, 'name' => 'Nama Baru'])
            ->assertSessionHasNoErrors();
        $this->assertSame(4, $activity->stage('before')->documents()->count());
        $this->assertSame(0, $this->activity->stage('before')->documents()->count());
    }

    public function test_missing_pjum_prerequisites_can_be_added_to_a_returned_legacy_stage(): void
    {
        $before = $this->activity->stage('before');
        $before->update(['state' => 'returned']);
        $pjum = $before->documents()->create(['name' => 'PJUM', 'kind' => 'finance', 'state' => 'revision']);
        $url = route('stage.requirement', $before);

        $this->upload($this->field, $pjum)->assertSessionHasErrors('workflow');
        $this->actingAs($this->lead)->post($url, ['name' => 'Itinerary', 'kind' => 'program'])->assertForbidden();
        $this->actingAs($this->manager)->get(route('activity', $this->activity))->assertOk()->assertSee('Lengkapi prasyarat PJUM');
        $this->post($url, ['name' => 'Dokumen lain', 'kind' => 'program'])->assertSessionHasErrors('workflow');
        foreach (['Itinerary', 'Undangan', 'ToR'] as $name) {
            $this->post($url, ['name' => $name, 'kind' => 'program'])->assertSessionHasNoErrors();
        }
        $this->assertSame(Document::ITINERARY, $before->documents()->where('name', 'Itinerary')->firstOrFail()->submission_type);
        $this->assertSame('returned', $before->fresh()->state);
        $this->assertSame('revision', $pjum->fresh()->state);
        $this->upload($this->field, $pjum)->assertSessionHasErrors('workflow');
    }

    public function test_projects_require_an_existing_donor_and_donor_creation_opens_the_project_form(): void
    {
        $this->donor->delete();
        $this->actingAs($this->manager)->get(route('program.new'))->assertRedirect(route('donor.new'));
        $this->post(route('program.create'), ['name' => 'Proyek tanpa donor'])->assertSessionHasErrors('donor_id');
        $this->post(route('program.create'), ['name' => 'Proyek donor salah', 'donor_id' => 10000])
            ->assertSessionHasErrors('donor_id');

        $this->actingAs($this->field)->get(route('donor.new'))->assertForbidden();
        $this->post(route('donor.create'), ['name' => 'Donor tanpa izin'])->assertForbidden();

        $this->actingAs($this->mel)->get(route('donor.new'))->assertOk()->assertSee('Nama donor');
        $response = $this->post(route('donor.create'), ['name' => 'Yayasan Pengujian']);
        $donor = Donor::where('name', 'Yayasan Pengujian')->firstOrFail();
        $response->assertRedirect(route('program.new', ['donor' => $donor->id]));
        $this->get(route('program.new', ['donor' => $donor->id]))->assertOk()
            ->assertSee('Proyek baru')->assertSee('Yayasan Pengujian');
        $this->post(route('program.create'), [
            'name' => 'Proyek Hutan Desa', 'donor_id' => $donor->id, 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31',
        ] + $this->requiredProjectMatrix())->assertSessionHasNoErrors();
        $program = $donor->programs()->where('name', 'Proyek Hutan Desa')->firstOrFail();
        $this->get(route('program', $program))->assertOk()->assertSee('Yayasan Pengujian');
        $this->post(route('activity.create', $program), ['name' => 'Kunjungan Hutan', 'code' => 'HU-01'])->assertSessionHasNoErrors();
        $this->get(route('activity', $program->activities()->firstOrFail()))->assertOk()->assertSee('Yayasan Pengujian');
    }

    public function test_manager_program_can_manage_donors_and_protects_project_funding(): void
    {
        $this->actingAs($this->manager)->get(route('donor.new'))->assertOk()->assertSee('Donor yang baru didaftarkan')
            ->assertSee($this->donor->name)->assertSee('Simpan dan lanjut ke proyek')->assertDontSee('value="catalog"', false);
        $response = $this->post(route('donor.create'), ['name' => 'Donor Mandiri', 'next' => 'catalog']);
        $donor = Donor::where('name', 'Donor Mandiri')->sole();
        $response->assertRedirect(route('program.new', ['donor' => $donor->id]));
        $this->get(route('donors'))->assertOk()->assertSee(route('donor.edit', $donor))->assertSee(route('donor.delete', $donor));
        $this->get(route('donor.edit', $donor))->assertOk()->assertSee('Donor Mandiri');
        $this->patch(route('donor.update', $donor), ['name' => $this->donor->name])->assertSessionHasErrors('name');
        $this->patch(route('donor.update', $donor), ['name' => 'Donor Diperbarui'])->assertRedirect(route('donors'));
        $this->get(route('donors'))->assertOk()->assertSee('Donor Diperbarui');

        $this->program->update(['donor_id' => $this->donor->id]);
        $this->program->fundings()->create(['donor_id' => $donor->id]);
        foreach ([$donor, $this->donor] as $linked) {
            $this->get(route('donor.delete', $linked))->assertRedirect(route('donors'))->assertSessionHas('warning');
            $this->delete(route('donor.destroy', $linked), ['confirm_deletion' => '1'])->assertSessionHasErrors('donor');
            $this->assertModelExists($linked);
        }
        $this->program->fundings()->delete();
        $this->get(route('donor.delete', $donor))->assertOk()->assertSee('Hapus donor');
        $this->delete(route('donor.destroy', $donor))->assertSessionHasErrors('confirm_deletion');
        $this->delete(route('donor.destroy', $donor), ['confirm_deletion' => '1'])->assertRedirect(route('donors'));
        $this->assertModelMissing($donor);

        $this->actingAs($this->mel)->get(route('donors'))->assertOk()->assertSee('Tim MEL')
            ->assertDontSee(route('donor.edit', $this->donor))->assertDontSee(route('donor.delete', $this->donor));
        foreach ([$this->mel, $this->field, $this->director] as $denied) {
            $this->actingAs($denied)->patch(route('donor.update', $this->donor), ['name' => 'Nama lain'])->assertForbidden();
            $this->delete(route('donor.destroy', $this->donor), ['confirm_deletion' => '1'])->assertForbidden();
        }
    }

    public function test_new_project_can_save_the_matrix_and_coordinator_together(): void
    {
        $extraDonor = Donor::create(['name' => 'Donor pendamping']);
        $this->actingAs($this->mel)->get(route('program.new', ['donor' => $this->donor->id]))->assertOk()
            ->assertSee('Matriks proyek')->assertSee('Wajib diisi')->assertSee('Donor tambahan')
            ->assertSee('Koord (Kepala Program)')->assertSee('PIC proyek')->assertDontSee('Dokumen bawaan')
            ->assertDontSee('name="primary_starts_on"', false)->assertDontSee('name="primary_ends_on"', false);

        $this->post(route('program.create'), [
            'name' => 'Proyek dengan matriks',
            'donor_id' => $this->donor->id,
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-03-31',
            'fundings' => [3 => ['donor_id' => $extraDonor->id, 'starts_on' => '2027-02-01', 'ends_on' => '2027-03-31']],
            'locations' => [
                ['regency' => 'Lebong', 'village' => 'Desa Uji'],
                ['regency' => 'Bengkulu Utara', 'district' => 'Enggano'],
            ],
            'pics' => [
                ['role' => 'po', 'user_id' => $this->field->id, 'note' => 'Safeguard'],
                ['role' => 'finc', 'user_id' => $this->finance->id],
                ['role' => 'mel', 'user_id' => $this->mel->id],
            ],
            'users' => [$this->manager->id],
            'note' => 'Koordinasi lapangan',
        ])->assertSessionHasNoErrors();

        $project = Program::where('name', 'Proyek dengan matriks')->sole();
        $this->assertSame($this->manager->id, $project->heads()->sole()->id);
        $this->assertSame('Koordinasi lapangan', $project->heads()->sole()->pivot->coordination_note);
        $this->assertSame('2027-03-31', $project->ends_on->toDateString());
        $this->assertFalse($project->fundings()->where('donor_id', $this->donor->id)->exists());
        $this->assertSame('2027-03-31', $project->fundings()->where('donor_id', $extraDonor->id)->sole()->ends_on->toDateString());
        $this->assertCount(2, $project->locations);
        $this->assertSame('Safeguard', $project->pics()->where('role', 'po')->sole()->note);
        $this->get(route('program', $project))->assertOk()
            ->assertSee('Mengikuti periode proyek')->assertSee('31 Maret 2027')
            ->assertSee($extraDonor->name)->assertSee('Desa Uji, Lebong')->assertSee('Koordinasi lapangan')->assertSee('Safeguard');
        $this->actingAs($this->manager)->post(route('program.save', $project), [
            'donor_id' => $this->donor->id, 'name' => $project->name, 'starts_on' => '2027-01-01', 'ends_on' => '2027-04-30',
        ])->assertSessionHasNoErrors();
        $this->get(route('program', $project))->assertOk()->assertSee('30 April 2027');
        $this->assertSame('2027-03-31', $project->fundings()->sole()->ends_on->toDateString());
    }

    public function test_invalid_matrix_or_coordinator_does_not_leave_a_partial_new_project(): void
    {
        $this->actingAs($this->manager);
        $identity = [
            'name' => 'Proyek belum lengkap',
            'donor_id' => $this->donor->id,
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-03-31',
        ];
        $this->post(route('program.create'), $identity)->assertSessionHasErrors([
            'locations', 'pics',
        ]);
        $this->post(route('program.create'), $identity + ['users' => []] + $this->requiredProjectMatrix())
            ->assertSessionHasErrors('users');
        $this->post(route('program.create'), $identity + [
            'pics' => [['role' => 'po', 'user_id' => $this->field->id]],
        ] + $this->requiredProjectMatrix())->assertSessionHasErrors('pics');
        $this->from(route('program.new'))->post(route('program.create'), $identity + [
            'fundings' => [['donor_id' => $this->donor->id]],
        ] + $this->requiredProjectMatrix())->assertRedirect(route('program.new'))->assertSessionHasErrors('fundings.0.donor_id')
            ->assertSessionHasInput('name', $identity['name']);

        $this->post(route('program.create'), $identity + [
            'users' => [$this->field->id],
        ] + $this->requiredProjectMatrix())->assertSessionHasErrors('users');

        $this->assertDatabaseMissing('programs', ['name' => $identity['name']]);
        $this->assertDatabaseCount('program_locations', 0);
        $this->assertDatabaseCount('program_pics', 0);
    }

    public function test_project_matrix_connects_multiple_donors_locations_and_pics_without_changing_activity_access(): void
    {
        $this->program->update(['donor_id' => $this->donor->id, 'starts_on' => '2026-01-01', 'ends_on' => '2027-12-31']);
        $this->actingAs($this->mel)->get(route('program.matrix.donor.new', $this->program))->assertOk()->assertSee('Simpan dan kembali ke matriks');
        $this->post(route('program.matrix.donor.create', $this->program), ['name' => 'Donor pendamping'])
            ->assertRedirect(route('program.matrix', $this->program));
        $cofunder = Donor::query()->where('name', 'Donor pendamping')->firstOrFail();
        $this->assertDatabaseCount('programs', 1);
        $restrictedDonor = Donor::create(['name' => 'Donor proyek rahasia']);
        Program::create(['name' => 'Proyek terbatas', 'donor_id' => $restrictedDonor->id]);
        $outside = User::create([
            'name' => 'PO Pendamping', 'email' => 'po-pendamping@akar.test',
            'role' => Role::Field, 'password' => 'TestPassword123!',
        ]);

        $this->program->fundings()->create([
            'donor_id' => $this->donor->id, 'starts_on' => '2026-04-01', 'ends_on' => '2027-04-30',
        ]);
        $this->actingAs($this->mel)->get(route('program.matrix', $this->program))->assertOk()->assertSee('Donor tambahan')
            ->assertDontSee('name="primary_starts_on"', false)->assertDontSee('name="primary_ends_on"', false);
        $this->post(route('program.matrix.save', $this->program), [
            'matrix_revision' => 0,
            'fundings' => [3 => ['donor_id' => $cofunder->id, 'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31']],
            'locations' => [
                ['regency' => 'Lebong', 'village' => 'Desa Uji'],
                ['regency' => 'Bengkulu Utara', 'district' => 'Enggano', 'village' => null],
                ['regency' => null, 'district' => null, 'village' => null, 'details' => null],
            ],
            'pics' => [
                ['role' => 'po', 'user_id' => $outside->id, 'note' => 'Safeguard'],
                ['role' => 'po', 'user_id' => $this->field->id],
                ['role' => 'finc', 'user_id' => $this->finance->id],
                ['role' => 'mel', 'user_id' => $this->mel->id],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect(route('program', $this->program));

        $this->assertDatabaseCount('program_fundings', 2);
        $this->assertDatabaseCount('program_locations', 2);
        $this->assertDatabaseCount('program_pics', 4);
        $this->assertSame($this->donor->id, $this->program->fresh()->donor_id);
        $this->assertSame('2026-01-01', $this->program->fresh()->starts_on->toDateString());
        $this->assertSame([$this->lead->id], $this->program->users()->pluck('users.id')->all());
        $this->assertSame(Role::Field, $outside->fresh()->role);

        $this->actingAs($this->field)->get(route('program', $this->program))->assertOk()
            ->assertSee($this->activity->name)->assertDontSee('30 April 2027')->assertSee('31 Desember 2027')
            ->assertSee('Desa Uji, Lebong')->assertSee('Enggano, Bengkulu Utara')->assertSee('Safeguard')
            ->assertDontSee('Atur matriks proyek');
        foreach ([$this->donor, $cofunder] as $donor) {
            $this->get(route('programs', ['donor' => $donor->id]))->assertOk()
                ->assertSee(route('program', $this->program))->assertSee('1 proyek');
        }
        $this->get(route('donors'))->assertOk()->assertSee($cofunder->name)->assertDontSee('2 proyek')->assertDontSee($restrictedDonor->name);
        $this->get(route('programs', ['donor' => $restrictedDonor->id]))->assertNotFound();
        $this->actingAs($outside)->get(route('activity', $this->activity))->assertNotFound();
        $this->get(route('program', $this->program))->assertNotFound();
        $this->post(route('program.matrix.save', $this->program), ['matrix_revision' => 1])->assertForbidden();
    }

    public function test_missing_project_periods_are_backfilled_only_from_primary_funding(): void
    {
        $extraDonor = Donor::create(['name' => 'Donor tambahan lama']);
        $this->program->update(['donor_id' => $this->donor->id]);
        $period = ['donor_id' => $this->donor->id, 'starts_on' => '2026-04-01', 'ends_on' => '2027-04-30'];
        $this->program->fundings()->create($period);
        $known = Program::create([
            'name' => 'Proyek dengan periode', 'donor_id' => $this->donor->id,
            'starts_on' => '2026-01-01', 'ends_on' => '2027-12-31',
        ]);
        $known->fundings()->create($period);
        $additionalOnly = Program::create(['name' => 'Pendanaan tambahan saja', 'donor_id' => $this->donor->id]);
        $additionalOnly->fundings()->create([...$period, 'donor_id' => $extraDonor->id]);

        $migration = require database_path('migrations/2026_01_12_000000_backfill_project_periods_from_primary_funding.php');
        $migration->up();

        $this->assertSame('2026-04-01', $this->program->refresh()->starts_on->toDateString());
        $this->assertSame('2027-04-30', $this->program->ends_on->toDateString());
        $this->assertSame('2027-12-31', $known->refresh()->ends_on->toDateString());
        $this->assertNull($additionalOnly->refresh()->starts_on);
        $this->assertNull($additionalOnly->ends_on);
        $this->assertDatabaseCount('program_fundings', 3);
    }

    public function test_project_matrix_validates_funding_and_pic_changes_and_rejects_stale_edits(): void
    {
        $this->program->update(['donor_id' => $this->donor->id]);
        $extraDonor = Donor::create(['name' => 'Donor ekstra']);
        $inactive = User::create([
            'name' => 'Akun lama', 'email' => 'pic-lama@akar.test',
            'role' => Role::Field, 'active' => false, 'password' => 'TestPassword123!',
        ]);
        $url = route('program.matrix.save', $this->program);

        $this->actingAs($this->manager)->post($url, [
            'matrix_revision' => 0,
            'fundings' => [
                ['donor_id' => $this->donor->id],
                ['donor_id' => $extraDonor->id, 'starts_on' => '2026-01-05', 'ends_on' => '2026-01-03'],
            ],
        ])->assertSessionHasErrors(['fundings.0.donor_id', 'fundings.1.ends_on']);
        $this->post($url, [
            'matrix_revision' => 0,
            'fundings' => [['donor_id' => $extraDonor->id], ['donor_id' => $extraDonor->id]],
        ])->assertSessionHasErrors(['fundings.0.donor_id', 'fundings.1.donor_id']);
        $this->post($url, [
            'matrix_revision' => 0,
            'pics' => [
                ['role' => 'koord', 'user_id' => $this->manager->id],
            ],
        ])->assertSessionHasErrors('pics.0.role');
        $this->post($url, [
            'matrix_revision' => 0,
            'pics' => [
                ['role' => 'po', 'user_id' => $inactive->id],
                ['role' => 'mel', 'user_id' => $this->mel->id],
                ['role' => 'mel', 'user_id' => $this->mel->id],
            ],
        ])->assertSessionHasErrors(['pics.0.user_id', 'pics.2.user_id']);
        $this->assertDatabaseCount('program_pics', 0);

        $this->post($url, [
            'matrix_revision' => 0,
            'pics' => [['role' => 'po', 'user_id' => $this->field->id]],
            'locations' => [['details' => str_repeat('a', 490)]],
        ])->assertSessionHasNoErrors();
        $this->field->update(['active' => false]);
        $this->get(route('program.matrix', $this->program))->assertOk()->assertSee('(nonaktif)');
        $this->post($url, [
            'matrix_revision' => 1,
            'pics' => [['role' => 'po', 'user_id' => $this->field->id]],
        ])->assertSessionHasNoErrors();
        $this->post($url, ['matrix_revision' => 1])->assertSessionHasErrors('matrix_revision');
        $this->assertDatabaseCount('program_pics', 1);

        $this->post(route('program.save', $this->program), ['donor_id' => $extraDonor->id, 'name' => $this->program->name])
            ->assertSessionHasNoErrors();
        $this->post($url, ['matrix_revision' => 2])->assertSessionHasErrors('matrix_revision');
        $this->assertDatabaseCount('program_pics', 1);
    }

    public function test_donor_catalog_follows_project_access_and_existing_projects_can_be_linked(): void
    {
        $otherDonor = Donor::create(['name' => 'Donor proyek lain']);
        Program::create(['name' => 'Proyek di luar akses staf', 'donor_id' => $otherDonor->id]);

        $this->actingAs($this->manager)->get(route('program', $this->program))->assertOk()->assertSee('Belum ditetapkan');
        $this->post(route('program.save', $this->program), ['name' => $this->program->name, 'donor_id' => $this->donor->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($this->donor->id, $this->program->refresh()->donor_id);
        $this->post(route('program.save', $this->program), ['name' => $this->program->name, 'donor_id' => ''])
            ->assertSessionHasErrors('donor_id');

        $this->actingAs($this->field)->get(route('donors'))->assertOk()
            ->assertSee($this->donor->name)->assertDontSee($otherDonor->name);
        $this->get(route('programs', ['donor' => $otherDonor->id]))->assertNotFound();
        $this->get(route('programs', ['donor' => $this->donor->id]))->assertOk()->assertSee($this->program->name);
        $this->get('/program/'.$this->program->id)->assertOk()->assertSee($this->donor->name);
        $this->assertStringContainsString('/proyek/', route('program', $this->program));
    }

    public function test_new_projects_require_ordered_dates_and_display_inclusive_duration(): void
    {
        $data = ['donor_id' => $this->donor->id, 'name' => 'Restorasi Sungai'];
        $this->actingAs($this->mel)->get(route('program.new'))->assertOk()
            ->assertSee('Tanggal mulai proyek')->assertSee('Tanggal selesai proyek');
        $this->post(route('program.create'), $data)->assertSessionHasErrors(['starts_on', 'ends_on']);
        $this->post(route('program.create'), $data + ['starts_on' => '2028-03-01', 'ends_on' => '2028-02-28'])
            ->assertSessionHasErrors('ends_on');
        $this->post(route('program.create'), $data + ['starts_on' => '2028-02-28', 'ends_on' => '2028-03-01'] + $this->requiredProjectMatrix())
            ->assertSessionHasNoErrors();

        $project = $this->donor->programs()->where('name', 'Restorasi Sungai')->firstOrFail();
        $this->assertSame('2028-02-28', $project->starts_on->toDateString());
        $this->assertSame('2028-03-01', $project->ends_on->toDateString());
        $this->get(route('program', $project))->assertOk()->assertSee('3 hari kalender');

        $this->actingAs($this->manager)->post(route('program.save', $project), $data + ['starts_on' => '2028-03-01'])
            ->assertSessionHasErrors('ends_on');
        $this->post(route('program.save', $project), $data + ['starts_on' => '2028-03-01', 'ends_on' => '2028-03-01'])
            ->assertSessionHasNoErrors();
        $this->get(route('program', $project))->assertOk()->assertSee('1 hari kalender');
    }

    public function test_legacy_projects_can_be_edited_without_inventing_dates(): void
    {
        $url = route('program.save', $this->program);
        $this->actingAs($this->manager)->get(route('program', $this->program))
            ->assertOk()->assertSee('Tanggal proyek belum ditetapkan.');
        $this->post($url, ['name' => 'Proyek lama', 'ends_on' => '2027-02-28'])->assertSessionHasErrors('starts_on');
        $this->post($url, ['name' => 'Proyek lama'])->assertSessionHasNoErrors();
        $this->program->refresh();
        $this->assertNull($this->program->starts_on);
        $this->assertNull($this->program->ends_on);
        $this->post($url, ['name' => 'Proyek lama', 'starts_on' => '2027-02-01', 'ends_on' => '2027-02-28'])
            ->assertSessionHasNoErrors();
        $this->get(route('program', $this->program))->assertOk()->assertSee('28 hari kalender');
    }

    public function test_new_reporting_workflow_requires_director_and_reviewed_financial_evidence(): void
    {
        $this->program->update(['donor_id' => $this->donor->id]);
        $activity = $this->createActivityWithDefaults();
        $before = $activity->stage('before');
        $after = $activity->stage('after');
        $itinerary = $before->documents->firstWhere('submission_type', Document::ITINERARY);
        $itineraryRoute = route('document.submit', $itinerary);
        $beforeUrl = route('activity', ['activity' => $activity, 'tahap' => 'before']);
        $this->actingAs($this->field)->get($beforeUrl)->assertOk()->assertSee('Tanggal berangkat');
        $this->post($itineraryRoute, ['intent' => 'draft', 'form_data' => ['vehicle' => 'Kendaraan draf milik staf.', 'members' => [$this->field->id]]])
            ->assertSessionHas('notice', 'Draf disimpan.');
        $this->assertCount(0, $itinerary->versions);
        $this->actingAs($this->lead)->get($beforeUrl)->assertOk()->assertDontSee('Kendaraan draf milik staf.');
        $this->actingAs($this->field)->get($beforeUrl)->assertOk()->assertSee('Kendaraan draf milik staf.');

        $plan = [
            'kind' => 'Kunjungan lapangan', 'departure' => '2027-02-10', 'return' => '2027-02-11', 'donor' => 'Nama donor berbeda',
            'members' => [$this->field->id, $this->lead->id], 'vehicle' => 'Mobil dinas', 'accommodation' => 'Wisma warga',
            'agenda' => [['date' => '2027-02-10', 'start_time' => '09:00', 'end_time' => '10:00', 'place' => 'Balai Desa', 'action' => 'Diskusi warga']],
        ];
        $this->post($itineraryRoute, ['form_data' => [...$plan, 'return' => '2027-02-09']])
            ->assertSessionHasErrors('form_data.return');
        $this->post($itineraryRoute, ['form_data' => [...$plan, 'members' => [$this->manager->id]]])
            ->assertSessionHasErrors('form_data.members.0');
        $invalidAgenda = [[...$plan['agenda'][0], 'end_time' => '08:50']];
        $this->post($itineraryRoute, ['form_data' => [...$plan, 'agenda' => $invalidAgenda]])
            ->assertSessionHasErrors('form_data.agenda.0.end_time');
        $this->post($itineraryRoute, ['form_data' => $plan])->assertSessionHasNoErrors();
        $this->assertSame(0, $itinerary->drafts()->count());
        $itineraryVersion = $itinerary->versions()->firstOrFail();
        $this->assertSame($this->donor->name, $itineraryVersion->form_data['donor']);
        $this->assertSame('Diskusi warga', $itineraryVersion->form_data['agenda'][0]['action']);
        $this->assertSame([$this->field->id, $this->lead->id], array_column($itineraryVersion->form_data['members'], 'id'));
        $this->get(route('document.preview', $itineraryVersion))->assertOk()
            ->assertSee('Mobil dinas')->assertSee('Wisma warga')->assertSee('09.00 WIB')->assertSee('10.00 WIB');
        $tor = $before->documents->firstWhere('name', 'ToR');
        $this->post(route('document.submit', $tor), ['form_data' => $plan])->assertSessionHasErrors('file');
        $pjum = $before->documents->firstWhere('name', 'PJUM');
        $prerequisites = $before->documents->where('id', '!=', $pjum->id);
        foreach ($prerequisites->where('id', '!=', $itinerary->id) as $document) {
            $this->upload($this->field, $document)->assertSessionHasNoErrors();
        }
        $this->upload($this->field, $pjum)->assertSessionHasErrors('workflow');
        foreach ($prerequisites as $document) {
            $this->review($this->manager, $document)->assertSessionHasNoErrors();
        }
        $this->upload($this->field, $pjum)->assertSessionHasNoErrors();
        $this->review($this->finance, $pjum)->assertSessionHasNoErrors();
        $this->decide($this->director, $before)->assertSessionHasErrors('workflow');
        $this->decide($this->manager, $before)->assertSessionHasNoErrors();
        $this->decide($this->mel, $before)->assertSessionHasErrors('workflow');
        $this->assertSame('director', $before->refresh()->state);
        $this->actingAs($this->director)->get(route('dashboard'))->assertOk()
            ->assertSee('Pengesahan tahap')->assertSee('1 tahap menunggu pengesahan Anda')->assertSee('Tinjau pengesahan');
        $this->get($beforeUrl)->assertOk()->assertSee('Sahkan tahap');
        $this->actingAs($this->field)->post(route('activity.lifecycle', [$activity, 'start']))->assertSessionHasErrors('workflow');
        $this->decide($this->director, $before)->assertSessionHasNoErrors();
        $this->actingAs($this->field)->post(route('activity.lifecycle', [$activity, 'start']))->assertSessionHasNoErrors();
        $this->post(route('activity.lifecycle', [$activity, 'end']))->assertSessionHasNoErrors();

        $report = $after->documents->firstWhere('submission_type', Document::RESULTS);
        $this->post(route('document.submit', $report), ['form_data' => [
            'women' => 9, 'men' => 6, 'summary' => 'Pemetaan bersama warga.',
            'results' => [['target' => 'Tiga titik', 'actual' => 'Dua titik', 'status' => 'partial']],
            'follow_ups' => [['action' => 'Pemetaan lanjutan', 'owner' => 'Koordinator', 'due' => '2027-02-20', 'urgency' => 'high']],
        ]])->assertSessionHasNoErrors();
        $this->assertSame(Urgency::High, $report->versions()->firstOrFail()->urgency);
        $notes = $after->documents->firstWhere('submission_type', Document::FIELD_NOTES);
        $notesRoute = route('document.submit', $notes);
        $this->post($notesRoute, ['form_data' => [
            'observations' => [['date' => '2027-02-10', 'time' => '10.00', 'fact' => 'Tim mencatat hasil pemetaan.']],
        ]])->assertSessionHasNoErrors();
        $this->review($this->manager, $notes, 'return', 'Lampirkan notulensi yang ditandatangani.')->assertSessionHasNoErrors();
        $this->actingAs($this->field)->post($notesRoute, ['format' => 'file', 'file' => $this->pdf()])->assertSessionHasNoErrors();
        $this->assertSame(2, $notes->versions()->count());
        $photos = $after->documents->firstWhere('submission_type', Document::PHOTOS);
        $this->post(route('document.submit', $photos), ['photos' => [$this->photo('dokumentasi.jpg')]])->assertSessionHasNoErrors();
        $this->upload($this->field, $after->documents->firstWhere('name', 'Absensi'))->assertSessionHasNoErrors();

        $realization = $after->documents->firstWhere('submission_type', Document::REALIZATION);
        $cost = ['form_data' => ['costs' => [['item' => 'Transportasi', 'budget' => 500000, 'actual' => 450000]]]];
        $this->post(route('document.submit', $realization), $cost)->assertSessionHasErrors('file');
        $this->post(route('document.submit', $realization), $cost + ['file' => $this->pdf()])->assertSessionHasNoErrors();
        $proof = $realization->versions()->firstOrFail()->attachments()->firstOrFail();
        $this->review($this->manager, $realization)->assertForbidden();
        $this->actingAs($this->finance)->get(route('document.download-attachment', $proof))->assertOk();
        $this->get(route('activity', $activity))->assertOk()->assertSee('Rp50.000');
        $this->decide($this->manager, $after)->assertSessionHasErrors('workflow');
        $this->review($this->finance, $realization)->assertSessionHasNoErrors();
        foreach ($after->documents->where('id', '!=', $realization->id) as $document) {
            $this->review($this->manager, $document)->assertSessionHasNoErrors();
        }
        $this->decide($this->mel, $after)->assertSessionHasNoErrors();
        $this->decide($this->manager, $after)->assertSessionHasErrors('workflow');
        $this->assertSame('reporting', $activity->fresh()->status());
        $this->decide($this->director, $after)->assertSessionHasNoErrors();
        $this->assertSame('done', $activity->fresh()->status());
    }

    public function test_photo_submission_validates_jpeg_count_and_keeps_attachments_private_across_revisions(): void
    {
        $activity = $this->createActivityWithDefaults();
        $doc = $activity->stage('after')->documents->firstWhere('name', 'Dokumentasi');
        $route = route('document.submit', $doc);
        $this->actingAs($this->field)->post($route, ['photos' => [$this->photo('awal.jpg')]])
            ->assertSessionHasErrors('workflow');

        $activity->update(['started_at' => now()->subHour(), 'ended_at' => now()]);
        $this->post($route, [])->assertSessionHasErrors('photos');
        $this->post($route, ['photos' => [
            $this->photo('satu.jpg'), $this->photo('dua.jpg'), $this->photo('tiga.jpg'), $this->photo('empat.jpg'),
        ]])->assertSessionHasErrors('photos');
        $this->post($route, ['photos' => [
            new UploadedFile(database_path('seeders/dokumen-contoh.pdf'), 'palsu.jpg', 'image/jpeg', null, true),
        ]])->assertSessionHasErrors('photos.0');
        $this->assertSame(0, $doc->versions()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post($route, ['photos' => [
            $this->photo('satu.jpg'), $this->photo('dua.jpg'), $this->photo('tiga.jpg'),
        ]])->assertSessionHasNoErrors();
        $first = $doc->versions()->firstOrFail();
        $this->assertSame('satu.jpg', $first->filename);
        $this->assertSame(['dua.jpg', 'tiga.jpg'], $first->attachments->pluck('filename')->all());
        foreach ($first->attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->path);
        }
        $fileUrl = route('document.download-attachment', $first->attachments->first());
        $this->actingAs($this->manager)->get($fileUrl)->assertOk()->assertDownload('dua.jpg');
        $otherField = User::create([
            'name' => 'Staf tanpa penugasan', 'email' => 'unassigned@akar.test', 'role' => Role::Field, 'password' => 'TestPassword123!',
        ]);
        $this->actingAs($otherField)->get($fileUrl)->assertNotFound();
        $this->review($this->manager, $doc, 'return', 'Perbaiki foto.')->assertSessionHasNoErrors();
        $this->actingAs($this->field)->post($route, ['photos' => [$this->photo('revisi.jpg')]])->assertSessionHasNoErrors();
        $this->assertSame(0, $doc->versions()->first()->attachments()->count());
        $this->assertSame(2, $first->attachments()->count());
        $this->get($fileUrl)->assertOk();
    }

    public function test_follow_up_requires_urgency_and_shows_versioned_notes_to_evaluators(): void
    {
        $activity = $this->activity;
        $activity->update(['started_at' => now()->subHour(), 'ended_at' => now()]);
        $doc = $activity->stage('after')->documents()->create([
            'name' => 'Rencana Tindak Lanjut', 'kind' => 'program', 'submission_type' => Document::FOLLOW_UP,
        ]);
        $uploadUrl = route('document.submit', $doc);
        $viewUrl = route('activity', ['activity' => $activity, 'tahap' => 'after']);

        $this->upload($this->field, $doc)->assertSessionHasErrors('urgency');
        $this->actingAs($this->field)->post($uploadUrl, [
            'file' => $this->pdf(), 'urgency' => 'invalid',
        ])->assertSessionHasErrors('urgency');

        $this->post($uploadUrl, [
            'file' => $this->pdf(), 'urgency' => Urgency::High->value, 'urgency_note' => 'Konfirmasi mitra pekan ini.',
        ])->assertSessionHasNoErrors();

        foreach ([$this->director, $this->manager, $this->mel] as $evaluator) {
            $this->actingAs($evaluator)->get($viewUrl)->assertOk()
                ->assertSee('Urgensi Tinggi')->assertSee('Konfirmasi mitra pekan ini.');
        }

        $this->review($this->manager, $doc, 'return', 'Perjelas tenggat.')->assertSessionHasNoErrors();
        $this->actingAs($this->field)->post($uploadUrl, [
            'file' => $this->pdf(), 'urgency' => Urgency::Critical->value, 'urgency_note' => 'Konfirmasi mitra besok.',
        ])->assertSessionHasNoErrors();
        $this->assertSame([Urgency::Critical, Urgency::High], $doc->versions()->get()->pluck('urgency')->all());
        $this->actingAs($this->mel)->get($viewUrl)->assertOk()->assertSee('Urgensi Mendesak')
            ->assertSee('Konfirmasi mitra besok.')->assertSee('Konfirmasi mitra pekan ini.');
    }

    public function test_monitoring_charts_distinguish_document_completion_and_stage_approval(): void
    {
        $before = $this->activity->stage('before');
        $before->documents()->createMany([
            ['name' => 'ToR', 'kind' => 'program', 'state' => 'approved'],
            ['name' => 'PJUM', 'kind' => 'finance', 'state' => 'revision'],
        ]);
        $this->activity->stage('after')->documents()->create(['name' => 'Absensi', 'kind' => 'program']);
        $readyForProgram = $this->activity($this->program, 'Agenda berikutnya');
        $readyForProgram->stage('before')->update(['no_documents' => true]);

        $other = Program::create(['code' => '40.10', 'name' => 'Program Pesisir']);
        $reporting = $this->activity($other, 'Pertemuan pesisir');
        $reporting->update(['started_at' => now()->subHour(), 'ended_at' => now()]);
        $reporting->stage('before')->update(['no_documents' => true, 'state' => 'approved']);
        $reporting->stage('after')->update(['state' => 'director', 'requires_director' => true]);
        $reporting->stage('after')->documents()->create(['name' => 'Absensi', 'kind' => 'program', 'state' => 'approved']);

        $response = $this->actingAs($this->director)->get(route('dashboard'))->assertOk()
            ->assertSee('Visualisasi progres')->assertSee('Posisi persetujuan');
        $charts = $response->viewData('visualization');
        $this->assertSame(['approved' => 1, 'total' => 2], $charts['documents']['before']);
        $this->assertSame(['approved' => 1, 'total' => 2], $charts['documents']['after']);
        $this->assertSame(['documents' => 1, 'manager' => 1, 'director' => 1, 'approved' => 1], $charts['approvals']);
        $this->assertSame(2, $charts['programs']->first()->statusCounts['held']);
        $this->assertSame(1, $charts['programs']->last()->statusCounts['reporting']);

        $filtered = $this->get(route('dashboard', ['program' => $other->id]))->assertOk()->viewData('visualization');
        $this->assertSame([$other->id], array_values($filtered['programs']->modelKeys()));
        $this->assertSame(['approved' => 1, 'total' => 1], $filtered['documents']['after']);
        $this->assertSame(['documents' => 0, 'manager' => 0, 'director' => 1, 'approved' => 1], $filtered['approvals']);
    }

    public function test_monitoring_charts_follow_role_and_program_access(): void
    {
        $other = Program::create(['code' => '40.10', 'name' => 'Program di luar penugasan']);
        $this->activity($other, 'Agenda rahasia');
        $empty = Program::create(['code' => '50.20', 'name' => 'Program kosong']);

        foreach ([$this->director, $this->manager, $this->mel] as $monitor) {
            $this->actingAs($monitor)->get(route('dashboard', ['program' => $empty->id]))
                ->assertOk()->assertSee('Visualisasi progres')->assertSee('Belum ada tahap yang dibuka')
                ->assertViewHas('visualization', fn (array $visualization) => $visualization['selected']->is($empty));
        }

        $this->actingAs($this->lead)->get(route('dashboard'))->assertOk()
            ->assertSee('Visualisasi progres')->assertDontSee($other->name)
            ->assertViewHas('visualization', fn (array $visualization) => $visualization['programs']->modelKeys() === [$this->program->id]);
        $this->get(route('dashboard', ['program' => $other->id]))->assertNotFound();
        $this->get(route('dashboard', ['program' => [$this->program->id]]))->assertNotFound();

        $this->lead->programs()->detach();
        $this->get(route('dashboard'))->assertOk()->assertSee('Belum ada proyek yang dapat ditampilkan.');

        foreach ([$this->field, $this->finance] as $operator) {
            $this->actingAs($operator)->get(route('dashboard'))->assertOk()->assertDontSee('Visualisasi progres');
        }
    }

    public function test_executive_dashboard_scopes_updates_and_links_program_progress_by_schedule_month(): void
    {
        $this->activity->update(['scheduled_on' => '2027-02-28']);
        $previous = $this->activity($this->program, 'Pemantauan Januari');
        $previous->update(['scheduled_on' => '2027-01-31', 'started_at' => now()->subDays(2), 'ended_at' => now()->subDay()]);
        $otherProgram = Program::create(['name' => 'Program Pesisir']);
        $otherActivity = $this->activity($otherProgram, 'Kegiatan pesisir');
        $otherActivity->update(['scheduled_on' => '2027-02-10']);

        $document = $this->activity->stage('before')->documents()->create(['name' => 'Catatan kegiatan Februari', 'kind' => 'program']);
        $this->upload($this->field, $document)->assertSessionHasNoErrors();
        $this->review($this->manager, $document, 'return', 'Lengkapi catatan')->assertSessionHasNoErrors();
        $otherActivity->stage('before')->decisions()->create([
            'user_id' => $this->manager->id, 'actor_name' => $this->manager->name,
            'actor_role' => Role::Program, 'decision' => 'approve',
        ]);

        $response = $this->actingAs($this->director)->get(route('dashboard', [
            'program' => $this->program->id, 'periode' => '2027-02', 'antrean' => 'revision',
        ]))->assertOk()
            ->assertSee('Dasbor pelaporan')
            ->assertSee('1 dokumen perlu revisi')
            ->assertSee('Lihat revisi')
            ->assertSee('Catatan kegiatan Februari')
            ->assertDontSee('Kegiatan pesisir');

        $data = $response->viewData('executive');
        $this->assertSame(1, $data['revisionCount']);
        $this->assertSame(1, $data['comparison'][0]['total']);
        $this->assertSame(1, $data['comparison'][0]['statuses']['held']);
        $this->assertSame(['Revisi diminta', 'Dokumen diajukan', 'Pelaksanaan berakhir', 'Kegiatan dimulai'], $data['recent']->pluck('label')->all());
        $this->assertSame(route('activity', ['activity' => $previous, 'tahap' => 'after']).'#tindakan-kegiatan', $data['recent'][2]['url']);
        $this->assertSame(1, $response->viewData('queue')->total());

        $results = $this->get(route('activities', [
            'program' => $this->program->id, 'status' => 'held', 'periode' => '2027-02',
        ]))->assertOk()->viewData('activities');
        $this->assertSame([$this->activity->id], $results->pluck('id')->all());

        $this->actingAs($this->lead)->get(route('activities', [
            'program' => $otherProgram->id, 'periode' => '2027-02',
        ]))->assertNotFound();
    }

    public function test_filtered_activity_lists_and_program_tree_use_the_same_acl_and_status(): void
    {
        $other = Program::create(['code' => '40.10', 'name' => 'Di luar penugasan']);
        $this->activity($other, 'Kegiatan privat');
        $programId = $this->program->id;
        $this->activity->stage('before')->documents()->create(['name' => 'Persiapan', 'kind' => 'program']);

        $ready = $this->activity($this->program, 'Agenda siap');
        $ready->stage('before')->update(['state' => 'approved']);
        $running = $this->activity($this->program, 'Agenda berjalan');
        $running->update(['started_at' => now()]);
        $reporting = $this->activity($this->program, 'Agenda pelaporan');
        $reporting->update(['started_at' => now(), 'ended_at' => now()]);
        $done = $this->activity($this->program, 'Agenda tuntas');
        $done->stage('after')->update(['state' => 'approved']);

        $this->actingAs($this->lead);
        foreach ([$this->activity, $ready, $running, $reporting, $done] as $activity) {
            $result = $this->get(route('activities', ['program' => $programId, 'status' => $activity->status()]))
                ->assertOk()->viewData('activities');
            $this->assertSame([$activity->id], $result->pluck('id')->all());
        }

        $this->get(route('dashboard'))->assertOk()->assertSee('Pohon proyek')->assertSee('Kegiatan selesai')
            ->assertDontSee('Kegiatan privat');
        $this->get(route('activities', ['program' => $other->id, 'status' => 'held']))->assertNotFound();
        $pending = $this->get(route('activities', ['program' => $programId, 'dokumen' => 'before']))
            ->assertOk()->viewData('activities');
        $this->assertSame([$this->activity->id], $pending->pluck('id')->all());
        $this->get(route('activity', $this->activity))->assertOk()->assertSee('Alur kegiatan')
            ->assertSee('data-river-state="locked"', false);
    }

    public function test_deletion_requires_a_program_manager_and_explicit_confirmation(): void
    {
        foreach ([$this->director, $this->mel, $this->finance, $this->lead, $this->field] as $user) {
            $this->actingAs($user)->get(route('program', $this->program))->assertOk()->assertDontSee('Hapus proyek');
            $this->get(route('activity', $this->activity))->assertOk()->assertDontSee('Hapus kegiatan');
            $this->get(route('program.delete', $this->program))->assertForbidden();
            $this->get(route('activity.delete', $this->activity))->assertForbidden();
            $this->delete(route('program.destroy', $this->program), ['confirm_deletion' => 1])->assertForbidden();
            $this->delete(route('activity.destroy', $this->activity), ['confirm_deletion' => 1])->assertForbidden();
        }

        $this->actingAs($this->manager)->get(route('program.delete', $this->program))->assertOk()
            ->assertSee('1 kegiatan')->assertSee('Hapus proyek');
        $this->get(route('activity.delete', $this->activity))->assertOk()
            ->assertSee($this->activity->name)->assertSee('Hapus kegiatan');
        $this->delete(route('program.destroy', $this->program))->assertSessionHasErrors('confirm_deletion');
        $this->delete(route('activity.destroy', $this->activity))->assertSessionHasErrors('confirm_deletion');
        $this->assertModelExists($this->program);
        $this->assertModelExists($this->activity);
    }

    public function test_deleting_an_activity_removes_its_documents_history_and_private_files(): void
    {
        $survivor = $this->activity($this->program, 'Kegiatan lain');
        $stage = $this->activity->stage('before');
        $document = $stage->documents()->create(['name' => 'Foto', 'kind' => 'program', 'submission_type' => Document::PHOTOS]);

        $submit = fn () => $this->actingAs($this->field)->post(route('document.submit', $document), [
            'photos' => [$this->photo('utama.jpg'), $this->photo('tambahan.jpg')],
        ])->assertSessionHasNoErrors();
        $submit();
        $this->review($this->manager, $document, 'return', 'Perbarui foto.')->assertSessionHasNoErrors();
        $submit();
        $this->review($this->manager, $document)->assertSessionHasNoErrors();
        $this->decide($this->manager, $stage)->assertSessionHasNoErrors();
        $versions = $document->versions()->with('attachments')->get();
        $paths = $versions->pluck('path')->merge($versions->flatMap->attachments->pluck('path'))->all();
        Storage::disk('local')->assertExists($paths);

        $this->actingAs($this->manager)
            ->delete(route('activity.destroy', $this->activity), ['confirm_deletion' => 1])
            ->assertRedirect(route('program', $this->program))->assertSessionHas('notice', 'Kegiatan dihapus.');

        $this->assertModelMissing($this->activity);
        $this->assertModelMissing($stage);
        $this->assertModelMissing($document);
        $this->assertDatabaseCount('document_versions', 0);
        $this->assertDatabaseCount('document_version_attachments', 0);
        $this->assertDatabaseCount('document_reviews', 0);
        $this->assertDatabaseCount('stage_decisions', 0);
        $this->assertModelExists($this->program);
        $this->assertModelExists($survivor);
        Storage::disk('local')->assertMissing($paths);
        $this->get(route('document.download', $versions->first()))->assertNotFound();
        $this->delete(route('activity.destroy', $this->activity), ['confirm_deletion' => 1])->assertNotFound();
    }

    public function test_deleting_a_program_keeps_other_programs_users_and_shared_private_files(): void
    {
        $otherProgram = Program::create(['code' => '40.10', 'name' => 'Sumber Daya Alam']);
        $otherActivity = $this->activity($otherProgram, 'Kegiatan di program lain');
        $another = $this->activity($this->program, 'Kegiatan kedua');
        $otherActivity->fieldTeam()->attach($this->field);

        $shared = [
            'number' => 1, 'path' => 'demo/bersama.pdf', 'filename' => 'bersama.pdf',
            'submitted_by' => $this->field->id, 'submitter_name' => $this->field->name,
        ];
        Storage::disk('local')->put($shared['path'], 'dokumen bersama');
        $first = $this->activity->stage('before')->documents()->create(['name' => 'Dokumen bersama', 'kind' => 'program']);
        $first->versions()->create($shared);
        $kept = $otherActivity->stage('before')->documents()->create(['name' => 'Dokumen lain', 'kind' => 'program']);
        $keptVersion = $kept->versions()->create($shared);

        $this->actingAs($this->manager)->delete(route('program.destroy', $this->program), ['confirm_deletion' => 1])
            ->assertRedirect(route('programs'))->assertSessionHas('notice', 'Proyek dihapus.');
        $this->assertModelMissing($this->program);
        $this->assertModelMissing($this->activity);
        $this->assertModelMissing($another);
        $this->assertDatabaseMissing('program_user', ['program_id' => $this->program->id]);
        $this->assertModelExists($otherProgram);
        $this->assertModelExists($otherActivity);
        $this->assertModelExists($this->field);
        $this->assertDatabaseMissing('activity_user', ['activity_id' => $this->activity->id]);
        $this->assertDatabaseHas('activity_user', ['activity_id' => $otherActivity->id, 'user_id' => $this->field->id]);
        Storage::disk('local')->assertExists($shared['path']);
        $this->get(route('document.download', $keptVersion))->assertOk()->assertDownload('bersama.pdf');

        $this->delete(route('program.destroy', $otherProgram), ['confirm_deletion' => 1])->assertRedirect(route('programs'));
        Storage::disk('local')->assertMissing($shared['path']);
    }

    public function test_activity_codes_are_required_editable_and_scoped_to_the_program(): void
    {
        $this->actingAs($this->manager)->get(route('program.new'))->assertOk()->assertDontSee('Kode proyek');
        $this->post(route('program.save', $this->program), ['name' => 'Program Organisasi Baru'])->assertSessionHasNoErrors();
        $this->assertSame('30.30', $this->program->refresh()->code);

        $create = route('activity.create', $this->program);
        $this->post($create, ['name' => 'Pelatihan Hutan'])->assertSessionHasErrors('code');
        $this->post($create, ['name' => 'Pelatihan Hutan', 'code' => 'HUT-01'])->assertSessionHasNoErrors();
        $this->post($create, ['name' => 'Kegiatan Duplikat', 'code' => 'HUT-01'])->assertSessionHasErrors('code');

        $activity = $this->program->activities()->where('code', 'HUT-01')->firstOrFail();
        $this->post(route('activity.save', [$this->program, $activity]), ['name' => $activity->name, 'code' => 'HUT-02'])
            ->assertRedirect(route('activity', $activity));
        $this->get(route('activity', $activity))->assertOk()->assertSee('HUT-02')->assertDontSee('30.30');
        $activity->fieldTeam()->attach($this->field);

        $other = Program::create(['name' => 'Program Pesisir']);
        $this->post(route('activity.create', $other), ['name' => 'Observasi Pesisir', 'code' => 'HUT-02'])->assertSessionHasNoErrors();
        $this->actingAs($this->field)->get(route('activities', ['q' => 'HUT-02']))
            ->assertOk()->assertSee('Pelatihan Hutan')->assertDontSee('Observasi Pesisir');
    }

    public function test_both_managers_can_create_unscheduled_activities_without_expanding_mel_management(): void
    {
        foreach ([$this->manager, $this->mel] as $manager) {
            $this->actingAs($manager)->get(route('programs'))->assertOk()->assertSee('Proyek baru');
            $this->get(route('program.new'))->assertOk();
            $name = 'Program '.$manager->role->value;
            $this->post(route('program.create'), [
                'name' => $name, 'donor_id' => $this->donor->id, 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31',
            ] + $this->requiredProjectMatrix())->assertSessionHasNoErrors();
            $program = Program::where('name', $name)->firstOrFail();
            $this->get(route('program', $program))->assertOk()->assertSee('Kegiatan baru');
            $this->get(route('activity.new', $program))->assertOk()->assertSee('Undangan')
                ->assertDontSee('name="scheduled_on"', false);
            $this->post(route('activity.create', $program), [
                'code' => 'RENCANA-01', 'name' => 'Kegiatan baru',
                'scheduled_on' => '2027-01-01', 'scheduled_until' => '2027-01-02',
            ])->assertSessionHasNoErrors();
            $activity = $program->activities()->firstOrFail();
            $this->assertNull($activity->scheduled_on);
            $this->assertNull($activity->scheduled_until);
            $this->get(route('activity', $activity))->assertOk()->assertSee('Belum dijadwalkan');
        }

        $this->get(route('program.edit', $this->program))->assertForbidden();
        $this->post(route('program.save', $this->program), ['name' => 'Tidak diizinkan'])->assertForbidden();
        $this->get(route('activity.edit', [$this->program, $this->activity]))->assertForbidden();
        $this->post(route('activity.save', [$this->program, $this->activity]), [
            'code' => $this->activity->code, 'name' => 'Tidak diizinkan',
        ])->assertForbidden();
    }

    public function test_lead_assigns_active_staff_directly_and_can_revoke_activity_access(): void
    {
        $second = User::create(['name' => 'Staf Kedua', 'email' => 'kedua@akar.test', 'password' => 'TestPassword123!']);
        $inactive = User::create([
            'name' => 'Staf Nonaktif', 'email' => 'nonaktif@akar.test', 'password' => 'TestPassword123!', 'active' => false,
        ]);
        $outside = User::create(['name' => 'Staf Kegiatan Lain', 'email' => 'luar@akar.test', 'password' => 'TestPassword123!']);
        $other = Program::create(['name' => 'Program Lain']);
        $otherActivity = $this->activity($other, 'Kegiatan luar');
        $otherActivity->fieldTeam()->attach($outside);
        $anotherActivity = $this->activity($this->program, 'Kegiatan lain dalam program');
        $activity = $this->activity($this->program, 'Kegiatan penugasan');

        $this->actingAs($this->lead)->get(route('activity.team', $activity))->assertOk()
            ->assertSee($second->name)->assertSee($outside->name)->assertDontSee($inactive->name);
        foreach ([$inactive, $this->lead] as $invalid) {
            $this->post(route('activity.team.save', $activity), ['staff' => [$this->field->id, $invalid->id]])
                ->assertSessionHasErrors('staff');
        }
        $this->assertSame(0, $activity->fieldTeam()->count());
        $this->post(route('activity.team.save', $otherActivity), ['staff' => [$outside->id]])->assertNotFound();
        $this->post(route('activity.team.save', $activity), ['staff' => [$this->field->id, $second->id]])
            ->assertRedirect(route('activity', $activity));
        $this->assertSame(2, $activity->fieldTeam()->count());
        $this->assertDatabaseMissing('program_user', ['program_id' => $this->program->id, 'user_id' => $second->id]);
        $this->assertSame(0, $anotherActivity->fieldTeam()->count());
        $this->get(route('activity', $activity))->assertOk()->assertSee($second->name)->assertDontSee($inactive->name);
        $this->actingAs($this->field)->post(route('activity.team.save', $activity), ['staff' => []])->assertForbidden();
        $this->post(route('activity.proposal.save', $activity), [
            'scheduled_on' => '2027-01-09', 'scheduled_until' => '2027-01-09',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->mel)->post(route('program.assign', $this->program), ['users' => [$this->lead->id]])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_user', [
            'activity_id' => $activity->id, 'user_id' => $this->field->id, 'proposed_on' => '2027-01-09',
        ]);
        $this->actingAs($this->lead)->post(route('activity.team.save', $activity), ['staff' => [$second->id]])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('activity_user', ['activity_id' => $activity->id, 'user_id' => $this->field->id]);
        $this->actingAs($this->field)->get(route('activity.proposal', $activity))->assertNotFound();
        $this->actingAs($this->lead)->post(route('activity.team.save', $activity), ['staff' => []])->assertSessionHasNoErrors();
        $this->assertSame(0, $activity->fieldTeam()->count());
    }

    public function test_proposals_stay_separate_until_the_lead_sets_an_official_schedule(): void
    {
        $activity = $this->activity($this->program, 'Kegiatan usulan jadwal');
        $dates = ['scheduled_on' => '2027-01-31', 'scheduled_until' => '2027-02-02'];
        $reversed = ['scheduled_on' => '2027-02-02', 'scheduled_until' => '2027-01-31'];
        $proposal = route('activity.proposal.save', $activity);
        $schedule = route('activity.schedule.save', $activity);

        $this->actingAs($this->field)->post($proposal, $dates)->assertNotFound();
        $this->actingAs($this->lead)->post(route('activity.team.save', $activity), ['staff' => [$this->field->id]])
            ->assertSessionHasNoErrors();
        foreach ([$this->field, $this->manager, $this->mel] as $unauthorized) {
            $this->actingAs($unauthorized)->post($schedule, $dates)->assertForbidden();
        }
        $outsideLead = User::create([
            'name' => 'Kepala Program Lain', 'email' => 'kepala-luar@akar.test', 'password' => 'TestPassword123!', 'role' => Role::Lead,
        ]);
        $this->actingAs($outsideLead)->post($schedule, $dates)->assertNotFound();

        $this->actingAs($this->field)->get(route('activity', $activity))->assertOk()
            ->assertSee('Usulkan jadwal')->assertDontSee('Atur jadwal');
        $this->post($proposal, $reversed)->assertSessionHasErrors('scheduled_until');
        $this->post($proposal, $dates)->assertRedirect(route('activity', $activity));
        $this->assertNull($activity->refresh()->scheduled_on);
        $this->get(route('dashboard', ['bulan' => '2027-02']))->assertOk()
            ->assertViewHas('agenda', fn (array $agenda) => $agenda['scheduled']->isEmpty());

        $this->actingAs($this->lead)->get(route('activity.schedule', $activity))->assertOk()
            ->assertSee('Tetapkan usulan')->assertSee('02 Feb 2027');
        $this->post($schedule, $reversed)->assertSessionHasErrors('scheduled_until');
        $this->post($schedule, ['scheduled_on' => $dates['scheduled_on']])->assertSessionHasErrors('scheduled_until');
        $this->post($schedule, $dates)->assertRedirect(route('activity', $activity));
        $this->assertSame($dates['scheduled_on'], $activity->refresh()->scheduled_on->toDateString());
        $this->assertSame($dates['scheduled_until'], $activity->scheduled_until->toDateString());
        $this->assertNull($activity->started_at);
        $this->assertNull($activity->ended_at);
        $this->get(route('activity', $activity))->assertOk()->assertSee('31 Jan 2027 – 02 Feb 2027');
        $this->get(route('activities'))->assertOk()->assertSee('31 Jan 2027 – 02 Feb 2027');
        foreach (['2027-01' => ['2027-01-31'], '2027-02' => ['2027-02-01', '2027-02-02']] as $month => $expectedDays) {
            $this->get(route('dashboard', ['bulan' => $month]))->assertOk()
                ->assertViewHas('agenda', fn (array $agenda) => $agenda['scheduled']->keys()->all() === $expectedDays);
        }
        $this->post($schedule, ['scheduled_on' => '2027-02-03', 'scheduled_until' => '2027-02-03'])->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->post(route('activity.save', [$this->program, $activity]), [
            'code' => $activity->code, 'name' => 'Nama diubah', ...$dates,
        ])->assertSessionHasNoErrors();
        $this->assertSame('2027-02-03', $activity->refresh()->scheduled_on->toDateString());
        $this->assertSame('2027-02-03', $activity->scheduled_until->toDateString());
    }

    public function test_managers_can_appoint_one_active_project_coordinator(): void
    {
        $inactive = User::create([
            'name' => 'Kepala Nonaktif', 'email' => 'kepala-nonaktif@akar.test', 'password' => 'TestPassword123!',
            'role' => Role::Lead, 'active' => false,
        ]);

        foreach ([$this->manager, $this->mel] as $manager) {
            $this->actingAs($manager)->get(route('program.team', $this->program))->assertOk()
                ->assertSee('Tentukan Koord')->assertSee($this->manager->name.' · Manager Program')->assertDontSee('Kepala Nonaktif');
            foreach ([$inactive, $this->field, $this->mel] as $invalid) {
                $this->post(route('program.assign', $this->program), ['users' => [$invalid->id]])->assertSessionHasErrors('users');
            }
            $this->post(route('program.assign', $this->program), ['users' => [$this->lead->id]])->assertSessionHasNoErrors();
            $this->post(route('activity.team.save', $this->activity), ['staff' => [$this->field->id]])->assertForbidden();
        }

        $this->post(route('program.assign', $this->program), ['users' => [$this->lead->id, $this->manager->id]])
            ->assertSessionHasErrors('users');
        $this->assertSame([$this->lead->id], $this->program->heads()->pluck('users.id')->all());
        $this->assertDatabaseMissing('program_user', ['program_id' => $this->program->id, 'user_id' => $this->field->id]);
    }

    public function test_manager_program_can_act_as_coordinator_only_on_the_assigned_project(): void
    {
        $other = $this->activity(Program::create(['name' => 'Proyek lain']), 'Kegiatan luar proyek');
        $doc = $this->activity->stage('before')->documents()->create(['name' => 'Usulan Koord', 'kind' => 'program']);
        $otherDoc = $other->stage('before')->documents()->create(['name' => 'Dokumen proyek lain', 'kind' => 'program']);
        $dates = ['scheduled_on' => '2027-02-12', 'scheduled_until' => '2027-02-13'];

        $this->actingAs($this->manager)->post(route('program.assign', $this->program), [
            'users' => [$this->manager->id], 'note' => 'Koordinasi lapangan',
        ])->assertRedirect(route('program', $this->program));
        $this->assertSame([$this->manager->id], $this->program->heads()->pluck('users.id')->all());
        $this->assertSame(Role::Program, $this->manager->refresh()->role);
        $this->get(route('program', $this->program))->assertOk()->assertSee('Koordinasi lapangan');
        $this->get(route('program.matrix', $this->program))->assertOk()
            ->assertSee(route('program.team', $this->program))->assertDontSee('<option value="koord"', false);
        $this->get(route('activity', $this->activity))->assertOk()
            ->assertSee('Atur jadwal')->assertSee('Atur tim lapangan')->assertSee(route('document.submit', $doc));
        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('queue', fn ($queue) => $queue->contains(fn ($row) => $row[6]?->is($doc))
                && ! $queue->contains(fn ($row) => $row[6]?->is($otherDoc)));
        $this->post(route('activity.schedule.save', $this->activity), $dates)->assertSessionHasNoErrors();
        $this->post(route('activity.team.save', $this->activity), ['staff' => [$this->field->id]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_user', ['activity_id' => $this->activity->id, 'user_id' => $this->field->id]);
        $this->post(route('activity.schedule.save', $other), $dates)->assertForbidden();
        $this->post(route('activity.team.save', $other), ['staff' => [$this->field->id]])->assertForbidden();
        $this->upload($this->manager, $otherDoc)->assertForbidden();

        $this->upload($this->manager, $doc)->assertSessionHasNoErrors();
        $this->review($this->manager, $doc)->assertForbidden();
        $this->review($this->mel, $doc)->assertSessionHasNoErrors();

        $this->actingAs($this->lead)->get(route('activity', $this->activity))->assertNotFound();
        $this->actingAs($this->mel)->post(route('program.assign', $this->program), ['users' => ['']])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->post(route('activity.schedule.save', $this->activity), $dates)->assertForbidden();
    }

    public function test_activity_assignment_limits_staff_lists_calendar_details_and_documents_in_the_same_program(): void
    {
        $unassigned = $this->activity($this->program, 'Pemantauan Rahasia');
        $unassigned->update(['scheduled_on' => '2027-02-12']);
        $this->activity->update(['scheduled_on' => '2027-02-11']);
        $this->program->users()->attach($this->field);
        $stage = $unassigned->stage('before');
        $doc = $stage->documents()->create(['name' => 'Dokumentasi terbatas', 'kind' => 'program']);
        $version = $doc->versions()->create([
            'number' => 1, 'path' => 'uji/utama.pdf', 'filename' => 'utama.pdf',
            'submitted_by' => $this->lead->id, 'submitter_name' => $this->lead->name,
        ]);
        $attachment = $version->attachments()->create(['path' => 'uji/lampiran.jpg', 'filename' => 'lampiran.jpg']);
        Storage::disk('local')->put($version->path, 'dokumen privat');
        Storage::disk('local')->put($attachment->path, 'lampiran privat');

        $this->actingAs($this->field)->get(route('activities', ['program' => $this->program->id]))->assertOk()
            ->assertSee($this->activity->name)->assertDontSee($unassigned->name);
        $this->get(route('program', $this->program))->assertOk()->assertDontSee($unassigned->name);
        $this->get(route('programs'))->assertOk()
            ->assertViewHas('programs', fn ($programs) => $programs->items()[0]->activities_count === 1);
        $this->get(route('dashboard', ['bulan' => '2027-02', 'program' => $this->program->id]))->assertOk()
            ->assertDontSee($unassigned->name)
            ->assertViewHas('agenda', fn (array $agenda) => $agenda['scheduled']->keys()->all() === ['2027-02-11']);
        $this->get(route('activity', $this->activity))->assertOk()->assertSee('Usulkan jadwal');
        $this->get(route('activity', $unassigned))->assertNotFound();
        $this->post(route('activity.proposal.save', $unassigned), [
            'scheduled_on' => '2027-02-12', 'scheduled_until' => '2027-02-12',
        ])->assertNotFound();
        $this->post(route('activity.lifecycle', [$unassigned, 'start']))->assertNotFound();
        $this->post(route('stage.address', $stage), ['note' => 'Uji akses'])->assertNotFound();
        $this->get(route('document.download', $version))->assertNotFound();
        $this->get(route('document.download-attachment', $attachment))->assertNotFound();
        $this->post(route('document.submit', $doc), ['file' => $this->pdf()])->assertNotFound();
        $this->actingAs($this->lead)->get(route('document.download-attachment', $attachment))->assertOk();
    }

    public function test_activity_locations_are_editable_and_agenda_uses_the_short_location(): void
    {
        $this->actingAs($this->manager)->get(route('activity.new', $this->program))->assertOk()
            ->assertSeeInOrder(['Lokasi kegiatan', 'Desa/Kelurahan', 'Kabupaten/Kota', 'Detail lokasi']);
        $this->post(route('activity.create', $this->program), [
            'code' => 'LOK-01', 'name' => 'Diskusi lapangan',
            'village' => 'Desa Karang', 'regency' => 'Kabupaten Lebong', 'location' => 'Balai Pertemuan',
        ])->assertSessionHasNoErrors();
        $activity = $this->program->activities()->where('code', 'LOK-01')->firstOrFail();
        $this->assertSame('Desa Karang', $activity->village);
        $this->assertSame('Kabupaten Lebong', $activity->regency);
        $this->assertSame('Balai Pertemuan', $activity->location);
        $this->get(route('activity', $activity))->assertOk()->assertSee('Balai Pertemuan · Desa Karang, Kabupaten Lebong');
        $this->get(route('activity.edit', [$this->program, $activity]))->assertOk()->assertSee('Desa Karang');
        $this->post(route('activity.save', [$this->program, $activity]), [
            'code' => $activity->code, 'name' => $activity->name, 'village' => 'Desa Baru',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Desa Baru', $activity->refresh()->village);
        $activity->update(['scheduled_on' => '2027-02-01']);
        $this->activity->update(['location' => 'Lapangan lama', 'scheduled_on' => '2027-02-01']);
        $this->get(route('activity', $this->activity))->assertOk()->assertSee('Lapangan lama');
        $this->get(route('dashboard', ['bulan' => '2027-02']))->assertOk()
            ->assertSee('Desa Baru, Kabupaten Lebong')->assertSee('Lapangan lama')->assertDontSee('Balai Pertemuan');
    }

    private function createActivityWithDefaults(): Activity
    {
        $this->actingAs($this->manager)
            ->post(route('activity.create', $this->program), ['code' => 'BAWAAN-01', 'name' => 'Kegiatan dengan Dokumen Bawaan'])
            ->assertSessionHasNoErrors();

        $activity = $this->program->activities()->where('name', 'Kegiatan dengan Dokumen Bawaan')->firstOrFail();
        $activity->fieldTeam()->attach($this->field);

        return $activity;
    }

    private function photo(string $name): UploadedFile
    {
        return new UploadedFile(base_path('tests/Fixtures/foto-contoh.jpg'), $name, null, null, true);
    }

    private function pdf(): UploadedFile
    {
        return new UploadedFile(database_path('seeders/dokumen-contoh.pdf'), 'contoh.pdf', null, null, true);
    }

    private function activity(Program $program, string $name): Activity
    {
        $activity = $program->activities()->create([
            'code' => 'UJI-'.($program->activities()->count() + 1),
            'name' => $name,
        ]);
        $activity->stages()->createMany([['phase' => 'before'], ['phase' => 'after']]);

        return $activity;
    }

    private function requiredProjectMatrix(): array
    {
        return [
            'locations' => [['regency' => 'Lebong']],
            'pics' => [
                ['role' => 'po', 'user_id' => $this->field->id],
                ['role' => 'finc', 'user_id' => $this->finance->id],
                ['role' => 'mel', 'user_id' => $this->mel->id],
            ],
            'users' => [$this->lead->id],
        ];
    }

    private function upload(User $user, Document $doc)
    {
        return $this->actingAs($user)->post(route('document.submit', $doc), [
            'file' => $this->pdf(),
        ]);
    }

    private function review(User $user, Document $doc, string $decision = 'approve', ?string $note = null)
    {
        return $this->actingAs($user)->post(route('document.review', $doc), [
            'decision' => $decision, 'note' => $note, 'version_id' => $doc->versions()->first()->id,
        ]);
    }

    private function decide(User $user, Stage $stage, string $decision = 'approve', ?string $note = null, array $documents = [])
    {
        return $this->actingAs($user)->post(route('stage.decide', $stage), [
            'decision' => $decision, 'note' => $note, 'documents' => $documents,
            'previous_decision' => (int) $stage->decisions()->reorder()->max('id'),
        ]);
    }
}
