<?php

namespace App\Http\Controllers;

use App\Models\Establishment;
use App\Models\QrCode;
use App\Services\QrCodeImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class QrCodeController extends Controller
{
    public function index(QrCodeImage $image): Response
    {
        $qrCodes = Establishment::current()->qrCodes()
            ->orderByDesc('is_active')
            ->orderBy('label')
            ->get()
            ->map(fn (QrCode $qrCode) => [
                'id' => $qrCode->id,
                'label' => $qrCode->label,
                'is_active' => $qrCode->is_active,
                'url' => $qrCode->publicUrl(),
                'preview' => $image->svgDataUri($qrCode->publicUrl()),
            ]);

        return Inertia::render('qr-codes/Index', [
            'qrCodes' => $qrCodes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:100'],
        ]);

        Establishment::current()->qrCodes()->create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'QR code créé.']);

        return to_route('qr-codes.index');
    }

    public function update(Request $request, QrCode $qrCode): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $qrCode->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'QR code mis à jour.']);

        return to_route('qr-codes.index');
    }

    public function download(QrCode $qrCode, QrCodeImage $image): HttpResponse
    {
        $filename = 'qr-'.Str::slug($qrCode->label).'.png';

        return response($image->png($qrCode->publicUrl()), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
