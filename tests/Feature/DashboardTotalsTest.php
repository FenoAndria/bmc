<?php

use App\Enums\TipStatus;
use App\Models\Employee;
use App\Models\Establishment;
use App\Models\Tip;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create();
    $this->actingAs(User::factory()->create());

    // Wednesday 18 November 2026, 15:00 in Paris.
    $this->travelTo(CarbonImmutable::parse('2026-11-18 15:00', 'Europe/Paris'));
});

function paidTip(Establishment $establishment, int $amount, string $paidAt, array $attributes = []): Tip
{
    return Tip::factory()->for($establishment)->paid()->create([
        'amount' => $amount,
        'paid_at' => CarbonImmutable::parse($paidAt, 'Europe/Paris'),
        ...$attributes,
    ]);
}

it('sums paid tips by calendar day, week starting on Monday, and month', function () {
    paidTip($this->establishment, 500, '2026-11-18 09:00');   // today
    paidTip($this->establishment, 200, '2026-11-16 00:00');   // Monday, start of the week
    paidTip($this->establishment, 1000, '2026-11-15 23:59');  // Sunday, previous week
    paidTip($this->establishment, 300, '2026-11-01 00:00');   // start of the month
    paidTip($this->establishment, 700, '2026-10-31 23:59');   // previous month

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('totals.today', ['amount' => 500, 'count' => 1])
            ->where('totals.week', ['amount' => 700, 'count' => 2])
            ->where('totals.month', ['amount' => 2000, 'count' => 4]),
        );
});

it('shows the five latest paid tips', function () {
    foreach (range(1, 6) as $day) {
        paidTip($this->establishment, $day * 100, "2026-11-{$day} 12:00");
    }
    paidTip($this->establishment, 9900, '2026-11-17 12:00', ['status' => TipStatus::Refunded]);

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('recent', 5)
            ->where('recent.0.amount', 600)
            ->where('recent.4.amount', 200),
        );
});

it('leaves out tips that are not paid', function (TipStatus $status) {
    paidTip($this->establishment, 500, '2026-11-18 09:00', ['status' => $status]);

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('totals.month', ['amount' => 0, 'count' => 0]));
})->with([TipStatus::Pending, TipStatus::Refunded, TipStatus::Expired, TipStatus::Failed]);

it('totals each employee and the common pot for the month and since the beginning', function () {
    $camille = Employee::factory()->for($this->establishment)->create(['name' => 'Camille']);
    Employee::factory()->for($this->establishment)->create(['name' => 'Léo']);

    paidTip($this->establishment, 500, '2026-11-10 12:00', ['employee_id' => $camille->id]);
    paidTip($this->establishment, 200, '2026-10-10 12:00', ['employee_id' => $camille->id]);
    paidTip($this->establishment, 300, '2026-11-12 12:00');

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('byEmployee', 3)
            ->where('byEmployee.0', ['employee_id' => null, 'name' => 'Cagnotte commune', 'is_active' => true, 'month' => 300, 'all_time' => 300])
            ->where('byEmployee.1.name', 'Camille')
            ->where('byEmployee.1.month', 500)
            ->where('byEmployee.1.all_time', 700)
            ->where('byEmployee.2.name', 'Léo')
            ->where('byEmployee.2.all_time', 0),
        );
});
