<?php

namespace App\Services\Welfare;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GoogleSheetsReader
{
    public function usesServiceAccount(): bool
    {
        return filled(config('welfare.reaching_stars.service_account_json'))
            || filled(config('welfare.reaching_stars.service_account_json_base64'));
    }

    public function serviceAccountEmail(): ?string
    {
        if (! $this->usesServiceAccount()) {
            return null;
        }

        try {
            return $this->loadCredentials()['client_email'] ?? null;
        } catch (ReachingStarsSyncException $e) {
            return null;
        }
    }

    public function serviceAccountError(): ?string
    {
        if (! $this->usesServiceAccount()) {
            return null;
        }

        try {
            $this->loadCredentials();

            return null;
        } catch (ReachingStarsSyncException $e) {
            return $e->getMessage();
        }
    }

    /**
     * @return list<list<string>>
     */
    public function fetchGrid(string $spreadsheetId): array
    {
        if ($this->usesServiceAccount()) {
            return $this->fetchViaApi($spreadsheetId);
        }

        return $this->fetchViaPublicCsv($spreadsheetId);
    }

    public static function spreadsheetIdFromLink(string $input): ?string
    {
        $input = trim($input);

        if ($input === '') {
            return null;
        }

        if (stripos($input, 'docs.google.com/forms') !== false || stripos($input, '/forms/d/') !== false) {
            throw new ReachingStarsSyncException(
                'That link opens the Google Form. Open Responses, click the green Sheets icon, and paste the spreadsheet link instead.'
            );
        }

        if (preg_match('#/spreadsheets/d/([a-zA-Z0-9-_]+)#', $input, $matches)) {
            return $matches[1];
        }

        if (preg_match('/^[a-zA-Z0-9-_]{20,}$/', $input)) {
            return $input;
        }

        return null;
    }

