@props(['document', 'entry'])
@php
    $data = $entry->form_data;
    $schema = \App\Services\DocumentForms::schema($document->submission_type);
    $display = \App\Services\DocumentForms::display(...);
@endphp
@if($schema)
    <div class="form-stack report-summary">
        @if($document->submission_type === \App\Models\Document::ITINERARY)
            <x-itinerary-legacy :$data />
        @endif
        @if($schema['fields'])
            <dl>
                @foreach($schema['fields'] as $key => [$label, $kind])
                    <div><dt>{{ $label }}</dt><dd>{{ $display($data[$key] ?? null, $kind) }}</dd></div>
                @endforeach
                @if($document->submission_type === \App\Models\Document::RESULTS)
                    <div><dt>Total peserta</dt><dd>{{ (int) $data['women'] + (int) $data['men'] }}</dd></div>
                @endif
            </dl>
        @endif
        @foreach($schema['groups'] as $group => [$label, $columns])
            @if(!empty($data[$group]))
                <section>
                    <h4>{{ $label }}</h4>
                    <ol>
                        @foreach($data[$group] as $row)
                            <li>
                                <dl>
                                    @foreach($columns as $key => [$column, $kind])
                                        <div><dt>{{ $column }}</dt><dd>{{ $display($row[$key] ?? null, $kind) }}</dd></div>
                                    @endforeach
                                    @if($group === 'costs')
                                        <div><dt>Selisih</dt><dd>{{ $display((int) $row['budget'] - (int) $row['actual'], 'money') }}</dd></div>
                                    @endif
                                </dl>
                            </li>
                        @endforeach
                    </ol>
                    @if($group === 'costs')
                        @php
                            $budget = array_sum(array_column($data[$group], 'budget'));
                            $actual = array_sum(array_column($data[$group], 'actual'));
                        @endphp
                        <dl>
                            <div><dt>Total anggaran</dt><dd>{{ $display($budget, 'money') }}</dd></div>
                            <div><dt>Total realisasi</dt><dd>{{ $display($actual, 'money') }}</dd></div>
                            <div><dt>Total selisih</dt><dd>{{ $display($budget - $actual, 'money') }}</dd></div>
                        </dl>
                    @endif
                </section>
            @endif
        @endforeach
    </div>
@endif
