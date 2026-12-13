<?php

namespace App\Console\Commands;

use App\Services\ConfirmationEngine;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'orders:send-reminders';
    protected $description = 'Envoie les relances de confirmation dues et expire les sessions sans réponse';

    public function handle(ConfirmationEngine $engine): int
    {
        $this->info($engine->runReminders().' relance(s) envoyée(s).');
        return self::SUCCESS;
    }
}
