<?php

return [
    // Pasta com o CSV exportado do withsecure
    'csv_path' => env('DASHBOARD_CSV_PATH', base_path('ANTIGO/data')),

    // Fontes extras dos computadores, aplicadas pelo comando computadores:sync.
    // Para usar o serviço real, troque a classe por outra que implemente FonteComputadores.
    'fontes_computadores' => [
        App\Services\Fontes\SambaLdap::class,
        App\Services\Fontes\WithsecureCsv::class,
    ],

    // Report do Fleet com os logins de cada máquina (colunas username e login), usado na aba Logins
    'fleet_report_logins' => env('FLEET_REPORT_LOGINS', 'todos logins'),

    // Report do Fleet com o IP e o MAC de cada máquina (colunas ip e mac), usado na aba Necessário ação
    'fleet_report_rede' => env('FLEET_REPORT_REDE', 'hostname e macaddress'),

    // Report do Fleet com o hardware (cpu, ram_gb, disco_gb, build, tpm_ativo...), usado no indicador de qualidade
    'fleet_report_hardware' => env('FLEET_REPORT_HARDWARE', 'hardware'),

    // rede.fflch.usp.br: MACs cadastrados com o patrimônio (POST /api/equipamentos com consumer_deploy_key).
    // Sem chave, o sync não consulta o rede.
    'rede_url' => env('REDE_URL', 'https://rede.fflch.usp.br'),
    'rede_chave' => env('REDE_CONSUMER_DEPLOY_KEY'),
];
