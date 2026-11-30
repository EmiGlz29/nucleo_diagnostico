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
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    if (config('database.default') !== 'sqlite'
        || config('database.connections.sqlite.driver') !== 'sqlite'
        || config('database.connections.sqlite.database') !== ':memory:'
        || config('database.connections.sqlite.url')) {
        throw new RuntimeException('Se requiere SQLite en memoria.');
    }

    $connection = DB::connection();
    if ($connection->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
        throw new RuntimeException('La conexión de pruebas no es SQLite.');
    }
    foreach ($connection->select('PRAGMA database_list') as $database) {
        if ($database->file !== '') {
            throw new RuntimeException('La conexión de pruebas utiliza un archivo de base de datos.');
        }
    }
    $connection->statement('PRAGMA temp_store = MEMORY');
    if (config('session.driver') !== 'array' || config('cache.default') !== 'array') {
        throw new RuntimeException('Se requieren sesión y caché en memoria.');
    }

    config([
        'logging.default' => 'stderr',
        'logging.deprecations.channel' => 'stderr',
        'logging.channels.stderr.handler_with.stream' => 'php://stderr',
        'logging.channels.stderr.level' => 'emergency',
    ]);

    Schema::create('Empleado', function (Blueprint $table) {
        $table->integer('codigo')->primary();
        $table->string('nombre');
        $table->string('contraseña');
        $table->rememberToken();
    });
    Schema::create('Administrador', function (Blueprint $table) {
        $table->integer('codigo')->primary();
        $table->string('nombre');
        $table->string('contraseña');
    });
    Schema::create('Doctor', function (Blueprint $table) {
        $table->integer('codigo')->primary();
        $table->string('nombre');
    });
    Schema::create('Paciente', function (Blueprint $table) {
        $table->integer('codigo')->primary();
        $table->string('nombre');
    });
    $migration = require database_path('migrations/2026_11_24_000000_create_cita_table.php');
    $migration->up();
    Schema::table('Cita', function (Blueprint $table) {
        // El controlador y las pruebas existentes esperan esta columna en tablas preexistentes.
        $table->integer('codigoempleado');
        $table->foreign('codigoempleado')->references('codigo')->on('Empleado');
    });

    DB::table('Empleado')->insert(['codigo' => 1, 'nombre' => 'Empleado', 'contraseña' => 'clave']);
    DB::table('Administrador')->insert(['codigo' => 1, 'nombre' => 'Administrador', 'contraseña' => 'clave']);
    DB::table('Doctor')->insert([
        ['codigo' => 1, 'nombre' => 'Doctor uno'],
        ['codigo' => 2, 'nombre' => 'Doctor dos'],
    ]);
    DB::table('Paciente')->insert([
        ['codigo' => 10, 'nombre' => 'Paciente uno'],
        ['codigo' => 11, 'nombre' => 'Paciente dos'],
    ]);

    $this->withHeader('Accept', 'application/json');
    $this->actingAs(EMPLEADO::query()->findOrFail(1));
});

function datosCita(array $cambios = []): array
{
    return array_replace([
        'codigocita' => 100,
        'codigopaciente' => 10,
        'codigodoctor' => 1,
        'fechacita' => '2026-11-23',
        'hora' => '09:00',
    ], $cambios);
}

function insertarCita(array $cambios = []): void
{
    DB::table('Cita')->insert(datosCita(array_replace(['codigoempleado' => 1], $cambios)));
}

test('un empleado crea una cita con los campos del formulario y se registra como responsable', function () {
    $this->from('/citas/crear')
        ->post(route('citas.store'), datosCita(['codigoempleado' => 999]))
        ->assertRedirect(route('citas.create'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('Cita', datosCita(['codigoempleado' => 1]));
});

test('una cita se reprograma sin cambiar al empleado responsable', function () {
    insertarCita();

    $this->from('/citas/crear')
        ->put(route('citas.update', [100, 10]), datosCita(['hora' => '10:00', 'codigoempleado' => 999]))
        ->assertRedirect(route('citas.create'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('Cita', datosCita(['hora' => '10:00', 'codigoempleado' => 1]));
});

test('eliminar usa la clave compuesta y no elimina otra cita con el mismo código', function () {
    insertarCita();
    insertarCita(['codigopaciente' => 11, 'codigodoctor' => 2]);

    $this->delete(route('citas.destroy', [100, 10]))
        ->assertRedirect(route('citas.index'));

    $this->assertDatabaseMissing('Cita', ['codigocita' => 100, 'codigopaciente' => 10]);
    $this->assertDatabaseHas('Cita', ['codigocita' => 100, 'codigopaciente' => 11]);
});

test('modificar o eliminar una clave compuesta inexistente responde 404', function () {
    insertarCita();

    $this->put(route('citas.update', [100, 11]), datosCita())->assertNotFound();
    $this->delete(route('citas.destroy', [100, 11]))->assertNotFound();
    $this->assertDatabaseHas('Cita', datosCita(['codigoempleado' => 1]));
});

test('se rechazan datos inválidos sin guardar citas', function (array $cambios, string $campo) {
    $this->from('/citas/crear')
        ->post(route('citas.store'), datosCita($cambios))
        ->assertSessionHasErrors($campo);
    expect(session('errors')->getBag('default')->keys())->toBe([$campo]);
    $this->assertDatabaseCount('Cita', 0);
})->with([
    'paciente inexistente' => [['codigopaciente' => 999], 'codigopaciente'],
    'doctor inexistente' => [['codigodoctor' => 999], 'codigodoctor'],
    'fin de semana' => [['fechacita' => '2026-11-28'], 'fechacita'],
    'hora fuera de horario' => [['hora' => '20:00'], 'hora'],
]);

test('reprogramar a un horario ocupado conserva la cita original', function () {
    insertarCita();
    insertarCita(['codigocita' => 101, 'codigopaciente' => 11, 'hora' => '10:00']);

    $this->from('/citas/crear')
        ->put(route('citas.update', [100, 10]), datosCita(['hora' => '10:00']))
        ->assertSessionHasErrors('hora');
    $this->assertDatabaseHas('Cita', datosCita(['codigoempleado' => 1]));
    $this->assertDatabaseCount('Cita', 2);
});

test('doctores y administradores no pueden registrar citas', function (string $modelo) {
    $this->actingAs($modelo::query()->findOrFail(1));
    $this->post(route('citas.store'), datosCita())->assertForbidden();
    $this->assertDatabaseCount('Cita', 0);
})->with([Doctor::class, Administrador::class]);

test('las operaciones de citas requieren autenticación', function () {
    auth()->logout();

    $this->post(route('citas.store'), datosCita())->assertUnauthorized();
    $this->put(route('citas.update', [100, 10]), datosCita())->assertUnauthorized();
    $this->delete(route('citas.destroy', [100, 10]))->assertUnauthorized();
    $this->assertDatabaseCount('Cita', 0);
});
