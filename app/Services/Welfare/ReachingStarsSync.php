<?php

namespace App\Services\Welfare;

use App\Models\ReachingStarsSetting;

class ReachingStarsSync
{
    /** @var GoogleSheetsReader */
    private $reader;

    /** @var ReachingStarsImporter */
    private $importer;

    public function __construct(GoogleSheetsReader $reader, ReachingStarsImporter $importer)
    {
        $this->reader = $reader;
        $this->importer = $importer;
    }

    public function pullFromGoogle(): ReachingStarsImportResult
    {
        $setting = ReachingStarsSetting::current();
        $spreadsheetId = $setting->resolvedSpreadsheetId();
        $sheetName = null;

        if (! $spreadsheetId) {
            if (! $this->reader->usesServiceAccount()) {
                throw new ReachingStarsSyncException('Paste the Google Sheets link from the form Responses tab before syncing.');
            }

            $found = $this->reader->findResponseSpreadsheet();
            $spreadsheetId = $found['id'];
            $sheetName = $found['name'];
            $setting->spreadsheet_id = $spreadsheetId;
            $setting->save();
        }

        try {
            $grid = $this->reader->fetchGrid($spreadsheetId);
            $result = $this->importer->importGrid($grid, $spreadsheetId);
            $message = $result->summary();
            if ($sheetName) {
                $message .= ' Sheet: '.$sheetName.'.';
            }
            $this->remember($setting, 'ok', $message);

            return $result;
        } catch (ReachingStarsSyncException $e) {
            $this->remember($setting, 'error', $e->getMessage());
            throw $e;
        }
    }

    public function importCsv(string $csv, ?string $spreadsheetId): ReachingStarsImportResult
    {
        $grid = $this->reader->rowsFromCsv($csv);
        $result = $this->importer->importGrid($grid, $spreadsheetId);
        $this->remember(ReachingStarsSetting::current(), 'ok', 'CSV upload: '.$result->summary());

        return $result;
    }

    private function remember(ReachingStarsSetting $setting, string $status, string $message): void
    {
        $setting->forceFill([
            'last_synced_at' => now(),
            'last_sync_status' => $status,
            'last_sync_message' => $message,
        ])->save();
    }
}
