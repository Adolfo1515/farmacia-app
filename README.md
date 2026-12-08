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
