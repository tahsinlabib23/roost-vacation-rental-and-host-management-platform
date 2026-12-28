<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class AndroidSmsGateway
{
    public function isConfigured(): bool
    {
        $config = config('verification.sms_gateway');
        $url = (string) $config['url'];

        return (bool) $config['enabled']
            && filled($config['username']) && filled($config['password'])
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && ! parse_url($url, PHP_URL_USER) && ! parse_url($url, PHP_URL_PASS)
            && ! parse_url($url, PHP_URL_QUERY) && ! parse_url($url, PHP_URL_FRAGMENT)
            && (parse_url($url, PHP_URL_SCHEME) === 'https'
                || (app()->environment(['local', 'testing']) && parse_url($url, PHP_URL_SCHEME) === 'http'));
    }

    public function sendCode(string $phoneNumber, string $code, string $messageId): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('SMS verification is temporarily unavailable. Please try again later.');
        }
        $config = config('verification.sms_gateway');
        $minutes = (int) config('verification.phone.expiry_minutes');
        $payload = [
            'id' => $messageId,
            'textMessage' => ['text' => "Roost verification code: {$code}. Expires in {$minutes} minutes. Do not share this code."],
            'phoneNumbers' => [$phoneNumber],
            'ttl' => $minutes * 60,
        ];
        if (filled($config['sim_number'])) {
            $payload['simNumber'] = (int) $config['sim_number'];
        }

        try {
            // No automatic retries: a timed-out request may already have queued an SMS.
            $response = Http::acceptJson()->asJson()
                ->withBasicAuth($config['username'], $config['password'])
                ->connectTimeout(3)->timeout(10)->withoutRedirecting()
                ->post(rtrim($config['url'], '/').'/message', $payload);
            $id = $response->json('id');
            if (! $response->successful() || ! is_string($id) || $id === '' || strlen($id) > 255
                || in_array($response->json('state'), ['Failed', 'Cancelled'], true)) {
                throw new RuntimeException('Gateway did not accept the SMS.');
            }

            return $id;
        } catch (Throwable $exception) {
            // Do not expose credentials, request bodies, codes, or raw gateway errors.
            throw new RuntimeException('We could not request your SMS code. Please wait a minute and try again.');
        }
    }
}
