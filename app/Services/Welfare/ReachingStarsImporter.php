<?php

namespace App\Services\Welfare;

use App\Models\ReachingStarsRegistration;
use Carbon\Carbon;
use DateTime;
use Illuminate\Support\Facades\DB;

class ReachingStarsImporter
{
    /**
     * @return array<int, string>
     */
    private function columns(): array
    {
        return [
            'relationship',
            'respondent_email',
            'father_name',
            'father_nric',
            'father_age',
            'father_phone',
            'father_occupation',
            'mother_name',
            'mother_nric',
            'mother_age',
            'mother_phone',
            'mother_occupation',
            'guardian_name',
            'guardian_relation',
            'guardian_nric',
            'guardian_age',
            'guardian_phone',
            'guardian_occupation',
            'child_name',
            'child_nric',
            'child_age',
            'school_name',
            'state',
            'tshirt_size',
        ];
    }

    /**
     * @param  list<list<string>>  $grid
     */
    public function importGrid(array $grid, ?string $spreadsheetId = null): ReachingStarsImportResult
    {
        if (count($grid) < 1) {
            throw new ReachingStarsSyncException('The response sheet is empty.');
        }

        $headers = array_shift($grid);
        $columns = $this->mapHeaders($headers);

        if (! in_array('child_name', $columns, true) || ! in_array('submitted_at', $columns, true)) {
            throw new ReachingStarsSyncException('This sheet does not look like the Reaching For The Stars response file. It needs a Timestamp column and a Child\'s Name column.');
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($grid, $headers, $columns, $spreadsheetId, &$created, &$updated, &$skipped) {
            foreach ($grid as $offset => $row) {
                $parsed = $this->parseRow($headers, $columns, $row, $offset + 2);
                if ($parsed === null) {
                    $skipped++;
                    continue;
                }

                if ($this->upsert($parsed, $spreadsheetId, $offset + 2)) {
                    $created++;
                } else {
                    $updated++;
                }
            }
        });

        return new ReachingStarsImportResult($created, $updated, $skipped);
    }

    /**
     * @param  list<string>  $headers
     * @return array<int, string>
     */
    private function mapHeaders(array $headers): array
    {
        $map = [];
        $repeatedSeen = [];

        foreach ($headers as $index => $label) {
            $normalized = $this->normalizeLabel((string) $label);
            if ($normalized === '') {
                continue;
            }

            if ($normalized === 'timestamp') {
                $map[$index] = 'submitted_at';
                continue;
            }

            $direct = $this->directLabels()[$normalized] ?? null;
            if ($direct) {
                $map[$index] = $direct;
                continue;
            }

            if (str_starts_with($normalized, 'relation')) {
                $map[$index] = 'guardian_relation';
                continue;
            }

            if (str_contains($normalized, 't-shirt') || str_contains($normalized, 'tshirt') || str_contains($normalized, 'tee shirt')) {
                $map[$index] = 'tshirt_size';
                continue;
            }

            if (in_array($normalized, ['email', 'email address'], true)) {
                $map[$index] = 'respondent_email';
                continue;
            }

            $repeatedKey = $this->repeatedKey($normalized);
            if ($repeatedKey === null) {
                continue;
            }

            $slot = $repeatedSeen[$repeatedKey] ?? 0;
            $repeatedSeen[$repeatedKey] = $slot + 1;
            $field = $this->repeatedFields()[$repeatedKey][$slot] ?? null;
            if ($field) {
                $map[$index] = $field;
            }
        }

        return $map;
    }

