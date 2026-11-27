<?php

use App\Enums\TipStatus;
use App\Models\Establishment;
use App\Models\Tip;
use App\Models\User;
use Illuminate\Support\Facades\Exceptions;
use Tests\Support\FakeStripeHttpClient;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create();
    $this->actingAs(User::factory()->create());
});

it('asks Stripe for a full refund and waits for the webhook to change the status', function () {
    $stripe = FakeStripeHttpClient::install()->stub('POST', '/v1/refunds', [
        'id' => 're_test_1',
        'object' => 'refund',
        'status' => 'succeeded',
    ]);
    $tip = Tip::factory()->for($this->establishment)->paid()->create();

    $this->from(route('tips.index'))
        ->post(route('tips.refund', $tip))
        ->assertRedirect(route('tips.index'));

    expect($stripe->requests)->toHaveCount(1)
        ->and($stripe->requests[0]['params'])->toBe(['payment_intent' => $tip->stripe_payment_intent_id])
        ->and($stripe->requests[0]['headers'])->toContain('Idempotency-Key: tip-'.$tip->id.'-refund')
        ->and($tip->refresh()->status)->toBe(TipStatus::Paid);
});

it('does not call Stripe for a tip that is not paid', function (TipStatus $status) {
    $stripe = FakeStripeHttpClient::install();
    $tip = Tip::factory()->for($this->establishment)->paid()->create(['status' => $status]);

    $this->post(route('tips.refund', $tip))->assertRedirect();

    expect($stripe->requests)->toBeEmpty();
})->with([TipStatus::Pending, TipStatus::Refunded, TipStatus::Expired]);

it('reports a refund refused by Stripe', function () {
    Exceptions::fake();
    FakeStripeHttpClient::install()->stub('POST', '/v1/refunds', [
        'error' => ['type' => 'invalid_request_error', 'code' => 'charge_already_refunded', 'message' => 'Charge has already been refunded.'],
    ], 400);
    $tip = Tip::factory()->for($this->establishment)->paid()->create();

    $this->post(route('tips.refund', $tip))->assertRedirect();

    expect($tip->refresh()->status)->toBe(TipStatus::Paid);
    Exceptions::assertReportedCount(1);
});

it('redirects guests to the login page', function () {
    auth()->logout();
    $tip = Tip::factory()->for($this->establishment)->paid()->create();

    $this->post(route('tips.refund', $tip))->assertRedirect(route('login'));
});
