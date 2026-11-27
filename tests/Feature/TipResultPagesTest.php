<?php

use App\Enums\TipStatus;
use App\Models\Employee;
use App\Models\Establishment;
use App\Models\QrCode;
use App\Models\Tip;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create([
        'name' => 'Café des Arts',
        'thank_you_message' => 'Merci et à bientôt !',
    ]);
});

it('shows the real status of the tip on the success page', function (TipStatus $status) {
    $employee = Employee::factory()->for($this->establishment)->create(['name' => 'Camille']);
    $tip = Tip::factory()->for($this->establishment)->withCheckoutSession()->create([
        'status' => $status,
        'amount' => 750,
        'employee_id' => $employee->id,
    ]);

    $this->get(route('tips.success', ['session_id' => $tip->stripe_checkout_session_id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tip/Success')
            ->where('tip.status', $status->value)
            ->where('tip.amount', 750)
            ->where('tip.employee', 'Camille')
            ->where('establishment', 'Café des Arts')
            ->where('thankYouMessage', 'Merci et à bientôt !'),
        );
})->with([TipStatus::Pending, TipStatus::Paid, TipStatus::Expired]);

it('shows the unavailable page for an unknown or missing session id', function (?string $sessionId) {
    $this->get(route('tips.success', ['session_id' => $sessionId]))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('tip/Unavailable'));
})->with(['unknown' => 'cs_test_unknown', 'missing' => null]);

it('offers to try again after a cancelled payment', function () {
    $qrCode = QrCode::factory()->for($this->establishment)->create();

    $this->get(route('tips.cancelled', $qrCode->token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tip/Cancelled')
            ->where('token', $qrCode->token)
            ->where('establishment', 'Café des Arts'),
        );
});
