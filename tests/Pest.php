<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Support\FakeStripeHttpClient;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->afterEach(fn () => FakeStripeHttpClient::uninstall())
    ->in('Feature');

/**
 * Stub the Checkout Session creation (sessions cs_test_1, cs_test_2…) and return the
 * fake client to inspect the requests.
 */
function fakeStripeCheckout(): FakeStripeHttpClient
{
    return FakeStripeHttpClient::install()->stub('POST', '/v1/checkout/sessions', fn (int $call) => [
        'id' => 'cs_test_'.$call,
        'object' => 'checkout.session',
        'url' => 'https://checkout.stripe.com/c/pay/cs_test_'.$call,
    ]);
}

/**
 * Send a webhook signed like Stripe does (t=timestamp, v1=HMAC-SHA256 of "timestamp.payload").
 *
 * @param  array<string, mixed>  $object
 */
function postStripeEvent(string $type, array $object, string $eventId = 'evt_test_1', ?string $secret = null): TestResponse
{
    $payload = json_encode([
        'id' => $eventId,
        'object' => 'event',
        'type' => $type,
        'data' => ['object' => $object],
    ]);

    $timestamp = time();
    $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret ?? config('services.stripe.webhook_secret'));

    return test()->call('POST', route('stripe.webhook'), server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ], content: $payload);
}