    /**
     * @return list<list<string>>
     */
    public function rowsFromCsv(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;

        if ($this->looksLikeHtml($csv)) {
            throw new ReachingStarsSyncException($this->publicAccessMessage());
        }

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $csv);
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            $rows[] = array_map(function ($cell) {
                return trim((string) $cell);
            }, $row);
        }
        fclose($handle);

        if ($rows === []) {
            throw new ReachingStarsSyncException('The response file has no rows.');
        }

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private function fetchViaApi(string $spreadsheetId): array
    {
        $token = $this->accessToken();
        $title = $this->responseSheetTitle($spreadsheetId, $token);
        $range = "'".str_replace("'", "''", $title)."'!A:ZZ";

        $response = Http::timeout(30)
            ->withToken($token)
            ->get("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}/values:batchGet", [
                'ranges' => $range,
                'majorDimension' => 'ROWS',
            ]);

        if ($response->status() === 404) {
            throw new ReachingStarsSyncException('That spreadsheet was not found. Check the link from the form Responses tab.');
        }

        if ($response->status() === 403) {
            throw new ReachingStarsSyncException($this->accessDeniedMessage($response->json()));
        }

        if (! $response->successful()) {
            throw new ReachingStarsSyncException($this->googleError($response->json(), 'Google Sheets did not return the responses.'));
        }

        $values = $response->json('valueRanges.0.values') ?? [];

        return array_map(function ($row) {
            return array_map(function ($cell) {
                return trim((string) $cell);
            }, $row);
        }, $values);
    }

    private function responseSheetTitle(string $spreadsheetId, string $token): string
    {
        $response = Http::timeout(30)
            ->withToken($token)
            ->get("https://sheets.googleapis.com/v4/spreadsheets/{$spreadsheetId}", [
                'fields' => 'sheets.properties.title',
            ]);

        if ($response->status() === 404) {
            throw new ReachingStarsSyncException('That spreadsheet was not found. Check the link from the form Responses tab.');
        }

        if ($response->status() === 403) {
            throw new ReachingStarsSyncException($this->accessDeniedMessage($response->json()));
        }

        if (! $response->successful()) {
            throw new ReachingStarsSyncException($this->googleError($response->json(), 'Google Sheets did not open that spreadsheet.'));
        }

        $sheets = $response->json('sheets') ?? [];
        $fallback = null;

        foreach ($sheets as $sheet) {
            $title = trim((string) ($sheet['properties']['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $fallback = $fallback ?? $title;
            if (stripos($title, 'form response') !== false) {
                return $title;
            }
        }

        if ($fallback === null) {
            throw new ReachingStarsSyncException('That spreadsheet has no tabs to read.');
        }

        return $fallback;
    }

    /**
     * @return list<list<string>>
     */
    private function fetchViaPublicCsv(string $spreadsheetId): array
    {
        $urls = [
            'https://docs.google.com/spreadsheets/d/'.$spreadsheetId.'/gviz/tq?tqx=out:csv&sheet='.rawurlencode('Form Responses 1'),
            'https://docs.google.com/spreadsheets/d/'.$spreadsheetId.'/export?format=csv',
        ];

        $lastError = $this->publicAccessMessage();

        foreach ($urls as $url) {
            try {
                $response = Http::timeout(30)
                    ->withHeaders(['User-Agent' => 'MUKMIN-Dashboard'])
                    ->get($url);
            } catch (Throwable $e) {
                $lastError = 'Could not reach Google Sheets. Try again in a moment.';
                continue;
            }

            $body = $response->body();
            if (! $response->successful() || $this->looksLikeHtml($body)) {
                $lastError = $this->publicAccessMessage();
                continue;
            }

            return $this->rowsFromCsv($body);
        }

        throw new ReachingStarsSyncException($lastError);
    }

    /**
     * @return array{id: string, name: string}
     */
    public function findResponseSpreadsheet(): array
    {
        $token = $this->accessToken();
        $response = Http::timeout(30)
            ->withToken($token)
            ->get('https://www.googleapis.com/drive/v3/files', [
                'q' => "mimeType='application/vnd.google-apps.spreadsheet' and trashed=false",
                'fields' => 'files(id,name)',
                'pageSize' => 50,
                'orderBy' => 'modifiedTime desc',
                'supportsAllDrives' => 'true',
                'includeItemsFromAllDrives' => 'true',
            ]);

        if (! $response->successful()) {
            throw new ReachingStarsSyncException($this->driveListError($response->status(), $response->json()));
        }

        $files = $response->json('files') ?? [];
        if ($files === []) {
            $email = $this->serviceAccountEmail() ?: 'the service account';
            throw new ReachingStarsSyncException(
                'No spreadsheet is shared with '.$email.'. Open the form Responses tab, click the green Sheets icon, then Share that sheet with this email as a Viewer.'
            );
        }

        $preferred = $this->preferredSpreadsheet($files);
        if ($preferred === null) {
            $names = array_map(function ($file) {
                return (string) ($file['name'] ?? 'Untitled');
            }, array_slice($files, 0, 8));

            throw new ReachingStarsSyncException(
                'Several spreadsheets are shared with the service account. Paste the response sheet link. Found: '.implode(', ', $names).'.'
            );
        }

        $id = trim((string) ($preferred['id'] ?? ''));
        if ($id === '') {
            throw new ReachingStarsSyncException('Google returned a spreadsheet without an id.');
        }

        return [
            'id' => $id,
            'name' => trim((string) ($preferred['name'] ?? '')),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $files
     * @return array<string, mixed>|null
     */
    private function preferredSpreadsheet(array $files): ?array
    {
        foreach (['reaching', 'stars', 'form response'] as $needle) {
            foreach ($files as $file) {
                if (stripos((string) ($file['name'] ?? ''), $needle) !== false) {
                    return $file;
                }
            }
        }

        if (count($files) === 1) {
            return $files[0];
        }

        return null;
    }

    /**
     * @param  mixed  $payload
     */
    private function driveListError(int $status, $payload): string
    {
        $message = $this->googleError($payload, '');
        if ($this->isApiDisabled($message)) {
            return $this->withActivationUrl(
                'Enable the Google Drive API and Google Sheets API for this service account project, then sync again.',
                $payload
            );
        }

        $email = $this->serviceAccountEmail() ?: 'the service account';
        if ($status === 403) {
            return 'Google Drive refused '.$email.'. Enable the Drive API, share the response spreadsheet with this email as a Viewer, then sync again.';
        }

        return $message !== '' ? $message : 'Could not list spreadsheets shared with the service account.';
    }

    private function oauthScope(): string
    {
        return implode(' ', [
            'https://www.googleapis.com/auth/spreadsheets.readonly',
            'https://www.googleapis.com/auth/drive.readonly',
        ]);
    }

    private function accessToken(): string
    {
        $credentials = $this->loadCredentials();
        $email = $credentials['client_email'];

        $scope = $this->oauthScope();

        return Cache::remember('reaching-stars-google-token:'.md5($email.'|'.$scope), now()->addMinutes(45), function () use ($credentials, $email, $scope) {
            $now = time();
            $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = $this->base64Url(json_encode([
                'iss' => $email,
                'scope' => $scope,
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));
            $unsigned = $header.'.'.$claim;
            $signature = '';
            $signed = openssl_sign($unsigned, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);

            if (! $signed) {
                throw new ReachingStarsSyncException('Could not sign the Google request. Check the service account private key.');
            }

            $response = Http::asForm()
                ->timeout(30)
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $unsigned.'.'.$this->base64Url($signature),
                ]);

            $token = $response->json('access_token');
            if (! $response->successful() || ! is_string($token) || $token === '') {
                throw new ReachingStarsSyncException('Google did not accept the service account. Check the JSON key file.');
            }

            return $token;
        });
    }

    /**
     * @return array{client_email: string, private_key: string}
     */
    private function loadCredentials(): array
    {
        $encoded = trim((string) config('welfare.reaching_stars.service_account_json_base64'));
        if ($encoded !== '') {
            $decoded = base64_decode($encoded, true);
            $json = json_decode($decoded ?: '', true);
            if (! is_array($json)) {
                throw new ReachingStarsSyncException('GOOGLE_SERVICE_ACCOUNT_JSON_BASE64 is not a valid service account key.');
            }

            return $this->assertCredentialShape($json);
        }

        $path = $this->credentialPath();
        if ($path === null) {
            throw new ReachingStarsSyncException('No Google service account is configured.');
        }

        if (! is_file($path)) {
            throw new ReachingStarsSyncException('The Google service account file was not found.');
        }

        $json = json_decode((string) file_get_contents($path), true);
        if (! is_array($json)) {
            throw new ReachingStarsSyncException('The Google service account file is not valid JSON.');
        }

        return $this->assertCredentialShape($json);
    }

    /**
     * @param  array<string, mixed>  $json
     * @return array{client_email: string, private_key: string}
     */
    private function assertCredentialShape(array $json): array
    {
        $email = trim((string) ($json['client_email'] ?? ''));
        $key = (string) ($json['private_key'] ?? '');

        if ($email === '' || $key === '') {
            throw new ReachingStarsSyncException('The Google service account file is missing client_email or private_key.');
        }

        return [
            'client_email' => $email,
            'private_key' => $key,
        ];
    }

    private function credentialPath(): ?string
    {
        $path = trim((string) config('welfare.reaching_stars.service_account_json'));
        if ($path === '') {
            return null;
        }

        if (! preg_match('/^(?:[A-Za-z]:[\\\\\\/]|\\\\\\\\|\\/)/', $path)) {
            $path = base_path($path);
        }

        return $path;
    }

    private function looksLikeHtml(string $body): bool
    {
        $start = strtolower(ltrim(substr($body, 0, 500)));

        return str_starts_with($start, '<!doctype html')
            || str_starts_with($start, '<html')
            || str_contains($start, '<head')
            || str_contains($start, 'accounts.google.com');
    }

    /**
     * @param  mixed  $payload
     */
    private function googleError($payload, string $fallback): string
    {
        if (is_array($payload)) {
            $message = $payload['error']['message'] ?? $payload['error_description'] ?? null;
            if (is_string($message) && $message !== '') {
                return $message;
            }
        }

        return $fallback;
    }

    private function privateAccessMessage(): string
    {
        $email = $this->serviceAccountEmail();
        if ($email) {
            return 'Google refused access to that spreadsheet. Share it with '.$email.' as a Viewer, then sync again.';
        }

        return 'Google refused access to that spreadsheet. Share it with the service account email as a Viewer, then sync again.';
    }

    /**
     * @param  mixed  $payload
     */
    private function accessDeniedMessage($payload): string
    {
        $message = $this->googleError($payload, '');
        if ($this->isApiDisabled($message)) {
            return $this->withActivationUrl(
                'Enable the Google Sheets API and Google Drive API for this service account project, then sync again.',
                $payload
            );
        }

        return $this->privateAccessMessage();
    }

    /**
     * @param  mixed  $payload
     */
    private function withActivationUrl(string $message, $payload): string
    {
        $url = $this->activationUrl($payload);

        return $url ? $message.' '.$url : $message;
    }

    /**
     * @param  mixed  $payload
     */
    private function activationUrl($payload): ?string
    {
        if (! is_array($payload)) {
            return null;
        }

        foreach ($payload['error']['details'] ?? [] as $detail) {
            $url = $detail['metadata']['activationUrl'] ?? null;
            if (is_string($url) && $url !== '') {
                return $url;
            }
        }

        return null;
    }

    private function isApiDisabled(string $message): bool
    {
        $message = strtolower($message);

        return str_contains($message, 'has not been used')
            || str_contains($message, 'accessnotconfigured')
            || str_contains($message, 'service_disabled')
            || str_contains($message, 'api has not been used');
    }

    private function publicAccessMessage(): string
    {
        return 'Google did not share that spreadsheet. In the response sheet, click Share, set General access to Anyone with the link, choose Viewer, then sync again. The sheet contains NRIC numbers, so do not post the link publicly.';
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
