<?php

namespace App\Http\Controllers;

use App\Enums\TipStatus;
use App\Models\QrCode;
use App\Models\Tip;
use App\Services\TipCheckout;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\HttpFoundation\Response;

class TipController extends Controller
{
    /** Preset amounts offered to the customer, in cents. */
    public const PRESET_AMOUNTS = [200, 500, 1000];

    public const MIN_AMOUNT = 100;

    public const MAX_AMOUNT = 20000;

    public function create(Request $request, string $token): Response
    {
        $qrCode = $this->findActiveQrCode($token);

        if (! $qrCode) {
            return $this->unavailable($request);
        }

        $establishment = $qrCode->establishment;

        return Inertia::render('tip/Create', [
            'token' => $qrCode->token,
            'establishment' => $establishment->name,
            'label' => $qrCode->label,
            'employees' => $establishment->employees()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
            'presetAmounts' => self::PRESET_AMOUNTS,
            'minAmount' => self::MIN_AMOUNT,
            'maxAmount' => self::MAX_AMOUNT,
        ])->toResponse($request);
    }

    public function store(Request $request, string $token, TipCheckout $checkout): Response
    {
        $qrCode = $this->findActiveQrCode($token);

        abort_if($qrCode === null, 404);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'between:'.self::MIN_AMOUNT.','.self::MAX_AMOUNT],
            'employee_id' => [
                'nullable',
                'integer',
                Rule::exists('employees', 'id')
                    ->where('establishment_id', $qrCode->establishment_id)
                    ->where('is_active', true),
            ],
            'message' => ['nullable', 'string', 'max:280'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ], [
            'amount.between' => 'Le montant doit être compris entre 1 € et 200 €.',
            'employee_id.exists' => 'Cet employé n’est pas disponible.',
        ]);

        $tip = $qrCode->establishment->tips()->create([
            ...$validated,
            'qr_code_id' => $qrCode->id,
            'currency' => 'eur',
        ]);

        try {
            $session = $checkout->createSession($tip);
        } catch (ApiErrorException $exception) {
            report($exception);
            $tip->transitionTo(TipStatus::Failed);

            return back()->withErrors([
                'payment' => 'Le paiement est momentanément indisponible. Réessayez dans un instant.',
            ]);
        }

        $tip->forceFill(['stripe_checkout_session_id' => $session->id])->save();

        return Inertia::location($session->url);
    }

    /**
     * Landing page after Checkout. It only displays the tip status:
     * the webhook is what marks the tip as paid.
     */
    public function success(Request $request): Response
    {
        $sessionId = $request->string('session_id')->toString();

        $tip = $sessionId === ''
            ? null
            : Tip::query()->where('stripe_checkout_session_id', $sessionId)->first();

        if (! $tip) {
            return $this->unavailable($request);
        }

        $tip->load(['establishment', 'employee', 'qrCode']);

        return Inertia::render('tip/Success', [
            'tip' => [
                'status' => $tip->status->value,
                'amount' => $tip->amount,
                'employee' => $tip->employee?->name,
            ],
            'establishment' => $tip->establishment->name,
            'thankYouMessage' => $tip->establishment->thank_you_message,
            'token' => $tip->qrCode->is_active ? $tip->qrCode->token : null,
        ])->toResponse($request);
    }

    public function cancelled(Request $request, string $token): Response
    {
        $qrCode = $this->findActiveQrCode($token);

        if (! $qrCode) {
            return $this->unavailable($request);
        }

        return Inertia::render('tip/Cancelled', [
            'token' => $qrCode->token,
            'establishment' => $qrCode->establishment->name,
        ])->toResponse($request);
    }

    private function findActiveQrCode(string $token): ?QrCode
    {
        return QrCode::query()
            ->where('token', $token)
            ->where('is_active', true)
            ->first();
    }

    private function unavailable(Request $request): Response
    {
        return Inertia::render('tip/Unavailable')
            ->toResponse($request)
            ->setStatusCode(404);
    }
}
