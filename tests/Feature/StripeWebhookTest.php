<?php

use App\Enums\TipStatus;
use App\Models\Establishment;
use App\Models\StripeEvent;
use App\Models\Tip;
use Illuminate\Support\Facades\Log;
use Tests\Support\FakeStripeHttpClient;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create();
});

/**
 * @return array<string, mixed>
 */
function checkoutSession(Tip $tip, string $paymentStatus = 'paid'): array
{
    return [
        'id' => $tip->stripe_checkout_session_id,
        'object' => 'checkout.session',
        'payment_status' => $paymentStatus,
        'payment_intent' => 'pi_test_paid',
        'metadata' => ['tip_id' => (string) $tip->id],
    ];
}

/**
 * @return array<string, mixed>
 */
function refundedCharge(string $paymentIntentId, bool $fullyRefunded = true): array
{
    return [
        'id' => 'ch_test_1',
        'object' => 'charge',
        'payment_intent' => $paymentIntentId,
        'refunded' => $fullyRefunded,
        'amount_refunded' => $fullyRefunded ? 500 : 100,
    ];
}

it('marks the tip as paid when the checkout session is completed and paid', function () {
    $this->freezeSecond();
    $tip = Tip::factory()->for($this->establishment)->withCheckoutSession()->create();

    postStripeEvent('checkout.session.completed', checkoutSession($tip))->assertOk();

    expect($tip->refresh())
        ->status->toBe(TipStatus::Paid)
        ->stripe_payment_intent_id->toBe('pi_test_paid')
        ->paid_at->toEqual(now());
    expect(StripeEvent::sole())
        ->stripe_event_id->toBe('evt_test_1')
        ->type->toBe('checkout.session.completed');
});

it('rejects and logs an event with an invalid signature', function () {
    Log::spy();
    $tip = Tip::factory()->for($this->establishment)->withCheckoutSession()->create();

    postStripeEvent('checkout.session.completed', checkoutSession($tip), secret: 'whsec_wrong')
        ->assertBadRequest();

    expect($tip->refresh()->status)->toBe(TipStatus::Pending)
        ->and(StripeEvent::count())->toBe(0);
    Log::shouldHaveReceived('warning')->once()->withArgs(
        fn (string $message) => str_contains($message, 'Stripe webhook rejected'),
    );
});

it('rejects a request without a signature', function () {
    $this->postJson(route('stripe.webhook'), ['id' => 'evt_test_1', 'type' => 'checkout.session.completed'])
        ->assertBadRequest();

    expect(StripeEvent::count())->toBe(0);
});

it('refuses every event when the webhook secret is not configured', function () {
    config(['services.stripe.webhook_secret' => '']);
    $tip = Tip::factory()->for($this->establishment)->withCheckoutSession()->create();

    postStripeEvent('checkout.session.completed', checkoutSession($tip), secret: '')
        ->assertServerError();

    expect($tip->refresh()->status)->toBe(TipStatus::Pending);
});

it('processes a duplicated event only once', function () {
    $tip = Tip::factory()->for($this->establishment)->withCheckoutSession()->create();

    postStripeEvent('checkout.session.completed', checkoutSession($tip))->assertOk();
    $paidAt = $tip->refresh()->paid_at;

    $this->travel(5)->minutes();
    postStripeEvent('checkout.session.completed', checkoutSession($tip))->assertOk();

    expect(StripeEvent::count())->toBe(1)
        ->and($tip->refresh()->paid_at)->toEqual($paidAt);
});

it('acknowledges and records an unknown event without touching tips', function () {
    $tip = Tip::factory()->for($this->establishment)->withCheckoutSession()->create();

    postStripeEvent('customer.created', ['id' => 'cus_test_1', 'object' => 'customer'])->assertOk();

    expect($tip->refresh()->status)->toBe(TipStatus::Pending)
        ->and(StripeEvent::sole()->type)->toBe('customer.created');
});

it('keeps a tip pending while a delayed payment is not confirmed', function () {
    $tip = Tip::factory()->for($this->establishment)->withCheckoutSession()->create();

    postStripeEvent('checkout.session.completed', checkoutSession($tip, 'unpaid'))->assertOk();

    expect($tip->refresh())
        ->status->toBe(TipStatus::Pending)
        ->stripe_payment_intent_id->toBe('pi_test_paid')
        ->paid_at->toBeNull();
});

it('marks a delayed payment as paid or failed', function (string $type, TipStatus $expected) {
    $tip = Tip::factory()->for($this->establishment)->withCheckoutSession()->create();

    postStripeEvent($type, checkoutSession($tip))->assertOk();

    expect($tip->refresh()->status)->toBe($expected);
})->with([
    'succeeded' => ['checkout.session.async_payment_succeeded', TipStatus::Paid],
    'failed' => ['checkout.session.async_payment_failed', TipStatus::Failed],
]);

it('marks the tip as expired when the session expires', function () {
    $tip = Tip::factory()->for($this->establishment)->withCheckoutSession()->create();

    postStripeEvent('checkout.session.expired', checkoutSession($tip, 'unpaid'))->assertOk();

    expect($tip->refresh()->status)->toBe(TipStatus::Expired);
});

it('marks a paid tip as refunded on a full refund', function () {
    $this->freezeSecond();
    $tip = Tip::factory()->for($this->establishment)->paid()->create();

    postStripeEvent('charge.refunded', refundedCharge($tip->stripe_payment_intent_id))->assertOk();

    expect($tip->refresh())
        ->status->toBe(TipStatus::Refunded)
        ->refunded_at->toEqual(now());
});

it('ignores a partial refund', function () {
    $tip = Tip::factory()->for($this->establishment)->paid()->create();

    postStripeEvent('charge.refunded', refundedCharge($tip->stripe_payment_intent_id, fullyRefunded: false))->assertOk();

    expect($tip->refresh()->status)->toBe(TipStatus::Paid);
});

it('never moves a refunded tip back to paid', function () {
    $tip = Tip::factory()->for($this->establishment)->paid()->create([
        'status' => TipStatus::Refunded,
        'refunded_at' => now(),
    ]);

    postStripeEvent('checkout.session.completed', checkoutSession($tip))->assertOk();

    expect($tip->refresh()->status)->toBe(TipStatus::Refunded);
});

it('asks Stripe to retry a refund that arrives before the payment confirmation', function () {
    $tip = Tip::factory()->for($this->establishment)->withCheckoutSession()->create();
    FakeStripeHttpClient::install()->stub('GET', '/v1/payment_intents/pi_test_early', [
        'id' => 'pi_test_early',
        'object' => 'payment_intent',
        'metadata' => ['tip_id' => (string) $tip->id],
    ]);

    postStripeEvent('charge.refunded', refundedCharge('pi_test_early'))->assertServerError();

    expect($tip->refresh()->status)->toBe(TipStatus::Pending)
        ->and(StripeEvent::count())->toBe(0);
});
