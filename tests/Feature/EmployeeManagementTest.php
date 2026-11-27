<?php

use App\Models\Employee;
use App\Models\Establishment;
use App\Models\Tip;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->establishment = Establishment::factory()->create();
    $this->actingAs(User::factory()->create());
});

it('redirects guests to the login page', function () {
    auth()->logout();

    $this->get(route('employees.index'))->assertRedirect(route('login'));
});

it('lists employees with their tip count', function () {
    $employee = Employee::factory()->for($this->establishment)->create(['name' => 'Camille']);
    Tip::factory()->for($this->establishment)->create(['employee_id' => $employee->id]);

    $this->get(route('employees.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('employees/Index')
            ->has('employees', 1)
            ->where('employees.0.name', 'Camille')
            ->where('employees.0.tips_count', 1),
        );
});

it('counts the tips left to the common pot', function () {
    $employee = Employee::factory()->for($this->establishment)->create();
    Tip::factory()->for($this->establishment)->count(2)->create();
    Tip::factory()->for($this->establishment)->create(['employee_id' => $employee->id]);

    $this->get(route('employees.index'))
        ->assertInertia(fn (Assert $page) => $page->where('commonPotTipsCount', 2));
});

it('adds an employee', function () {
    $this->post(route('employees.store'), ['name' => 'Léo'])
        ->assertRedirect(route('employees.index'));

    expect($this->establishment->employees()->sole())
        ->name->toBe('Léo')
        ->is_active->toBeTrue();
});

it('requires a name', function () {
    $this->post(route('employees.store'), ['name' => ''])
        ->assertSessionHasErrors('name');

    expect(Employee::count())->toBe(0);
});

it('renames an employee', function () {
    $employee = Employee::factory()->for($this->establishment)->create();

    $this->patch(route('employees.update', $employee), ['name' => 'Nouveau nom'])
        ->assertRedirect(route('employees.index'));

    expect($employee->refresh()->name)->toBe('Nouveau nom');
});

it('deactivates and reactivates an employee', function () {
    $employee = Employee::factory()->for($this->establishment)->create();

    $this->patch(route('employees.update', $employee), ['is_active' => false]);
    expect($employee->refresh()->is_active)->toBeFalse();

    $this->patch(route('employees.update', $employee), ['is_active' => true]);
    expect($employee->refresh()->is_active)->toBeTrue();
});

it('deletes an employee without tips', function () {
    $employee = Employee::factory()->for($this->establishment)->create();

    $this->delete(route('employees.destroy', $employee))
        ->assertRedirect(route('employees.index'));

    expect(Employee::find($employee->id))->toBeNull();
});

it('refuses to delete an employee who has tips', function () {
    $employee = Employee::factory()->for($this->establishment)->create();
    Tip::factory()->for($this->establishment)->create(['employee_id' => $employee->id]);

    $this->delete(route('employees.destroy', $employee))
        ->assertRedirect(route('employees.index'));

    expect(Employee::find($employee->id))->not->toBeNull();
});
