{{--
Equipo: 3
Integrantes:
Gonzalez Padilla Emiliano
Gonzalez Rodarte Ricardo Fabian
Lagunas Villalobos Christofer Abraham
López Moreno Diana Gabriela
Sección: D03
Calendario: 2026B
--}}
<div class="page-actions">
    <a href="{{ route('menu-principal') }}" class="button button-secondary">Volver al Menú Principal</a>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="button button-secondary">Cerrar Sesión</button>
    </form>
</div>
