<?php

use App\Models\Establishment;
use App\Models\QrCode;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create();
    $this->actingAs(User::factory()->create());
});

it('lists QR codes with their public URL and a preview', function () {
    $qrCode = QrCode::factory()->for($this->establishment)->create(['label' => 'Table 5']);

    $this->get(route('qr-codes.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('qr-codes/Index')
            ->has('qrCodes', 1)
            ->where('qrCodes.0.label', 'Table 5')
            ->where('qrCodes.0.url', url('/t/'.$qrCode->token))
            ->where('qrCodes.0.preview', fn (string $preview) => str_starts_with($preview, 'data:image/svg+xml;base64,')),
        );
});

it('creates a QR code with a random token', function () {
    $this->post(route('qr-codes.store'), ['label' => 'Terrasse'])
        ->assertRedirect(route('qr-codes.index'));

    $qrCode = $this->establishment->qrCodes()->sole();

    expect($qrCode->label)->toBe('Terrasse')
        ->and($qrCode->is_active)->toBeTrue()
        ->and($qrCode->token)->toHaveLength(32);
});

it('requires a label', function () {
    $this->post(route('qr-codes.store'), ['label' => ''])
        ->assertSessionHasErrors('label');
});

it('renames and deactivates a QR code without changing its token', function () {
    $qrCode = QrCode::factory()->for($this->establishment)->create();
    $token = $qrCode->token;

    $this->patch(route('qr-codes.update', $qrCode), ['label' => 'Bar']);
    $this->patch(route('qr-codes.update', $qrCode), ['is_active' => false]);

    expect($qrCode->refresh())
        ->label->toBe('Bar')
        ->is_active->toBeFalse()
        ->token->toBe($token);
});

it('downloads the QR code as a PNG', function () {
    $qrCode = QrCode::factory()->for($this->establishment)->create(['label' => 'Table 5']);

    $response = $this->get(route('qr-codes.download', $qrCode))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertDownload('qr-table-5.png');

    expect(substr($response->getContent(), 0, 8))->toBe("\x89PNG\r\n\x1a\n");
});
