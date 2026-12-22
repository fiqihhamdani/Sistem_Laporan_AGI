<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Document;
use App\Models\Program;
use App\Models\Stage;
use App\Models\User;
use App\Services\Workflow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Data contoh hanya tersedia pada lingkungan lokal dan pengujian.');
        }
        $password = (string) env('AGI_DEMO_PASSWORD');
        if (strlen($password) < 12) {
            throw new RuntimeException('Isi AGI_DEMO_PASSWORD dengan minimal 12 karakter.');
        }
        DB::transaction(fn () => $this->seedDemo($password));
    }

    private function seedDemo(string $password): void
    {
        $names = [
            'director' => 'Maya Pratiwi', 'program' => 'Dewi Lestari', 'mel' => 'Raka Pranata',
            'finance' => 'Nadia Putri', 'lead' => 'Bima Santoso', 'field' => 'Sari Wulandari',
        ];
        $accounts = [];
        foreach (Role::cases() as $role) {
            $accounts[$role->value] = User::firstOrCreate(
                ['email' => $role->value.'@akar.test'],
                ['name' => $names[$role->value], 'role' => $role, 'password' => $password],
            );
        }
        $first = Program::firstOrCreate(['code' => '30.30'], [
            'name' => 'Penguatan Organisasi Masyarakat Sipil',
            'description' => 'Penguatan kapasitas organisasi dan pendampingan tata kelola di tingkat komunitas.',
        ]);
        $second = Program::firstOrCreate(['code' => '40.10'], [
            'name' => 'Pengelolaan Sumber Daya Alam',
            'description' => 'Pendampingan komunitas dalam pengelolaan hutan dan sumber daya alam.',
        ]);
        if ($first->wasRecentlyCreated) {
            $first->users()->attach($accounts['lead']->id);
            $training = $this->activity($first, 'LAT-01', 'Pelatihan Manajemen Organisasi', 'Kota Bengkulu', 12);
            $before = $training->stage('before');
            $this->document($before, 'Kerangka Acuan Kegiatan', 'program', 'pending', $accounts);
            $this->document($before, 'Rencana Anggaran Biaya', 'finance', 'revision', $accounts);
            $this->document($before, 'Agenda Pelatihan', 'program', 'approved', $accounts);
            $this->document($training->stage('after'), 'Laporan Kegiatan', 'program', 'missing', $accounts);
            $this->document($training->stage('after'), 'Bukti Pengeluaran', 'finance', 'missing', $accounts);

            $evaluation = $this->activity($first, 'EVL-01', 'Pertemuan Evaluasi', 'Kabupaten Rejang Lebong', 18);
            $this->document($evaluation->stage('before'), 'Rencana Evaluasi', 'program', 'approved', $accounts);
            $this->finalize($evaluation->stage('before'), $accounts);
            $this->document($evaluation->stage('after'), 'Notulensi Evaluasi', 'program', 'missing', $accounts);

            $coordination = $this->activity($first, 'KOR-01', 'Koordinasi Tim Program', 'Kota Bengkulu', 22);
            $this->document($coordination->stage('before'), 'Rencana Koordinasi', 'program', 'approved', $accounts);
            $this->document($coordination->stage('before'), 'Rencana Biaya Pertemuan', 'finance', 'approved', $accounts);
            $coordination->stage('before')->decisions()->create(Workflow::actor($accounts['program']) + ['decision' => 'approve']);
            $coordination->stage('before')->update(['state' => 'mel']);

            foreach ([$training, $evaluation, $coordination] as $activity) {
                $activity->fieldTeam()->attach($accounts['field']->id);
            }
        }
        if ($second->wasRecentlyCreated) {
            $visit = $this->activity($second, 'KUN-01', 'Kunjungan Lapangan Hutan Desa', 'Kabupaten Lebong', 8);
            $this->document($visit->stage('before'), 'Rencana Kunjungan', 'program', 'approved', $accounts);
            $this->finalize($visit->stage('before'), $accounts);
            $visit->update(['started_at' => now()]);
            $this->document($visit->stage('after'), 'Laporan Kunjungan', 'program', 'missing', $accounts);

            $workshop = $this->activity($second, 'PETA-01', 'Lokakarya Pemetaan Partisipatif', 'Kabupaten Lebong', -7);
            $workshop->stage('before')->update(['no_documents' => true]);
            $this->finalize($workshop->stage('before'), $accounts);
            $workshop->update(['started_at' => now()->subDays(7), 'ended_at' => now()->subDays(6)]);
            $this->document($workshop->stage('after'), 'Hasil Pemetaan', 'program', 'approved', $accounts);
            $this->finalize($workshop->stage('after'), $accounts);
        }
    }

    private function activity(Program $program, string $code, string $name, string $location, int $offset)
    {
        $activity = $program->activities()->create([
            'code' => $code, 'name' => $name, 'location' => $location,
            'scheduled_on' => today()->addDays($offset), 'deadline' => today()->addDays($offset - 2),
        ]);
        $activity->stages()->createMany([['phase' => 'before'], ['phase' => 'after']]);

        return $activity;
    }

    private function document(Stage $stage, string $name, string $kind, string $state, array $accounts): Document
    {
        $note = $state === 'revision' ? 'Rinci biaya transportasi dan cantumkan jumlah peserta.' : null;
        $doc = $stage->documents()->create(['name' => $name, 'kind' => $kind, 'state' => $state, 'revision_note' => $note]);
        if ($state === 'missing') {
            return $doc;
        }
        $path = 'demo/dokumen-contoh.pdf';
        if (! Storage::disk('local')->put($path, file_get_contents(database_path('seeders/dokumen-contoh.pdf')))) {
            throw new RuntimeException('Berkas contoh gagal disimpan.');
        }
        $version = $doc->versions()->create([
            'number' => 1, 'path' => $path, 'filename' => $name.'.pdf',
            'submitted_by' => $accounts['field']->id, 'submitter_name' => $accounts['field']->name,
        ]);
        if (in_array($state, ['approved', 'revision'], true)) {
            $version->review()->create(Workflow::actor($accounts[$doc->reviewer()->value]) + [
                'decision' => $state === 'approved' ? 'approve' : 'return', 'note' => $note,
            ]);
        }

        return $doc;
    }

    private function finalize(Stage $stage, array $accounts): void
    {
        foreach (['program', 'mel'] as $role) {
            $stage->decisions()->create(Workflow::actor($accounts[$role]) + ['decision' => 'approve']);
        }
        $stage->update(['state' => 'approved']);
    }
}
