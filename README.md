# ASAGUA · Sistema contable y evaluación económica

Aplicación web para registrar y consultar la contabilidad de ASAGUA y evaluar alternativas de inversión con evidencia documental. Está construida con Laravel 12, PHP, Blade y PostgreSQL.

> **Datos reales:** las migraciones crean la estructura, pero no cargan cuentas, partidas ni saldos. `DatabaseSeeder` no inserta registros ficticios. La base de producción debe poblarse únicamente con información autorizada y verificada.

## Funcionalidades

- Catálogo jerárquico de cuentas, partidas de doble partida, borradores, ajustes, reversas y cierres contables.
- Libro diario, libro mayor, balance de comprobación, balance general, estado de resultados y hoja de trabajo.
- Adjuntos y documentos fuente con acceso autenticado, reportes PDF/Excel y revisión de reportes.
- Ingeniería Económica: proyectos, alternativas, escenarios, flujos, equivalencias financieras, depreciación, evaluación después de impuestos, VPN, CAUE, TIR, B/C, sensibilidad e informes.
- Roles de acceso: `Admin`, `Contador` y `Auditor`.

## Arquitectura

El proyecto sigue la organización habitual de Laravel:

| Ruta | Responsabilidad |
|---|---|
| `routes/web.php` | Rutas web, autenticación y grupos protegidos por rol. |
| `app/Http/Controllers` | Coordinación de solicitudes y respuestas. |
| `app/Http/Requests` | Validación y autorización de formularios. |
| `app/Models` | Modelos Eloquent y relaciones de datos. |
| `app/Services` | Reglas contables, cálculos, informes e integración documental. |
| `app/Policies` y `app/Http/Middleware` | Autorización por proyecto, rol y estado de usuario. |
| `resources/views` | Interfaz Blade y plantillas de reportes. |
| `database/migrations` | Esquema versionado de contabilidad e Ingeniería Económica. |
| `database/seeders` | Punto de entrada para datos iniciales autorizados; actualmente no carga el catálogo. |
| `tests/Feature` y `tests/Unit` | Pruebas de flujos web, reglas y cálculos. |
| `docs` | Decisiones del esquema, reglas contables y documentación funcional. |

La lógica financiera y contable se mantiene en clases de servicio; las vistas presentan resultados y formularios.

## Requisitos

- PHP 8.2 o superior con extensiones requeridas por Laravel y el controlador PostgreSQL (`pdo_pgsql`).
- Composer 2.
- PostgreSQL.
- Node.js y npm para compilar los recursos del frontend.

Consulta `composer.json` para la versión de PHP y dependencias de la aplicación.

## Instalación local

Desde la raíz del repositorio:

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
```

Configura `.env` para PostgreSQL antes de migrar:

```dotenv
APP_NAME="ASAGUA"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=asagua
DB_USERNAME=usuario_local
DB_PASSWORD=contraseña_local
```

Crea la base de datos vacía y ejecuta las migraciones:

```bash
php artisan migrate
npm run build
php artisan serve
```

Abre la URL local que muestra Artisan. Para desarrollo con recarga de frontend, usa `npm run dev` en otra terminal.

### Permisos PostgreSQL para borradores y vínculos documentales

`asagua_app` es opcional por defecto. Si existe, la migración
`2026_11_30_230900_grant_app_access_to_partida_lifecycle_tables` le concede
`SELECT`, `INSERT`, `UPDATE` y `DELETE` sobre `public.tblborradores_partida`
y `public.tblpartida_documento`. Si falta, la migración continúa sin conceder
permisos. La cuenta de ejecución debe tener acceso a estas tablas por propiedad
o mediante los permisos aprovisionados para el entorno.

Si el despliegue exige `asagua_app`, aprovisiona el rol antes de iniciar Laravel.
Configura `DB_REQUIRE_ASAGUA_APP_ROLE=true` en el proceso que ejecuta las
migraciones para que el migrador informe si falta el rol en la instancia de
destino. Usa una cuenta con autoridad para conceder los permisos, por ejemplo
el propietario de las tablas. Si Laravel intenta conectarse directamente como
`asagua_app` y el rol falta, PostgreSQL rechaza la conexión antes de ejecutar
las migraciones.

Antes de actualizar una instalación, confirma la base y el usuario de destino
y revisa la lista de migraciones con `php artisan migrate:status`. Ejecuta
`php artisan migrate` después de revisar las migraciones pendientes y vuelve
a consultar el estado. Si la migración ya figura como aplicada, Laravel no la
ejecutará de nuevo. Si cambian los roles o sus accesos, el administrador debe
revisar y aprovisionar los permisos directamente. El rollback de esta
migración conserva los permisos porque PostgreSQL no distingue qué permisos
directos del mismo otorgante existían antes de aplicarla.

### Carga inicial y acceso

Las migraciones no insertan datos empresariales. El seeder actual tampoco genera usuarios o cuentas de ejemplo. Antes de usar los módulos contables:

1. Confirma la versión vigente y autorizada del catálogo de cuentas.
2. Carga el catálogo y, si corresponde, los saldos o partidas del período mediante un proceso controlado y con sus documentos fuente.
3. Habilita el primer usuario `Admin` por un procedimiento administrativo seguro; no habilites registro público ni uses credenciales de ejemplo en producción.
4. Comprueba que el usuario pueda iniciar sesión y que cada rol tenga los permisos previstos.

El archivo `docs/ASAGUA_Catalogo_Contable_Estados.xlsx` es una fuente de referencia del repositorio; valida su vigencia antes de importarlo. No ejecutar `php artisan db:seed` esperando encontrar datos empresariales: todavía no se implementó un seeder real del catálogo.

## Pruebas

Las pruebas se configuran para usar SQLite en memoria (`phpunit.xml`), separadas del `.env` local:

```bash
php artisan test
```

También se pueden ejecutar con `composer test`. Para revisar estilo PHP si está disponible Pint:

```bash
vendor/bin/pint --test
```

## Estructura de la base de datos

Las migraciones están en `database/migrations`. El dominio contable usa tablas `tbl*`; Ingeniería Económica usa tablas `ie_*`. Las relaciones, índices y restricciones están declarados en las migraciones. Los importes contables usan tipos decimales, no coma flotante.

El esquema de destino se documenta en `docs/MIGRACIONES_INICIALES_ASAGUA.md` y `docs/ESTUDIO_ESQUEMA_BD_ASAGUA.md`. Algunas decisiones se describen como provisionales porque se deben cotejar con el DDL o una exportación autorizada de la base original antes de migrar datos históricos.

## Documentación funcional

- Contabilidad: `docs/PARTIDAS_ASAGUA.md`, `docs/AJUSTES_ASAGUA.md`, `docs/LIBROS_CONTABLES_ASAGUA.md`, `docs/HOJA_TRABAJO_CONTABLE.md` y documentos de balances.
- Documentos, catálogo y autenticación: `docs/DOCUMENTOS_FUENTE_ASAGUA.md`, `docs/CATALOGO_CUENTAS_ASAGUA.md` y `docs/AUTENTICACION_ASAGUA.md`.
- Ingeniería Económica: documentos `docs/INGENIERIA_ECONOMICA_*.md`.
- Decisiones de migración y análisis del esquema: documentos `docs/*MIGRACION*` y `docs/ESTUDIO_ESQUEMA_BD_ASAGUA.md`.

