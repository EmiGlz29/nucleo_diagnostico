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

use Illuminate\Foundation\Auth\User as Authenticatable;

class Administrador extends Authenticatable
{
    protected $table = 'Administrador';

    protected $primaryKey = 'codigo';

    public $timestamps = false;

    protected $hidden = ['contraseña'];

    protected $appends = ['name'];

    public function getNameAttribute(): string
    {
        return $this->nombre;
    }

    public function getAuthPasswordName(): string
    {
        return 'contraseña';
    }
}
