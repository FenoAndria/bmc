<?php

namespace App\Http\Controllers;

use App\Enums\TipStatus;
use App\Models\Establishment;
use App\Models\Tip;
use Carbon\CarbonInterface;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Totals of paid tips (refunded ones excluded), by calendar period in Europe/Paris,
     * independent of the filters of the tip list.
     */
    public function __invoke(): Response
    {
        $establishment = Establishment::current();

        $periods = [
            'today' => now()->startOfDay(),
            'week' => now()->startOfWeek(CarbonInterface::MONDAY),
            'month' => now()->startOfMonth(),
        ];

        $select = [];
        $bindings = [];

        foreach ($periods as $key => $start) {
            $select[] = "COALESCE(SUM(CASE WHEN paid_at >= ? THEN amount ELSE 0 END), 0) AS {$key}_amount";
            $select[] = "COUNT(CASE WHEN paid_at >= ? THEN 1 END) AS {$key}_count";
            array_push($bindings, $start, $start);
        }

        $row = $establishment->tips()
            ->where('status', TipStatus::Paid)
            ->selectRaw(implode(', ', $select), $bindings)
            ->toBase()
            ->first();

        $totals = collect(array_keys($periods))->mapWithKeys(fn (string $key) => [$key => [
            'amount' => (int) $row->{"{$key}_amount"},
            'count' => (int) $row->{"{$key}_count"},
        ]]);

        return Inertia::render('Dashboard', [
            'totals' => $totals,
            'byEmployee' => $this->totalsByEmployee($establishment, $periods['month']),
            'recent' => $establishment->tips()
                ->with('employee:id,name')
                ->where('status', TipStatus::Paid)
                ->latest('paid_at')
                ->limit(5)
                ->get()
                ->map(fn (Tip $tip) => [
                    'id' => $tip->id,
                    'amount' => $tip->amount,
                    'employee' => $tip->employee?->name,
                    'message' => $tip->message,
                    'rating' => $tip->rating,
                    'paid_at' => $tip->paid_at?->toIso8601String(),
                ]),
        ]);
    }

    /**
     * Paid totals per recipient for the current month and since the beginning,
     * the common pot (no employee) included.
     *
     * @return list<array{employee_id: int|null, name: string, is_active: bool, month: int, all_time: int}>
     */
    private function totalsByEmployee(Establishment $establishment, CarbonInterface $monthStart): array
    {
        $sums = $establishment->tips()
            ->where('status', TipStatus::Paid)
            ->groupBy('employee_id')
            ->select('employee_id')
            ->selectRaw('COALESCE(SUM(CASE WHEN paid_at >= ? THEN amount ELSE 0 END), 0) AS month', [$monthStart])
            ->selectRaw('SUM(amount) AS all_time')
            ->toBase()
            ->get()
            ->keyBy(fn (object $row): string => (string) ($row->employee_id ?? 'pot'));

        $rows = $establishment->employees()
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active'])
            ->map(fn ($employee) => [
                'employee_id' => $employee->id,
                'name' => $employee->name,
                'is_active' => $employee->is_active,
                'month' => (int) ($sums->get((string) $employee->id)->month ?? 0),
                'all_time' => (int) ($sums->get((string) $employee->id)->all_time ?? 0),
            ]);

        return [
            [
                'employee_id' => null,
                'name' => 'Cagnotte commune',
                'is_active' => true,
                'month' => (int) ($sums->get('pot')->month ?? 0),
                'all_time' => (int) ($sums->get('pot')->all_time ?? 0),
            ],
            ...$rows->all(),
        ];
    }
}
