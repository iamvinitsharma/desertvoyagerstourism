<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/** Run by the server's deploy script after new website pages are uploaded. */
class SitePublished extends Command
{
    protected $signature = 'site:published {--at= : The publish request (ISO time) this upload was built for}';
    protected $description = 'Mark the website as published up to a "Publish website" request';

    public function handle(): int
    {
        $s = SiteSetting::current();
        $at = $this->option('at') ? Carbon::parse($this->option('at'))->setTimezone(config('app.timezone')) : now();
        // Never move backwards, and never past a newer click made while the build was running.
        if (! $s->published_at || $at->gt($s->published_at)) $s->forceFill(['published_at' => $at])->save();
        $this->info('Published up to ' . $s->published_at->toIso8601String());
        return self::SUCCESS;
    }
}
