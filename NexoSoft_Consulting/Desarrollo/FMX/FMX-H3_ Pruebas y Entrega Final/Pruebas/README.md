# Pruebas del Hito 3 de FERREMAX

Esta carpeta reúne las pruebas de integración y la evidencia de cada ejecución. Prueba la aplicación de `FMX-H2_ Diseño y Desarrollo Core/App-ferremax`. La línea base se conserva como referencia.

El [informe FMX_IPC](../FMX_IPC.docx) documenta seis pruebas específicas de atomicidad y los escenarios de concurrencia pendientes en MySQL. La [guía IPC](IPC/README.md) explica la suite `Atomicidad`, que se ejecuta con `Ejecutar-Pruebas.ps1 -Suite Atomicidad`.

El [informe inicial de integración](FMX_IPI.md) contiene los resultados observados, enlaces a logs y JUnit, incidencias del entorno y comprobaciones pendientes.

La [ampliación del martes sobre facturas e historial](FMX_IPI_Martes.md) documenta nueve casos HTTP adicionales, sus resultados y evidencias. La suite de Hito 3 contiene ahora 16 pruebas: las siete iniciales y las nueve de consulta y permisos.

El [informe del miércoles](FMX_IPI_Miercoles.md) amplía la conciliación de inventario, auditoría y reportes con cinco pruebas más. La suite actual contiene 21 pruebas. El [registro de verificación manual](FMX_Verificacion_Manual.md) identifica las comprobaciones de concurrencia, impresión y rendimiento que aún no se han ejecutado.

## Revisión cruzada del CU06

La revisión usa la rama `erick-progress` y la base `develop`. A fecha del 1 de diciembre de 2026, la rama de trabajo ya incluye `origin/develop` en `2f36fb1`. La entrega se abrirá hacia `develop` al completar el último commit. Hasta ese momento, la revisión puede hacerse sobre la rama publicada.

El [registro de defectos del Hito 3](../FMX_RDF.xlsx) documenta el cierre de **RDF-008** y **RDF-009**. El historial muestra «No se encontraron ventas» y oculta la tabla cuando la consulta queda vacía. El formulario muestra el error del rango invertido junto a **Hasta**, conserva los filtros y permite corregirlos. **OBS-010** sigue en revisión hasta que el equipo defina si el vendedor debe ver también la columna Vendedor.

Archivos de la corrección en [App-ferremax de Desarrollo](../../FMX-H2_%20Dise%C3%B1o%20y%20Desarrollo%20Core/App-ferremax):

- `resources/views/ventas/index.blade.php` muestra el estado vacío.
- `resources/views/partials/filtros-ventas.blade.php` conserva los filtros e indica el error de fecha en el formulario compartido con Reportes.
- `tests/Feature/Cu06Test.php` verifica los dos casos de historial vacío y el reenvío del rango corregido.

Para verificar el cambio, usa una instalación local desechable con una base SQLite de prueba. Desde App-ferremax, instala las dependencias con `composer install`, configura `.env` a partir de `.env.example`, genera la clave local con `php artisan key:generate` y prepara los datos con `php artisan migrate --seed --seeder=DemoSeeder`. Inicia la aplicación con `php artisan serve`. Usa las cuentas de demostración definidas en `database/seeders/UserSeeder.php` y crea desde Usuarios una cuenta de vendedor activa sin ventas registradas.

1. Como administrador, abre Historial Ventas. Aplica un rango que incluya las ventas de demostración, selecciona `vendedor1` y comprueba que solo quedan sus ventas. Abre una factura y coteja su número con el de la fila.
2. Mantén el rol de administrador y prueba un rango anterior a todas las ventas. Comprueba el mensaje de estado vacío y la ausencia de la tabla. Introduce luego un rango con **Desde** posterior a **Hasta**. Verifica el error junto a **Hasta** y que se conserven ambas fechas y el vendedor. Corrige el rango y confirma que se muestran las ventas esperadas.
3. Como `vendedor1`, verifica que el historial muestra sus propias ventas. Repite con la cuenta sin ventas y comprueba el mismo estado vacío. La columna Vendedor se muestra hoy al administrador. Registra cualquier decisión del equipo sobre su visibilidad para el vendedor en OBS-010.
4. Como administrador, repite en Reportes el rango invertido y el reenvío válido. Verifica el error junto a **Hasta** y el período del reporte tras corregirlo.

Ejecuta `php artisan test --filter=Cu06Test --fail-on-warning` y `php artisan test --fail-on-warning` desde App-ferremax. La [reprueba del 30 de noviembre](Evidencias/20261130-CU06-Reprueba.md) identifica la revisión probada (`36db8a5`), el entorno y lo observado en navegador. Los [resultados del CU06](Evidencias/20261130-CU06-Feature.log) muestran 6 pruebas aprobadas y los de la [suite completa](Evidencias/20261130-CU06-Suite.log), 31. La revisión cruzada queda pendiente del equipo.

## Ejecución desde PowerShell

Requisitos: PHP compatible con el proyecto, PDO SQLite y dependencias instaladas desde el `composer.lock` de la aplicación. Dentro de esta carpeta:

```powershell
.\Ejecutar-Pruebas.ps1 -Suite Integracion
.\Ejecutar-Pruebas.ps1 -Suite Regresion
```

Si la política local impide ejecutar scripts, puede revisar el lanzador y ejecutar directamente `php vendor/phpunit/phpunit/phpunit --configuration "<ruta absoluta a Pruebas/phpunit.xml>" --testdox` desde App-ferremax. No es necesario cambiar permanentemente la política del equipo.

`Integracion` ejecuta los casos nuevos de esta carpeta. `Regresion` ejecuta la suite existente del Hito 2. Ambas usan SQLite en memoria y no requieren iniciar el servidor web. El lanzador rechaza una configuración cacheada antes de iniciar PHPUnit.

Cada ejecución mediante el lanzador guarda en `Evidencias/` un log, un JUnit XML y metadatos con hora real, versión de PHP, revisión base, rama y cambios pendientes. Revise los archivos antes de incorporarlos al repositorio. No incluya `.env`, bases de datos, claves ni dependencias. Los metadatos pueden contener rutas locales.

La suite nueva verifica ventas de varios productos, IGV, stock insuficiente, reversión al fallar la factura, correlativos, precios y costos históricos, carrito vacío y última unidad. Los datos de ejemplo de los tests se crean en memoria y se descartan al terminar. La simulación de fallo existe solo durante CP-13.

La ampliación HTTP verifica importes de factura en pantalla, consultas sin cambios en los datos, acceso por propietario y administrador, denegación a otros vendedores, sesión y cuenta activa, filtros del historial, paginación y errores de validación. El HTML de impresión se inspecciona sin abrir un navegador.

SQLite no demuestra los bloqueos de filas de MySQL. CP-14 requiere dos procesos realmente simultáneos y una base MySQL exclusiva de pruebas. Tampoco estas pruebas verifican impresión física, gráficos en navegador ni tiempos de respuesta en el local.
