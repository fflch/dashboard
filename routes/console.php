<?php

use Illuminate\Support\Facades\Schedule;

// Computadores do patrimônio (replicado), domínio e reports do Fleet: a cada 15 minutos
Schedule::command('computadores:sync')->everyFifteenMinutes()->withoutOverlapping();

// O Fleet só guarda os resultados mais recentes: copia os logins a cada 15 minutos para o histórico não ter buracos
Schedule::command('logins:sync')->everyFifteenMinutes()->withoutOverlapping();
