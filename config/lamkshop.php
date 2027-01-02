<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Administrador inicial
    |--------------------------------------------------------------------------
    |
    | Solo se usa al ejecutar los seeders fuera de los entornos local y testing,
    | donde no se crean las cuentas demo. La contraseña necesita 12 caracteres
    | o más. Puede borrar ADMIN_PASSWORD del .env después de crear la cuenta.
    |
    */

    'admin_inicial' => [
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
        'name' => env('ADMIN_NAME', 'Administrador'),
    ],

];
