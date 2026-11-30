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
use App\Models\Consulta;
use App\Models\Doctor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    Doctor::query()->create([
        'codigo' => 3,
        'nombre' => 'JOSUE FRANCISCO RAMIREZ LUGO',
        'direccion' => 'TOLEDO 2588',
        'telefono' => '3334903175',
        'fecha_nac' => '1984-03-02',
        'sexo' => 'MASCULINO',
        'especialidad' => 'GASTROENTEROLOGIA',
        'contraseña' => '2031984',
    ]);
    Doctor::query()->create([
        'codigo' => 4,
        'nombre' => 'OTRA DOCTORA',
        'direccion' => 'CALLE TRES',
        'telefono' => '3333333333',
        'fecha_nac' => '1985-01-01',
        'sexo' => 'FEMENINO',
        'especialidad' => 'MEDICINA GENERAL',
        'contraseña' => 'otra-clave',
    ]);

    DB::table('Paciente')->insert([
        [
            'codigo' => 11,
            'nombre' => 'PACIENTE UNO',
            'direccion' => 'CALLE UNO',
            'telefono' => '3311111111',
            'fecha_nac' => '1990-01-01',
            'sexo' => 'FEMENINO',
            'edad' => 36,
            'estatura' => 1.65,
        ],
        [
            'codigo' => 12,
            'nombre' => 'PACIENTE DOS',
            'direccion' => 'CALLE DOS',
            'telefono' => '3322222222',
            'fecha_nac' => '1980-02-02',
            'sexo' => 'MASCULINO',
            'edad' => 46,
            'estatura' => 1.80,
        ],
    ]);

    DB::table('Cita')->insert([
        [
            'codigocita' => 21,
            'codigopaciente' => 11,
            'codigodoctor' => 3,
            'fechacita' => now()->addDay()->toDateString(),
            'hora' => '10:00:00',
        ],
        [
            'codigocita' => 22,
            'codigopaciente' => 12,
            'codigodoctor' => 4,
            'fechacita' => now()->addDays(2)->toDateString(),
            'hora' => '11:00:00',
        ],
    ]);

    DB::table('Medicamento')->insert([
        'codigo' => 1,
        'nombre_med' => 'PARACETAMOL',
        'via_admin' => 'ORAL',
        'presentacion' => 'TABLETA',
        'fecha_cad' => '2027-01-31',
    ]);
});

function logInAsDoctorForConsultaFlow($test): void
{
    $test->post(route('login.store'), [
        'nombre' => '3',
        'password' => '2031984',
        'tipo_cuenta' => 'doctor',
    ])->assertRedirect(route('menu-principal', absolute: false));
    Auth::forgetGuards();
    $test->get(route('menu-principal'))->assertOk();
}

test('doctor sees their appointments and all patients', function () {
    logInAsDoctorForConsultaFlow($this);

    $this->get(route('citas.index'))
        ->assertOk()
        ->assertSee('PACIENTE UNO')
        ->assertSee('Atender Consulta')
        ->assertDontSee('PACIENTE DOS');

    $this->get(route('pacientes.index'))
        ->assertOk()
        ->assertSee('Próxima cita')
        ->assertSee('Iniciar consulta')
        ->assertSee('PACIENTE UNO')
        ->assertSee('PACIENTE DOS');

    $this->get(route('consultas.create', [22, 12]))->assertForbidden();
});

test('doctor sees all patients without an upcoming appointment', function () {
    DB::table('Cita')->where('codigodoctor', 3)->delete();
    logInAsDoctorForConsultaFlow($this);

    $this->get(route('pacientes.index'))
        ->assertOk()
        ->assertSee('No tienes próximas citas asignadas.')
        ->assertSee('PACIENTE UNO')
        ->assertSee('PACIENTE DOS');
});

test('administrator sees appointments for every doctor', function () {
    DB::table('Administrador')->insert([
        'codigo' => 1,
        'nombre' => 'ADMINISTRADOR DE PRUEBA',
        'contraseña' => 'admin-clave',
    ]);

    $this->post(route('login.store'), [
        'nombre' => '1',
        'password' => 'admin-clave',
        'tipo_cuenta' => 'administrador',
    ])->assertRedirect(route('menu-principal', absolute: false));
    Auth::forgetGuards();
    $this->get(route('menu-principal'))->assertOk();

    $this->get(route('citas.index'))
        ->assertOk()
        ->assertSee('PACIENTE UNO')
        ->assertSee('PACIENTE DOS');
});

