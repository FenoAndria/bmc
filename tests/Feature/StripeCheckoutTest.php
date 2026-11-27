<?php

use App\Enums\TipStatus;
use App\Models\Employee;
use App\Models\Establishment;
use App\Models\QrCode;
use App\Models\Tip;
use Illuminate\Support\Facades\Exceptions;
use Tests\Support\FakeStripeHttpClient;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create(['name' => 'Café des Arts']);
    $this->qrCode = QrCode::factory()->for($this->establishment)->create();
});

it('creates a Checkout Session from the stored tip and redirects to it', function () {
    $this->freezeTime();
    $stripe = fakeStripeCheckout();
    $employee = Employee::factory()->for($this->establishment)->create(['name' => 'Camille']);

    $this->post(route('tips.store', $this->qrCode->token), ['amount' => 750, 'employee_id' => $employee->id])
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

    $tip = Tip::sole();
    $request = $stripe->requests[0];
    $params = $request['params'];

    expect($tip->stripe_checkout_session_id)->toBe('cs_test_1')
        ->and($tip->status)->toBe(TipStatus::Pending)
        ->and($params['mode'])->toBe('payment')
        ->and($params['line_items'][0]['price_data'])->toMatchArray([
            'currency' => 'eur',
            'unit_amount' => 750,
        ])
        ->and($params['line_items'][0]['price_data']['product_data']['description'])->toBe('Pour Camille')
        ->and($params['metadata'])->toBe(['tip_id' => (string) $tip->id])
        ->and($params['payment_intent_data']['metadata'])->toBe(['tip_id' => (string) $tip->id])
        ->and($params['expires_at'])->toBe(now()->addMinutes(31)->getTimestamp())
        ->and($params['success_url'])->toBe(route('tips.success').'?session_id={CHECKOUT_SESSION_ID}')
        ->and($params['cancel_url'])->toBe(route('tips.cancelled', $this->qrCode->token))
        ->and($params)->not->toHaveKey('payment_method_types')
        ->and($request['headers'])->toContain('Idempotency-Key: tip-'.$tip->id.'-checkout');
});

it('redirects Inertia visits to Checkout with an external location', function () {
    fakeStripeCheckout();

    $this->post(route('tips.store', $this->qrCode->token), ['amount' => 500], ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', 'https://checkout.stripe.com/c/pay/cs_test_1');
});

it('marks the tip as failed and shows an error when Stripe is unavailable', function () {
    Exceptions::fake();
    FakeStripeHttpClient::install()->stub('POST', '/v1/checkout/sessions', [
        'error' => ['type' => 'api_error', 'message' => 'Stripe is down'],
    ], 500);

    $this->from(route('tips.create', $this->qrCode->token))
        ->post(route('tips.store', $this->qrCode->token), ['amount' => 500])
        ->assertRedirect(route('tips.create', $this->qrCode->token))
        ->assertSessionHasErrors('payment');

    expect(Tip::sole()->status)->toBe(TipStatus::Failed);
    Exceptions::assertReportedCount(1);
});
