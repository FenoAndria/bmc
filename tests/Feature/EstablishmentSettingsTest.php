<?php

use App\Models\Establishment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create(['name' => 'Café des Arts']);
    $this->actingAs(User::factory()->create());
});

it('shows the establishment profile', function () {
    $this->get(route('establishment.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('establishment/Edit')
            ->where('establishment.name', 'Café des Arts'),
        );
});

it('updates the name and the thank-you message', function () {
    $this->patch(route('establishment.update'), [
        'name' => 'Le Petit Zinc',
        'thank_you_message' => 'Merci et à bientôt !',
    ])->assertRedirect(route('establishment.edit'));

    expect($this->establishment->refresh())
        ->name->toBe('Le Petit Zinc')
        ->thank_you_message->toBe('Merci et à bientôt !');
});

it('limits the thank-you message to 500 characters', function () {
    $this->patch(route('establishment.update'), [
        'name' => 'Le Petit Zinc',
        'thank_you_message' => str_repeat('a', 501),
    ])->assertSessionHasErrors('thank_you_message');
});
