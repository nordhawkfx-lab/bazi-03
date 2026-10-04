<?php

declare(strict_types=1);

namespace App\Email;

use App\Http\Response;
use Resend\WebhookSignature;
use Throwable;

final class ResendWebhookController
{
    public function __construct(
        private readonly EmailLogRepository $logs,
        private readonly string $signingSecret
    ) {
    }

    /** @param array<string, string> $headers */
    public function handle(string $method, string $rawBody, array $headers): Response
    {
        if ($method !== 'POST') {
            return Response::json(['error' => 'Method not allowed'], 405, ['Allow' => 'POST']);
        }
        if ($this->signingSecret === '') {
            return Response::json(['error' => 'Webhook belum dikonfigurasi'], 503);
        }

        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower($name)] = $value;
        }

        try {
            // SDK v0.21 meneruskan null secara eksplisit ke parameter int; beri toleransi tetap.
            WebhookSignature::verify($rawBody, $normalized, $this->signingSecret, 300);
        } catch (Throwable) {
            return Response::json(['error' => 'Invalid webhook signature'], 401);
        }

        try {
            $payload = json_decode($rawBody, true, 32, JSON_THROW_ON_ERROR);
            $type = (string)($payload['type'] ?? '');
            $providerId = (string)($payload['data']['email_id'] ?? '');
            if ($providerId !== '' && str_starts_with($type, 'email.')) {
                $error = $this->safeProviderError($payload);
                $this->logs->applyProviderEvent(
                    $providerId,
                    $type,
                    (string)($payload['created_at'] ?? ''),
                    $normalized['svix-id'] ?? null,
                    $error
                );
            }
            return Response::json(['ok' => true]);
        } catch (Throwable) {
            // Status non-2xx membuat Resend mencoba ulang webhook.
            return Response::json(['error' => 'Webhook processing failed'], 500);
        }
    }

    /** @param array<string, mixed> $payload */
    private function safeProviderError(array $payload): ?string
    {
        $type = (string)($payload['type'] ?? '');
        if (!in_array($type, ['email.bounced', 'email.failed', 'email.suppressed', 'email.complained'], true)) {
            return null;
        }
        $message = $payload['data']['bounce']['message'] ?? $payload['data']['failed']['reason'] ?? null;
        return is_string($message) && $message !== '' ? $message : 'Pengiriman tidak berhasil menurut Resend.';
    }
}