    /**
     * @param  list<string>  $headers
     * @param  array<int, string>  $columns
     * @param  list<string>  $row
     * @return array<string, mixed>|null
     */
    private function parseRow(array $headers, array $columns, array $row, int $sheetRow): ?array
    {
        $fields = array_fill_keys($this->columns(), null);
        $raw = [];
        $submittedRaw = '';

        foreach ($headers as $index => $label) {
            $value = trim((string) ($row[$index] ?? ''));
            $label = trim((string) $label);
            if ($label === '') {
                $label = 'Column '.($index + 1);
            }

            $rawKey = $label;
            if (array_key_exists($rawKey, $raw)) {
                $suffix = 2;
                while (array_key_exists($label.' ('.$suffix.')', $raw)) {
                    $suffix++;
                }
                $rawKey = $label.' ('.$suffix.')';
            }
            $raw[$rawKey] = $value;

            $field = $columns[$index] ?? null;
            if ($field === 'submitted_at') {
                $submittedRaw = $value;
                continue;
            }

            if ($field) {
                $fields[$field] = $value === '' ? null : mb_substr($value, 0, 255);
            }
        }

        $hasAnswer = $submittedRaw !== '';
        foreach ($fields as $value) {
            if (filled($value)) {
                $hasAnswer = true;
                break;
            }
        }

        if (! $hasAnswer) {
            return null;
        }

        $fields['submitted_at'] = $this->parseSubmittedAt($submittedRaw);
        $fields['raw_payload'] = $raw;
        $fields['fingerprint'] = $this->fingerprint($submittedRaw, $fields, $sheetRow);
        $fields['synced_at'] = now();

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function upsert(array $fields, ?string $spreadsheetId, int $sheetRow): bool
    {
        $fields['spreadsheet_id'] = $spreadsheetId;
        $fields['sheet_row'] = $sheetRow;

        $existing = null;
        if (filled($spreadsheetId)) {
            $existing = ReachingStarsRegistration::query()
                ->where('spreadsheet_id', $spreadsheetId)
                ->where('sheet_row', $sheetRow)
                ->first();
        }

        if (! $existing) {
            $existing = ReachingStarsRegistration::query()
                ->where('fingerprint', $fields['fingerprint'])
                ->first();
        }

        if ($existing) {
            $existing->fill($fields);
            $existing->save();

            return false;
        }

        ReachingStarsRegistration::query()->create($fields);

        return true;
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function fingerprint(string $submittedRaw, array $fields, int $sheetRow): string
    {
        $nric = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) ($fields['child_nric'] ?? '')));
        $name = strtolower(trim((string) ($fields['child_name'] ?? '')));
        $identity = ($nric !== '' || $name !== '') ? $nric.'|'.$name : 'row:'.$sheetRow;

        return hash('sha256', strtolower(trim($submittedRaw)).'|'.$identity);
    }

    private function parseSubmittedAt(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $formats = [
            'd/m/Y H:i:s',
            'd/m/Y H:i',
            'j/n/Y G:i:s',
            'j/n/Y G:i',
            'd/m/Y g:i:s A',
            'j/n/Y g:i:s A',
            'm/d/Y H:i:s',
            'n/j/Y g:i:s A',
            'Y-m-d H:i:s',
            'Y-m-d\TH:i:s',
        ];

        foreach ($formats as $format) {
            $parsed = DateTime::createFromFormat('!'.$format, $value);
            $errors = DateTime::getLastErrors();
            $clean = $parsed instanceof DateTime
                && ($errors === false || (($errors['warning_count'] ?? 0) === 0 && ($errors['error_count'] ?? 0) === 0));

            if ($clean) {
                return Carbon::instance($parsed);
            }
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function normalizeLabel(string $label): string
    {
        $label = str_replace(["\u{2019}", "\u{2018}", "\u{00B4}", '`'], "'", $label);
        $label = strtolower(trim($label));
        $label = preg_replace('/\s+/', ' ', $label) ?? $label;

        return str_replace("'", '', trim($label, " \t\n\r\0\x0B."));
    }

    /**
     * @return array<string, string>
     */
    private function directLabels(): array
    {
        return [
            'relationship with child' => 'relationship',
            'fathers name' => 'father_name',
            'mothers name' => 'mother_name',
            'guardians name' => 'guardian_name',
            'childs name' => 'child_name',
            'school name' => 'school_name',
            'state' => 'state',
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private function repeatedFields(): array
    {
        return [
            'nric' => ['father_nric', 'mother_nric', 'guardian_nric', 'child_nric'],
            'age' => ['father_age', 'mother_age', 'guardian_age', 'child_age'],
            'phone' => ['father_phone', 'mother_phone', 'guardian_phone'],
            'occupation' => ['father_occupation', 'mother_occupation', 'guardian_occupation'],
        ];
    }

    private function repeatedKey(string $normalized): ?string
    {
        if ($normalized === 'nric' || str_starts_with($normalized, 'nric ') || str_starts_with($normalized, 'nric/')) {
            return 'nric';
        }

        if ($normalized === 'age') {
            return 'age';
        }

        if (in_array($normalized, ['phone number', 'phone no', 'phone', 'mobile number', 'mobile no'], true)) {
            return 'phone';
        }

        if ($normalized === 'occupation') {
            return 'occupation';
        }

        return null;
    }
}
