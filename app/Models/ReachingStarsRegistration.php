<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReachingStarsRegistration extends Model
{
    protected $fillable = [
        'fingerprint',
        'spreadsheet_id',
        'sheet_row',
        'submitted_at',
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
        'raw_payload',
        'synced_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'synced_at' => 'datetime',
        'raw_payload' => 'array',
        'sheet_row' => 'integer',
    ];

    public function displayName(): string
    {
        return filled($this->child_name) ? $this->child_name : 'Registration #'.$this->id;
    }

    public function contactName(): string
    {
        if ($this->isGuardian() && filled($this->guardian_name)) {
            return $this->guardian_name;
        }

        return $this->father_name ?: ($this->mother_name ?: ($this->guardian_name ?: '—'));
    }

    public function contactPhone(): string
    {
        if ($this->isGuardian() && filled($this->guardian_phone)) {
            return $this->guardian_phone;
        }

        return $this->father_phone ?: ($this->mother_phone ?: ($this->guardian_phone ?: '—'));
    }

    public function isGuardian(): bool
    {
        return strcasecmp((string) $this->relationship, 'Guardian') === 0;
    }
}
