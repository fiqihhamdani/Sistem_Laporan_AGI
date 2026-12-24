<x-layout title="Dasbor">
    @php
        $heading = match ($role) {
            \App\Enums\Role::Director => 'Gambaran program',
            \App\Enums\Role::Program => 'Pengelolaan program',
            \App\Enums\Role::Mel => 'Pemeriksaan dan persetujuan',
            \App\Enums\Role::Finance => 'Verifikasi keuangan',
            \App\Enums\Role::Lead => 'Program kerja saya',
            \App\Enums\Role::Field => 'Agenda lapangan',
        };
        $chartFirst = in_array($role, [\App\Enums\Role::Program, \App\Enums\Role::Lead], true);
        $isMel = $role === \App\Enums\Role::Mel;
        $queueTitle = match ($role) {
            \App\Enums\Role::Program => 'Antrean persetujuan',
            \App\Enums\Role::Mel => 'Antrean pemeriksaan',
            \App\Enums\Role::Lead, \App\Enums\Role::Field => 'Dokumen dan revisi tim',
            default => 'Perlu ditindaklanjuti',
        };
        $activityProgram = $selectedProgram ?? ($programOptions->count() === 1 ? $programOptions->first() : null);
        $scope = $selectedProgram ? ['program' => $selectedProgram->id] : [];
        $activityTotal = array_sum($counts);
        $workCount = $queueCounts['all'];
        $active = $counts['ready'] + $counts['running'];
        $flowCounts = [ ['Kegiatan', $activityTotal], ['Sedang berjalan', $counts['running']], ['Selesai', $counts['done']] ];
        [$value, $metric, $summaryTitle, $rows] = match ($role) {
            \App\Enums\Role::Program => [$visualization['approvals']['program'], 'tahap menunggu keputusan Manager Program', 'Ringkasan operasi', $flowCounts],
            \App\Enums\Role::Mel => [$workCount, 'pekerjaan dalam antrean pemeriksaan', 'Kualitas pelaporan', [
                ['Dokumen sebelum kegiatan', $queueCounts['before']], ['Dokumen sesudah kegiatan', $queueCounts['after']], ['Persetujuan tahap', $queueCounts['decision']],
            ]],
            \App\Enums\Role::Finance => [$financeCounts['pending'], 'dokumen menunggu pemeriksaan', 'Status keuangan', [
                ['Disetujui', $financeCounts['approved']], ['Perlu revisi', $financeCounts['revision']], ['Belum diajukan', $financeCounts['missing']],
            ]],
            \App\Enums\Role::Lead => [$active, 'kegiatan siap atau sedang berjalan', 'Pelaksanaan program', [
                ['Program yang ditugaskan', $programs->count()], ['Pekerjaan tim', $workCount], ['Kegiatan selesai', $counts['done']],
            ]],
            \App\Enums\Role::Field => [$workCount, 'dokumen dan tugas tahap yang perlu ditangani', 'Kegiatan lapangan', [
                ['Penugasan kegiatan', $activityTotal], ['Siap dilaksanakan', $counts['ready']], ['Sedang berjalan', $counts['running']],
            ]],
            default => [0, '', '', []],
        };
        $documents = $visualization ? array_sum(array_column($visualization['documents'], 'total')) : 0;
        $ratio = $documents ? ['label' => 'Kelengkapan dokumen', 'value' => array_sum(array_column($visualization['documents'], 'approved')), 'max' => $documents, 'unit' => 'dokumen disetujui'] : null;
    @endphp
    @if($executive !== null)
        <x-living.executive-dashboard :$executive :$counts :$queue :$queueOptions :$queueCounts :$queueFilter :$programs :$programOptions :$selectedProgram
            :$reportPeriod :$scope :$visualization :$urgencyCounts :$urgency :$followUps />
    @else
    <div class="living-dashboard" data-role="{{ $role->value }}">
        <x-cinematic.overview :role="$role->label()" :$heading
            :scope-label="$selectedProgram?->name ?? ($programs->count().' program · '.$activityTotal.' kegiatan')"
            :$value :$metric :$rows :$summaryTitle :$ratio>
            @can('create', \App\Models\Program::class)
                @if($isMel)<a class="button primary" href="#tindak-lanjut">Periksa laporan <x-icon name="arrow" :size="16" /></a>@endif
                <a @class(['button', 'secondary' => $isMel, 'primary' => !$isMel]) href="{{ $activityProgram ? route('activity.new', $activityProgram) : route('program.new') }}">
                    <x-icon name="plus" :size="16" />{{ $activityProgram ? 'Tambah kegiatan' : 'Tambah program' }}
                </a>
                @unless($isMel)<a class="button secondary" href="#tindak-lanjut">Lihat antrean <x-icon name="arrow" :size="16" /></a>@endunless
            @else
                <a class="button primary" href="#tindak-lanjut">{{ $role === \App\Enums\Role::Finance ? 'Lihat antrean keuangan' : 'Lihat pekerjaan' }} <x-icon name="arrow" :size="16" /></a>
                @if($agenda)<a class="button secondary" href="#agenda">Lihat agenda <x-icon name="down" :size="16" /></a>@endif
            @endcan
        </x-cinematic.overview>

        @if($role === \App\Enums\Role::Finance)
            <x-living.finance :queue="$financeQueue" :counts="$financeCounts" :state="$financeState" :$scope :programs="$programOptions" :$selectedProgram />
        @else
            @if($role === \App\Enums\Role::Program)
                <x-living.portfolio-summary :$counts :$visualization :$scope />
            @elseif(!$isMel)
                <dl class="metrics living-metrics" aria-label="Ringkasan kegiatan">
                    @foreach(\App\Models\Activity::STATUSES as $key => $label)
                        <div class="metric"><dt><i class="signal signal-{{ $key }}" aria-hidden="true"></i>{{ $label }}</dt>
                            <dd><a href="{{ route('activities', $scope + ['status' => $key]) }}" aria-label="{{ $counts[$key] }} kegiatan {{ $label }}" data-kpi>{{ $counts[$key] }}</a></dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            @if($chartFirst)
                <x-monitoring-charts :$visualization :programs="$programOptions" />
            @endif

            <div @class([
                'role-bento',
                'agenda-first' => $role === \App\Enums\Role::Field,
                'workbench-bento' => $chartFirst || $role === \App\Enums\Role::Mel,
            ])>
                @if($agenda && $role === \App\Enums\Role::Field)
                    <x-living.agenda :$agenda :$scope />
                @endif
                <x-living.queue :$queue :$queueTitle :$queueOptions :$queueCounts :$queueFilter :$scope :programs="$programOptions" :$selectedProgram />
                @if($agenda && $role !== \App\Enums\Role::Field)
                    <x-living.agenda :$agenda :$scope />
                @elseif($role === \App\Enums\Role::Mel)
                    <x-living.urgency :counts="$urgencyCounts" :selected="$urgency" :items="$followUps" :$scope />
                @endif
            </div>
        @endif

        @if($visualization !== null && !$chartFirst)
            <x-monitoring-charts :$visualization :programs="$programOptions" :show-program-filter="!$isMel" />
        @endif
        @if($tracksUrgency && $role !== \App\Enums\Role::Mel)
            <div class="section"><x-living.urgency :counts="$urgencyCounts" :selected="$urgency" :items="$followUps" :$scope /></div>
        @endif

        <x-living.program-ledger :$programs />
        @if($visualization !== null)<x-living.tree :$programs />@endif
    </div>
    @endif
</x-layout>
