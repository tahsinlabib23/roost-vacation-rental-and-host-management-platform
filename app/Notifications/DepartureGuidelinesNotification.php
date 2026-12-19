<?php

namespace App\Notifications;

use App\Models\StayReminder;

class DepartureGuidelinesNotification extends StayReminderNotification
{
    protected function type(): string
    {
        return StayReminder::TYPE_DEPARTURE;
    }

    protected function subject(): string
    {
        return "Checking out of {$this->booking->property->title}";
    }

    protected function intro(): string
    {
        return "Please check out by {$this->departureTime()}. We hope you enjoyed your stay.";
    }

    protected function facts(): array
    {
        return [
            'Stay' => $this->stayDates(),
            'Check-out by' => $this->departureTime(),
        ];
    }

    protected function sections(): array
    {
        return ['Before you leave' => $this->booking->property->checkInGuide?->departure_instructions];
    }
}
