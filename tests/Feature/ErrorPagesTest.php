<?php

use Inertia\Testing\AssertableInertia as Assert;

it('shows a friendly error page when debug is off', function () {
    config(['app.debug' => false]);

    $this->get('/page-that-does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('ErrorPage')
            ->where('status', 404),
        );
});

it('keeps the default error response when debug is on', function () {
    config(['app.debug' => true]);

    $response = $this->get('/page-that-does-not-exist')->assertNotFound();

    expect($response->headers->has('X-Inertia'))->toBeFalse()
        ->and($response->getContent())->not->toContain('ErrorPage');
});
