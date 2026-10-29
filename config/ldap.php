<?php

// Configuração da integração com o LDAP institucional do IFSC (produção).
// Enquanto o pacote de LDAP (ex.: diretorio/ldap-record ou adldap2/adldap2-laravel)
// não é instalado via composer, este arquivo centraliza os parâmetros de conexão
// para que o App\Services\LdapAuthService os utilize quando LDAP_ENABLED=true.

return [
    'enabled' => env('LDAP_ENABLED', false),
    'host' => env('LDAP_HOST', 'ldap.ifsc.edu.br'),
    'port' => env('LDAP_PORT', 636),
    'use_tls' => env('LDAP_USE_TLS', true),
    'base_dn' => env('LDAP_BASE_DN', 'dc=ifsc,dc=edu,dc=br'),
    // Filtro usado para localizar o usuário pelo e-mail/login institucional.
    'user_filter' => env('LDAP_USER_FILTER', '(mail=%s)'),
    'timeout' => env('LDAP_TIMEOUT', 5),

    // Integração com o Moodle IFSC para SSO (a ser habilitada em produção).
    'moodle_sso' => [
        'enabled' => env('MOODLE_SSO_ENABLED', false),
        'base_url' => env('MOODLE_BASE_URL', 'https://moodle.ifsc.edu.br'),
    ],
];
