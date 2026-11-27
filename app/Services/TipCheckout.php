<?php

namespace App\Services;

use App\Models\Tip;
use Stripe\Checkout\Session;
use Stripe\StripeClient;

class TipCheckout
{
    /**
     * Tags our sessions in the Stripe Dashboard (fixed label + 8 random letters).
     */
    public const INTEGRATION_IDENTIFIER = 'qr-tips-checkout-kqzmtrwa';

    /**
     * Stripe accepts 30 minutes minimum; one more absorbs request latency.
     * Keeps abandoned tips from staying pending for the default 24 hours.
     */
    public const EXPIRES_AFTER_MINUTES = 31;

    public function __construct(private StripeClient $stripe) {}

    /**
     * Create the Checkout Session for a pending tip. The amount always comes from the
     * stored tip, never from the browser.
     */
    public function createSession(Tip $tip): Session
    {
        $tip->loadMissing(['establishment', 'employee', 'qrCode']);

        $description = $tip->employee
            ? 'Pour '.$tip->employee->name
            : 'Cagnotte commune';

        $metadata = ['tip_id' => (string) $tip->id];

        return $this->stripe->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $tip->currency,
                    'unit_amount' => $tip->amount,
                    'product_data' => [
                        'name' => 'Pourboire · '.$tip->establishment->name,
                        'description' => $description,
                    ],
                ],
            ]],
            'client_reference_id' => (string) $tip->id,
            'metadata' => $metadata,
            'payment_intent_data' => [
                'description' => 'Pourboire #'.$tip->id.' · '.$description,
                'metadata' => $metadata,
            ],
            'submit_type' => 'donate',
            'locale' => 'fr',
            'expires_at' => now()->addMinutes(self::EXPIRES_AFTER_MINUTES)->getTimestamp(),
            'success_url' => route('tips.success').'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('tips.cancelled', $tip->qrCode->token),
            'integration_identifier' => self::INTEGRATION_IDENTIFIER,
        ], [
            'idempotency_key' => 'tip-'.$tip->id.'-checkout',
        ]);
    }
}
