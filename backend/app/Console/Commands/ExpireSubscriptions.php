<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use Illuminate\Console\Command;

class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire';
    protected $description = 'Marque comme expirés les abonnements dont la date de fin est passée (lecture seule, rien n’est supprimé)';

    public function handle(): int
    {
        $n = Subscription::withoutGlobalScopes()->where('status', 'active')->whereNotNull('ends_at')->where('ends_at', '<=', now())->update(['status' => 'expired']);
        $this->info("$n abonnement(s) expiré(s).");
        return self::SUCCESS;
    }
}
