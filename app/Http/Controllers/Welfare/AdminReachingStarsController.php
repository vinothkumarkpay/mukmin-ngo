<?php

namespace App\Http\Controllers\Welfare;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Welfare\Concerns\ChecksAdminAccess;
use App\Models\ReachingStarsRegistration;
use App\Models\ReachingStarsSetting;
use App\Services\Welfare\GoogleSheetsReader;
use App\Services\Welfare\ReachingStarsSync;
use App\Services\Welfare\ReachingStarsSyncException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminReachingStarsController extends Controller
{
    use ChecksAdminAccess;

    public function index(Request $request, GoogleSheetsReader $reader)
    {
        $this->authorizePermission('reaching_stars.view');

        $registrations = $this->filtered($request)
            ->paginate(30)
            ->withQueryString();

        return view('welfare.admin.reaching-stars.index', [
            'registrations' => $registrations,
            'setting' => ReachingStarsSetting::current(),
            'canSync' => $this->adminUser()->hasPermission('reaching_stars.sync'),
            'formUrl' => config('welfare.reaching_stars.form_url'),
            'serviceAccountEmail' => $reader->serviceAccountEmail(),
            'serviceAccountError' => $reader->serviceAccountError(),
            'relationships' => ReachingStarsRegistration::query()
                ->whereNotNull('relationship')
                ->where('relationship', '!=', '')
                ->distinct()
                ->orderBy('relationship')
                ->pluck('relationship'),
            'totalCount' => ReachingStarsRegistration::query()->count(),
            'parentCount' => ReachingStarsRegistration::query()->where('relationship', 'Parents')->count(),
            'guardianCount' => ReachingStarsRegistration::query()->where('relationship', 'Guardian')->count(),
        ]);
    }

    public function show(ReachingStarsRegistration $registration)
    {
        $this->authorizePermission('reaching_stars.view');

        return view('welfare.admin.reaching-stars.show', [
            'registration' => $registration,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $this->authorizePermission('reaching_stars.sync');

        $request->validate([
            'spreadsheet' => ['required', 'string', 'max:500'],
        ]);

        try {
            $spreadsheetId = GoogleSheetsReader::spreadsheetIdFromLink($request->input('spreadsheet'));
        } catch (ReachingStarsSyncException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (! $spreadsheetId) {
            return back()->withInput()->with('error', 'Paste the Google Sheets link from the form Responses tab.');
        }

        $setting = ReachingStarsSetting::current();
        $setting->spreadsheet_id = $spreadsheetId;
        $setting->save();

        return back()->with('success', 'Response spreadsheet saved. Share it, then click Sync now.');
    }

    public function sync(ReachingStarsSync $sync)
    {
        $this->authorizePermission('reaching_stars.sync');

        try {
            $result = $sync->pullFromGoogle();
        } catch (ReachingStarsSyncException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $result->summary());
    }

    public function import(Request $request, ReachingStarsSync $sync)
    {
        $this->authorizePermission('reaching_stars.sync');

        $request->validate([
            'file' => ['required', 'file', 'max:5120'],
        ]);

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'txt'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Upload the CSV downloaded from the Google Form responses.',
            ]);
        }

        $csv = file_get_contents($file->getRealPath());
        if ($csv === false || trim($csv) === '') {
            return back()->with('error', 'The CSV file is empty.');
        }

        try {
            $result = $sync->importCsv($csv, ReachingStarsSetting::current()->resolvedSpreadsheetId());
        } catch (ReachingStarsSyncException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $result->summary());
    }

    public function export(Request $request)
    {
        $this->authorizePermission('reaching_stars.view');

        $registrations = $this->filtered($request)->get();
        $filename = 'reaching-for-the-stars-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($registrations) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Submitted at',
                'Relationship',
                'Child name',
                'Child NRIC',
                'Child age',
                'School',
                'State',
                'T-shirt size',
                'Father name',
                'Father NRIC',
                'Father age',
                'Father phone',
                'Father occupation',
                'Mother name',
                'Mother NRIC',
                'Mother age',
                'Mother phone',
                'Mother occupation',
                'Guardian name',
                'Guardian relation',
                'Guardian NRIC',
                'Guardian age',
                'Guardian phone',
                'Guardian occupation',
                'Email',
            ]);

            foreach ($registrations as $item) {
                fputcsv($out, [
                    optional($item->submitted_at)->format('Y-m-d H:i:s'),
                    $item->relationship,
                    $item->child_name,
                    $item->child_nric,
                    $item->child_age,
                    $item->school_name,
                    $item->state,
                    $item->tshirt_size,
                    $item->father_name,
                    $item->father_nric,
                    $item->father_age,
                    $item->father_phone,
                    $item->father_occupation,
                    $item->mother_name,
                    $item->mother_nric,
                    $item->mother_age,
                    $item->mother_phone,
                    $item->mother_occupation,
                    $item->guardian_name,
                    $item->guardian_relation,
                    $item->guardian_nric,
                    $item->guardian_age,
                    $item->guardian_phone,
                    $item->guardian_occupation,
                    $item->respondent_email,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function filtered(Request $request): Builder
    {
        $query = ReachingStarsRegistration::query()->orderByDesc('submitted_at')->orderByDesc('id');
        $search = trim((string) $request->input('search', ''));

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function (Builder $inner) use ($like) {
                foreach ([
                    'child_name',
                    'child_nric',
                    'school_name',
                    'state',
                    'relationship',
                    'father_name',
                    'mother_name',
                    'guardian_name',
                    'father_phone',
                    'mother_phone',
                    'guardian_phone',
                    'father_nric',
                    'mother_nric',
                    'guardian_nric',
                    'tshirt_size',
                ] as $column) {
                    $inner->orWhere($column, 'like', $like);
                }
            });
        }

        $relationship = trim((string) $request->input('relationship', ''));
        if ($relationship !== '') {
            $query->where('relationship', $relationship);
        }

        return $query;
    }
}
