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
                'url' => route('computadores.resumo'),
                'resumo' => ComputadorController::resumo(),
            ],
        ];

        return view('index', ['dashboards' => $dashboards]);
    }
}
