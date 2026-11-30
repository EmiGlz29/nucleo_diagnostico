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

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('login'));
});
