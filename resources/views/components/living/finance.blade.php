@props(['queue', 'counts', 'state', 'scope', 'programs', 'selectedProgram'])

<section class="finance-work" id="tindak-lanjut" aria-labelledby="finance-title">
    <nav class="finance-tabs" aria-label="Status dokumen keuangan">
        @foreach(\App\Models\Document::STATUSES as $key => $label)
            <a href="{{ route('dashboard', $scope + ['keuangan' => $key]) }}#tindak-lanjut" @if($key === $state) aria-current="true" @endif>
                <span>{{ $label }}</span><strong data-kpi>{{ $counts[$key] }}</strong>
            </a>
        @endforeach
    </nav>
    <div class="section-heading">
        <h2 id="finance-title">Antrean dokumen keuangan</h2>
        <span class="total-label">{{ $queue->total() }} dokumen</span>
    </div>
    @if($programs->count() > 1)
        <form class="monitoring-filter finance-filter" method="get" action="{{ route('dashboard') }}#tindak-lanjut">
            <input type="hidden" name="keuangan" value="{{ $state }}">
            <label for="finance-program" class="sr-only">Program untuk antrean keuangan</label>
            <select name="program" id="finance-program">
                <option value="">Semua program</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}" @selected($selectedProgram?->is($program))>{{ $program->code }} · {{ $program->name }}</option>
                @endforeach
            </select>
            <button class="button secondary" type="submit">Terapkan</button>
        </form>
    @endif
    <div class="table-wrap task-surface">
        <table class="task-table">
            <thead><tr><th scope="col">Dokumen</th><th scope="col">Kegiatan</th><th scope="col">Status</th><th scope="col">Tenggat</th><th scope="col">Tindakan</th></tr></thead>
            <tbody>
            @forelse($queue as [$program, $activity, $stage, $document])
                <tr>
                    <td data-label="Dokumen"><strong>{{ $document->name }}</strong>
                        @if($document->latestVersion)<small>Versi {{ $document->latestVersion->number }}</small>@endif
                        @if($document->revision_note)<small>{{ \Illuminate\Support\Str::limit($document->revision_note, 90) }}</small>@endif
                    </td>
                    <td data-label="Kegiatan">{{ $activity->name }}<small>Program {{ $program->code }}</small></td>
                    <td data-label="Status"><x-status :state="$document->state" :label="\App\Models\Document::STATUSES[$document->state]" /></td>
                    <td data-label="Tenggat">{{ ($document->deadline ?? $activity->deadline)?->translatedFormat('d M Y') ?? '—' }}</td>
                    <td class="row-link"><a class="text-link row-action" href="{{ route('activity', ['activity' => $activity, 'tahap' => $stage->phase]) }}#dokumen-{{ $document->id }}"
                        aria-label="{{ $state === 'pending' ? 'Periksa' : 'Lihat' }} {{ $document->name }} pada {{ $activity->name }}">
                        {{ $state === 'pending' ? 'Periksa' : 'Lihat' }} <x-icon name="arrow" :size="15" /></a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Tidak ada dokumen keuangan dengan status ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-pager :items="$queue" />
</section>
