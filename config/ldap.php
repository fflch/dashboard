<?php

// Conexão com o samba (Active Directory) da FFLCH, usada só para leitura no computadores:sync
return [

    'default' => env('LDAP_CONNECTION', 'default'),

    'connections' => [
        'default' => [
            'hosts' => array_filter(array_map('trim', explode(',', (string) env('LDAP_HOSTS', '')))),
            'username' => env('LDAP_USERNAME'),
            'password' => env('LDAP_PASSWORD'),
            'port' => (int) (env('LDAP_PORT') ?: 389),
            'base_dn' => env('LDAP_BASE_DN', ''),
            'timeout' => env('LDAP_TIMEOUT', 10),
            // LDAP_USE_SSL = ldaps://; LDAP_USE_TLS = StartTLS sobre ldap://
            'use_tls' => env('LDAP_USE_SSL', false),
            'use_starttls' => env('LDAP_USE_TLS', false),
            'use_sasl' => false,
        ],
    ],

    // O samba usa um certificado autogerado (e expirado): por padrão não é verificado
    'verificar_certificado' => env('LDAP_VERIFICAR_CERTIFICADO', false),

    'logging' => [
        'enabled' => env('LDAP_LOGGING', false),
        'channel' => env('LOG_CHANNEL', 'stack'),
        'level' => env('LOG_LEVEL', 'info'),
    ],

    'cache' => [
        'enabled' => false,
        'driver' => env('CACHE_STORE', 'file'),
    ],

];
