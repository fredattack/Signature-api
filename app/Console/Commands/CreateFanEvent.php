<?php

namespace App\Console\Commands;

use App\Enums\GroupKind;
use App\Models\FanGroup;
use App\Support\StarName;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CreateFanEvent extends Command
{
    protected $signature = 'fans:event
        {name : Name of the event}
        {city : City, the same for all the fans}
        {from : First day, as 2027-06-18}
        {to : Last day, as 2027-06-20}
        {--bingo : Add a bingo without any prize}
        {--contest= : Add a bingo with a prize: a JSON file with "prize" and "rules", each in the six languages}';

    protected $description = 'Open the group of an event, with its bingo when asked';

    public function handle(): int
    {
        $from = Carbon::createFromFormat('!Y-m-d', $this->text('from'));
        $to = Carbon::createFromFormat('!Y-m-d', $this->text('to'));

        if (! $from || ! $to || $to->lt($from)) {
            $this->error('The last day comes before the first one.');

            return self::FAILURE;
        }

        $contest = $this->option('contest') ? $this->contest((string) $this->option('contest')) : [];
        if ($contest === null) {
            $this->error('A contest needs its prize and its official rules in: '.implode(', ', config()->array('fans.locales')).'.');

            return self::FAILURE;
        }

        $group = DB::transaction(function () use ($from, $to, $contest): FanGroup {
            $group = FanGroup::updateOrCreate(
                // The same event comes back each year
                ['kind' => GroupKind::Event, 'key' => StarName::key($this->text('name').' '.$from->toDateString())],
                ['name' => $this->text('name'), 'city' => $this->text('city'), 'starts_on' => $from, 'ends_on' => $to]
            );
            if ($contest || $this->option('bingo')) {
                $group->challenge()->updateOrCreate([], ['cells' => config()->array('fans.bingo'), ...$contest]);
            }

            return $group;
        });

        $this->info("{$group->name} is open ({$group->id}).");

        return self::SUCCESS;
    }

    private function text(string $argument): string
    {
        $value = $this->argument($argument);

        return is_string($value) ? $value : '';
    }

    /**
     * @return array{prize: array<string, string>, rules: array<string, string>}|null
     */
    private function contest(string $path): ?array
    {
        $file = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $texts = ['prize' => [], 'rules' => []];

        foreach (array_keys($texts) as $part) {
            foreach (config()->array('fans.locales') as $locale) {
                $text = is_array($file) && is_string($locale) ? Arr::get($file, "$part.$locale") : null;
                if (! is_string($text) || trim($text) === '') {
                    return null;
                }
                $texts[$part][$locale] = $text;
            }
        }

        return $texts;
    }
}
