<section class="entry-requirements" aria-labelledby="syarat-bawaan">
    <header>
        <span class="entry-requirements-icon"><x-icon name="file" :size="20" /></span>
        <div>
            <h2 id="syarat-bawaan">Dokumen bawaan</h2>
            <p>Ditambahkan otomatis saat kegiatan dibuat.</p>
        </div>
    </header>
    @foreach(\App\Services\ActivityRequirements::DEFAULTS as $phase => $requirements)
        <div class="requirement-group">
            <h3>{{ $phase === 'before' ? 'Sebelum Kegiatan' : 'Sesudah Kegiatan' }}</h3>
            <ul>
                @foreach($requirements as $requirement)
                    @php $type = $requirement['submission_type'] ?? null; @endphp
                    <li>
                        <span>{{ $requirement['name'] }}</span>
                        @if($type === \App\Models\Document::REALIZATION)
                            <small>Form + bukti · Tim Keuangan</small>
                        @elseif($requirement['kind'] === 'finance')
                            <small>Verifikasi Tim Keuangan · setelah Itinerary, Undangan, dan ToR disetujui</small>
                        @elseif($type === \App\Models\Document::PHOTOS)
                            <small>Maks. {{ \App\Models\Document::MAX_PHOTOS }} foto JPG</small>
                        @elseif($type === \App\Models\Document::FIELD_NOTES)
                            <small>Isi form atau unggah file</small>
                        @elseif(\App\Services\DocumentForms::schema($type))
                            <small>Isi form</small>
                        @else
                            <small>Unggah file</small>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</section>
