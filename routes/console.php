<?php

use Illuminate\Support\Facades\Schedule;

// A consulta ao Sybase é lenta: copia os computadores do patrimônio uma vez por dia, de madrugada
Schedule::command('computadores:sync')->dailyAt('03:00')->withoutOverlapping();

// O Fleet só guarda os resultados mais recentes: copia os logins a cada hora para o histórico não ter buracos
Schedule::command('logins:sync')->hourlyAt(15)->withoutOverlapping();
