<?php

use App\Models\Employee;
use App\Models\Establishment;
use App\Models\QrCode;
use App\Models\User;

it('seeds the manager, the establishment, two employees and two QR codes', function () {
    $this->seed();

    expect(User::where('email', config('auth.manager.email'))->exists())->toBeTrue()
        ->and(Establishment::count())->toBe(1)
        ->and(Employee::where('is_active', true)->count())->toBe(2)
        ->and(QrCode::count())->toBe(2);

    $tokens = QrCode::pluck('token');

    expect($tokens->unique())->toHaveCount(2)
        ->and($tokens->every(fn (string $token) => strlen($token) === 32))->toBeTrue();
});
