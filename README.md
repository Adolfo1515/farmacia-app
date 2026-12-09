# Farmacia Las Torres

Sistema de gestión para Farmacia Las Torres: ventas, inventario y bodega.

Hecho con Laravel 13, PHP 8.3 y MySQL.

## Requisitos

- PHP 8.3 o superior, con estas extensiones activas (en WAMP: menú PHP > Extensiones PHP):
  - pdo_mysql, para la conexión con MySQL
  - openssl, mbstring, tokenizer, xml, ctype y fileinfo, que pide Laravel
  - zip y gd, que usan los reportes en PDF y Excel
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

7. Crear las tablas y cargar los datos de demostración:

   ```
   php artisan migrate:fresh --seed
   ```

   `migrate:fresh` borra todas las tablas de la base y las vuelve a crear. Sirve también para dejar el sistema como recién instalado con los datos de demostración.

8. Levantar el servidor:

   ```
   php artisan serve
   ```

   El sistema queda disponible en http://localhost:8000

## Variables del .env

Las principales del archivo `.env` (el resto queda como viene en `.env.example`):

| Variable             | Uso                                                        | Ejemplo                    |
|----------------------|------------------------------------------------------------|----------------------------|
| `APP_URL`            | Dirección del sistema                                      | `http://localhost:8000`    |
| `APP_TIMEZONE`       | Zona horaria de fechas, ventas y vencimientos              | `America/Santiago`         |
| `APP_LOCALE`         | Idioma de los mensajes                                     | `es`                       |
| `DB_DATABASE`        | Nombre de la base de datos                                 | `farmacia_app`             |
| `DB_USERNAME`        | Usuario de MySQL                                           | `root`                     |
| `DB_PASSWORD`        | Clave de MySQL (en WAMP por defecto va vacía)              |                            |
| `FARMACIA_NOMBRE`    | Nombre que sale en el sistema, comprobantes y PDF          | `"Farmacia Las Torres"`    |
| `FARMACIA_RUT`       | RUT de la farmacia en comprobantes y PDF                   | `12.345.678-5`             |
| `FARMACIA_DIRECCION` | Dirección en comprobantes y PDF                            | `"Las Torres 2662, Arica"` |
| `FARMACIA_TELEFONO`  | Teléfono en comprobantes y PDF                             | `"+56 58 212 3456"`        |
| `FARMACIA_EMAIL`     | Correo en comprobantes y PDF (opcional)                    |                            |
| `SESSION_LIFETIME`   | Minutos de inactividad antes de cerrar la sesión           | `30`                       |
| `MYSQLDUMP_PATH`     | Ruta de mysqldump (ver Respaldos)                          |                            |
| `RESPALDO_RUTA`      | Carpeta de los respaldos (ver Respaldos)                   |                            |
| `RESPALDO_HORA`      | Hora del respaldo automático (ver Respaldos)               | `21:00`                    |

Después de cambiar el `.env` con el servidor levantado, reiniciar `php artisan serve`.

## Usuarios de prueba

| Rol      | Correo                | Clave    |
|----------|-----------------------|----------|
| admin    | admin@lastorres.cl    | 12345678 |
| vendedor | vendedor@lastorres.cl | 12345678 |
| bodega   | bodega@lastorres.cl   | 12345678 |

Cambiar estas claves después de la primera entrada.

## Datos de demostración

`php artisan migrate:fresh --seed` carga datos de ejemplo coherentes. Todo pasa por las mismas reglas del sistema, así que el stock, el kardex y los saldos cuadran. Las fechas se calculan desde el día en que se ejecuta:

- Familias, laboratorios, 20 medicamentos (varios bioequivalentes), proveedores y clientes.
- Órdenes de compra recibidas en los últimos dos meses, dos pendientes y una anulada.
- Lotes de los 4 colores del semáforo, un lote vencido sin marcar (LS2305V) y uno en cuarentena (CL2402Q).
- 40 ventas de las últimas 4 semanas, del vendedor y del administrador, con todos los medios de pago. Algunas tienen cliente o receta retenida, y 3 están anuladas.
- Una merma por rotura, una merma por vencimiento y un ajuste por conteo físico, con su justificación.
- Medicamentos bajo su stock mínimo, que se ven en el panel y en el reporte de stock crítico.
- Cierres de caja de días anteriores: uno cuadrado y uno con faltante y observación. Las ventas de hoy quedan sin cierre para probar "Cerrar caja".

### Caso FEFO

Paracetamol 500 mg de Laboratorio Chile (SKU `MED-0001`) no tiene ventas en los datos de demostración. Tiene dos lotes:

| Lote    | Unidades | Vencimiento      |
|---------|----------|------------------|
| PC2401A | 60       | el más próximo   |
| PC2502B | 40       | el más lejano    |

Para probarlo, en el Punto de venta agregar `MED-0001` con cantidad 61 y confirmar. El sistema saca 60 unidades de PC2401A (que queda agotado) y 1 de PC2502B. El comprobante y el kardex muestran las dos líneas con su lote.

Para repetir la prueba, volver a ejecutar `php artisan migrate:fresh --seed`.

## Lotes vencidos

Todos los días a las 00:05 el comando `lotes:vencer` marca como vencidos los lotes cuya fecha ya pasó. Corre con el Programador de tareas (ver más abajo). También se puede ejecutar a mano:

```
php artisan lotes:vencer
```

Aunque el comando no haya corrido, un lote con la fecha pasada ya se muestra como vencido y no se puede vender.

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
