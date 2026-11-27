<?php

use App\Enums\TipStatus;

it('allows only forward transitions', function (TipStatus $from, TipStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with([
    'pending to paid' => [TipStatus::Pending, TipStatus::Paid, true],
    'pending to expired' => [TipStatus::Pending, TipStatus::Expired, true],
    'pending to failed' => [TipStatus::Pending, TipStatus::Failed, true],
    'failed to paid' => [TipStatus::Failed, TipStatus::Paid, false],
    'paid to refunded' => [TipStatus::Paid, TipStatus::Refunded, true],
    'pending to refunded' => [TipStatus::Pending, TipStatus::Refunded, false],
    'paid to pending' => [TipStatus::Paid, TipStatus::Pending, false],
    'paid to expired' => [TipStatus::Paid, TipStatus::Expired, false],
    'refunded to paid' => [TipStatus::Refunded, TipStatus::Paid, false],
    'expired to paid' => [TipStatus::Expired, TipStatus::Paid, false],
]);
