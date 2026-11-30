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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('Paciente', function (Blueprint $table) {
            $table->decimal('estatura', 5, 2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('Paciente', function (Blueprint $table) {
            $table->decimal('estatura', 4, 2)->change();
        });
    }
};
