<?php

use App\Enums\TipStatus;
use App\Models\Employee;
use App\Models\Establishment;
use App\Models\QrCode;
use App\Models\Tip;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create(['name' => 'Café des Arts']);
    $this->qrCode = QrCode::factory()->for($this->establishment)->create(['label' => 'Table 5']);
});

function tipUrl(QrCode $qrCode): string
{
    return route('tips.store', $qrCode->token);
}

it('shows the tip form with only active employees', function () {
    Employee::factory()->for($this->establishment)->create(['name' => 'Camille']);
    Employee::factory()->for($this->establishment)->create(['name' => 'Ancien', 'is_active' => false]);
    Employee::factory()->create(['name' => 'Ailleurs']);

    $this->get(route('tips.create', $this->qrCode->token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tip/Create')
            ->where('establishment', 'Café des Arts')
            ->where('label', 'Table 5')
            ->where('presetAmounts', [200, 500, 1000])
            ->has('employees', 1)
            ->where('employees.0.name', 'Camille'),
        );
});

it('shows an unavailable page for an inactive QR code', function () {
    $this->qrCode->update(['is_active' => false]);

    $this->get(route('tips.create', $this->qrCode->token))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('tip/Unavailable'));
});

it('shows an unavailable page for an unknown token', function () {
    $this->get(route('tips.create', 'unknown-token'))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('tip/Unavailable'));
});

it('creates a pending tip for the common pot', function () {
    fakeStripeCheckout();

    $this->post(tipUrl($this->qrCode), ['amount' => 500])
        ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

    $tip = Tip::sole();

    expect($tip->establishment_id)->toBe($this->establishment->id)
        ->and($tip->qr_code_id)->toBe($this->qrCode->id)
        ->and($tip->employee_id)->toBeNull()
        ->and($tip->amount)->toBe(500)
        ->and($tip->currency)->toBe('eur')
        ->and($tip->status)->toBe(TipStatus::Pending)
        ->and($tip->paid_at)->toBeNull();
});

it('creates a pending tip for an employee with a message and a rating', function () {
    fakeStripeCheckout();

    $employee = Employee::factory()->for($this->establishment)->create();

    $this->post(tipUrl($this->qrCode), [
        'amount' => 750,
        'employee_id' => $employee->id,
        'message' => 'Merci pour le café !',
        'rating' => 5,
    ])->assertSessionHasNoErrors();

    expect(Tip::sole())
        ->employee_id->toBe($employee->id)
        ->amount->toBe(750)
        ->message->toBe('Merci pour le café !')
        ->rating->toBe(5);
});

it('ignores a status sent by the browser', function () {
    fakeStripeCheckout();

    $this->post(tipUrl($this->qrCode), ['amount' => 500, 'status' => 'paid']);

    expect(Tip::sole()->status)->toBe(TipStatus::Pending);
});

it('rejects invalid amounts', function (mixed $amount) {
    $this->post(tipUrl($this->qrCode), ['amount' => $amount])
        ->assertSessionHasErrors('amount');

    expect(Tip::count())->toBe(0);
})->with([
    'missing' => [null],
    'below 1 €' => [99],
    'above 200 €' => [20001],
    'decimal euros' => ['5.50'],
    'negative' => [-500],
]);

it('accepts the amount limits', function (int $amount) {
    fakeStripeCheckout();

    $this->post(tipUrl($this->qrCode), ['amount' => $amount])
        ->assertSessionHasNoErrors();
})->with([100, 20000]);

it('rejects an inactive employee', function () {
    $employee = Employee::factory()->for($this->establishment)->create(['is_active' => false]);

    $this->post(tipUrl($this->qrCode), ['amount' => 500, 'employee_id' => $employee->id])
        ->assertSessionHasErrors('employee_id');
});

it('rejects an employee from another establishment', function () {
    $employee = Employee::factory()->create();

    $this->post(tipUrl($this->qrCode), ['amount' => 500, 'employee_id' => $employee->id])
        ->assertSessionHasErrors('employee_id');
});

it('rejects a message over 280 characters and a rating out of range', function () {
    $this->post(tipUrl($this->qrCode), [
        'amount' => 500,
        'message' => str_repeat('a', 281),
        'rating' => 6,
    ])->assertSessionHasErrors(['message', 'rating']);
});

it('refuses tips on an inactive QR code', function () {
    $this->qrCode->update(['is_active' => false]);

    $this->post(tipUrl($this->qrCode), ['amount' => 500])->assertNotFound();

    expect(Tip::count())->toBe(0);
});

it('rate limits tip creation', function () {
    fakeStripeCheckout();

    foreach (range(1, 10) as $attempt) {
        $this->post(tipUrl($this->qrCode), ['amount' => 500]);
    }

    $this->post(tipUrl($this->qrCode), ['amount' => 500])->assertTooManyRequests();

    expect(Tip::count())->toBe(10);
});
