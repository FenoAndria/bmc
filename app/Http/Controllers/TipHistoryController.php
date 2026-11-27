<?php

namespace App\Http\Controllers;

use App\Enums\TipStatus;
use App\Models\Establishment;
use App\Models\Tip;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TipHistoryController extends Controller
{
    public const PERIODS = ['today', 'week', 'month', 'all', 'custom'];

    public function __invoke(Request $request): Response
    {
        $establishment = Establishment::current();

        $filters = $request->validate([
            'period' => ['nullable', Rule::in(self::PERIODS)],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
            'employee' => ['nullable', Rule::in(['pot', ...$establishment->employees()->pluck('id')->map(fn (int $id) => (string) $id)])],
            'status' => ['nullable', Rule::enum(TipStatus::class)],
        ]);

        $filters = [
            'period' => $filters['period'] ?? 'month',
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
            'employee' => $filters['employee'] ?? null,
            'status' => $filters['status'] ?? null,
        ];

        $tips = $establishment->tips()
            ->with(['employee:id,name', 'qrCode:id,label'])
            ->tap(fn (Builder $query) => $this->applyPeriod($query, $filters))
            ->when($filters['employee'] === 'pot', fn (Builder $query) => $query->whereNull('employee_id'))
            ->when(is_numeric($filters['employee']), fn (Builder $query) => $query->where('employee_id', (int) $filters['employee']))
            ->when($filters['status'], fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Tip $tip) => [
                'id' => $tip->id,
                'created_at' => $tip->created_at?->toIso8601String(),
                'paid_at' => $tip->paid_at?->toIso8601String(),
                'amount' => $tip->amount,
                'status' => $tip->status->value,
                'status_label' => $tip->status->label(),
                'employee' => $tip->employee?->name,
                'qr_code' => $tip->qrCode->label,
                'rating' => $tip->rating,
                'message' => $tip->message,
                'can_refund' => $tip->status === TipStatus::Paid && $tip->stripe_payment_intent_id !== null,
            ]);

        return Inertia::render('tips/Index', [
            'tips' => $tips,
            'filters' => $filters,
            'employees' => $establishment->employees()->orderBy('name')->get(['id', 'name']),
            'statuses' => collect(TipStatus::cases())->map(fn (TipStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ]),
        ]);
    }

    /**
     * Filter on the date the tip was left (created_at): unpaid tips have no paid_at.
     *
     * @param  Builder<Tip>  $query
     * @param  array{period: string, from: string|null, to: string|null}  $filters
     */
    private function applyPeriod(Builder $query, array $filters): void
    {
        [$start, $end] = match ($filters['period']) {
            'today' => [now()->startOfDay(), null],
            'week' => [now()->startOfWeek(CarbonInterface::MONDAY), null],
            'month' => [now()->startOfMonth(), null],
            'custom' => [
                CarbonImmutable::parse($filters['from'])->startOfDay(),
                CarbonImmutable::parse($filters['to'])->endOfDay(),
            ],
            default => [null, null],
        };

        $query->when($start, fn (Builder $query) => $query->where('created_at', '>=', $start))
            ->when($end, fn (Builder $query) => $query->where('created_at', '<=', $end));
    }
}
