<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Correo de alerta de stock bajo
    |--------------------------------------------------------------------------
    | Destinatario(s) del resumen diario de stock bajo que envía el comando
    | `inventario:revisar-stock`. Varios correos separados por coma.
    | Si queda vacío, el comando sigue generando las órdenes pero NO envía correo.
    |
    | Para que el correo salga de verdad hay que configurar un MAIL_MAILER real
    | (smtp) en el .env; con MAIL_MAILER=log solo se escribe en storage/logs.
    */
    'alerta_correo' => env('ALERTA_STOCK_CORREO'),

    /*
    |--------------------------------------------------------------------------
    | Módulos apagados
    |--------------------------------------------------------------------------
    | Módulos o pantallas que NO se usan por ahora. No se borra nada (rutas,
    | tablas y datos quedan): solo se ocultan del menú, de los permisos y de
    | los accesos directos, y su URL responde 404 (incluso para el admin).
    | Lista separada por comas, con claves de Usuario::PERMISOS:
    |   MODULOS_APAGADOS=ventas                    (por defecto)
    |   MODULOS_APAGADOS=ventas,reportes.ventas    (también el reporte)
    |   MODULOS_APAGADOS=                          (todo encendido)
    | Tras cambiarlo: php artisan config:clear
    */
    'modulos_apagados' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('MODULOS_APAGADOS', 'ventas'))
    ))),

];
