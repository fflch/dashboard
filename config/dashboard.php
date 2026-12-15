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
];
