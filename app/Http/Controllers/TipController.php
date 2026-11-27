<?php

namespace App\Http\Controllers;

use App\Models\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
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
            return Inertia::render('tip/Unavailable')
                ->toResponse($request)
                ->setStatusCode(404);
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

    public function store(Request $request, string $token): RedirectResponse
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

        // Step 4 replaces this with a redirect to Stripe Checkout.
        Inertia::flash('tip', ['amount' => $tip->amount]);

        return to_route('tips.create', $qrCode->token);
    }

    private function findActiveQrCode(string $token): ?QrCode
    {
        return QrCode::query()
            ->where('token', $token)
            ->where('is_active', true)
            ->first();
    }
}
