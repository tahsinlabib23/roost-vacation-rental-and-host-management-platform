<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Property;
use App\Models\User;
use App\Services\MessagingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class MessagingDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Messaging demo data may only be seeded in local or testing environments.');
        }

        $guestOne = $this->demoUser('f6.guest1@example.test', 'Rafi Ahmed', 'guest');
        $this->demoUser('f6.guest2@example.test', 'Sadia Islam', 'guest');
        $hostOne = $this->demoUser('f6.host1@example.test', 'Maya Rahman', 'host');
        $hostTwo = $this->demoUser('f6.host2@example.test', 'Nadia Karim', 'host');

        $gardenCottage = $this->demoProperty($hostOne, 'Maya Garden Cottage', 'Dhanmondi, Dhaka', 'published');
        $this->demoProperty($hostOne, 'Maya Garden Loft', 'Banani, Dhaka', 'published');
        $this->demoProperty($hostTwo, 'Nadia River House', 'Uttara, Dhaka', 'published');
        $this->demoProperty($hostTwo, 'Nadia Hidden Cabin', 'Savar, Dhaka', 'draft');

        $messaging = app(MessagingService::class);
        // Replace only the old seed-owned filler, never a user's own messages.
        for ($number = 13; $number <= 56; $number++) {
            $oldBody = $number % 2 === 0
                ? "Demo host reply {$number}: Yes, I can help with the cottage and arrival details."
                : "Demo guest message {$number}: Thank you. I have one more question about the stay.";
            Message::where('client_message_id', $this->stableUuid("message-{$number}"))
                ->whereIn('sender_id', [$guestOne->id, $hostOne->id])
                ->whereHas('conversation', fn ($query) => $query->where('guest_id', $guestOne->id)->where('host_id', $hostOne->id))
                ->where('body', $oldBody)->delete();
        }

        $dialogue = [
            'Hello Maya, I am planning a three-night visit with my mother. Is the cottage on the ground floor? She finds stairs difficult.',
            'Hello Rafi. Yes, the bedroom, bathroom and sitting area are all on the ground floor. There is one small step at the entrance.',
            'That sounds manageable. I also need to join a work call in the afternoon. Is there a quiet table near a power socket?',
            'There is a desk beside the sitting-room window with a socket next to it. I can move a reading lamp there before you arrive.',
            'Thank you. We prefer to make breakfast ourselves. Does the kitchen have a kettle and a small pan?',
            'Yes, both are provided, along with cups, plates and cutlery. You would need to bring your own groceries.',
            'We will come by car. Should I tell the driver to stop at the main gate or enter the lane?',
            'Ask the driver to enter the lane and stop at the green gate. I will send the exact arrival instructions through the check-in guide.',
            'Great. We may reach the neighbourhood before check-in. Could we leave our bags while the room is being prepared?',
            'Please message me on the morning of arrival. I can confirm a place for the bags once the previous guests have left.',
            'Understood. I will check the available dates and finish the booking here. Thank you for explaining the entrance and kitchen setup.',
            'You are welcome, Rafi. Once the stay is confirmed, you can find the arrival details in your booking. I look forward to hosting you both.',
        ];
        foreach ($dialogue as $index => $body) {
            $number = $index + 1;
            $sender = $number % 2 === 0 ? $hostOne : $guestOne;
            $oldBody = $number === 1
                ? 'Hello Maya, is the garden cottage available for a quiet weekend?'
                : ($number % 2 === 0
                ? "Demo host reply {$number}: Yes, I can help with the cottage and arrival details."
                : "Demo guest message {$number}: Thank you. I have one more question about the stay.");
            $existing = Message::where('sender_id', $sender->id)
                ->where('client_message_id', $this->stableUuid("message-{$number}"))->first();
            if ($existing) {
                if ($existing->body === $oldBody && $existing->deleted_at === null) {
                    $existing->forceFill(['body' => $body, 'original_body_hash' => hash('sha256', $body)])->save();
                }
                $conversation = $existing->conversation;
                continue;
            }
            $message = $number === 1
                ? $messaging->startConversation($guestOne, $gardenCottage, $body, $this->stableUuid('message-1'))
                : $messaging->sendMessage($sender, $conversation, $body, $this->stableUuid("message-{$number}"));
            $conversation = $message->conversation;
        }
        $conversation->update(['last_message_at' => $conversation->messages()->max('created_at')]);
    }

    private function demoUser(string $email, string $name, string $role): User
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'role' => $role,
                'password' => Hash::make('RoostDemo123!'),
            ],
        );
        if ($user->role !== $role) {
            throw new RuntimeException('The F6 demo email belongs to a different account role.');
        }
        if (in_array($user->name, ['F6 Guest One', 'F6 Guest Two'], true)) {
            $user->update(['name' => $name]);
        }
        if ($user->wasRecentlyCreated && app()->environment('local')) {
            $user->forceFill(['verification_exempted_at' => now(), 'verification_exemption_reason' => 'Local messaging demonstration account.'])->save();
        }
        return $user;
    }

    private function demoProperty(
        User $host,
        string $title,
        string $location,
        string $status,
    ): Property {
        return Property::query()->firstOrCreate(
            ['host_id' => $host->id, 'title' => $title],
            [
                'location' => $location,
                'nightly_rate' => 6500,
                'status' => $status,
                'guest_capacity' => 4,
            ],
        );
    }

    private function stableUuid(string $key): string
    {
        $hex = md5("roost-f6-demo-{$key}");
        $hex[12] = '4';
        $hex[16] = '8';

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }
}
