<?php

namespace App\Services\Welfare;

class ReachingStarsImportResult
{
    /** @var int */
    public $created;

    /** @var int */
    public $updated;

    /** @var int */
    public $skipped;

    public function __construct(int $created, int $updated, int $skipped)
    {
        $this->created = $created;
        $this->updated = $updated;
        $this->skipped = $skipped;
    }

    public function summary(): string
    {
        $saved = $this->created + $this->updated;

        if ($saved === 0) {
            return 'Connected. No responses were found.';
        }

        return sprintf(
            'Saved %d %s (%d new, %d updated).',
            $saved,
            $saved === 1 ? 'registration' : 'registrations',
            $this->created,
            $this->updated
        );
    }
}
