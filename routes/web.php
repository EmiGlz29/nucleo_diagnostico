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

use App\Http\Controllers\CitaController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\EMPLEADOController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\PacienteController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('dashboard', '/menu-principal')->name('dashboard');
    Route::view('menu-principal', 'MenuPrincipal')->name('menu-principal');

    // Rutas para empleados
    Route::get('/empleados/crear', [EMPLEADOController::class, 'create'])->middleware('can:gestionar-altas')->name('empleados.create');
    Route::post('/empleados', [EMPLEADOController::class, 'store'])->middleware('can:gestionar-altas')->name('empleados.store');
    Route::get('/empleados/mostrar', [EMPLEADOController::class, 'index'])->name('empleados.index');
    // Rutas para Doctores
    Route::get('/doctores/crear', [DoctorController::class, 'create'])->middleware('can:gestionar-altas')->name('doctores.create');
    Route::post('/doctores', [DoctorController::class, 'store'])->middleware('can:gestionar-altas')->name('doctores.store');
    Route::get('/doctores/{doctor}/agenda', [DoctorController::class, 'agenda'])->name('doctores.agenda');
    Route::get('/doctores/mostrar', [DoctorController::class, 'index'])->name('doctores.index');

    // Rutas para citas
    Route::get('/citas/crear', [CitaController::class, 'create'])->name('citas.create');
    Route::get('/citas/agenda', [CitaController::class, 'agenda'])->name('citas.agenda');
    Route::post('/citas', [CitaController::class, 'store'])->name('citas.store');
    Route::get('/citas/{codigocita}/{codigopaciente}/editar', [CitaController::class, 'edit'])->name('citas.edit');
    Route::put('/citas/{codigocita}/{codigopaciente}', [CitaController::class, 'update'])->name('citas.update');
    Route::delete('/citas/{codigocita}/{codigopaciente}', [CitaController::class, 'destroy'])->name('citas.destroy');
    Route::get('/citas/mostrar', [CitaController::class, 'index'])->name('citas.index');
    Route::get('/citas/{codigocita}/{codigopaciente}/consulta', [ConsultaController::class, 'create'])->name('consultas.create');

    // Rutas para pacientes
    Route::get('/pacientes/crear', [PacienteController::class, 'create'])->middleware('can:registrar-pacientes')->name('pacientes.create');
    Route::post('/pacientes', [PacienteController::class, 'store'])->middleware('can:registrar-pacientes')->name('pacientes.store');
    Route::get('/pacientes/mostrar', [PacienteController::class, 'index'])->name('pacientes.index');
    // Rutas para Medicamentos
    Route::get('/medicamentos/crear', [MedicamentoController::class, 'create'])->middleware('can:gestionar-altas')->name('medicamentos.create');
    Route::post('/medicamentos', [MedicamentoController::class, 'store'])->middleware('can:gestionar-altas')->name('medicamentos.store');
    Route::get('/medicamentos/{medicamento}/editar', [MedicamentoController::class, 'edit'])->middleware('can:gestionar-altas')->name('medicamentos.edit');
    Route::put('/medicamentos/{medicamento}', [MedicamentoController::class, 'update'])->middleware('can:gestionar-altas')->name('medicamentos.update');
    Route::get('/medicamentos/mostrar', [MedicamentoController::class, 'index'])->name('medicamentos.index');
    // Rutas para consultas
    Route::get('/consultas', [ConsultaController::class, 'index'])->name('consultas.index');
    Route::post('/consultas', [ConsultaController::class, 'store'])->name('consultas.store');
    Route::get('/consultas/{consulta}', [ConsultaController::class, 'show'])->name('consultas.show');
    Route::get('/consultas/{consulta}/receta', [ConsultaController::class, 'download'])->name('consultas.receta');

});

require __DIR__.'/settings.php';
