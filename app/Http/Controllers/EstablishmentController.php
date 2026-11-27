<?php

namespace App\Http\Controllers;

use App\Models\Establishment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EstablishmentController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('establishment/Edit', [
            'establishment' => Establishment::current()->only(['name', 'thank_you_message']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'thank_you_message' => ['nullable', 'string', 'max:500'],
        ]);

        Establishment::current()->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Établissement mis à jour.']);

        return to_route('establishment.edit');
    }
}
