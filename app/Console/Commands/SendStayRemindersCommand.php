<?php

namespace App\Console\Commands;

use App\Services\StayReminderService;
use Illuminate\Console\Command;

class SendStayRemindersCommand extends Command
{
    protected $signature = 'roost:send-stay-reminders';

    protected $description = 'Send the check-in, guidebook and departure reminders that are due now';

    public function handle(StayReminderService $reminders): int
    {
        $counts = $reminders->dispatchDueReminders();
        $this->info("Stay reminders: {$counts['sent']} sent, {$counts['skipped']} skipped (already handled).");

        if ($counts['failed'] > 0) {
            $this->error("{$counts['failed']} failed and will be tried again on the next run. See storage/logs/laravel.log.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
