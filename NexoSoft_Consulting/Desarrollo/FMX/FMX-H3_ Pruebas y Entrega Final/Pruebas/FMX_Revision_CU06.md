# Revisión cruzada del CU06

La revisión usa la rama `erick-progress` y la base `develop`. La entrega se abrirá hacia `develop` al completar el último commit. Hasta ese momento, la revisión puede hacerse sobre la rama publicada.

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

Ejecuta `php artisan test --filter=Cu06Test --fail-on-warning` y `php artisan test --fail-on-warning` desde App-ferremax. La [reprueba del 30 de noviembre](Evidencias/20261130-CU06-Reprueba.md) identifica la revisión probada (`36db8a5`), el entorno y lo observado en navegador. Los [resultados del CU06](Evidencias/20261130-CU06-Feature.log) muestran 6 pruebas aprobadas y los de la [suite completa](Evidencias/20261130-CU06-Suite.log), 31.

## Estado al 2 de diciembre de 2026

La revisión cruzada está pendiente. En GitHub no hay comentarios sobre los commits publicados ni un PR asociado a `erick-progress`. Quedan pendientes la devolución del revisor y la decisión del equipo sobre la columna Vendedor (OBS-010).

`develop` avanzó a `dc65fa3` y retiró el README general de Pruebas al incorporar la Línea Base 3. La guía del CU06 queda en este archivo para conservar los pasos de revisión y sus referencias a las evidencias de Desarrollo. La sincronización con la base actual se comprobará al validar la entrega.

## Validación final del 2 de diciembre de 2026

Se adelantó la validación por el nuevo plazo del 3 de diciembre a las 09:00 de Lima. La entrega incorpora `origin/develop` en `dc65fa39af9a59ba9de3b7e6c5dcdeea4e9b0db6`. Se comprobó que los archivos versionados de App-ferremax coinciden con el árbol de la integración y que el código del CU06 corresponde a la corrección `36db8a5764f4b459df16705599a641bdb4dbc3f7`.

| Comprobación | Resultado |
| --- | --- |
| `php artisan test --filter='Cu06Test\|Cu09Test' --fail-on-warning` | 8 pruebas aprobadas, 57 aserciones |
| `php vendor/bin/phpunit --fail-on-warning --no-progress` | 31 pruebas aprobadas, 175 aserciones |

Entorno de validación: Windows, PHP 8.4.28, PHPUnit 11.5.56 y SQLite de pruebas. RDF-008 y RDF-009 están cerrados con la [evidencia de la reprueba](Evidencias/20261130-CU06-Reprueba.md). La decisión de OBS-010 y la aprobación de la revisión cruzada están pendientes. Al momento de validar, todavía no había un PR para `erick-progress`. Su enlace se registrará tras publicar el material final.

## Material de sustentación

La sección del CU06 lista para revisión está en [FMX_PSF.pptx](../FMX_PSF.pptx). Se verificaron el archivo, sus capturas y las notas en PowerPoint y se comprobaron los seis pasos del guion en el navegador local. El ensayo técnico usó `26b8b3b` y datos de demostración de dos vendedores. Quedan pendientes la aprobación del equipo, la consolidación con otras secciones y la verificación en el equipo de la sustentación si se utiliza uno distinto.

Para repetir la demostración, prepara en SQLite una venta de cada vendedor en fechas distintas. En el ensayo se usaron `FACT-000002` de `vendedor1` el 29/11 y `FACT-000004` de `vendedor2` el 28/11. Si el seeder genera otras fechas o correlativos, ajusta los rangos y números del guion a esos datos.
