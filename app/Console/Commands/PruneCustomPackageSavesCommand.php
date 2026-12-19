<?php

namespace App\Console\Commands;

use App\Models\CustomPackageDraft;
use App\Models\CustomPackageSave;
use Illuminate\Console\Command;

class PruneCustomPackageSavesCommand extends Command
{
    protected $signature = 'custom-packages:prune';

    protected $description = 'Delete custom package saves and unfinished drafts that are older than 7 days.';

    public function handle(): int
    {
        $deleted = CustomPackageSave::pruneExpired();
        $this->info("Removed {$deleted} expired custom package save(s).");

        $drafts = CustomPackageDraft::pruneExpired();
        $this->info("Removed {$drafts} expired custom package draft(s).");

        return self::SUCCESS;
    }
}
