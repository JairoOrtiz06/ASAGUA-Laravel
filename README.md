# ASAGUA – Sistema Contable y Evaluación Económica

Aplicación web desarrollada con Laravel para la gestión contable de ASAGUA y la evaluación económica de alternativas de inversión.

## Tecnologías utilizadas

- PHP 8.2 o superior
- Laravel 12
- PostgreSQL
- JavaScript
- Blade
- Vite
- HTML y CSS
- Docker

## Características principales

- Catálogo jerárquico de cuentas contables.
- Registro y gestión de partidas de doble partida.
- Gestión de borradores y ajustes contables.
- Libro diario y libro mayor.
- Balance de comprobación.
- Balance general y estado de resultados.
- Gestión de documentos fuente y archivos adjuntos.
- Generación de reportes PDF y Excel.
- Evaluación económica de proyectos y alternativas de inversión.
- Cálculo de VPN, CAUE, TIR y relación beneficio/costo.
- Gestión de usuarios y roles: Admin, Contador y Auditor.

## Estructura del proyecto

- `app/`: modelos, controladores, servicios y lógica de la aplicación.
- `database/`: migraciones, seeders y datos iniciales.
- `public/`: archivos públicos y recursos compilados.
- `resources/`: vistas y recursos del frontend.
- `routes/`: definición de rutas.
- `storage/`: almacenamiento de documentos y archivos.
- `tests/`: pruebas automatizadas.

## Requisitos

- PHP 8.2 o superior.
- Composer 2.
- PostgreSQL.
- Node.js y NPM.
- Extensión PHP `pdo_pgsql`.
- Docker y Docker Compose (si se utiliza el entorno contenerizado).

## Instalación y configuración

1. Clonar el repositorio.
2. Instalar las dependencias de PHP:

   ```bash
   composer install
   ```

3. Crear el archivo de configuración:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Instalar las dependencias del frontend:

   ```bash
   npm install
   ```

5. Configurar la conexión a PostgreSQL en el archivo `.env`:

   ```env
   APP_NAME=ASAGUA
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

6. Crear la base de datos y ejecutar las migraciones:

   ```bash
   php artisan migrate
   ```

7. Cargar los datos iniciales:

   ```bash
   php artisan db:seed
   ```

8. Compilar los recursos del frontend:

   ```bash
   npm run build
   ```

## Base de datos

El proyecto utiliza PostgreSQL para almacenar la información contable y los datos de Ingeniería Económica.

Las migraciones definen la estructura de las tablas y sus relaciones.

El catálogo contable inicial se encuentra en:

`database/seeders/data/catalogo_asagua.csv`

El seeder incorpora las cuentas faltantes por código, conservando los registros existentes. No genera partidas contables ni usuarios ficticios.

El primer usuario administrador debe habilitarse mediante un procedimiento administrativo seguro.

Antes de restaurar o actualizar una base de datos, se recomienda generar un respaldo y verificar el destino de la operación.

## Ejecución

Limpiar las cachés de Laravel:

```bash
php artisan optimize:clear
```

Iniciar la aplicación:

```bash
php artisan serve
```

Abrir la dirección local indicada por Artisan.

Para desarrollo del frontend, ejecutar en otra terminal:

```bash
npm run dev
```

## Pruebas

Ejecutar las pruebas automatizadas:

```bash
php artisan test
```

## Proyecto académico

## Integrantes

- Isaias Leonel Cañas Rosa — CR23032
- Yanira Veronica Martinez Aguilar — MA22013
- Victor Manuel Gonzalez Barrera — GB23003
- Bryan Arturo Hernandez Gutierrez — HG24001
- Jairo Jair Ortiz Santos — OS24002
**ASAGUA – Sistema Contable y Evaluación Económica**

Universidad de El Salvador.
