<?php
/*
Equipo: 3
Integrantes:
Gonzalez Padilla Emiliano
Gonzalez Rodarte Ricardo Fabian
Lagunas Villalobos Christofer Abraham
López Moreno Diana Gabriela
Sección: D03
Calendario: 2026B
*/

use App\Models\Administrador;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    DB::table('Administrador')->insert([
        'codigo' => 1,
        'nombre' => 'ADMINISTRADOR DE PRUEBA',
        'contraseña' => Hash::make('clave-inicial'),
    ]);

    $this->actingAs(Administrador::query()->findOrFail(1));
});

test('administrator can update their profile name but not delete their account', function () {
    $this->get(route('profile.edit'))->assertOk();
    $this->patch(route('profile.update'), ['name' => 'Nuevo nombre'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $this->assertDatabaseHas('Administrador', ['codigo' => 1, 'nombre' => 'Nuevo nombre']);

    $this->delete(route('profile.destroy'), ['password' => 'clave-inicial'])->assertForbidden();
    $this->assertDatabaseHas('Administrador', ['codigo' => 1]);
});

test('administrator password update requires the current password', function () {
    $this->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'incorrecta',
            'password' => 'clave-nueva',
            'password_confirmation' => 'clave-nueva',
        ])->assertSessionHasErrors('current_password');

    expect(Hash::check('clave-inicial', Administrador::query()->findOrFail(1)->getAuthPassword()))->toBeTrue();

    $this->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'clave-inicial',
            'password' => 'clave-nueva',
            'password_confirmation' => 'clave-nueva',
        ])->assertSessionHasNoErrors()->assertRedirect(route('security.edit'));

    expect(Hash::check('clave-nueva', Administrador::query()->findOrFail(1)->getAuthPassword()))->toBeTrue();
});

test('non-administrator accounts cannot access administrator settings', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertForbidden();
    $this->put(route('user-password.update'), [])->assertForbidden();
});
