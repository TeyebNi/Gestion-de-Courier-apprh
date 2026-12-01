<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tâches planifiées. Elles ne tournent que si le planificateur Windows lance
| « php artisan schedule:run » chaque minute : voir
| scripts/installer-taches-planifiees.bat (à exécuter une fois, en
| administrateur, sur le serveur).
*/

// Chaque matin : rappel aux destinataires des courriers en retard.
Schedule::command('courrier:rappels-retard')->dailyAt('08:00')->withoutOverlapping();
