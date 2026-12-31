<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ForgetCoordinates extends Command
{
    protected $signature = 'signatures:forget-coordinates {--force : Really remove them, instead of only counting}';

    protected $description = 'Remove the exact position kept with the signatures; the city and the country stay';

    public function handle(): int
    {
        $found = 0;

        // Not through the model: a new updated_at would make every phone
        // download its signatures again
        DB::table('signatures')
            ->select(['id', 'drawing'])
            ->whereNotNull('drawing')
            ->chunkById(100, function ($signatures) use (&$found) {
                foreach ($signatures as $signature) {
                    // As objects, so that an empty one does not become a list
                    $drawing = json_decode($signature->drawing);
                    $location = $drawing->location ?? null;
                    if (! isset($location->latitude) && ! isset($location->longitude)) {
                        continue;
                    }

                    $found++;
                    if ($this->option('force')) {
                        unset($location->latitude, $location->longitude);
                        DB::table('signatures')
                            ->where('id', $signature->id)
                            ->update(['drawing' => json_encode($drawing, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)]);
                    }
                }
            });

        $this->info($this->option('force')
            ? "{$found} exact positions removed."
            : "{$found} exact positions found, nothing removed. Add --force to remove them.");

        return self::SUCCESS;
    }
}
