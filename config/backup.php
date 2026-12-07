<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Retención de respaldos
    |--------------------------------------------------------------------------
    | Cuántos respaldos conservar en storage/app/backups antes de que
    | "php artisan backup:run" empiece a borrar los más antiguos.
    | Con un respaldo diario, 14 equivale a dos semanas de historial.
    */
    'mantener' => env('BACKUP_MANTENER', 14),

    /*
    | Carpeta donde se guardan (vacío = storage/app/backups). Los respaldos protegidos
    | no cuentan para el límite de arriba y nunca se borran solos.
    */
    'carpeta' => env('BACKUP_CARPETA'),

    /*
    |--------------------------------------------------------------------------
    | Rutas de los binarios de MySQL
    |--------------------------------------------------------------------------
    | Normalmente "mysqldump" y "mysql" alcanzan si están en el PATH del
    | sistema. En instalaciones con XAMPP/Laragon en Windows a veces hace
    | falta la ruta completa, por ejemplo:
    | C:\xampp\mysql\bin\mysqldump.exe
    */
    'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),
    'mysql_path'      => env('BACKUP_MYSQL_PATH', 'mysql'),

    /*
    |--------------------------------------------------------------------------
    | Cómo se hace el respaldo de MySQL
    |--------------------------------------------------------------------------
    | auto      = intenta mysqldump y, si no está o el hosting no lo permite, lo hace con PHP.
    | php       = siempre con PHP (recomendado en AeonFree / InfinityFree).
    | mysqldump = siempre con mysqldump (falla si no está disponible).
    */
    'metodo' => env('BACKUP_METODO', 'auto'),

];
