<?php

namespace App\Services;

use App\Models\Property;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class CancellationPolicySnapshot
{
    public function forProperty(Property $property, CarbonInterface|string $checkIn): array
    {
        $key = $property->cancellation_policy ?? config('cancellation.default');
        $policy = config('cancellation.policies.'.$key);

        if (! is_array($policy)) {
            throw new InvalidArgumentException('Choose a valid cancellation policy.');
        }

        $arrival = $property->checkInAt($checkIn);

        return [
            'version' => config('cancellation.version'),
            'key' => $key,
            'label' => $policy['label'],
            'tiers' => $policy['tiers'],
            'otherwise_refund_percentage' => $policy['otherwise_refund_percentage'],
            'check_in_at' => $arrival->toIso8601String(),
            'timezone' => config('app.timezone'),
            'source' => 'booking',
        ];
    }
}
