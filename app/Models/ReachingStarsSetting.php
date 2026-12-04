<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReachingStarsSetting extends Model
{
    protected $fillable = [
        'spreadsheet_id',
        'last_synced_at',
        'last_sync_status',
        'last_sync_message',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];

    public static function current(): self
    {
        $existing = static::query()->first();

        if ($existing) {
            return $existing;
        }

        return static::query()->create([
            'spreadsheet_id' => config('welfare.reaching_stars.spreadsheet_id') ?: null,
        ]);
    }

    public function resolvedSpreadsheetId(): ?string
    {
        $stored = trim((string) $this->spreadsheet_id);

        if ($stored !== '') {
            return $stored;
        }

        $fromConfig = trim((string) config('welfare.reaching_stars.spreadsheet_id'));

        return $fromConfig !== '' ? $fromConfig : null;
    }
}
