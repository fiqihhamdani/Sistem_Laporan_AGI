@props(['executive', 'visualization', 'queueCounts', 'queueScope', 'selectedProgram', 'programCount', 'activityCount'])
@php
    $total = array_sum(array_column($visualization['documents'], 'total'));
    $approved = array_sum(array_column($visualization['documents'], 'approved'));
    $approvals = $visualization['approvals'];
    $directorCount = $approvals['director'];
    $pending = $approvals['program'] + $approvals['mel'] + $directorCount;
    $revisionCount = $executive['revisionCount'];
    $queueUrl = fn (?string $filter = null) => route('dashboard', $queueScope + ($filter ? ['antrean' => $filter] : [])).'#tindak-lanjut';
    [$priorityTitle, $primaryLabel, $primaryFilter] = match (true) {
        $directorCount > 0 => [$directorCount.' tahap menunggu pengesahan Anda', 'Tinjau pengesahan', 'director'],
        $revisionCount > 0 => [$revisionCount.' dokumen perlu revisi', 'Lihat revisi', 'revision'],
        $queueCounts['pending'] > 0 => [$queueCounts['pending'].' dokumen menunggu pemeriksaan', 'Lihat pemeriksaan', 'pending'],
        $queueCounts['all'] > 0 => [$queueCounts['all'].' tindak lanjut dalam antrean', 'Buka antrean', null],
        default => ['Tidak ada tindak lanjut saat ini', 'Buka antrean', null],
    };
    $measures = [
        ['Laporan diajukan', $executive['reportCount'], 'Pengajuan tahap Sesudah', null],
        ['Tahap menunggu keputusan', $pending, 'Persetujuan tahap', $queueUrl()],
        ['Dokumen perlu revisi', $revisionCount, 'Pada tahap terbuka', $queueUrl('revision')],
    ];
    $officialPhoto = is_file(public_path('brand/dokumentasi-akar.jpg'));
    $landscape = $officialPhoto ? 'brand/dokumentasi-akar.jpg' : 'brand/kanopi-agi.webp';
@endphp

<section class="atlas-overview" aria-labelledby="atlas-title">
    <div class="atlas-field">
        <img class="atlas-landscape" src="{{ asset($landscape) }}" width="1536" height="1024" alt="" fetchpriority="high"
            @if(!$officialPhoto)
                srcset="{{ asset('brand/kanopi-agi-800.webp') }} 800w, {{ asset($landscape) }} 1536w"
                sizes="(max-width: 540px) 100vw, 79vw"
            @endif>
        <div class="atlas-field-inner">
            <div class="atlas-overview-copy">
                <div class="atlas-context">
                    <span>{{ auth()->user()->role->label() }}</span>
                    <time datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('d F Y') }}</time>
                </div>
                <h1 id="atlas-title">Dasbor pelaporan</h1>
                <p>{{ $selectedProgram?->name ?? $programCount.' program' }} <span aria-hidden="true">·</span> {{ $activityCount }} kegiatan</p>

                <section class="atlas-priority" aria-labelledby="atlas-priority-title">
                    <h2 id="atlas-priority-title">{{ $priorityTitle }}</h2>
                    @if(!$directorCount)<p>Belum ada tahap yang menunggu pengesahan Anda.</p>@endif
                    <a class="atlas-priority-action" href="{{ $queueUrl($primaryFilter) }}">{{ $primaryLabel }} <x-icon name="arrow" :size="17" /></a>
                    @if($primaryFilter)
                        <a class="atlas-overview-link" href="{{ $queueUrl() }}">Semua tindak lanjut</a>
                    @endif
                </section>
            </div>

            <section class="atlas-completion" aria-labelledby="atlas-completion-title">
                <span class="atlas-media-caption">{{ $officialPhoto ? 'Dokumentasi AGI' : 'Ilustrasi lanskap' }}</span>
                <div class="atlas-completion-body">
                    <div>
                        <h2 id="atlas-completion-title">Kelengkapan dokumen</h2>
                        <strong>{{ $total ? round(100 * $approved / $total).'%' : '—' }}</strong>
                    </div>
                    @if($total)
                        <progress value="{{ $approved }}" max="{{ $total }}" aria-labelledby="atlas-completion-title"></progress>
                        <p>{{ $approved }} dari {{ $total }} dokumen disetujui</p>
                    @else
                        <p>Belum ada persyaratan dokumen pada tahap yang terbuka.</p>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <div class="atlas-summary">
        <div class="atlas-summary-inner">
            <dl aria-label="Ringkasan laporan">
                @foreach($measures as [$label, $value, $detail, $url])
                    <div class="atlas-measure">
                        <dt>
                            @if($url)<a href="{{ $url }}">{{ $label }} <x-icon name="arrow" :size="14" /></a>@else{{ $label }}@endif
                        </dt>
                        <dd><strong>{{ $value }}</strong><small>{{ $detail }}</small></dd>
                    </div>
                @endforeach
            </dl>
            <a class="atlas-flow-jump" href="#alur-pelaporan">Lihat alur pelaporan <x-icon name="down" :size="17" /></a>
        </div>
    </div>
</section>
