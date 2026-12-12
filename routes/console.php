<?php

declare(strict_types=1);

use App\Jobs\AutoCancelUnpaidOrders;
use App\Jobs\AutoCloseCompletedOrders;
use App\Jobs\AutoRejectUnconfirmedOrders;
use App\Jobs\CheckAiBudget;
use App\Jobs\CloseStaleConversations;
use App\Jobs\ExpireSanctions;
use App\Jobs\ExpireServiceRequests;
use App\Jobs\PollPendingPayments;
use App\Jobs\PurgeAiTranscripts;
use App\Jobs\PurgeInactiveAccounts;
use App\Jobs\RecalculateReliabilityScores;
use App\Jobs\SendScheduleReminders;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new AutoRejectUnconfirmedOrders)->everyMinute()->withoutOverlapping();
Schedule::job(new AutoCancelUnpaidOrders)->everyMinute()->withoutOverlapping();
Schedule::job(new ExpireServiceRequests)->everyFiveMinutes()->withoutOverlapping();
Schedule::job(new AutoCloseCompletedOrders)->hourly()->withoutOverlapping();
Schedule::job(new SendScheduleReminders)->everyFifteenMinutes()->withoutOverlapping();
Schedule::job(new CloseStaleConversations)->hourly()->withoutOverlapping();
Schedule::job(new ExpireSanctions)->everyThirtyMinutes()->withoutOverlapping();
Schedule::job(new RecalculateReliabilityScores)->hourly()->withoutOverlapping();
Schedule::job(new PollPendingPayments)->everyMinute()->withoutOverlapping();
Schedule::job(new PurgeAiTranscripts)->dailyAt('02:15')->withoutOverlapping();
Schedule::job(new PurgeInactiveAccounts)->dailyAt('02:30')->withoutOverlapping();
Schedule::job(new CheckAiBudget)->dailyAt('07:00')->withoutOverlapping();
