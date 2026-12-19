<?php

namespace App\Notifications;

use App\Models\StayReminder;

class CheckInReminderNotification extends StayReminderNotification
{
    protected function type(): string
    {
        return StayReminder::TYPE_CHECK_IN;
    }

    protected function subject(): string
    {
        return "Your stay at {$this->booking->property->title} starts soon";
    }

    protected function intro(): string
    {
        return "You can check in from {$this->arrivalTime()}.";
    }

    protected function facts(): array
    {
        $code = $this->booking->accessCode;

        return [
            'Stay' => $this->stayDates(),
            'Address' => $this->booking->property->location,
            'Check-in from' => $this->arrivalTime(),
            'Access code' => $code?->is_usable ? $code->code : 'Not available right now. Message your host to get one.',
        ];
    }

    protected function sections(): array
    {
        return [];
    }
}
