<?php

return [
    /*
     * Proxies reversos (ex.: traefik) de quem aceitamos os cabeçalhos X-Forwarded-*.
     * Sem isso o Laravel acha que a requisição é http e gera links e redirecionamentos errados.
     *
     * IPs ou redes separados por vírgula, ou "*" para confiar em quem conectar.
     * O padrão, PRIVATE_SUBNETS, são as redes privadas, o que inclui as do docker.
     */
    'proxies' => env('TRUSTED_PROXIES', 'PRIVATE_SUBNETS'),
];
