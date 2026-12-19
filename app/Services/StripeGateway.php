<?php

namespace App\Services;

use Stripe\Checkout\Session;
use Stripe\Stripe;
use Stripe\Webhook;

/**
 * Thin wrapper around the Stripe SDK so payment verification can be
 * faked in tests and every entry point shares one configuration path.
 */
class StripeGateway
{
    public function secret(): ?string
    {
        $secret = config('services.stripe.secret') ?: env('STRIPE_SECRET');
        if (!$secret || str_contains($secret, 'your_') || str_ends_with($secret, '_key')) {
            return null;
        }
        return $secret;
    }

    public function webhookSecret(): ?string
    {
        $secret = config('services.stripe.webhook_secret') ?: env('STRIPE_WEBHOOK_SECRET');
        return $secret ?: null;
    }

    public function isConfigured(): bool
    {
        return $this->secret() !== null;
    }

    public function createCheckoutSession(array $params): Session
    {
        Stripe::setApiKey($this->secret());
        return Session::create($params);
    }

    public function retrieveSession(string $sessionId): Session
    {
        Stripe::setApiKey($this->secret());
        return Session::retrieve($sessionId);
    }

    public function constructWebhookEvent(string $payload, ?string $signature): \Stripe\Event
    {
        return Webhook::constructEvent($payload, $signature, $this->webhookSecret());
    }
}
