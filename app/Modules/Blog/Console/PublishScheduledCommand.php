<?php

namespace App\Modules\Blog\Console;

use App\Modules\Blog\Support\PostService;
use Illuminate\Console\Command;

/**
 * US-C-27 (C section 10.6): the scheduled publishing job. Only the DUE
 * scheduled posts flip to published (scheduled_at becomes published_at); a
 * re-run inside the same minute is a no-op. Scheduled by routes/console.php
 * every minute, withoutOverlapping.
 */
final class PublishScheduledCommand extends Command
{
    protected $signature = 'blog:publish-scheduled';

    public function __construct()
    {
        parent::__construct();
        $this->description = __('blog.panel.publish_scheduled_description');
    }

    public function handle(): int
    {
        $count = PostService::publishDueScheduled();

        $this->info((string) $count);

        return self::SUCCESS;
    }
}