test('doctor saves a sanitized consultation and downloads the prescription', function () {
    logInAsDoctorForConsultaFlow($this);

    $this->get(route('consultas.create', [21, 11]))
        ->assertOk()
        ->assertSee('PARACETAMOL');

    $response = $this->post(route('consultas.store'), [
        'codigo_cita' => ' 21 ',
        'codigo_paciente' => ' 11 ',
        'codigo_med' => ' 1 ',
        'diagnostico' => '  Diagnóstico de prueba para niño  ',
        'dias_tratamiento' => ' 5 ',
        'horario_suministro' => ' Cada 8 horas ',
    ]);

    $response->assertSessionHasNoErrors();
    $consulta = Consulta::query()->firstOrFail();
    expect($consulta->diagnostico)->toBe('Diagnóstico de prueba para niño');
    expect($consulta->horario_suministro)->toBe('Cada 8 horas');
    $response->assertRedirect(route('consultas.show', $consulta));

    $this->get(route('consultas.show', $consulta))
        ->assertOk()
        ->assertSee('GENERAR RECETA')
        ->assertSee('PACIENTE UNO')
        ->assertSee('JOSUE FRANCISCO RAMIREZ LUGO');

    $originalPublicPath = public_path();
    $temporaryPublicPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nucleo-pdf-test-'.bin2hex(random_bytes(16));

    try {
        File::ensureDirectoryExists($temporaryPublicPath.DIRECTORY_SEPARATOR.'recetas');
        File::copy($originalPublicPath.DIRECTORY_SEPARATOR.'NDBackground.png', $temporaryPublicPath.DIRECTORY_SEPARATOR.'NDBackground.png');
        $this->app->usePublicPath($temporaryPublicPath);

        $pdf = $this->get(route('consultas.receta', $consulta));
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        expect($pdf->headers->get('content-disposition'))->toContain("receta_consulta_{$consulta->codigo}.pdf");
        expect(substr($pdf->getContent(), 0, 5))->toBe('%PDF-');
        expect($pdf->getContent())->toContain('/WinAnsiEncoding');
        expect(file_get_contents($temporaryPublicPath.DIRECTORY_SEPARATOR.'recetas'.DIRECTORY_SEPARATOR."receta_consulta_{$consulta->codigo}.pdf"))
            ->toBe($pdf->getContent());

        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf->getContent(), $streams);
        $decodedStreams = array_map(fn (string $stream) => @gzuncompress($stream) ?: '', $streams[1]);
        expect(implode("\n", $decodedStreams))
            ->toContain(mb_convert_encoding('Diagnóstico de prueba para niño', 'Windows-1252', 'UTF-8'))
            ->toContain('PACIENTE UNO');
    } finally {
        $this->app->usePublicPath($originalPublicPath);
        File::deleteDirectory($temporaryPublicPath);
    }
});

test('consultations reject invalid prescription data', function () {
    logInAsDoctorForConsultaFlow($this);

    $this->post(route('consultas.store'), [
        'codigo_cita' => 21,
        'codigo_paciente' => 11,
        'codigo_med' => 999,
        'diagnostico' => ' ',
        'dias_tratamiento' => 0,
        'horario_suministro' => ' ',
    ])->assertSessionHasErrors(['codigo_med', 'diagnostico', 'dias_tratamiento', 'horario_suministro']);

    expect(Consulta::query()->count())->toBe(0);
});

test('a doctor cannot create or view another doctors consultations', function () {
    $consulta = Consulta::query()->create([
        'codigo_cita' => 22,
        'codigo_paciente' => 12,
        'codigo_doctor' => 4,
        'codigo_med' => 1,
        'diagnostico' => 'Diagnóstico privado',
        'dias_tratamiento' => 5,
        'horario_suministro' => 'Cada 8 horas',
    ]);

    logInAsDoctorForConsultaFlow($this);

    $this->post(route('consultas.store'), [
        'codigo_cita' => 22,
        'codigo_paciente' => 12,
        'codigo_med' => 1,
        'diagnostico' => 'Diagnóstico',
        'dias_tratamiento' => 5,
        'horario_suministro' => 'Cada 8 horas',
    ])->assertForbidden();
    $this->get(route('consultas.show', $consulta))->assertForbidden();
    $this->get(route('consultas.receta', $consulta))->assertForbidden();

    expect(Consulta::query()->count())->toBe(1);
});

test('consultation history is limited to the doctor but available to the administrator', function () {
    foreach ([[21, 11, 3], [22, 12, 4]] as [$cita, $paciente, $doctor]) {
        Consulta::query()->create([
            'codigo_cita' => $cita,
            'codigo_paciente' => $paciente,
            'codigo_doctor' => $doctor,
            'codigo_med' => 1,
            'diagnostico' => 'Diagnóstico',
            'dias_tratamiento' => 5,
            'horario_suministro' => 'Cada 8 horas',
        ]);
    }

    $this->actingAs(Doctor::query()->findOrFail(3))
        ->get(route('consultas.index'))
        ->assertOk()
        ->assertSee('PACIENTE UNO')
        ->assertDontSee('PACIENTE DOS');

    DB::table('Administrador')->insert([
        'codigo' => 1,
        'nombre' => 'ADMINISTRADOR DE PRUEBA',
        'contraseña' => 'admin-clave',
    ]);

    $this->actingAs(Administrador::query()->findOrFail(1))
        ->get(route('consultas.index'))
        ->assertOk()
        ->assertSee('PACIENTE UNO')
        ->assertSee('PACIENTE DOS');
});
