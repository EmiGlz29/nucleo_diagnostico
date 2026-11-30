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

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class Avance4Seeder extends Seeder
{
    public function run(): void
    {
        $this->call(ProyectoFinalSeeder::class);
    }
}
