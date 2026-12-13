<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('orders:send-reminders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('subscriptions:expire')->hourly();
Schedule::command('data:purge-old-webhooks')->daily();
