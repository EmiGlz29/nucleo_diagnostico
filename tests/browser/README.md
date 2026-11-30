# Prueba de navegador

Ejecutar `npm run test:browser` con PHP (pdo_sqlite), Node.js y Chrome o Edge
instalados. En sistemas distintos de Windows, o para elegir otro navegador
Chromium compatible, indicar su ruta en `BROWSER_EXECUTABLE_PATH`. La ruta de
PHP puede especificarse con `PHP_BINARY`.

La prueba copia el código a un directorio exclusivo dentro de `tests/browser`,
compila allí los recursos actuales e inicia su propio servidor PHP en localhost.
Usa una base SQLite, clave, sesiones, cachés, vistas y directorio público
independientes; no copia `.env` ni los archivos públicos existentes. El servidor
solo admite las rutas necesarias para esta prueba. Al finalizar se detiene el
proceso y se elimina ese directorio. Una terminación forzada del sistema puede
dejar un directorio `.run-*` que se puede borrar manualmente tras comprobar que
ya no queda activo su servidor. No apunta a ningún servidor preexistente.
