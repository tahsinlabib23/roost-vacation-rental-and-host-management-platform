<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Shared delivery of the three stay reminders: in-app inbox first, then email. */
abstract class StayReminderNotification extends Notification
{
    public function __construct(protected Booking $booking) {}

    /** One of StayReminder::TYPES. */
    abstract protected function type(): string;

    abstract protected function subject(): string;

    abstract protected function intro(): string;

    /** @return array<string, string> short details by label */
    abstract protected function facts(): array;

    /** @return array<string, string|null> longer texts by heading; empty ones are left out */
    abstract protected function sections(): array;

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Stored unencrypted, so the access code and Wi-Fi password must not be added here.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'reminder_type' => $this->type(),
            'title' => $this->subject(),
            'booking_id' => $this->booking->id,
            'property_title' => $this->booking->property->title,
            'check_in' => $this->booking->check_in->toDateString(),
            'check_out' => $this->booking->check_out->toDateString(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject())
            ->view(['html' => 'emails.stay-reminder', 'text' => 'emails.stay-reminder-text'], [
                'guestName' => $notifiable->name,
                'title' => $this->subject(),
                'intro' => $this->intro(),
                'facts' => $this->facts(),
                'sections' => array_filter($this->sections()),
                'url' => route('bookings.check-in', $this->booking),
            ]);
    }

    protected function stayDates(): string
    {
        return $this->booking->check_in->format('M j').' – '.$this->booking->check_out->format('M j, Y');
    }

    protected function arrivalTime(): string
    {
        return $this->booking->property->checkInAt($this->booking->check_in)->format('l, M j, g:i A');
    }

    protected function departureTime(): string
    {
        return $this->booking->property->checkOutAt($this->booking->check_out)->format('l, M j, g:i A');
    }
}
