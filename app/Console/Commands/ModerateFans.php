<?php

namespace App\Console\Commands;

use App\Enums\PostStatus;
use App\Models\FanPost;
use App\Models\FanReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

class ModerateFans extends Command
{
    protected $signature = 'fans:moderate {--hours=12 : How long the link works}';

    protected $description = 'Give a private link to the page that shows the pictures to check and the reports';

    public function handle(): int
    {
        $this->info(FanPost::where('status', PostStatus::Pending)->count().' pictures to check, '
            .FanReport::whereNull('closed_at')->count().' open reports.');
        $this->line(config()->string('app.url').URL::temporarySignedRoute('moderation', now()->addHours((int) $this->option('hours')), absolute: false));
        $this->comment('Whoever has this link can decide. Do not share it.');

        return self::SUCCESS;
    }
}
