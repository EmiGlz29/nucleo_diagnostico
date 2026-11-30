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
use App\Models\Doctor;
use App\Models\EMPLEADO;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function altaPersonaPayload(): array
{
    return [
        'codigo' => 101,
        'nombre' => 'Persona de prueba',
        'direccion' => 'Calle de prueba',
        'telefono' => '3312345678',
        'fecha_nac' => '1990-01-02',
        'sexo' => 'F',
    ];
}

function altaPacientePayload(): array
{
    return altaPersonaPayload() + ['edad' => 36, 'estatura' => 1.65];
}

function altaEmpleadoPayload(): array
{
    return altaPersonaPayload() + ['salario' => 1200, 'turno' => 'Matutino', 'contraseña' => 'clave123'];
}

function altaDoctorPayload(): array
{
    return altaPersonaPayload() + ['especialidad' => 'Medicina general', 'contraseña' => 'clave123'];
}

function altaMedicamentoPayload(): array
{
    return [
        'codigo' => 101,
        'nombre_med' => 'Paracetamol',
        'via_admin' => 'Oral',
        'presentacion' => 'Tableta',
        'fecha_cad' => '2030-12-31',
    ];
}

test('el administrador registra pacientes, empleados y doctores', function ($route, $table, $payload, $redirect) {
    $this->actingAs(new Administrador)
        ->postJson(route($route), $payload)
        ->assertRedirect(route($redirect));

    $this->assertDatabaseHas($table, $payload);
})->with([
    'paciente' => ['pacientes.store', 'Paciente', altaPacientePayload(), 'menu-principal'],
    'empleado' => ['empleados.store', 'Empleado', altaEmpleadoPayload(), 'menu-principal'],
    'doctor' => ['doctores.store', 'Doctor', altaDoctorPayload(), 'doctores.index'],
]);

