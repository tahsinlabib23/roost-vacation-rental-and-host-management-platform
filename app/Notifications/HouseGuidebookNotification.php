<?php

namespace App\Notifications;

use App\Models\StayReminder;

class HouseGuidebookNotification extends StayReminderNotification
{
    protected function type(): string
    {
        return StayReminder::TYPE_GUIDEBOOK;
    }

    protected function subject(): string
    {
        return "House guidebook for {$this->booking->property->title}";
    }

    protected function intro(): string
    {
        return 'Here is what you need to get in and settle.';
    }

    protected function facts(): array
    {
        $guide = $this->booking->property->checkInGuide;

        return [
            'Stay' => $this->stayDates(),
            'Address' => $this->booking->property->location,
            ...($guide?->wifi_name ? [
                'Wi-Fi name' => $guide->wifi_name,
                'Wi-Fi password' => $guide->wifi_password ?? 'No password needed',
            ] : []),
        ];
    }

    protected function sections(): array
    {
        $guide = $this->booking->property->checkInGuide;

        return [
            'Getting in' => $guide?->arrival_instructions ?? 'Your host has not added arrival instructions yet. You can send them a message in Roost.',
            'House rules' => $guide?->house_rules,
        ];
    }
}
