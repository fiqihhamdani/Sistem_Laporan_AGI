<x-layout :title="$activity->name" section="Kegiatan">
    @php
        $user = auth()->user();
        $manager = $user->role === \App\Enums\Role::Program;
        $team = $user->can('workOn', $activity);
        $configurable = $manager && \App\Services\Workflow::isConfigurable($stage);
        $missingPjumPrerequisites = $manager && !$configurable ? \App\Services\Workflow::missingPjumPrerequisites($stage) : [];
        $canDecide = \App\Services\Workflow::canDecide($user, $stage);
    @endphp
    <div class="activity-context">
        <a class="back-link" href="{{ route('program', $activity->program) }}">← {{ $activity->program->name }}</a>
        <x-status :state="$status" :label="\App\Models\Activity::STATUSES[$status]" />
    </div>
    <div class="page-heading activity-heading" id="tindakan-kegiatan">
        <div><span class="code activity-code">{{ $activity->code }}</span><h1>{{ $activity->name }}</h1></div>
        <div class="actions">
            @can('manage', \App\Models\Program::class)
                <a class="button secondary" href="{{ route('activity.edit', [$activity->program, $activity]) }}">Ubah kegiatan</a>
                <a class="button secondary destructive-link" href="{{ route('activity.delete', $activity) }}">Hapus kegiatan</a>
            @endcan
            @if(($manager || $team) && in_array($status, ['ready', 'running'], true))
                <form method="post" action="{{ route('activity.lifecycle', [$activity, $status === 'ready' ? 'start' : 'end']) }}">@csrf
                    <button class="button primary">{{ $status === 'ready' ? 'Mulai kegiatan' : 'Akhiri pelaksanaan' }} <x-icon name="arrow" :size="16" /></button>
                </form>
            @endif
        </div>
    </div>
    <dl class="activity-meta">
        <div>
            <dt>Jadwal rencana</dt>
            <dd>{{ $activity->scheduleLabel() }}</dd>
            @can('plan', $activity)
                <dd><a class="text-link activity-planning-link" href="{{ route('activity.schedule', $activity) }}">Atur jadwal <x-icon name="arrow" :size="15" /></a></dd>
            @elsecan('proposeSchedule', $activity)
                <dd><a class="text-link activity-planning-link" href="{{ route('activity.proposal', $activity) }}">Usulkan jadwal <x-icon name="arrow" :size="15" /></a></dd>
            @endcan
        </div>
        <div><dt>Lokasi</dt><dd class="activity-location-detail">{{ $activity->locationLabel() ?: 'Belum ditetapkan' }}</dd></div>
        <div><dt>Donor</dt><dd>{{ $activity->program->donor?->name ?? 'Belum ditetapkan' }}</dd></div>
        <div><dt>Tenggat</dt><dd>{{ $activity->deadline?->translatedFormat('d F Y') ?? '—' }}</dd></div>
        <div>
            <dt>Tim lapangan</dt>
            <dd>{{ $fieldTeam->pluck('name')->join(', ') ?: 'Belum ada staf yang dipilih' }}</dd>
            @can('plan', $activity)
                <dd><a class="text-link activity-planning-link" href="{{ route('activity.team', $activity) }}">Atur tim lapangan <x-icon name="arrow" :size="15" /></a></dd>
            @endcan
        </div>
        @if($activity->started_at)
            <div><dt>Mulai aktual</dt><dd>{{ $activity->started_at->translatedFormat('d M Y, H:i') }}</dd></div>
        @endif
        @if($activity->ended_at)
            <div><dt>Selesai aktual</dt><dd>{{ $activity->ended_at->translatedFormat('d M Y, H:i') }}</dd></div>
        @endif
    </dl>
    <x-living.river :$activity />
    <nav class="phase-nav" aria-label="Tahap dokumen">
        @foreach(['before', 'after'] as $phase)
            @php $tab = $activity->stage($phase); @endphp
            <a href="{{ route('activity', ['activity' => $activity, 'tahap' => $phase]) }}" @class(['phase-tab', 'active' => $phase === $stage->phase]) @if($phase === $stage->phase) aria-current="page" @endif>
                <span>{{ $tab->label() }}</span><span class="phase-percentage">{{ $tab->progress() }}%</span>
            </a>
        @endforeach
    </nav>

    <div class="activity-grid document-workspace" data-activity-progress data-document-workspace>
        <x-cinematic.document-index :documents="$stage->documents" />
        <div class="document-workspace-content">
        <section aria-labelledby="dokumen-heading">
            <div class="section-heading">
                <h2 id="dokumen-heading">Dokumen wajib</h2>
                <span class="total-label document-count">{{ $stage->documents->count() }} dokumen</span>
                <a class="text-link approval-jump" href="#alur">Persetujuan <x-icon name="down" :size="15" /></a>
            </div>
            @if(!$stage->isActive())
                <p class="flash neutral">Pengajuan dokumen dibuka setelah tim mengakhiri pelaksanaan kegiatan.</p>
            @endif
            @if($stage->state === 'returned')
                @php $returned = $stage->decisions->firstWhere('decision', 'return'); @endphp
                <div class="revision-note"><strong>Catatan perbaikan tahap</strong><p>{{ $returned?->note }}</p><small>{{ $returned?->actor_name }} · {{ $returned?->actor_role->label() }}</small></div>
            @endif
            <div class="panel doc-list">
                @forelse($stage->documents as $document)
                    @php
                        $canSubmit = \App\Services\Workflow::canSubmit($document);
                        $pendingPjum = $canSubmit ? \App\Services\Workflow::pendingPjumPrerequisites($document) : [];
                        $canUpload = $team && $canSubmit && $pendingPjum === [];
                        $canApprove = $stage->isActive() && $stage->state !== 'approved' && $document->state === 'pending'
                            && $user->can('review', $document);
                        $version = $document->versions->first();
                        $failedUpload = $errors->any() && old('_upload_document') === (string) $document->id;
                        $formSchema = \App\Services\DocumentForms::schema($document->submission_type);
                    @endphp
                    <details id="dokumen-{{ $document->id }}" class="document" data-document-detail @if($failedUpload) open @endif>
                        <summary>
                            <span class="file-icon"><x-icon name="file" :size="19" /></span>
                            <span class="doc-name">
                                <strong>{{ $document->name }}</strong>
                                <small>
                                    {{ $document->kind === 'finance' ? 'Keuangan' : 'Proyek' }}
                                    @if($version) · Versi {{ $version->number }} @endif
                                    @if($document->submission_type === \App\Models\Document::PHOTOS)
                                        · {{ $version ? (1 + $version->attachments->count()).' foto' : 'Maks. '.\App\Models\Document::MAX_PHOTOS.' foto JPG' }}
                                    @endif
                                    @if($version?->urgency)
                                        · <span @class(['urgency-label', 'urgent' => in_array($version->urgency, [\App\Enums\Urgency::High, \App\Enums\Urgency::Critical], true)])>Urgensi {{ $version->urgency->label() }}</span>
                                    @endif
                                </small>
                                @if($document->revision_note)
                                    <small class="revision-preview">{{ \Illuminate\Support\Str::limit($document->revision_note, 105) }}</small>
                                @endif
                            </span>
                            <x-status :state="$document->state" :label="$formSchema && $document->state === 'missing' ? 'Belum Diajukan' : \App\Models\Document::STATUSES[$document->state]" />
                            <x-icon name="down" :size="17" />
                        </summary>
                        <div class="details-body doc-body">
                            <dl class="doc-meta">
                                <div><dt>Penanggung jawab saat ini</dt><dd>{{ match($document->state) {
                                    'pending' => $document->reviewerLabel(),
                                    'missing', 'revision' => 'Tim proyek',
                                    default => 'Pemeriksaan selesai',
                                } }}</dd></div>
                                <div><dt>Tenggat</dt><dd>{{ ($document->deadline ?? $activity->deadline)?->translatedFormat('d F Y') ?? '—' }}</dd></div>
                            </dl>
                            @if($document->revision_note)<div class="revision-note"><strong>{{ $document->name }} perlu direvisi</strong><p>{{ $document->revision_note }}</p></div>@endif
                            @if($pendingPjum !== [])
                                <div class="revision-note">
                                    <strong>Pengajuan PJUM terkunci</strong>
                                    <p>Ajukan PJUM setelah dokumen berikut disetujui.</p>
                                    <ul class="list-disc list-inside">
                                        @foreach($pendingPjum as $name => $prerequisite)
                                            <li>
                                                @if($prerequisite)
                                                    <a class="text-link" href="#dokumen-{{ $prerequisite->id }}">{{ $name }}</a>
                                                    · {{ \App\Models\Document::STATUSES[$prerequisite->state] }}
                                                @else
                                                    {{ $name }} · Belum ada di daftar dokumen
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @if($canUpload && $formSchema)
                                <x-document-form :$document :$formSchema :$activity :$version :$failedUpload :$uploadLimit :$fieldTeam />
                            @endif
                            @if($canUpload && (!$formSchema || $document->submission_type === \App\Models\Document::FIELD_NOTES))
                                <form class="inline-form" method="post" enctype="multipart/form-data" action="{{ route('document.submit', $document) }}">
                                    @csrf
                                    <input type="hidden" name="_upload_document" value="{{ $document->id }}">
                                    @if($formSchema)<input type="hidden" name="format" value="file">@endif
                                    @if($document->submission_type === \App\Models\Document::PHOTOS)
                                        <label>
                                            Pilih 1–{{ \App\Models\Document::MAX_PHOTOS }} foto JPG
                                            <small class="muted">Maks. {{ $uploadLimit }} MB per foto. Saat revisi, pilih ulang seluruh foto untuk versi baru.</small>
                                            <input type="file" name="photos[]" accept=".jpg,.jpeg,image/jpeg" multiple required>
                                        </label>
                                    @else
                                        <label>Pilih dokumen <small class="muted">PDF, DOCX, XLSX, JPG, PNG · Maks. {{ $uploadLimit }} MB</small><input type="file" name="file" accept=".pdf,.docx,.xlsx,.jpg,.jpeg,.png" required></label>
                                    @endif
                                    @if($document->submission_type === \App\Models\Document::FOLLOW_UP)
                                        <div class="form-stack follow-up-fields">
                                            <label>Tingkat urgensi
                                                <select name="urgency" required>
                                                    <option value="">Pilih tingkat urgensi</option>
                                                    @foreach(\App\Enums\Urgency::cases() as $urgency)
                                                        <option value="{{ $urgency->value }}" @selected(($failedUpload ? old('urgency') : $version?->urgency?->value) === $urgency->value)>{{ $urgency->label() }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                            <label>Catatan urgensi (opsional)
                                                <textarea name="urgency_note" rows="2" maxlength="1000" placeholder="Jelaskan dampak atau waktu penanganan">{{ $failedUpload ? old('urgency_note') : $version?->urgency_note }}</textarea>
                                            </label>
                                        </div>
                                    @endif
                                    <button @class(['button', 'primary' => !$formSchema, 'secondary' => $formSchema])>
                                        {{ $formSchema ? 'Ajukan file notulensi' : ($document->state === 'revision' ? 'Ajukan ulang dokumen' : 'Ajukan dokumen') }}
                                    </button>
                                </form>
                            @endif
                            @if($version)
                                <x-document-version-preview :$document :$version />
                            @endif
                            @if($canApprove)
                                <form class="form-stack decision-form" method="post" action="{{ route('document.review', $document) }}">
                                    @csrf
                                    <input type="hidden" name="version_id" value="{{ $version->id }}">
                                    <label>Catatan pemeriksaan<textarea name="note" rows="2" maxlength="3000" placeholder="Wajib untuk permintaan revisi"></textarea></label>
                                    <div class="actions">
                                        <button class="button primary" name="decision" value="approve">Setujui dokumen</button>
                                        <button class="button secondary" name="decision" value="return">Minta revisi</button>
                                    </div>
                                </form>
                            @endif
                            @if($version)
                                <h3 class="history-title">Riwayat versi</h3>
                                <ol class="history">
                                    @foreach($document->versions as $entry)
                                        <li>
                                            <a class="text-link" href="{{ route('document.preview', $entry) }}" target="_blank" rel="noopener">Versi {{ $entry->number }} · {{ $entry->filename }}</a>
                                            <a class="text-link" href="{{ route('document.download', $entry) }}">Unduh versi {{ $entry->number }}</a>
                                            @foreach($entry->attachments as $attachment)
                                                <a class="text-link" href="{{ route('document.preview-attachment', $attachment) }}" target="_blank" rel="noopener">{{ $attachment->filename }}</a>
                                                <a class="text-link" href="{{ route('document.download-attachment', $attachment) }}">Unduh {{ $attachment->filename }}</a>
                                            @endforeach
                                            @if($entry->form_data && $entry->id !== $version->id)
                                                <details class="version-form">
                                                    <summary>Lihat isi formulir</summary>
                                                    <x-document-form-summary :$document :entry="$entry" />
                                                </details>
                                            @endif
                                            <small>{{ $entry->submitter_name }} · {{ $entry->created_at->translatedFormat('d M Y, H:i') }} WIB</small>
                                            @if($entry->urgency)
                                                <strong>Tingkat urgensi · {{ $entry->urgency->label() }}</strong>
                                                @if($entry->urgency_note)<p>{{ $entry->urgency_note }}</p>@endif
                                            @endif
                                            @if($entry->review)
                                                <span>{{ $entry->review->actor_name }} · {{ $entry->review->actor_role->label() }} · {{ $entry->review->decision === 'approve' ? 'Menyetujui' : 'Meminta revisi' }}</span>
                                                <small>{{ $entry->review->created_at->translatedFormat('d M Y, H:i') }} WIB</small>
                                                @if($entry->review->note)<p>{{ $entry->review->note }}</p>@endif
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                            @if($configurable && $document->state === 'missing')
                                <form method="post" action="{{ route('document.remove', $document) }}">@csrf<button class="button secondary small">Hapus persyaratan</button></form>
                            @endif
                        </div>
                    </details>
                @empty
                    <p class="empty">{{ $stage->no_documents ? 'Tahap ini ditetapkan tanpa dokumen wajib.' : 'Daftar dokumen belum ditetapkan oleh Manager Program.' }}</p>
                @endforelse
            </div>
            @if($configurable || $missingPjumPrerequisites !== [])
                <details class="panel requirement">
                    <summary><strong><x-icon name="plus" :size="17" /> {{ $configurable ? 'Tambah dokumen wajib' : 'Lengkapi prasyarat PJUM' }}</strong><x-icon name="down" :size="17" /></summary>
                    <div class="details-body">
                        <form class="form-stack" method="post" action="{{ route('stage.requirement', $stage) }}">
                            @csrf
                            @if($configurable)
                                <label>Nama dokumen<input name="name" required maxlength="160"></label>
                            @else
                                <label>Nama dokumen
                                    <select name="name" required>
                                        @foreach($missingPjumPrerequisites as $name)
                                            <option value="{{ $name }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endif
                            <div class="form-grid">
                                @if($configurable)
                                    <label>Jenis<select name="kind"><option value="program">Proyek</option><option value="finance">Keuangan</option></select></label>
                                @else
                                    <input type="hidden" name="kind" value="program">
                                @endif
                                <label>Tenggat (opsional)<input type="date" name="deadline"></label>
                            </div>
                            <button class="button primary">Tambah dokumen</button>
                        </form>
                        @if($stage->documents->isEmpty() && !$stage->no_documents)
                            <form method="post" action="{{ route('stage.no-documents', $stage) }}" class="separated">@csrf<button class="button secondary">Tetapkan tanpa dokumen wajib</button></form>
                        @endif
                    </div>
                </details>
            @endif
        </section>

        <aside id="alur" aria-labelledby="alur-heading" tabindex="-1">
            <div class="section-heading"><h2 id="alur-heading">Persetujuan tahap</h2></div>
            <div class="stage-panel">
                <x-progress :stage="$stage" />
                <ol class="steps">
                    @php $managerApproved = in_array($stage->state, ['director', 'approved'], true); @endphp
                    <li @class(['step', 'complete' => $managerApproved, 'current' => !$managerApproved && $stage->readyForFinal()])>
                        <span class="step-marker">@if($managerApproved)<x-icon name="check" :size="15" />@else 1 @endif</span>
                        <div><strong>{{ \App\Models\Stage::MANAGER_APPROVAL }}</strong><small>{{ $managerApproved ? 'Disetujui' : ($stage->readyForFinal() ? 'Menunggu keputusan' : 'Menunggu kelengkapan tahap') }}</small></div>
                    </li>
                    @if($stage->requires_director)
                        <li @class(['step', 'complete' => $stage->state === 'approved', 'current' => $stage->state === 'director'])>
                            <span class="step-marker">@if($stage->state === 'approved')<x-icon name="check" :size="15" />@else 2 @endif</span>
                            <div><strong>Direktur Eksekutif</strong><small>{{ $stage->state === 'approved' ? 'Disahkan' : ($managerApproved ? 'Menunggu pengesahan' : 'Menunggu persetujuan manager') }}</small></div>
                        </li>
                    @endif
                </ol>
                @if($canDecide)
                    <form method="post" action="{{ route('stage.decide', $stage) }}" class="stage-approve">
                        @csrf
                        <input type="hidden" name="previous_decision" value="{{ $stage->decisions->first()?->id ?? 0 }}">
                        <button class="button primary" name="decision" value="approve"><x-icon name="check" :size="18" /> {{ $stage->state === 'director' ? 'Sahkan tahap' : 'Setujui tahap' }}</button>
                    </form>
                    <details class="return-panel">
                        <summary>Kembalikan tahap <x-icon name="down" :size="16" /></summary>
                        <form method="post" action="{{ route('stage.decide', $stage) }}" class="details-body form-stack">
                            @csrf
                            <input type="hidden" name="previous_decision" value="{{ $stage->decisions->first()?->id ?? 0 }}">
                            @if($stage->documents->isNotEmpty())
                                <fieldset><legend>Dokumen yang perlu diperbaiki</legend>
                                    @foreach($stage->documents as $document)
                                        <label class="checkbox"><input type="checkbox" name="documents[]" value="{{ $document->id }}"> {{ $document->name }}</label>
                                    @endforeach
                                </fieldset>
                            @endif
                            <label>Alasan perbaikan<textarea name="note" required maxlength="3000" rows="3"></textarea></label>
                            <button class="button secondary" name="decision" value="return">Kirim permintaan perbaikan</button>
                        </form>
                    </details>
                @endif
                @if($team && $stage->no_documents && $stage->state === 'returned')
                    <form method="post" action="{{ route('stage.address', $stage) }}" class="form-stack">
                        @csrf
                        <label>Jelaskan perbaikan<textarea name="note" required maxlength="3000" rows="3"></textarea></label>
                        <button class="button primary">Ajukan ulang tahap</button>
                    </form>
                @endif
            </div>
            <details class="panel stage-history">
                <summary><strong>Riwayat persetujuan</strong><x-icon name="down" :size="17" /></summary>
                <div class="details-body">
                    <ol class="history">
                        @forelse($stage->decisions as $decision)
                            <li>
                                <strong>{{ match($decision->decision) {'approve' => 'Menyetujui tahap', 'return' => 'Mengembalikan tahap', default => 'Mengajukan ulang tahap'} }}</strong>
                                <span>{{ $decision->actor_name }} · {{ $decision->actor_role === \App\Enums\Role::Director ? 'Direktur Eksekutif' : $decision->actor_role->label() }}</span>
                                <small>{{ $decision->created_at->translatedFormat('d M Y, H:i') }} WIB</small>
                                @if($decision->document_names)<span>{{ implode(', ', $decision->document_names) }}</span>@endif
                                @if($decision->note)<p>{{ $decision->note }}</p>@endif
                            </li>
                        @empty
                            <li>Belum ada keputusan tahap.</li>
                        @endforelse
                    </ol>
                </div>
            </details>
        </aside>
        </div>
    </div>
</x-layout>