test('las altas rechazan campos inválidos sin guardar registros', function ($route, $table, $payload, $errors) {
    $this->actingAs(new Administrador)
        ->postJson(route($route), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($errors);

    $this->assertDatabaseCount($table, 0);
})->with([
    'paciente' => ['pacientes.store', 'Paciente', array_replace(altaPacientePayload(), ['edad' => -1, 'estatura' => -1, 'fecha_nac' => 'invalida']), ['edad', 'estatura', 'fecha_nac']],
    'empleado' => ['empleados.store', 'Empleado', array_replace(altaEmpleadoPayload(), ['salario' => -1, 'turno' => '', 'contraseña' => '123']), ['salario', 'turno', 'contraseña']],
    'doctor' => ['doctores.store', 'Doctor', array_replace(altaDoctorPayload(), ['especialidad' => '', 'contraseña' => '123']), ['especialidad', 'contraseña']],
    'medicamento' => ['medicamentos.store', 'Medicamento', array_replace(altaMedicamentoPayload(), ['codigo' => 0, 'nombre_med' => ' ', 'fecha_cad' => '31-12-2030']), ['codigo', 'nombre_med', 'fecha_cad']],
]);

test('las altas rechazan valores que exceden el tamaño de las columnas', function ($route, $table, $payload, $field) {
    $this->actingAs(new Administrador)
        ->postJson(route($route), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    $this->assertDatabaseCount($table, 0);
})->with([
    'teléfono de paciente' => ['pacientes.store', 'Paciente', array_replace(altaPacientePayload(), ['telefono' => str_repeat('1', 16)]), 'telefono'],
    'turno de empleado' => ['empleados.store', 'Empleado', array_replace(altaEmpleadoPayload(), ['turno' => str_repeat('A', 21)]), 'turno'],
    'especialidad de doctor' => ['doctores.store', 'Doctor', array_replace(altaDoctorPayload(), ['especialidad' => str_repeat('A', 101)]), 'especialidad'],
]);

test('las altas rechazan códigos duplicados', function ($route, $table, $payload) {
    DB::table($table)->insert($payload);

    $this->actingAs(new Administrador)
        ->postJson(route($route), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('codigo');

    $this->assertDatabaseCount($table, 1);
})->with([
    'paciente' => ['pacientes.store', 'Paciente', altaPacientePayload()],
    'empleado' => ['empleados.store', 'Empleado', altaEmpleadoPayload()],
    'doctor' => ['doctores.store', 'Doctor', altaDoctorPayload()],
    'medicamento' => ['medicamentos.store', 'Medicamento', altaMedicamentoPayload()],
]);

test('empleados y doctores pueden registrar pacientes', function ($actor) {
    $this->actingAs(new $actor)
        ->postJson(route('pacientes.store'), altaPacientePayload())
        ->assertRedirect(route('menu-principal'));

    $this->assertDatabaseHas('Paciente', altaPacientePayload());
})->with([EMPLEADO::class, Doctor::class]);

test('cuentas sin permiso no pueden acceder a las altas administrativas', function ($actor, $create, $store, $table, $payload) {
    $this->actingAs(new $actor);
    $this->getJson(route($create))->assertForbidden();
    $this->postJson(route($store), $payload)->assertForbidden();
    $this->assertDatabaseCount($table, 0);
})->with([
    [EMPLEADO::class, 'empleados.create', 'empleados.store', 'Empleado', altaEmpleadoPayload()],
    [Doctor::class, 'empleados.create', 'empleados.store', 'Empleado', altaEmpleadoPayload()],
    [EMPLEADO::class, 'doctores.create', 'doctores.store', 'Doctor', altaDoctorPayload()],
    [Doctor::class, 'doctores.create', 'doctores.store', 'Doctor', altaDoctorPayload()],
    [EMPLEADO::class, 'medicamentos.create', 'medicamentos.store', 'Medicamento', altaMedicamentoPayload()],
    [Doctor::class, 'medicamentos.create', 'medicamentos.store', 'Medicamento', altaMedicamentoPayload()],
]);

test('un usuario ajeno a las cuentas médicas no puede registrar pacientes', function () {
    $user = new User;
    $user->email_verified_at = now();

    $this->actingAs($user)->getJson(route('pacientes.create'))->assertForbidden();
    $this->postJson(route('pacientes.store'), altaPacientePayload())->assertForbidden();
    $this->assertDatabaseCount('Paciente', 0);
});

test('las altas requieren autenticación', function ($create, $store, $payload) {
    $this->getJson(route($create))->assertUnauthorized();
    $this->postJson(route($store), $payload)->assertUnauthorized();
})->with([
    ['pacientes.create', 'pacientes.store', altaPacientePayload()],
    ['empleados.create', 'empleados.store', altaEmpleadoPayload()],
    ['doctores.create', 'doctores.store', altaDoctorPayload()],
    ['medicamentos.create', 'medicamentos.store', altaMedicamentoPayload()],
]);

test('la edición rechaza códigos de otros medicamentos y fechas inválidas sin modificar el original', function () {
    $original = altaMedicamentoPayload();
    DB::table('Medicamento')->insert([$original, array_replace($original, ['codigo' => 102, 'nombre_med' => 'Otro'])]);

    $this->actingAs(new Administrador)
        ->putJson(route('medicamentos.update', 101), array_replace($original, [
            'codigo' => 102,
            'nombre_med' => 'Cambiado',
            'fecha_cad' => '2030-02-30',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['codigo', 'fecha_cad']);

    $this->assertDatabaseHas('Medicamento', $original);
    $this->assertDatabaseCount('Medicamento', 2);
});

test('editar un medicamento inexistente responde 404', function () {
    $this->actingAs(new Administrador)
        ->putJson(route('medicamentos.update', 999), altaMedicamentoPayload())
        ->assertNotFound();
});

test('cuentas sin permiso no pueden editar medicamentos', function ($actor) {
    $payload = altaMedicamentoPayload();
    DB::table('Medicamento')->insert($payload);

    $this->actingAs(new $actor);
    $this->getJson(route('medicamentos.edit', 101))->assertForbidden();
    $this->putJson(route('medicamentos.update', 101), array_replace($payload, ['nombre_med' => 'Cambiado']))->assertForbidden();
    $this->assertDatabaseHas('Medicamento', $payload);
})->with([EMPLEADO::class, Doctor::class]);

test('la edición de medicamentos requiere autenticación', function () {
    $this->getJson(route('medicamentos.edit', 101))->assertUnauthorized();
    $this->putJson(route('medicamentos.update', 101), altaMedicamentoPayload())->assertUnauthorized();
});
