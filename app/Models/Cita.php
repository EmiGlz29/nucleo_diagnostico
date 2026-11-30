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

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cita extends Model
{
    protected $table = 'Cita';

    protected $primaryKey = 'codigo';

    protected $keyType = 'int';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'codigo',
        'codigopaciente',
        'codigodoctor',
        'fechacita',
        'hora',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'codigodoctor', 'codigo');
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'codigopaciente', 'codigo');
    }
}
