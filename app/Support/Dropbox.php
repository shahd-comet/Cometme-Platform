<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Uploads files to Dropbox with the HTTP API, for the monthly employee reports.
 *
 * Set up once (by the owner of the Dropbox account):
 *  1. https://www.dropbox.com/developers/apps → Create app → Scoped access → App folder (or Full Dropbox).
 *  2. Permissions tab: tick files.content.write and files.metadata.read, then Submit.
 *  3. Settings tab: copy the App key and App secret into DROPBOX_APP_KEY and DROPBOX_APP_SECRET.
 *  4. Open in a browser (with your app key):
 *     https://www.dropbox.com/oauth2/authorize?client_id=APP_KEY&response_type=code&token_access_type=offline
 *     Allow, and copy the code shown.
 *  5. Run php artisan employee-activities:dropbox-token CODE and put the result in DROPBOX_REFRESH_TOKEN.
 * The refresh token does not expire; a short-lived access token is fetched with it on each run.
 */
class Dropbox
{
    private const TOKEN_URL = 'https://api.dropboxapi.com/oauth2/token';
    private const UPLOAD_URL = 'https://content.dropboxapi.com/2/files/upload';

    /** Dropbox refuses single uploads above 150 MB. */
    private const MAX_UPLOAD = 150 * 1024 * 1024;

    /** Dropbox's content hash is made of 4 MB blocks. */
    private const HASH_BLOCK = 4 * 1024 * 1024;

    private ?string $accessToken = null;

    public static function configured(): bool
    {
        $config = (array) config('employee_activities.dropbox', []);

        return !empty($config['app_key']) && !empty($config['app_secret']) && !empty($config['refresh_token']);
    }

    /**
     * Exchange the code from the "Allow" page for a refresh token (done once, when setting up).
     */
    public static function refreshTokenFromCode(string $code): string
    {
        $config = (array) config('employee_activities.dropbox', []);
        $response = Http::asForm()->timeout(30)->post(self::TOKEN_URL, [
            'code' => trim($code),
            'grant_type' => 'authorization_code',
            'client_id' => $config['app_key'] ?? '',
            'client_secret' => $config['app_secret'] ?? '',
        ]);
        if (!$response->successful() || !$response->json('refresh_token')) {
            throw new RuntimeException('Dropbox did not accept the code: ' . self::reason($response));
        }

        return (string) $response->json('refresh_token');
    }

    /**
     * Upload one file (replacing a file with the same name) and check that Dropbox holds exactly
     * the same bytes. Throws when anything is wrong.
     */
    public function upload(string $localPath, string $dropboxPath): void
    {
        $contents = @file_get_contents($localPath);
        if ($contents === false) {
            throw new RuntimeException("Could not read {$localPath}.");
        }
        if (strlen($contents) > self::MAX_UPLOAD) {
            throw new RuntimeException(basename($localPath) . ' is larger than 150 MB and cannot be uploaded in one go.');
        }

        $response = Http::withToken($this->accessToken())
            ->timeout(300)
            ->withHeaders([
                // Header values must be ASCII: json_encode escapes other characters (أ…).
                'Dropbox-API-Arg' => json_encode([
                    'path' => $dropboxPath,
                    'mode' => 'overwrite',
                    'autorename' => false,
                    'mute' => true,
                ], JSON_UNESCAPED_SLASHES),
            ])
            ->withBody($contents, 'application/octet-stream')
            ->post(self::UPLOAD_URL);

        if (!$response->successful()) {
            throw new RuntimeException('Dropbox refused ' . basename($localPath) . ': ' . self::reason($response));
        }

        $expected = self::contentHash($contents);
        if ((int) $response->json('size') !== strlen($contents) || $response->json('content_hash') !== $expected) {
            throw new RuntimeException(basename($localPath) . ' was uploaded, but Dropbox does not hold the same file.');
        }
    }

    /**
     * Dropbox's content hash: SHA-256 of the SHA-256 of each 4 MB block.
     * https://www.dropbox.com/developers/reference/content-hash
     */
    public static function contentHash(string $contents): string
    {
        $blocks = '';
        foreach (str_split($contents, self::HASH_BLOCK) as $block) {
            if ($block !== '') {
                $blocks .= hash('sha256', $block, true);
            }
        }

        return hash('sha256', $blocks);
    }

    private function accessToken(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }
        if (!self::configured()) {
            throw new RuntimeException('Dropbox is not set up: DROPBOX_APP_KEY, DROPBOX_APP_SECRET and DROPBOX_REFRESH_TOKEN are needed.');
        }

        $config = (array) config('employee_activities.dropbox');
        $response = Http::asForm()->timeout(30)->post(self::TOKEN_URL, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $config['refresh_token'],
            'client_id' => $config['app_key'],
            'client_secret' => $config['app_secret'],
        ]);
        if (!$response->successful() || !$response->json('access_token')) {
            throw new RuntimeException('Could not sign in to Dropbox: ' . self::reason($response));
        }

        return $this->accessToken = (string) $response->json('access_token');
    }

    /** A short reason from a Dropbox error answer, never the tokens sent. */
    private static function reason($response): string
    {
        $summary = $response->json('error_summary') ?? $response->json('error_description') ?? $response->json('error');
        if (is_array($summary)) {
            $summary = json_encode($summary);
        }

        return 'HTTP ' . $response->status() . ($summary ? ' (' . mb_substr((string) $summary, 0, 200) . ')' : '');
    }
}
