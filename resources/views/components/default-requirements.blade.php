<section class="panel form-panel default-requirements" aria-labelledby="syarat-bawaan">
    <h2 id="syarat-bawaan">Dokumen bawaan</h2>
    <p class="muted">Daftar ini otomatis ditambahkan pada setiap kegiatan baru.</p>
    <div class="form-grid">
        @foreach(\App\Services\ActivityRequirements::DEFAULTS as $phase => $requirements)
            <div>
                <h3>{{ $phase === 'before' ? 'Sebelum Kegiatan' : 'Sesudah Kegiatan' }}</h3>
                <ul>
                    @foreach($requirements as $requirement)
                        <li>
                            {{ $requirement['name'] }}
                            @if($requirement['kind'] === 'finance')
                                <small class="muted">· Verifikasi Tim Keuangan</small>
                            @elseif(($requirement['submission_type'] ?? null) === \App\Models\Document::PHOTOS)
                                <small class="muted">· Maks. {{ \App\Models\Document::MAX_PHOTOS }} foto JPG</small>
                            @elseif(($requirement['submission_type'] ?? null) === \App\Models\Document::FOLLOW_UP)
                                <small class="muted">· Wajib pilih urgensi</small>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</section>
