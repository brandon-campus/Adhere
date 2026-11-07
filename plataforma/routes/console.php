<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tomas:materializar')->hourly()->withoutOverlapping();
Schedule::command('tomas:cerrar-vencidas')->everyFifteenMinutes()->withoutOverlapping();
