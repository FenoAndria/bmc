<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Establishment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(): Response
    {
        $establishment = Establishment::current();

        $employees = $establishment->employees()
            ->withCount('tips')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        return Inertia::render('employees/Index', [
            'employees' => $employees,
            'commonPotTipsCount' => $establishment->tips()->whereNull('employee_id')->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        Establishment::current()->employees()->create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Employé ajouté.']);

        return to_route('employees.index');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $employee->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Employé mis à jour.']);

        return to_route('employees.index');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        if ($employee->tips()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Cet employé a déjà reçu des pourboires : désactivez-le plutôt.',
            ]);

            return to_route('employees.index');
        }

        $employee->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Employé supprimé.']);

        return to_route('employees.index');
    }
}
