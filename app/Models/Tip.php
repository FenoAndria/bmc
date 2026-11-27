<?php

namespace App\Models;

use App\Enums\TipStatus;
use Database\Factories\TipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $establishment_id
 * @property int $qr_code_id
 * @property int|null $employee_id
 * @property int $amount Amount in cents.
 * @property string $currency
 * @property string|null $message
 * @property int|null $rating
 * @property TipStatus $status
 * @property string|null $stripe_checkout_session_id
 * @property string|null $stripe_payment_intent_id
 * @property Carbon|null $paid_at
 * @property Carbon|null $refunded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['qr_code_id', 'employee_id', 'amount', 'currency', 'message', 'rating'])]
class Tip extends Model
{
    /** @use HasFactory<TipFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'currency' => 'eur',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'rating' => 'integer',
            'status' => TipStatus::class,
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /**
     * Move the tip to a new status, ignoring any backward or repeated transition.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function transitionTo(TipStatus $status, array $attributes = []): bool
    {
        if (! $this->status->canTransitionTo($status)) {
            return false;
        }

        $this->forceFill([...$attributes, 'status' => $status])->save();

        return true;
    }

    /**
     * @return BelongsTo<Establishment, $this>
     */
    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    /**
     * @return BelongsTo<QrCode, $this>
     */
    public function qrCode(): BelongsTo
    {
        return $this->belongsTo(QrCode::class);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
