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

## Seguridad y despliegue

- No publiques `.env`, claves, contraseñas ni archivos con datos reales. `.env` está excluido por `.gitignore`; usa variables secretas del entorno en despliegues.
- En producción configura `APP_DEBUG=false`, HTTPS, credenciales de mínimo privilegio, copias de seguridad y almacenamiento privado persistente para documentos.
- Ejecuta migraciones de producción de forma controlada con `php artisan migrate --force` después de respaldar y revisar el cambio.
- Los documentos contables y económicos contienen información sensible: conserva la autorización por rol y evita exponer el directorio privado como contenido público.

## Colaboración

Trabaja en una rama, ejecuta las pruebas pertinentes y describe en cada commit el cambio realizado. No incluyas bases de datos, documentos reales de clientes ni secretos en los commits.
