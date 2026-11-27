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
    $this->travelTo(CarbonImmutable::parse('2026-11-18 15:00', 'Europe/Paris'));
});

function tipLeftAt(Establishment $establishment, string $createdAt, array $attributes = []): Tip
{
    return Tip::factory()->for($establishment)->create([
        'created_at' => CarbonImmutable::parse($createdAt, 'Europe/Paris'),
        ...$attributes,
    ]);
}

it('redirects guests to the login page', function () {
    auth()->logout();

    $this->get(route('tips.index'))->assertRedirect(route('login'));
});

it('lists the tips of the current month, newest first, by default', function () {
    $older = tipLeftAt($this->establishment, '2026-11-02 10:00');
    $newer = tipLeftAt($this->establishment, '2026-11-17 10:00');
    tipLeftAt($this->establishment, '2026-10-30 10:00');

    $this->get(route('tips.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('tips/Index')
            ->where('filters.period', 'month')
            ->has('tips.data', 2)
            ->where('tips.data.0.id', $newer->id)
            ->where('tips.data.1.id', $older->id),
        );
});

it('filters by period', function (array $query, int $expected) {
    tipLeftAt($this->establishment, '2026-11-18 08:00');
    tipLeftAt($this->establishment, '2026-11-16 08:00');
    tipLeftAt($this->establishment, '2026-11-03 08:00');
    tipLeftAt($this->establishment, '2026-09-10 08:00');

    $this->get(route('tips.index', $query))
        ->assertInertia(fn (Assert $page) => $page->has('tips.data', $expected));
})->with([
    'today' => [['period' => 'today'], 1],
    'this week' => [['period' => 'week'], 2],
    'all' => [['period' => 'all'], 4],
    'custom range, both days included' => [['period' => 'custom', 'from' => '2026-11-03', 'to' => '2026-11-16'], 2],
]);

it('filters by employee or common pot', function () {
    $camille = Employee::factory()->for($this->establishment)->create();
    $forCamille = tipLeftAt($this->establishment, '2026-11-10 10:00', ['employee_id' => $camille->id]);
    $forPot = tipLeftAt($this->establishment, '2026-11-11 10:00');

    $this->get(route('tips.index', ['employee' => $camille->id]))
        ->assertInertia(fn (Assert $page) => $page->has('tips.data', 1)->where('tips.data.0.id', $forCamille->id));

    $this->get(route('tips.index', ['employee' => 'pot']))
        ->assertInertia(fn (Assert $page) => $page->has('tips.data', 1)->where('tips.data.0.id', $forPot->id));
});

it('filters by status', function () {
    tipLeftAt($this->establishment, '2026-11-10 10:00');
    $paid = tipLeftAt($this->establishment, '2026-11-11 10:00', ['status' => TipStatus::Paid, 'stripe_payment_intent_id' => 'pi_test_1']);

    $this->get(route('tips.index', ['status' => 'paid']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tips.data', 1)
            ->where('tips.data.0.id', $paid->id)
            ->where('tips.data.0.can_refund', true),
        );
});

it('rejects invalid filters', function (array $query, string $field) {
    $this->get(route('tips.index', $query))->assertSessionHasErrors($field);
})->with([
    'unknown period' => [['period' => 'year'], 'period'],
    'custom without dates' => [['period' => 'custom'], 'from'],
    'end before start' => [['period' => 'custom', 'from' => '2026-11-10', 'to' => '2026-11-01'], 'to'],
    'employee of another establishment' => [fn () => ['employee' => Employee::factory()->create()->id], 'employee'],
    'unknown status' => [['status' => 'lost'], 'status'],
]);

it('paginates by 20', function () {
    Tip::factory()->for($this->establishment)->count(25)->create();

    $this->get(route('tips.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('tips.data', 5)
            ->where('tips.total', 25),
        );
});
