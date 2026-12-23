<?php

namespace App\Console\Commands;

use App\Support\Dropbox;
use Illuminate\Console\Command;
use Throwable;

/**
 * Done once, when connecting Dropbox for the monthly reports (see App\Support\Dropbox).
 */
class DropboxRefreshToken extends Command
{
    protected $signature = 'employee-activities:dropbox-token {code : The code Dropbox shows after you press Allow}';

    protected $description = 'Turn the Dropbox "Allow" code into the DROPBOX_REFRESH_TOKEN for the monthly reports';

    public function handle(): int
    {
        if (!config('employee_activities.dropbox.app_key') || !config('employee_activities.dropbox.app_secret')) {
            $this->error('Set DROPBOX_APP_KEY and DROPBOX_APP_SECRET in .env first (then php artisan config:clear).');

            return self::FAILURE;
        }

        try {
            $token = Dropbox::refreshTokenFromCode((string) $this->argument('code'));
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            $this->line('Each code works once and only for a few minutes: open the Allow link again for a new one.');

            return self::FAILURE;
        }

        $this->info('Put this line in .env, then run php artisan config:clear:');
        $this->line('DROPBOX_REFRESH_TOKEN=' . $token);

        return self::SUCCESS;
    }
}
