<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Intervention\Image\Facades\Image;

/**
 * One-off clean-up: profile photos uploaded before UserController started
 * resizing them are full camera-size files (several MB each) and are shown on
 * the public homepage. Shrinks them in place, keeping the same file names.
 */
class ShrinkProfileImages extends Command
{
    protected $signature = 'images:shrink-profiles
        {--max=600 : Longest side in pixels}
        {--min-kb=300 : Only touch files larger than this}
        {--dry-run : List what would change without writing}';

    protected $description = 'Resize oversized profile photos in public/users/profile';

    public function handle(): int
    {
        $dir = public_path('users/profile');
        $max = (int) $this->option('max');
        $minBytes = (int) $this->option('min-kb') * 1024;
        $dry = (bool) $this->option('dry-run');

        if (!is_dir($dir)) {
            $this->error("Directory not found: {$dir}");
            return self::FAILURE;
        }

        $saved = 0;
        foreach (glob($dir.'/*.{jpg,jpeg,png,JPG,JPEG,PNG}', GLOB_BRACE) as $path) {
            $before = filesize($path);
            if ($before <= $minBytes) continue;

            if ($dry) {
                $this->line(basename($path).' '.round($before / 1024).' KB');
                continue;
            }

            try {
                $img = Image::make($path);
                if (function_exists('exif_read_data')) $img->orientate();
                $img->resize($max, $max, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
                $img->save($path, 80);
            } catch (\Throwable $e) {
                $this->warn(basename($path).': '.$e->getMessage());
                continue;
            }

            clearstatcache(true, $path);
            $after = filesize($path);
            $saved += $before - $after;
            $this->line(basename($path).' '.round($before / 1024).' KB -> '.round($after / 1024).' KB');
        }

        $this->info($dry ? 'Dry run, nothing written.' : 'Saved '.round($saved / 1048576, 1).' MB.');

        return self::SUCCESS;
    }
}
