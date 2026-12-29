<?php

namespace App\Services;

use App\Enums\Urgency;
use App\Models\Activity;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class DocumentForms
{
    public static function schema(?string $type): ?array
    {
        return match ($type) {
            Document::ITINERARY => [
                'fields' => [
                    'kind' => ['Jenis kegiatan', 'activity_kind', true],
                    'donor' => ['Donor', 'text', false],
                    'departure' => ['Tanggal berangkat', 'date', true],
                    'return' => ['Tanggal kembali', 'date', true],
                    'members' => ['Anggota tim', 'members', true],
                    'vehicle' => ['Kendaraan', 'text', false],
                    'accommodation' => ['Penginapan', 'text', false],
                    'contact' => ['Kontak di lokasi', 'text', false],
                    'emergency' => ['Kontak darurat dan jam memberi kabar', 'text', false],
                ],
                'groups' => [
                    'agenda' => ['Agenda perjalanan dan kegiatan', [
                        'date' => ['Tanggal', 'date', true],
                        'start_time' => ['Jam mulai (WIB)', 'time', true],
                        'end_time' => ['Jam selesai (WIB)', 'time', false],
                        'place' => ['Tempat', 'text', true], 'action' => ['Kegiatan', 'text', true],
                        'people' => ['Pihak yang ditemui', 'text', false],
                    ], true],
                ],
            ],
            Document::RESULTS => [
                'fields' => [
                    'women' => ['Peserta perempuan', 'count', true],
                    'men' => ['Peserta laki-laki', 'count', true],
                    'summary' => ['Ringkasan kegiatan', 'textarea', true],
                    'analysis' => ['Analisis temuan', 'textarea', false],
                    'challenges' => ['Kendala dan cara mengatasinya', 'textarea', false],
                    'recommendations' => ['Kesimpulan dan saran', 'textarea', false],
                ],
                'groups' => [
                    'results' => ['Hasil dibandingkan target ToR', [
                        'target' => ['Target dari ToR', 'text', true],
                        'actual' => ['Realisasi', 'text', true],
                        'status' => ['Status capaian', 'status', true],
                    ], true],
                    'findings' => ['Temuan lapangan', [
                        'fact' => ['Fakta', 'textarea', true],
                        'evidence' => ['Sumber dan bukti', 'text', true],
                    ], false],
                    'follow_ups' => ['Rencana tindak lanjut', [
                        'action' => ['Tindakan', 'text', true], 'owner' => ['Penanggung jawab', 'text', true],
                        'due' => ['Batas waktu', 'date', true], 'urgency' => ['Tingkat urgensi', 'urgency', true],
                    ], false],
                ],
            ],
            Document::FIELD_NOTES => [
                'fields' => [],
                'groups' => [
                    'observations' => ['Catatan lapangan', [
                        'date' => ['Tanggal', 'date', true],
                        'time' => ['Jam', 'text', true],
                        'place' => ['Tempat', 'text', false],
                        'fact' => ['Yang dilihat, didengar, atau dibahas', 'textarea', true],
                        'source' => ['Peran sumber', 'text', false],
                    ], true],
                    'agreements' => ['Kesepakatan', [
                        'action' => ['Isi kesepakatan', 'text', true],
                        'owner' => ['Pelaksana', 'text', true], 'due' => ['Batas waktu', 'date', false],
                    ], false],
                ],
            ],
            Document::REALIZATION => [
                'fields' => [],
                'groups' => [
                    'costs' => ['Anggaran dan realisasi (Rp)', [
                        'item' => ['Pos biaya', 'text', true],
                        'budget' => ['Anggaran', 'money', true], 'actual' => ['Realisasi', 'money', true],
                    ], true],
                ],
            ],
            default => null,
        };
    }

    public static function choices(string $kind): array
    {
        return match ($kind) {
            'urgency' => collect(Urgency::cases())->mapWithKeys(fn (Urgency $level) => [$level->value => $level->label()])->all(),
            'status' => ['achieved' => 'Tercapai', 'partial' => 'Tercapai sebagian', 'missed' => 'Belum tercapai'],
            'activity_kind' => [
                'Kunjungan lapangan' => 'Kunjungan lapangan',
                'Pelatihan' => 'Pelatihan',
                'Diskusi atau rapat kampung' => 'Diskusi atau rapat kampung',
                'Riset atau pemetaan' => 'Riset atau pemetaan',
                'Pendampingan hukum' => 'Pendampingan hukum',
                'Pertemuan dengan pemerintah' => 'Pertemuan dengan pemerintah',
                'Lainnya' => 'Lainnya',
            ],
            default => [],
        };
    }

    public static function itineraryMembers(Activity $activity): Collection
    {
        return $activity->activeFieldTeam()->get(['users.id', 'users.name'])
            ->concat($activity->program->heads()->get(['users.id', 'users.name']))
            ->sortBy('name')
            ->values();
    }

    public static function legacyItinerary(array $data): array
    {
        return $data['legacy'] ?? array_filter([
            'Anggota tim dan tugas (lama)' => $data['roles'] ?? null,
            'Kendaraan dan penginapan (lama)' => $data['transport'] ?? null,
            'Jam agenda (lama)' => collect($data['agenda'] ?? [])->filter(fn ($row) => filled($row['time'] ?? null))
                ->map(fn ($row) => implode(' · ', array_filter([$row['date'] ?? null, $row['time'], $row['action'] ?? null])))
                ->implode("\n"),
        ], filled(...));
    }

    public static function validate(Request $request, Document $doc, bool $draft): array
    {
        $type = $doc->submission_type;
        ['fields' => $fields, 'groups' => $groups] = self::schema($type);
        $data = $request->input('form_data', []);
        $rules = ['form_data' => ['present', 'array:'.implode(',', [...array_keys($fields), ...array_keys($groups)])]];
        $labels = [];
        foreach ($fields as $key => [$label, $kind, $required]) {
            $rules["form_data.$key"] = self::fieldRules($kind, $required && ! $draft);
            $labels["form_data.$key"] = $label;
        }
        foreach ($groups as $key => [$label, $columns, $required]) {
            if (is_array($data) && is_array($data[$key] ?? null)) {
                $data[$key] = array_values(array_filter($data[$key], fn ($row) => ! is_array($row)
                    || array_diff(array_keys($row), array_keys($columns)) !== []
                    || array_filter($row, filled(...)) !== []));
            }
            $rules["form_data.$key"] = [$required && ! $draft ? 'required' : 'sometimes', 'array', 'max:30'];
            $rules["form_data.$key.*"] = ['array:'.implode(',', array_keys($columns))];
            $labels["form_data.$key"] = $label;
            foreach ($columns as $column => [$name, $kind, $needed]) {
                $rules["form_data.$key.*.$column"] = self::fieldRules($kind, $needed && ! $draft);
                $labels["form_data.$key.*.$column"] = $name;
            }
        }
        if ($type === Document::ITINERARY) {
            $members = self::itineraryMembers($doc->stage->activity)->keyBy('id');
            $rules['form_data.members.*'] = ['required', 'integer', 'distinct', Rule::in($members->keys()->all())];
            $labels['form_data.members.*'] = 'Anggota tim';
            $rules['form_data.agenda.*.start_time'][] = 'required_with:form_data.agenda.*.end_time';
            $rules['form_data.agenda.*.end_time'][] = 'after_or_equal:form_data.agenda.*.start_time';
            if (! $draft || (filled($data['departure'] ?? null) && filled($data['return'] ?? null))) {
                $rules['form_data.return'][] = 'after_or_equal:form_data.departure';
            }
        }
        $request->merge(['form_data' => $data]);
        $validated = $request->validate($rules, [], $labels)['form_data'];
        if ($type === Document::ITINERARY) {
            if ($donor = $doc->stage->activity->program->donor) {
                $validated['donor'] = $donor->name;
            }
            $validated['members'] = array_map(
                fn ($id) => ['id' => (int) $id, 'name' => $members->get((int) $id)->name],
                $validated['members'] ?? [],
            );
            $previous = $doc->drafts()->where('user_id', $request->user()->id)->first()?->form_data
                ?? $doc->latestVersion?->form_data ?? [];
            $validated['legacy'] = self::legacyItinerary($previous);
        }

        return $validated;
    }

    private static function fieldRules(string $kind, bool $required): array
    {
        $rule = match ($kind) {
            'date' => ['date_format:Y-m-d'],
            'time' => ['date_format:H:i'],
            'members' => ['array', 'list'],
            'count' => ['integer', 'min:0', 'max:1000000'],
            'money' => ['integer', 'min:0', 'max:999999999999'],
            'textarea' => ['string', 'max:3000'],
            'status', 'urgency', 'activity_kind' => ['string', Rule::in(array_keys(self::choices($kind)))],
            default => ['string', 'max:240'],
        };

        return [$required ? 'required' : 'nullable', ...$rule];
    }

    public static function highestUrgency(array $data): ?Urgency
    {
        $submitted = array_column($data['follow_ups'] ?? [], 'urgency');
        foreach (array_reverse(Urgency::cases()) as $level) {
            if (in_array($level->value, $submitted, true)) {
                return $level;
            }
        }

        return null;
    }

    public static function snapshot(Document $doc, array $data): string
    {
        $activity = $doc->stage->activity;
        $lines = [
            $doc->name, $activity->code.' · '.$activity->name, $activity->program->name,
            $activity->locationLabel() ?: 'Lokasi belum ditetapkan', 'Jadwal rencana · '.$activity->scheduleLabel(), '',
        ];
        if ($doc->submission_type === Document::RESULTS) {
            $lines[] = 'Pelaksanaan · '.($activity->started_at?->format('d/m/Y H:i') ?? '—')
                .' sampai '.($activity->ended_at?->format('d/m/Y H:i') ?? '—');
            $lines[] = 'Total peserta · '.((int) $data['women'] + (int) $data['men']);
        }
        ['fields' => $fields, 'groups' => $groups] = self::schema($doc->submission_type);
        foreach ($fields as $key => [$label, $kind]) {
            $lines[] = $label.' · '.self::display($data[$key] ?? null, $kind);
        }
        if ($doc->submission_type === Document::ITINERARY) {
            foreach (self::legacyItinerary($data) as $label => $value) {
                $lines[] = $label.' · '.$value;
            }
        }
        foreach ($groups as $key => [$label, $columns]) {
            $lines[] = '';
            $lines[] = $label;
            foreach ($data[$key] ?? [] as $index => $row) {
                $lines[] = (string) ($index + 1);
                foreach ($columns as $column => [$columnLabel, $kind]) {
                    $lines[] = '  '.$columnLabel.' · '.self::display($row[$column] ?? null, $kind);
                }
                if ($key === 'costs') {
                    $lines[] = '  Selisih · '.self::display((int) $row['budget'] - (int) $row['actual'], 'money');
                }
            }
        }
        if ($doc->submission_type === Document::REALIZATION) {
            $budget = array_sum(array_column($data['costs'], 'budget'));
            $actual = array_sum(array_column($data['costs'], 'actual'));
            $lines[] = 'Total anggaran · '.self::display($budget, 'money');
            $lines[] = 'Total realisasi · '.self::display($actual, 'money');
            $lines[] = 'Total selisih · '.self::display($budget - $actual, 'money');
        }

        return implode("\n", $lines)."\n";
    }

    public static function display(mixed $value, string $kind): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '—';
        }
        if ($kind === 'members') {
            return implode(', ', array_column($value, 'name'));
        }
        if ($kind === 'time') {
            return str_replace(':', '.', $value).' WIB';
        }
        if ($kind === 'money') {
            return 'Rp'.number_format((int) $value, 0, ',', '.');
        }

        return self::choices($kind)[$value] ?? (string) $value;
    }
}
