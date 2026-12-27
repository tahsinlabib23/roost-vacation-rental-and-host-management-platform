<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class CancellationPolicyDetails
{
    /** Format saved rules for display without replacing them with current property rules. */
    public function describe(?array $terms): array
    {
        if (! $terms) {
            return ['label' => 'Terms unavailable', 'rules' => [], 'legacy' => false, 'check_in_at' => null];
        }

        $arrival = isset($terms['check_in_at']) ? CarbonImmutable::parse($terms['check_in_at']) : null;
        $timezone = $terms['timezone'] ?? config('app.timezone');
        $rules = [];
        foreach ($terms['tiers'] as $tier) {
            $hours = $tier['hours_before_check_in'];
            $period = $hours % 24 === 0
                ? ($hours / 24).' '.($hours === 24 ? 'day' : 'days')
                : $hours.' hours';
            $rules[] = [
                'percentage' => $tier['refund_percentage'],
                'condition' => $hours > 0 ? 'At least '.$period.' before check-in' : 'Before check-in',
                'text' => $tier['refund_percentage'].'% refund '.($hours > 0
                    ? 'at least '.$period.' before check-in.'
                    : 'before check-in.'),
                'deadline' => $arrival && $hours > 0
                    ? $arrival->subHours($hours)->setTimezone($timezone)->format('M j, Y, g:i A').' ('.$timezone.')'
                    : null,
            ];
        }
        $rules[] = [
            'percentage' => $terms['otherwise_refund_percentage'],
            'condition' => 'Later cancellations, before check-in',
            'text' => $terms['otherwise_refund_percentage'].'% refund for later cancellations.',
            'deadline' => null,
        ];

        return [
            'label' => $terms['label'],
            'rules' => $rules,
            'legacy' => ($terms['source'] ?? null) === 'legacy_default',
            'check_in_at' => $arrival ? $arrival->setTimezone($timezone)->format('M j, Y, g:i A').' ('.$timezone.')' : null,
        ];
    }
}
