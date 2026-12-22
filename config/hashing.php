<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Hash Driver
    |--------------------------------------------------------------------------
    |
    | This option controls the default hash driver that will be used to hash
    | passwords for your application. By default, the bcrypt algorithm is
    | used; however, you remain free to modify this option if you wish.
    |
    | Supported: "bcrypt", "argon", "argon2id"
    |
    | Padrao: Argon2id (recomendacao nº 1 da OWASP para hash de senha).
    | Da pra voltar pra bcrypt via env HASH_DRIVER=bcrypt sem mexer no codigo,
    | caso o ambiente nao suporte Argon2id.
    |
    */

    'driver' => env('HASH_DRIVER', 'argon2id'),

    /*
    |--------------------------------------------------------------------------
    | Bcrypt Options
    |--------------------------------------------------------------------------
    |
    | Here you may specify the configuration options that should be used when
    | passwords are hashed using the Bcrypt algorithm. This will allow you
    | to control the amount of time it takes to hash the given password.
    |
    */

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 12),
    ],

    /*
    |--------------------------------------------------------------------------
    | Argon Options
    |--------------------------------------------------------------------------
    |
    | Here you may specify the configuration options that should be used when
    | passwords are hashed using the Argon algorithm. These will allow you
    | to control the amount of time it takes to hash the given password.
    |
    */

    'argon' => [
        'memory' => 19456, // 19 MiB (minimo da OWASP): o plano do Render tem ~512 MB
        'threads' => 1,
        'time' => 2,
    ],

    'argon2id' => [
        'memory' => 19456, // 19 MiB, t=2, p=1: perfil minimo recomendado pela OWASP. Senhas antigas
        'threads' => 1,    // (64 MiB, t=4) continuam valendo e sao regravadas neste perfil no proximo login.
        'time' => 2,
    ],

];
