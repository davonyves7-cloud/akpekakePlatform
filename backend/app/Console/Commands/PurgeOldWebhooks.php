<?php

namespace App\Console\Commands;

use App\Models\WebhookEvent;
use Illuminate\Console\Command;

class PurgeOldWebhooks extends Command
{
    protected $signature = 'data:purge-old-webhooks {--days=90}';
    protected $description = 'Politique de conservation : supprime les événements webhook bruts anciens';

    public function handle(): int
    {
        $n = WebhookEvent::where('created_at', '<', now()->subDays((int) $this->option('days')))->delete();
        $this->info("$n événement(s) supprimé(s).");
        return self::SUCCESS;
    }
}
