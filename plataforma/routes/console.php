<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tomas:materializar')->hourly()->withoutOverlapping();
Schedule::command('tomas:cerrar-vencidas')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('alertas:generar')->hourlyAt(5)->withoutOverlapping();

// Avisos push (PRD §2): en cada toma, cada minuto; resúmenes a las 08:00 [A CONFIRMAR horario].
Schedule::command('avisos:tomas')->everyMinute()->withoutOverlapping();
Schedule::command('avisos:resumen diaria')->dailyAt('08:00');
Schedule::command('avisos:resumen semanal')->weeklyOn(1, '08:00');
Schedule::command('avisos:resumen quincenal')->weeklyOn(1, '08:00');
