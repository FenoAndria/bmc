<?php

namespace App\Http\Controllers;

use App\Enums\TipStatus;
use App\Models\StripeEvent;
use App\Models\Tip;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Stripe\Charge;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function __construct(private StripeClient $stripe) {}

    public function __invoke(Request $request): Response
    {
        $secret = (string) config('services.stripe.webhook_secret');

        // An empty secret would let anyone sign a forged event.
        abort_if($secret === '', 500, 'Stripe webhook secret is not configured.');

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
            );
        } catch (UnexpectedValueException|SignatureVerificationException $exception) {
            // Usually a stale STRIPE_WEBHOOK_SECRET: make it visible instead of failing silently.
            Log::warning('Stripe webhook rejected: invalid payload or signature.', ['error' => $exception->getMessage()]);

            return response('Invalid payload or signature.', 400);
        }

        if (StripeEvent::where('stripe_event_id', $event->id)->exists()) {
            return response('Event already processed.');
        }

        try {
            // Recording the event and applying it in one transaction: if handling fails,
            // nothing is stored and Stripe retries the delivery.
            DB::transaction(function () use ($event) {
                StripeEvent::create([
                    'stripe_event_id' => $event->id,
                    'type' => $event->type,
                    'processed_at' => now(),
                ]);

                $this->handle($event);
            });
        } catch (UniqueConstraintViolationException) {
            return response('Event already processed.');
        }

        return response('OK');
    }

    private function handle(Event $event): void
    {
        $object = $event->data->object;

        if ($object instanceof Session) {
            match ($event->type) {
                'checkout.session.completed' => $this->checkoutCompleted($object),
                'checkout.session.async_payment_succeeded' => $this->markPaid($object),
                'checkout.session.async_payment_failed' => $this->findTipForSession($object)?->transitionTo(TipStatus::Failed),
                'checkout.session.expired' => $this->findTipForSession($object)?->transitionTo(TipStatus::Expired),
                default => null,
            };
        }

        if ($object instanceof Charge && $event->type === 'charge.refunded') {
            $this->chargeRefunded($object);
        }
    }

    /**
     * With a delayed payment method (bank debit…), the session completes while still unpaid:
     * the tip stays pending until checkout.session.async_payment_succeeded or _failed.
     */
    private function checkoutCompleted(Session $session): void
    {
        if ($session->payment_status === 'paid') {
            $this->markPaid($session);

            return;
        }

        $this->findTipForSession($session)?->forceFill([
            'stripe_payment_intent_id' => $session->payment_intent,
        ])->save();
    }

    private function markPaid(Session $session): void
    {
        $this->findTipForSession($session)?->transitionTo(TipStatus::Paid, [
            'stripe_payment_intent_id' => $session->payment_intent,
            'paid_at' => now(),
        ]);
    }

    /**
     * Only a full refund moves the tip to refunded (partial refunds are out of scope).
     */
    private function chargeRefunded(Charge $charge): void
    {
        if (! $charge->refunded || ! $charge->payment_intent) {
            return;
        }

        $paymentIntentId = (string) $charge->payment_intent;

        $tip = Tip::query()->where('stripe_payment_intent_id', $paymentIntentId)->lockForUpdate()->first()
            ?? $this->findTipFromPaymentIntent($paymentIntentId);

        if (! $tip) {
            return;
        }

        if ($tip->status === TipStatus::Pending) {
            // checkout.session.completed has not been processed yet: fail so Stripe retries later.
            throw new RuntimeException("Tip {$tip->id} refunded before being marked as paid.");
        }

        $tip->transitionTo(TipStatus::Refunded, ['refunded_at' => now()]);
    }

    private function findTipForSession(Session $session): ?Tip
    {
        $tipId = $session->metadata['tip_id'] ?? null;

        return Tip::query()
            ->where('stripe_checkout_session_id', $session->id)
            ->when($tipId, fn ($query) => $query->orWhere('id', $tipId))
            ->lockForUpdate()
            ->first();
    }

    /**
     * Events can arrive out of order: if the refund comes before the payment intent was
     * stored on the tip, the tip id is read from the payment intent metadata.
     */
    private function findTipFromPaymentIntent(string $paymentIntentId): ?Tip
    {
        $tipId = $this->stripe->paymentIntents->retrieve($paymentIntentId)->metadata['tip_id'] ?? null;

        return $tipId ? Tip::query()->whereKey($tipId)->lockForUpdate()->first() : null;
    }
}
