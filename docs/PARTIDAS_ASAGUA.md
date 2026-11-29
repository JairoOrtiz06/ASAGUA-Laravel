# Partidas contables de ASAGUA

- Los borradores pertenecen al contador que los creó. Se guardan aparte de los libros y adquieren folio solo al contabilizarse. La edición registra responsable, fecha y campos modificados. Un borrador en período cerrado queda disponible para consulta.
- La partida contabilizada conserva sus movimientos. La reversión crea otro folio con Debe y Haber intercambiados, motivo, responsable y vínculo único al original. Puede corregir una partida de un período cerrado mediante un asiento en un período abierto, desde la fecha original en adelante. Ambos asientos se incluyen en los libros según sus respectivas fechas.
- Las partidas y los ajustes nuevos requieren al menos un PDF, JPG o PNG con verificación digital. La verificación comprueba formato, longitud y hash de los bytes guardados. La autenticidad del comprobante requiere la revisión del contador. Los archivos históricos sin hash se conservan como pendientes de verificación y su descarga se sirve como archivo adjunto.
- La asociación principal admite varios respaldos. Los vínculos por movimiento se conservan y siguen disponibles. Después de contabilizar, se puede añadir un respaldo a un movimiento sin documento mientras el período esté abierto. La incorporación registra el responsable y el momento. Los cierres bloquean las incorporaciones.
- Se usa el repositorio documental institucional existente. Los contadores autorizados pueden reutilizar sus documentos y los auditores pueden consultarlos. La eliminación de un borrador conserva los documentos ya registrados en ese repositorio.

## Preparación del despliegue

Antes de aplicar la migración aditiva, realice una copia de seguridad y ejecute esta consulta de solo lectura sobre la base que se desplegará.

```sql
SELECT numero_partida, COUNT(*) AS cantidad
FROM tblpartidas
GROUP BY numero_partida
HAVING COUNT(*) > 1
ORDER BY numero_partida;
```

La migración se detiene si encuentra duplicados. Cualquier resolución de folios históricos requiere una revisión contable. El registro conserva `MAX(numero_partida) + 1` bajo bloqueo transaccional y añade restricciones únicas para folio, clave de operación y reversión de cada original. Los folios, importes y documentos preexistentes se conservan.

Publique los recursos del visor con `npm ci` y `npm run build`. El archivo de manifiesto y los recursos de `public/build` deben desplegarse juntos. El visor PDF dibuja páginas en un canvas, con formularios, anotaciones interactivas y evaluación dinámica desactivados. Los archivos locales se leen en el navegador. Las vistas previas de respaldos existentes y los archivos pasan por rutas privadas.

Alinee los límites del proxy y PHP con la política de carga. El módulo limita cada archivo a 40 MB. `post_max_size`, `upload_max_filesize`, `max_file_uploads` y `max_input_vars` también afectan a los formularios con múltiples movimientos y respaldos.

## Verificación

Ejecute las pruebas de escritura con una base PostgreSQL desechable y las variables `DB_*` apuntando a esa instancia. El entorno de pruebas aplicará migraciones y usará transacciones propias de PHPUnit.

```bash
vendor/bin/phpunit --filter 'Partida|AjusteTest|CuentaContableTest|DocumentoFuenteTest|BalanceGeneralTest|BalanceComprobacionTest|LibroContableTest|EstadoResultadosTest|HojaTrabajoTest'
```

En una instancia PostgreSQL desechable, migre una base vacía llamada `asagua_audit` o `asagua_test` y ejecute la comprobación de dos conexiones. La prueba deja sus datos sintéticos en esa instancia.

```bash
APP_ENV=testing ASAGUA_TEST_CONCURRENCIA=1 php tests/Support/partidas-concurrencia.php
```
