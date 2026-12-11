<?php

return [
    // Pasta com os CSVs exportados de samba, withsecure e copaco
    'csv_path' => env('DASHBOARD_CSV_PATH', base_path('ANTIGO/data')),

    // Fontes extras dos computadores, aplicadas pelo comando computadores:sync.
    // Para usar o serviço real, troque a classe por outra que implemente FonteComputadores.
    'fontes_computadores' => [
        App\Services\Fontes\SambaCsv::class,
        App\Services\Fontes\WithsecureCsv::class,
        App\Services\Fontes\CopacoCsv::class,
    ],
];
