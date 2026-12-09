# Farmacia Las Torres

Sistema de gestión para Farmacia Las Torres: ventas, inventario y bodega.

Hecho con Laravel 13, PHP 8.3 y MySQL.

## Requisitos

- PHP 8.3 o superior, con las extensiones zip, gd, fileinfo y mbstring activas (en WAMP: menú PHP > Extensiones PHP). Las usan los reportes en PDF y Excel
- Composer
- Node.js y npm
- MySQL (por ejemplo, el de WAMP)
- Git

## Instalación

1. Clonar el repositorio:

   ```
   git clone https://github.com/Adolfo1515/farmacia-app.git
   cd farmacia-app
   ```

2. Instalar las dependencias de PHP:

   ```
   composer install
   ```

3. Instalar las dependencias de JavaScript y compilar los recursos:

   ```
   npm install
   npm run build
   ```

4. Copiar el archivo de configuración:

   ```
   copy .env.example .env
   ```

   En Linux o Mac: `cp .env.example .env`

5. Generar la clave de la aplicación:

   ```
   php artisan key:generate
   ```

6. Crear la base de datos `farmacia_app` en MySQL (desde phpMyAdmin o por consola):

   ```
   CREATE DATABASE farmacia_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   Si el usuario o la clave de MySQL son distintos, ajustarlos en el `.env` (`DB_USERNAME` y `DB_PASSWORD`).

7. Crear las tablas y cargar los datos iniciales:

   ```
   php artisan migrate --seed
   ```

8. Levantar el servidor:

   ```
   php artisan serve
   ```

   El sistema queda disponible en http://localhost:8000

## Usuarios iniciales

| Rol      | Correo                | Clave    |
|----------|-----------------------|----------|
| admin    | admin@lastorres.cl    | 12345678 |
| vendedor | vendedor@lastorres.cl | 12345678 |
| bodega   | bodega@lastorres.cl   | 12345678 |

Cambiar estas claves después de la primera entrada.

## Respaldos

El sistema genera respaldos comprimidos de la base de datos con `mysqldump`, con fecha y hora en el nombre (por ejemplo `respaldo_farmacia_app_2026-12-08_21-00-00.sql.gz`). Se conservan los últimos 30; los más antiguos se borran solos.

Variables del `.env`:

| Variable         | Uso                                              | Ejemplo                                              |
|------------------|--------------------------------------------------|------------------------------------------------------|
| `MYSQLDUMP_PATH` | Ruta del ejecutable mysqldump                    | `C:/wamp64/bin/mysql/mysql8.4.7/bin/mysqldump.exe`   |
| `RESPALDO_RUTA`  | Carpeta de los respaldos (vacío = `storage/app/respaldos`) | `D:/respaldos/farmacia`                    |
| `RESPALDO_HORA`  | Hora del respaldo automático                     | `21:00`                                              |

La carpeta de MySQL cambia según la versión instalada en cada PC: revisar `C:\wamp64\bin\mysql\` y usar la carpeta que exista (por ejemplo `mysql8.0.x` o `mysql8.4.x`).

Respaldo manual: desde el menú Administración > Respaldos con el botón "Generar respaldo ahora", o por consola:

```
php artisan respaldo:crear --manual
```

Sin la opción `--manual` el respaldo queda registrado como automático en la bitácora (así lo ejecuta el programador de tareas).

Nota: si el botón muestra "Got error: 2004: Can't create TCP/IP socket (10106)" y por consola funciona, es porque el proceso de mysqldump no recibió la variable de entorno `SystemRoot` de Windows (pasa con `php artisan serve`). El comando ya entrega `SystemRoot`, `WINDIR` y `PATH` a mysqldump. Si vuelve a aparecer, revisar que esas variables existan en el sistema (Panel de control > Sistema > Variables de entorno) y reiniciar `php artisan serve`.

### Respaldo automático con el Programador de tareas de Windows

Laravel revisa sus tareas programadas cada vez que se ejecuta `php artisan schedule:run`. Para que el respaldo diario (y el marcado de lotes vencidos) corra solo, hay que ejecutar ese comando cada minuto:

1. Abrir el "Programador de tareas" y elegir "Crear tarea básica".
2. Nombre: `Farmacia - tareas programadas`. Desencadenador: "Diariamente", a las 00:00.
3. Acción: "Iniciar un programa".
   - Programa: `C:\wamp64\bin\php\php8.3.x\php.exe` (usar la carpeta de PHP que exista en `C:\wamp64\bin\php\`).
   - Argumentos: `artisan schedule:run`
   - Iniciar en: la carpeta del proyecto, por ejemplo `C:\farmacia-app`
4. Al terminar, abrir las propiedades de la tarea. En "Desencadenadores", editar el desencadenador y marcar "Repetir la tarea cada: 1 minuto" durante "Indefinidamente".
5. En "General", marcar "Ejecutar tanto si el usuario inició sesión como si no".

También se puede crear desde una consola como administrador:

```
schtasks /create /sc minute /mo 1 /tn "Farmacia - tareas programadas" /tr "C:\wamp64\bin\php\php8.3.x\php.exe C:\farmacia-app\artisan schedule:run"
```

Importante: el equipo debe estar encendido, con MySQL funcionando, a la hora programada (`RESPALDO_HORA`). Si está apagado a esa hora, ese día no se genera el respaldo automático. Para revisar lo programado: `php artisan schedule:list`.

### Restaurar un respaldo

1. Descomprimir el archivo `.sql.gz` con 7-Zip (clic derecho > 7-Zip > Extraer aquí). Queda un archivo `.sql`.
2. Cargarlo en la base `farmacia_app` de una de estas formas:
   - phpMyAdmin: seleccionar la base `farmacia_app`, ir a "Importar", elegir el archivo `.sql` y presionar "Importar".
   - Consola `cmd` (no PowerShell), con el `mysql` de WAMP (misma carpeta de versión que `mysqldump`). Pide la clave de MySQL; en WAMP por defecto se deja vacía y se presiona Enter:

     ```
     C:\wamp64\bin\mysql\mysql8.4.7\bin\mysql.exe -u root -p farmacia_app < respaldo_farmacia_app_2026-12-08_21-00-00.sql
     ```

Restaurar reemplaza los datos actuales por los del respaldo.
