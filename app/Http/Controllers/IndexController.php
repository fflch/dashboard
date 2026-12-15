<?php

namespace App\Http\Controllers;

class IndexController extends Controller
{
    public function index()
    {
        // Cada dashboard aparece como um cartão na home
        $dashboards = [
            [
                'titulo' => 'Computadores',
                'icone' => 'fas fa-desktop',
                'descricao' => 'Computadores e notebooks ativos do patrimônio, por responsável, com login no domínio, antivírus e quem usa cada máquina (Fleet).',
                'url' => route('computadores.resumo'),
                'resumo' => ComputadorController::resumo(),
            ],
        ];

        return view('index', ['dashboards' => $dashboards]);
    }
}
