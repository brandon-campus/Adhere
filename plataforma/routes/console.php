<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tomas:materializar')->hourly()->withoutOverlapping();
Schedule::command('tomas:cerrar-vencidas')->everyFifteenMinutes()->withoutOverlapping();
// Sin `alertas:generar`: la clienta pidió no generar alertas por el momento (diciembre 2026). El comando sigue disponible.

// Avisos push (PRD §2): en cada toma, cada minuto; resumen semanal los lunes a las 08:00.
// El diario sale al final del día, cuando el paciente ya puede decir qué tomó [A CONFIRMAR horario].
Schedule::command('avisos:tomas')->everyMinute()->withoutOverlapping();
Schedule::command('avisos:resumen diaria')->dailyAt('21:30');
Schedule::command('avisos:resumen semanal')->weeklyOn(1, '08:00');
