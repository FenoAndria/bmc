<?php

namespace App\Http\Controllers;

use App\Enums\TipStatus;
use App\Models\Tip;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;

class TipRefundController extends Controller
{
    /**
     * Ask Stripe for a full refund. The tip only becomes "refunded" when the
     * charge.refunded webhook confirms it.
     */
    public function __invoke(Tip $tip, StripeClient $stripe): RedirectResponse
    {
        if ($tip->status !== TipStatus::Paid || $tip->stripe_payment_intent_id === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Seul un pourboire payé peut être remboursé.']);

            return back();
        }

        try {
            $stripe->refunds->create(
                ['payment_intent' => $tip->stripe_payment_intent_id],
                ['idempotency_key' => 'tip-'.$tip->id.'-refund'],
            );
        } catch (ApiErrorException $exception) {
            report($exception);
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Stripe a refusé le remboursement : '.$exception->getMessage()]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Remboursement demandé. Le statut passera à « Remboursé » dès la confirmation de Stripe.',
        ]);

        return back();
    }
}
