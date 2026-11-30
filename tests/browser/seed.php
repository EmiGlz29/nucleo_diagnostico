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

$db = new PDO('sqlite:'.getenv('DB_DATABASE'));
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

foreach (['Administrador', 'Empleado', 'Doctor'] as $table) {
    $db->exec("CREATE TABLE \"$table\" (codigo INTEGER PRIMARY KEY, nombre TEXT NOT NULL, \"contraseña\" TEXT NOT NULL)");
}

$insert = $db->prepare('INSERT INTO "Administrador" (codigo, nombre, "contraseña") VALUES (?, ?, ?)');
$insert->execute([1, 'Administrador Prueba', password_hash('clave-prueba-browser', PASSWORD_BCRYPT)]);
